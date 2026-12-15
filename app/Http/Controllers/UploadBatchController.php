<?php

namespace App\Http\Controllers;

use App\Enums\BatchStatus;
use App\Models\Client;
use App\Models\ImportMapping;
use App\Models\UploadBatch;
use App\Services\AuditLogger;
use App\Services\CsvImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UploadBatchController extends Controller
{
    public function index(Request $request)
    {
        $batches = UploadBatch::query()
            ->with(['client', 'uploader'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('client'), fn ($query) => $query->where('client_id', $request->string('client')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('batches.index', [
            'batches' => $batches,
            'clients' => $request->user()->isFalcon() ? Client::query()->orderBy('name')->get() : collect(),
            'statuses' => BatchStatus::cases(),
        ]);
    }

    public function create(Request $request)
    {
        return view('batches.create', [
            'clients' => $request->user()->isFalcon()
                ? Client::query()->where('status', 'active')->orderBy('name')->get()
                : collect(),
            'maxMb' => (int) env('UPLOAD_MAX_MB', 50),
        ]);
    }

    public function template()
    {
        // Headers aligned to HESLB Template-1 format for seamless import.
        $headers = [
            'NRC',
            'Result',
            'Member Name',
            'Social Security Number',
            'TPIN',
            'Member Phone',
            'Member Email',
            'Date of Demise',
            'Employer Name',
            'Employer Address',
            'Employer Town',
            'Employer Province',
            'Employer Phone',
            'Employer Email',
            'Last Contribution Period',
            'Notes',
        ];

        return response()->streamDownload(function () use ($headers) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            fputcsv($out, [
                'XXXXXX/XX/1',
                'Found',
                'First and Last Name',
                'XXXXXXX',
                '',
                '261000000000',
                '',
                '',
                'Company Name',
                'address',
                'LUSAKA',
                'LUSAKA',
                '261000000000',
                'helsb@helsb.gov.zm',
                now()->format('Y/m'),
                '',
            ]);
            fclose($out);
        }, 'beneficiaries-import-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function exportRejected(UploadBatch $batch)
    {
        $rejected = $batch->stagingRows()
            ->where(function ($query) {
                $query->where('status', 'rejected')
                    ->orWhereNotNull('validation_errors');
            })
            ->orderBy('row_number')
            ->get()
            ->filter(fn ($row) => $row->status === 'rejected' || ! empty($row->validation_errors))
            ->values();

        $rawHeaders = $rejected->first() ? array_keys($rejected->first()->raw_data ?? []) : [];

        return response()->streamDownload(function () use ($rejected, $rawHeaders) {
            $out = fopen('php://output', 'w');
            fputcsv($out, array_merge(['Row', 'Reasons'], $rawHeaders));

            foreach ($rejected as $row) {
                $reasons = collect($row->validation_errors ?? [])->flatten()->implode('; ');
                $raw = $row->raw_data ?? [];
                $rawValues = array_map(fn ($header) => $raw[$header] ?? '', $rawHeaders);

                fputcsv($out, array_merge([$row->row_number, $reasons ?: 'Rejected'], $rawValues));
            }

            fclose($out);
        }, 'rejected-rows-'.str($batch->original_filename)->slug().'-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function store(Request $request, CsvImportService $import, AuditLogger $audit)
    {
        $user = $request->user();
        $maxKb = (int) env('UPLOAD_MAX_MB', 50) * 1024;

        $data = $request->validate([
            'client_id' => [$user->isFalcon() ? 'required' : 'nullable', 'uuid', 'exists:clients,id'],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:'.$maxKb],
            'header_row' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        $clientId = $user->isFalcon() ? $data['client_id'] : $user->client_id;

        if (! $clientId) {
            return back()->withErrors(['client_id' => 'Your account is not linked to a client.'])->withInput();
        }

        $client = Client::findOrFail($clientId);

        if (! $client->isActive()) {
            return back()->withErrors(['client_id' => 'This client is suspended.'])->withInput();
        }

        $file = $request->file('file');
        $storedName = Str::uuid()->toString().'.csv';
        $path = $file->storeAs('uploads/'.$clientId, $storedName, 'local');
        $absolute = Storage::disk('local')->path($path);

        $batch = UploadBatch::create([
            'client_id' => $clientId,
            'uploaded_by' => $user->id,
            'original_filename' => basename($file->getClientOriginalName()),
            'stored_path' => $path,
            'mime_type' => $file->getClientMimeType() ?: 'text/csv',
            'size_bytes' => filesize($absolute) ?: 0,
            'sha256' => hash_file('sha256', $absolute),
            'status' => BatchStatus::Uploaded,
            'header_row' => (int) ($data['header_row'] ?? 1),
        ]);

        try {
            $import->parse($batch);
        } catch (\Throwable $e) {
            report($e);
            $batch->update(['status' => BatchStatus::Failed, 'error_summary' => $e->getMessage()]);
        }

        $audit->log('batch.uploaded', $batch, [
            'filename' => $batch->original_filename,
            'rows' => $batch->total_rows,
        ]);

        return redirect()->route('batches.show', $batch)->with('status', 'File uploaded and parsed.');
    }

    public function show(UploadBatch $batch, CsvImportService $import)
    {
        $batch->load(['client', 'uploader', 'reviewer', 'mapping']);

        return view('batches.show', [
            'batch' => $batch,
            'headers' => $import->headers($batch),
            'rows' => $batch->stagingRows()->orderBy('row_number')->paginate(25),
        ]);
    }

    public function mapping(Request $request, UploadBatch $batch, CsvImportService $import)
    {
        $headers = $import->headers($batch);

        if (empty($headers)) {
            return redirect()->route('batches.show', $batch)->withErrors(['file' => 'This batch has no parsed rows to map.']);
        }

        $savedMappings = ImportMapping::query()->where('client_id', $batch->client_id)->orderBy('name')->get();

        $selected = null;
        if ($request->filled('mapping')) {
            $selected = $savedMappings->firstWhere('id', $request->string('mapping')->toString());
        }

        $mapping = $selected?->mapping ?? $batch->mapping?->mapping ?? $import->autoDetect($headers);

        return view('batches.mapping', [
            'batch' => $batch,
            'headers' => $headers,
            'mapping' => $mapping,
            'savedMappings' => $savedMappings,
            'selectedMapping' => $selected?->id,
            'fields' => CsvImportService::FIELDS,
        ]);
    }

    public function applyMapping(Request $request, UploadBatch $batch, CsvImportService $import, AuditLogger $audit)
    {
        $headers = $import->headers($batch);

        $request->validate([
            'mapping' => ['nullable', 'array'],
            'save_name' => ['nullable', 'string', 'max:255'],
        ]);

        $mapping = [];
        foreach (array_keys(CsvImportService::FIELDS) as $field) {
            $source = $request->input('mapping.'.$field);
            $mapping[$field] = in_array($source, $headers, true) ? $source : null;
        }

        if (! $mapping['reference'] || ! $mapping['debtor_name']) {
            return back()->withErrors(['mapping' => 'Map both the NRC (reference) and Member Name columns.'])->withInput();
        }

        $import->applyMapping($batch, $mapping, $request->input('save_name') ?: null, $request->user());

        $audit->log('batch.mapped', $batch, ['fields' => array_keys(array_filter($mapping))]);

        return redirect()->route('batches.show', $batch)->with('status', 'Column mapping applied. Review the rows and confirm the import.');
    }

    public function review(Request $request, UploadBatch $batch, CsvImportService $import)
    {
        $data = $request->validate([
            'excluded' => ['nullable', 'array'],
            'excluded.*' => ['uuid'],
            'visible' => ['nullable', 'array'],
            'visible.*' => ['uuid'],
        ]);

        $excluded = $data['excluded'] ?? [];

        if (! empty($data['visible'])) {
            $visible = $data['visible'];
            $batch->stagingRows()->whereIn('id', $visible)->update(['is_excluded' => false]);
            $batch->stagingRows()->whereIn('id', array_values(array_intersect($visible, $excluded)))->update(['is_excluded' => true]);
        } else {
            $batch->stagingRows()->update(['is_excluded' => false]);

            if ($excluded) {
                $batch->stagingRows()->whereIn('id', $excluded)->update(['is_excluded' => true]);
            }
        }

        $import->refreshCounts($batch);

        return redirect()->route('batches.show', $batch)->with('status', 'Exclusions updated.');
    }

    public function confirm(UploadBatch $batch, CsvImportService $import, AuditLogger $audit)
    {
        if ($batch->status !== BatchStatus::AwaitingConfirmation) {
            return redirect()->route('batches.show', $batch)->withErrors(['batch' => 'This batch is not ready to import.']);
        }

        $counts = $import->import($batch, request()->user());

        $audit->log('batch.imported', $batch, $counts);

        return redirect()->route('batches.show', $batch)->with('status', sprintf(
            'Import complete: %d accepted, %d rejected, %d duplicate.',
            $counts['accepted'],
            $counts['rejected'],
            $counts['duplicate'],
        ));
    }

    public function destroy(UploadBatch $batch, AuditLogger $audit)
    {
        if ($batch->status === BatchStatus::Importing) {
            return redirect()->route('batches.show', $batch)->withErrors(['batch' => 'This batch is currently importing.']);
        }

        $audit->log('batch.deleted', $batch, ['filename' => $batch->original_filename]);

        if ($batch->stored_path && Storage::disk('local')->exists($batch->stored_path)) {
            Storage::disk('local')->delete($batch->stored_path);
        }

        $batch->delete();

        return redirect()->route('batches.index')->with('status', 'Batch deleted.');
    }
}
