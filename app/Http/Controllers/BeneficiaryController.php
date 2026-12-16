<?php

namespace App\Http\Controllers;

use App\Enums\CaseStage;
use App\Enums\CaseStatus;
use App\Enums\DocumentCategory;
use App\Enums\TrackingStatus;
use App\Models\BeneficiaryCategory;
use App\Models\Client;
use App\Models\DebtCase;
use App\Models\Payment;
use App\Services\AuditLogger;
use App\Services\DocumentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BeneficiaryController extends Controller
{

    private const TERMINAL_STATUSES = ['paid', 'closed_unrecoverable', 'closed_withdrawn'];

    private const QUICK_DOCUMENT_SLOTS = [
        'doc_national_id' => DocumentCategory::NationalId,
        'doc_selfie' => DocumentCategory::Selfie,
        'doc_payslip' => DocumentCategory::Payslip,
        'doc_proof_of_address' => DocumentCategory::ProofOfAddress,
        'doc_agreement' => DocumentCategory::Agreement,
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        $archived = $request->boolean('archived');

        $cases = $this->applyFilters($this->baseQuery($request), $request)
            ->when($archived, fn (Builder $query) => $query->onlyTrashed())
            ->paginate(20)
            ->withQueryString();

        $categories = BeneficiaryCategory::query()
            ->availableTo($user->client_id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('beneficiaries.index', [
            'cases' => $cases,
            'categories' => $categories,
            'statuses' => CaseStatus::options(),
            'stages' => CaseStage::options(),
            'trackingStatuses' => TrackingStatus::options(),
            'stats' => $this->stats($request),
            'archived' => $archived,
            'clients' => $user->isFalcon() ? Client::query()->orderBy('name')->get() : collect(),
            'currency' => $this->portfolioCurrency($request),
        ]);
    }

    public function show(Request $request, DebtCase $case, DocumentService $documentsService)
    {
        $user = $request->user();
        $this->authorizeBeneficiary($user, $case);

        $case->load([
            'client',
            'beneficiaryCategory',
            'assignee',
            'confirmedPayments.recorder',
            'paymentPlans.installments',
            'documents.uploader',
        ]);

        $events = $user->isFalcon()
            ? $case->events()->with('creator')->limit(60)->get()
            : $case->clientVisibleEvents()->with('creator')->limit(60)->get();

        $documents = $user->isFalcon()
            ? $case->documents
            : $case->documents->where('visibility', 'client');

        return view('beneficiaries.show', [
            'case' => $case,
            'events' => $events,
            'documents' => $documents,
            'selfieDocument' => $documents->firstWhere('category', DocumentCategory::Selfie->value),
            'documentCategories' => DocumentCategory::grouped(),
            'checklistTypes' => DocumentCategory::checklistTypes(),
            'categoryMeta' => DocumentCategory::frontendMeta(),
            'maxUploadMb' => (int) ($documentsService->maxFileSizeKb() / 1024),
            'plan' => $case->paymentPlans->first(),
            'recovered' => $case->recoveredTotal(),
            'outstanding' => $case->outstandingAmount(),
        ]);
    }

    public function create(Request $request, DocumentService $documentsService)
    {
        $user = $request->user();
        $clientId = $user->isFalcon() ? null : $user->client_id;
        abort_if(! $user->isFalcon() && ! $clientId, 403, 'Your account is not linked to a client.');

        return view('beneficiaries.create', [
            'categories' => $this->categoriesFor($clientId),
            'currencies' => config('falcon.currencies'),
            'defaultCurrency' => config('falcon.default_currency'),
            'clients' => $user->isFalcon() ? Client::query()->orderBy('name')->get() : collect(),
            'documentCategories' => DocumentCategory::grouped(),
            'categoryMeta' => DocumentCategory::frontendMeta(),
            'maxUploadMb' => (int) ($documentsService->maxFileSizeKb() / 1024),
        ]);
    }

    public function store(Request $request, AuditLogger $audit, DocumentService $documentsService)
    {
        $user = $request->user();
        $clientId = $user->isFalcon() ? $request->input('client_id') : $user->client_id;

        abort_if(! $clientId, 403, 'Your account is not linked to a client.');

        $data = $request->validate(array_merge([
            'client_id' => [$user->isFalcon() ? 'required' : 'nullable', 'uuid', 'exists:clients,id'],
            'reference' => ['nullable', 'string', 'max:100', Rule::unique('debt_cases', 'reference')->where('client_id', $clientId)],
            'debtor_name' => ['required', 'string', 'max:255'],
            'debtor_phone' => ['nullable', 'string', 'max:40'],
            'debtor_alt_phone' => ['nullable', 'string', 'max:40'],
            'debtor_email' => ['nullable', 'email', 'max:255'],
            'debtor_national_id' => ['nullable', 'string', 'max:60'],
            'debtor_address' => ['nullable', 'string', 'max:1000'],
            'amount_owed' => ['required', 'numeric', 'min:0.01', 'max:999999999999'],
            'currency' => ['required', 'string', 'size:3'],
            'due_date' => ['nullable', 'date'],
            'date_of_default' => ['nullable', 'date'],
            'beneficiary_category_id' => $this->categoryRule($clientId),
            'notes' => ['nullable', 'string', 'max:5000'],
        ], $this->documentValidationRules($request, $documentsService)), $this->documentValidationMessages());

        $case = DebtCase::create([
            'client_id' => $clientId,
            'reference' => ($data['reference'] ?? null) ?: $this->nextReference($clientId),
            'debtor_name' => $data['debtor_name'],
            'debtor_phone' => $data['debtor_phone'] ?? null,
            'debtor_alt_phone' => $data['debtor_alt_phone'] ?? null,
            'debtor_email' => $data['debtor_email'] ?? null,
            'debtor_national_id' => $data['debtor_national_id'] ?? null,
            'debtor_address' => $data['debtor_address'] ?? null,
            'amount_owed' => $data['amount_owed'],
            'currency' => strtoupper($data['currency']),
            'due_date' => $data['due_date'] ?? null,
            'date_of_default' => $data['date_of_default'] ?? null,
            'beneficiary_category_id' => $data['beneficiary_category_id'] ?? null,
            'notes' => $data['notes'] ?? null,
            'stage' => CaseStage::Soft,
            'status' => CaseStatus::New,
        ]);

        $case->events()->create([
            'type' => 'beneficiary_added',
            'description' => 'Beneficiary was added to the portfolio.',
            'is_internal' => false,
            'created_by' => $user->id,
        ]);

        $audit->log('beneficiary.created', $case, [
            'case_id' => $case->id,
            'client_id' => $case->client_id,
            'category_id' => $case->beneficiary_category_id,
        ]);

        $uploadedCount = $this->storeBeneficiaryDocuments($request, $case, $documentsService, $audit);

        $message = $uploadedCount > 0
            ? sprintf('Beneficiary created with %d document(s).', $uploadedCount)
            : 'Beneficiary created.';

        return redirect()->route('beneficiaries.show', $case)->with('status', $message);
    }

    public function edit(Request $request, DebtCase $case, DocumentService $documentsService)
    {
        $user = $request->user();
        $this->authorizeBeneficiary($user, $case);

        $case->load('documents');
        $existingDocuments = $user->isFalcon()
            ? $case->documents
            : $case->documents->where('visibility', 'client');

        return view('beneficiaries.edit', [
            'case' => $case,
            'categories' => $this->categoriesFor($case->client_id),
            'currencies' => config('falcon.currencies'),
            'defaultCurrency' => config('falcon.default_currency'),
            'existingDocuments' => $existingDocuments,
            'documentCategories' => DocumentCategory::grouped(),
            'categoryMeta' => DocumentCategory::frontendMeta(),
            'maxUploadMb' => (int) ($documentsService->maxFileSizeKb() / 1024),
        ]);
    }

    public function update(Request $request, DebtCase $case, AuditLogger $audit, DocumentService $documentsService)
    {
        $this->authorizeBeneficiary($request->user(), $case);

        $clientId = $case->client_id;

        $data = $request->validate(array_merge([
            'reference' => ['required', 'string', 'max:100', Rule::unique('debt_cases', 'reference')->where('client_id', $clientId)->ignore($case->id)],
            'debtor_name' => ['required', 'string', 'max:255'],
            'debtor_phone' => ['nullable', 'string', 'max:40'],
            'debtor_alt_phone' => ['nullable', 'string', 'max:40'],
            'debtor_email' => ['nullable', 'email', 'max:255'],
            'debtor_national_id' => ['nullable', 'string', 'max:60'],
            'debtor_address' => ['nullable', 'string', 'max:1000'],
            'amount_owed' => ['required', 'numeric', 'min:0.01', 'max:999999999999'],
            'currency' => ['required', 'string', 'size:3'],
            'due_date' => ['nullable', 'date'],
            'date_of_default' => ['nullable', 'date'],
            'beneficiary_category_id' => $this->categoryRule($clientId),
            'notes' => ['nullable', 'string', 'max:5000'],
        ], $this->documentValidationRules($request, $documentsService)), $this->documentValidationMessages());

        $data['currency'] = strtoupper($data['currency']);
        $caseFields = collect($data)->except(['doc_national_id', 'doc_selfie', 'doc_payslip', 'doc_proof_of_address', 'doc_agreement', 'extra_documents'])->all();
        $case->update($caseFields);
        $changes = array_keys($case->getChanges());

        if ($changes !== []) {
            $case->events()->create([
                'type' => 'beneficiary_updated',
                'description' => 'Beneficiary details were updated.',
                'is_internal' => false,
                'created_by' => $request->user()->id,
            ]);

            $audit->log('beneficiary.updated', $case, [
                'case_id' => $case->id,
                'fields' => $changes,
            ]);
        }

        $uploadedCount = $this->storeBeneficiaryDocuments($request, $case, $documentsService, $audit);

        $message = $uploadedCount > 0
            ? sprintf('Beneficiary updated and %d document(s) uploaded.', $uploadedCount)
            : 'Beneficiary updated.';

        return redirect()->route('beneficiaries.show', $case)->with('status', $message);
    }

    public function destroy(Request $request, DebtCase $case, AuditLogger $audit)
    {
        $this->authorizeBeneficiary($request->user(), $case);

        if ($case->confirmedPayments()->exists() || $case->paymentPlans()->exists()) {
            return back()->withErrors([
                'beneficiary' => 'Beneficiaries with recorded payments or payment plans cannot be removed. Close the case instead.',
            ]);
        }

        $case->delete();

        $audit->log('beneficiary.removed', $case, ['case_id' => $case->id, 'client_id' => $case->client_id]);

        return redirect()->route('beneficiaries.index')->with('status', 'Beneficiary removed. You can restore them from the archived list.');
    }

    public function destroyAll(Request $request, AuditLogger $audit)
    {
        $user = $request->user();

        if ($user->isFalcon() && ! $request->filled('client')) {
            return back()->withErrors(['beneficiary' => 'Select a client before removing all beneficiaries.']);
        }

        $query = $this->baseQuery($request);

        $total = (clone $query)->count();
        if ($total === 0) {
            return back()->with('status', 'No beneficiaries to remove.');
        }

        $removed = 0;
        $skipped = 0;

        (clone $query)->select(['id', 'client_id'])->chunkById(100, function ($cases) use (&$removed, &$skipped) {
            foreach ($cases as $case) {
                $case = DebtCase::query()->find($case->id);
                if (! $case) {
                    continue;
                }

                if ($case->confirmedPayments()->exists() || $case->paymentPlans()->exists()) {
                    $skipped++;
                    continue;
                }

                $case->delete();
                $removed++;
            }
        });

        $audit->log('beneficiaries.bulk_removed', null, [
            'client_id' => $user->isFalcon() ? $request->input('client') : $user->client_id,
            'removed' => $removed,
            'skipped' => $skipped,
        ]);

        $message = $removed === 1 ? '1 beneficiary removed.' : "{$removed} beneficiaries removed.";
        if ($skipped > 0) {
            $message .= " {$skipped} skipped because they have payments or payment plans.";
        }

        return redirect()->route('beneficiaries.index')->with('status', $message);
    }

    public function bulkAssignCategory(Request $request, AuditLogger $audit)
    {
        $user = $request->user();
        $clientId = $user->isFalcon() ? $request->input('client') : $user->client_id;

        if (! $clientId) {
            return back()->withErrors(['beneficiary' => 'Select a client before updating categories.']);
        }

        $request->merge([
            'beneficiary_category_id' => $request->input('beneficiary_category_id') ?: null,
        ]);

        $data = $request->validate([
            'beneficiary_category_id' => [
                'nullable',
                'uuid',
                Rule::exists('beneficiary_categories', 'id')->where(fn ($query) => $query
                    ->whereNull('client_id')
                    ->orWhere('client_id', $clientId)),
            ],
            'q' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:100'],
            'stage' => ['nullable', 'string', 'max:100'],
            'tracking_status' => ['nullable', 'string', 'max:100'],
            'aging' => ['nullable', 'string', 'max:100'],
            'client' => ['nullable', 'string', 'max:100'],
        ]);

        $categoryId = $data['beneficiary_category_id'] ?? null;
        $query = $this->applyFilters($this->baseQuery($request), $request);
        $updated = (clone $query)->update(['beneficiary_category_id' => $categoryId]);

        $categoryName = $categoryId
            ? BeneficiaryCategory::query()->where('id', $categoryId)->value('name')
            : 'Uncategorised';

        $audit->log('beneficiaries.bulk_category_updated', null, [
            'client_id' => $clientId,
            'category_id' => $categoryId,
            'category_name' => $categoryName,
            'updated' => $updated,
            'filters' => $request->only(['q', 'category', 'status', 'stage', 'tracking_status', 'aging']),
        ]);

        $message = $updated === 1
            ? "1 beneficiary updated to {$categoryName}."
            : "{$updated} beneficiaries updated to {$categoryName}.";

        return back()->with('status', $message);
    }

    public function restore(Request $request, string $id, AuditLogger $audit)
    {
        $case = DebtCase::withTrashed()->findOrFail($id);
        $this->authorizeBeneficiary($request->user(), $case);

        $case->restore();

        $audit->log('beneficiary.restored', $case, ['case_id' => $case->id, 'client_id' => $case->client_id]);

        return redirect()->route('beneficiaries.show', $case)->with('status', 'Beneficiary restored.');
    }

    public function storeNote(Request $request, DebtCase $case, AuditLogger $audit)
    {
        $this->authorizeBeneficiary($request->user(), $case);

        $data = $request->validate([
            'description' => ['required', 'string', 'max:5000'],
        ]);

        $case->events()->create([
            'type' => 'note',
            'description' => $data['description'],
            'is_internal' => false,
            'created_by' => $request->user()->id,
        ]);

        $audit->log('beneficiary.note_created', $case, ['case_id' => $case->id]);

        return redirect()->route('beneficiaries.show', $case)->with('status', 'Note added.');
    }

    public function export(Request $request)
    {
        $cases = $this->applyFilters($this->baseQuery($request), $request)
            ->when($request->boolean('archived'), fn (Builder $query) => $query->onlyTrashed())
            ->orderBy('debtor_name')
            ->get();

        return response()->streamDownload(function () use ($cases) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Reference', 'Beneficiary', 'Category', 'Phone', 'Alternate phone', 'Email',
                'National ID', 'Address', 'Amount owed', 'Currency', 'Recovered',
                'Outstanding', 'Status', 'Stage', 'Due date', 'Date of default', 'Notes', 'Created',
            ]);

            foreach ($cases as $case) {
                fputcsv($out, [
                    $case->reference,
                    $case->debtor_name,
                    $case->beneficiaryCategory?->name,
                    $case->debtor_phone,
                    $case->debtor_alt_phone,
                    $case->debtor_email,
                    $case->debtor_national_id,
                    $case->debtor_address,
                    $case->amount_owed,
                    $case->currency,
                    number_format($case->recoveredTotal(), 2, '.', ''),
                    number_format($case->outstandingAmount(), 2, '.', ''),
                    $case->status->value,
                    $case->stage->value,
                    $case->due_date?->toDateString(),
                    $case->date_of_default?->toDateString(),
                    $case->notes,
                    $case->created_at?->toDateString(),
                ]);
            }

            fclose($out);
        }, 'beneficiaries-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function statement(Request $request, DebtCase $case)
    {
        $this->authorizeBeneficiary($request->user(), $case);

        $case->load(['client', 'beneficiaryCategory', 'confirmedPayments', 'paymentPlans.installments']);

        $data = [
            'case' => $case,
            'client' => $case->client,
            'payments' => $case->confirmedPayments,
            'plan' => $case->paymentPlans->first(),
            'recovered' => $case->recoveredAmount(),
            'outstanding' => $case->outstandingAmount(),
            'recoveryRate' => $case->recoveryRate(),
            'generatedAt' => now(),
        ];

        $pdf = Pdf::loadView('beneficiaries.statement-pdf', $data)->setPaper('a4');

        return $pdf->download('beneficiary-'.str($case->reference)->slug().'-'.now()->format('Ymd').'.pdf');
    }

    private function baseQuery(Request $request): Builder
    {
        $query = DebtCase::query()
            ->with(['beneficiaryCategory', 'client'])
            ->withSum(['payments as recovered_sum' => fn (Builder $query) => $query->whereNull('reversed_at')], 'amount');

        $user = $request->user();

        if ($user->isFalcon() && $request->filled('client')) {
            $query->where('client_id', $request->string('client'));
        }

        return $query;
    }

    private function applyFilters(Builder $query, Request $request): Builder
    {
        return $query
            ->when($request->filled('q'), function (Builder $query) use ($request) {
                $term = '%'.$request->string('q').'%';
                $query->where(fn (Builder $query) => $query
                    ->where('reference', 'like', $term)
                    ->orWhere('debtor_name', 'like', $term)
                    ->orWhere('debtor_email', 'like', $term));
            })
            ->when($request->filled('category'), function (Builder $query) use ($request) {
                $value = (string) $request->string('category');

                $value === 'none'
                    ? $query->whereNull('beneficiary_category_id')
                    : $query->where('beneficiary_category_id', $value);
            })
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->string('status')))
            ->when($request->filled('stage'), fn (Builder $query) => $query->where('stage', $request->string('stage')))
            ->when($request->filled('tracking_status'), fn (Builder $query) => $query->where('tracking_status', $request->string('tracking_status')))
            ->when($request->filled('aging'), function (Builder $query) use ($request) {
                $query->whereNotIn('status', self::TERMINAL_STATUSES);

                match ((string) $request->string('aging')) {
                    'current' => $query->where(fn (Builder $query) => $query
                        ->whereNull('due_date')
                        ->orWhereDate('due_date', '>=', now()->toDateString())),
                    '1-30' => $query->whereDate('due_date', '<', now()->toDateString())
                        ->whereDate('due_date', '>=', now()->subDays(30)->toDateString()),
                    '31-60' => $query->whereDate('due_date', '<', now()->subDays(30)->toDateString())
                        ->whereDate('due_date', '>=', now()->subDays(60)->toDateString()),
                    '61-90' => $query->whereDate('due_date', '<', now()->subDays(60)->toDateString())
                        ->whereDate('due_date', '>=', now()->subDays(90)->toDateString()),
                    '90+' => $query->whereDate('due_date', '<', now()->subDays(90)->toDateString()),
                    default => null,
                };
            })
            ->when(true, function (Builder $query) use ($request) {
                match ((string) $request->string('sort')) {
                    'amount_desc' => $query->orderByDesc('amount_owed'),
                    'amount_asc' => $query->orderBy('amount_owed'),
                    'due_asc' => $query->orderByRaw('due_date is null')->orderBy('due_date'),
                    'name' => $query->orderBy('debtor_name'),
                    default => $query->latest(),
                };
            });
    }

    /** @return array<string, int|float|string> */
    private function stats(Request $request): array
    {
        $user = $request->user();

        $query = DebtCase::query();
        $payments = Payment::query()->whereNull('reversed_at');

        if ($user->isFalcon() && $request->filled('client')) {
            $query->where('client_id', $request->string('client'));
            $payments->where('client_id', $request->string('client'));
        }

        $owedByCurrency = (clone $query)
            ->selectRaw('currency, COALESCE(SUM(amount_owed), 0) as total')
            ->groupBy('currency')
            ->pluck('total', 'currency');

        $recoveredByCurrency = (clone $payments)
            ->selectRaw('currency, COALESCE(SUM(amount), 0) as total')
            ->groupBy('currency')
            ->pluck('total', 'currency');

        $currencies = $owedByCurrency->keys()->merge($recoveredByCurrency->keys())->unique()->sort()->values();
        $currencyTotals = $currencies->mapWithKeys(function (string $ccy) use ($owedByCurrency, $recoveredByCurrency) {
            $owedAmount = (float) ($owedByCurrency[$ccy] ?? 0);
            $recoveredAmount = (float) ($recoveredByCurrency[$ccy] ?? 0);

            return [$ccy => [
                'owed' => $owedAmount,
                'recovered' => $recoveredAmount,
                'outstanding' => max(0, $owedAmount - $recoveredAmount),
            ]];
        })->all();

        $owed = (float) $owedByCurrency->sum();
        $recovered = (float) $recoveredByCurrency->sum();
        $terminal = self::TERMINAL_STATUSES;

        return [
            'total' => (clone $query)->count(),
            'open' => (clone $query)->whereNotIn('status', $terminal)->count(),
            'settled' => (clone $query)->whereIn('status', $terminal)->count(),
            'in_arrears' => (clone $query)->whereNotIn('status', $terminal)
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', now()->toDateString())
                ->count(),
            'owed' => $owed,
            'recovered' => $recovered,
            'outstanding' => max(0, $owed - $recovered),
            'currencyTotals' => $currencyTotals,
            'archived' => DebtCase::onlyTrashed()
                ->when($user->isFalcon() && $request->filled('client'), fn (Builder $query) => $query->where('client_id', $request->string('client')))
                ->count(),
        ];
    }

    private function portfolioCurrency(Request $request): string
    {
        $user = $request->user();
        $currency = DebtCase::query()
            ->when($user->isFalcon() && $request->filled('client'), fn (Builder $query) => $query->where('client_id', $request->string('client')))
            ->value('currency');

        return $currency ?: config('falcon.default_currency');
    }

    private function categoriesFor(?string $clientId)
    {
        return BeneficiaryCategory::query()
            ->availableTo($clientId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    private function categoryRule(string $clientId): array
    {
        return [
            'nullable',
            'uuid',
            Rule::exists('beneficiary_categories', 'id')->where(fn ($query) => $query
                ->whereNull('client_id')
                ->orWhere('client_id', $clientId)),
        ];
    }

    private function nextReference(string $clientId): string
    {
        $prefix = (string) config('falcon.reference_prefix', 'BEN');

        do {
            $reference = $prefix.'-'.now()->format('ymd').'-'.strtoupper(Str::random(5));
        } while (DebtCase::withTrashed()->where('client_id', $clientId)->where('reference', $reference)->exists());

        return $reference;
    }

    private function authorizeBeneficiary($user, DebtCase $case): void
    {
        abort_unless($user->isFalcon() || $case->client_id === $user->client_id, 403);
    }

    /** @return array<string, mixed> */
    private function documentValidationRules(Request $request, DocumentService $documentsService): array
    {
        $maxKb = $documentsService->maxFileSizeKb();
        $rules = [
            'extra_documents' => ['nullable', 'array', 'max:10'],
            'extra_documents.*.category' => ['nullable', Rule::enum(DocumentCategory::class)],
            'extra_documents.*.title' => ['nullable', 'string', 'max:255'],
            'extra_documents.*.notes' => ['nullable', 'string', 'max:1000'],
        ];

        foreach (self::QUICK_DOCUMENT_SLOTS as $field => $category) {
            $rules[$field] = ['nullable', 'file', 'max:'.$maxKb, 'mimes:'.implode(',', $category->allowedExtensions())];
        }

        foreach ($request->file('extra_documents', []) as $index => $row) {
            if (! isset($row['file']) || ! $row['file'] instanceof UploadedFile) {
                continue;
            }

            $category = DocumentCategory::tryFrom((string) $request->input("extra_documents.$index.category")) ?? DocumentCategory::General;
            $rules["extra_documents.$index.file"] = [
                'nullable',
                'file',
                'max:'.$maxKb,
                'mimes:'.implode(',', $category->allowedExtensions()),
            ];
        }

        return $rules;
    }

    /** @return array<string, string> */
    private function documentValidationMessages(): array
    {
        return [
            'doc_national_id.mimes' => 'National ID / Passport must be a PDF, JPG, JPEG, or PNG file.',
            'doc_selfie.mimes' => 'Beneficiary selfie must be a PNG, JPG, or JPEG image.',
            'doc_payslip.mimes' => 'Payslip must be a supported document or image format.',
            'doc_proof_of_address.mimes' => 'Proof of address must be a supported document or image format.',
        ];
    }

    private function storeBeneficiaryDocuments(Request $request, DebtCase $case, DocumentService $documentsService, AuditLogger $audit): int
    {
        $count = 0;
        $user = $request->user();

        foreach (self::QUICK_DOCUMENT_SLOTS as $field => $category) {
            $file = $request->file($field);
            if ($file instanceof UploadedFile) {
                $documentsService->store(
                    case: $case,
                    user: $user,
                    file: $file,
                    category: $category,
                    title: $category->shortLabel(),
                    visibility: 'client',
                    audit: $audit,
                );
                $count++;
            }
        }

        foreach ($request->file('extra_documents', []) as $index => $row) {
            $file = $row['file'] ?? null;
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $category = DocumentCategory::tryFrom((string) $request->input("extra_documents.$index.category")) ?? DocumentCategory::General;
            $title = $request->input("extra_documents.$index.title");
            $notes = $request->input("extra_documents.$index.notes");

            $documentsService->store(
                case: $case,
                user: $user,
                file: $file,
                category: $category,
                title: is_string($title) ? $title : null,
                visibility: 'client',
                notes: is_string($notes) ? $notes : null,
                audit: $audit,
            );
            $count++;
        }

        return $count;
    }
}
