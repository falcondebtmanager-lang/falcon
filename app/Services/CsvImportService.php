<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Models\BatchStagingRow;
use App\Models\BeneficiaryCategory;
use App\Models\DebtCase;
use App\Models\ImportMapping;
use App\Models\UploadBatch;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class CsvImportService
{
    /**
     * Standard fields and header synonyms used for auto-detection.
     *
     * @var array<string, array{label: string, synonyms: list<string>}>
     */
    public const FIELDS = [
        'reference' => ['label' => 'NRC (Reference)', 'synonyms' => ['nrc', 'reference', 'ref', 'case reference', 'case no', 'case number', 'account', 'account number', 'loan id', 'id', 'national registration card']],
        'debtor_name' => ['label' => 'Member Name', 'synonyms' => ['member name', 'debtor name', 'name', 'customer name', 'client name', 'full name', 'beneficiary']],
        'beneficiary_category' => ['label' => 'Result / Category', 'synonyms' => ['result', 'category', 'beneficiary category', 'loan type', 'product', 'segment', 'portfolio', 'status']],
        'debtor_phone' => ['label' => 'Member Phone', 'synonyms' => ['member phone', 'phone', 'debtor phone', 'mobile', 'cell', 'contact', 'phone number', 'telephone']],
        'debtor_alt_phone' => ['label' => 'Employer Phone', 'synonyms' => ['employer phone', 'alt phone', 'alternate phone', 'other phone', 'phone 2', 'second phone']],
        'debtor_email' => ['label' => 'Member Email', 'synonyms' => ['member email', 'email', 'debtor email', 'e-mail', 'email address']],
        'debtor_address' => ['label' => 'Employer Address', 'synonyms' => ['employer address', 'address', 'debtor address', 'physical address', 'postal address']],
        'debtor_national_id' => ['label' => 'Social Security Number / TPIN', 'synonyms' => ['social security number', 'ssn', 'tpin', 'national id', 'id number', 'id no', 'national id number', 'nin']],
        'amount_owed' => ['label' => 'Amount Owed', 'synonyms' => ['amount', 'amount owed', 'balance', 'outstanding', 'outstanding balance', 'debt', 'total', 'loan balance']],
        'currency' => ['label' => 'Currency', 'synonyms' => ['currency', 'ccy']],
        'due_date' => ['label' => 'Last Contribution Period', 'synonyms' => ['last contribution period', 'due date', 'due', 'payment due', 'due on']],
        'date_of_default' => ['label' => 'Date of Demise', 'synonyms' => ['date of demise', 'default date', 'date of default', 'defaulted on', 'default']],
        'notes' => ['label' => 'Notes', 'synonyms' => ['notes', 'note', 'comments', 'comment', 'remarks']],
    ];

    /** Parse the stored CSV into staging rows. */
    public function parse(UploadBatch $batch): void
    {
        $path = Storage::disk('local')->path($batch->stored_path);

        if (! is_file($path)) {
            throw new RuntimeException('The uploaded file could not be found.');
        }

        $batch->stagingRows()->delete();

        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException('The uploaded file could not be opened.');
        }

        $delimiter = $this->detectDelimiter($path);
        $headerRow = max(1, (int) $batch->header_row);
        $header = null;
        $rowNumber = 0;
        $dataRows = 0;

        try {
            while (($cols = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
                $rowNumber++;

                if ($header === null && $rowNumber < $headerRow) {
                    continue;
                }

                if ($header === null) {
                    $cols[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) ($cols[0] ?? ''));
                    $header = array_values(array_map(fn ($h) => trim((string) $h), $cols));

                    continue;
                }

                if ($this->isBlankRow($cols)) {
                    continue;
                }

                $raw = [];
                foreach ($header as $index => $name) {
                    $raw[$name] = isset($cols[$index]) ? trim((string) $cols[$index]) : null;
                }

                BatchStagingRow::create([
                    'batch_id' => $batch->id,
                    'row_number' => $rowNumber,
                    'raw_data' => $raw,
                ]);

                $dataRows++;
            }
        } finally {
            fclose($handle);
        }

        if ($dataRows === 0) {
            $batch->update([
                'status' => BatchStatus::Failed,
                'total_rows' => 0,
                'error_summary' => 'No data rows were found in the uploaded file.',
            ]);

            return;
        }

        $batch->update([
            'status' => BatchStatus::AwaitingMapping,
            'total_rows' => $dataRows,
            'error_summary' => null,
        ]);
    }

    /** @return list<string> */
    public function headers(UploadBatch $batch): array
    {
        $first = $batch->stagingRows()->orderBy('row_number')->first();

        return $first ? array_values(array_keys($first->raw_data ?? [])) : [];
    }

    /** @param list<string> $headers @return array<string, string|null> */
    public function autoDetect(array $headers): array
    {
        $normalised = [];
        foreach ($headers as $header) {
            $normalised[$header] = preg_replace('/[^a-z0-9]/', '', strtolower($header));
        }

        $mapping = [];
        foreach (self::FIELDS as $field => $config) {
            $mapping[$field] = null;
            $targets = array_map(fn ($s) => preg_replace('/[^a-z0-9]/', '', strtolower($s)), $config['synonyms']);

            foreach ($normalised as $header => $key) {
                if (in_array($key, $targets, true)) {
                    $mapping[$field] = $header;
                    break;
                }
            }

            // Fall back to a partial match when no exact synonym is present.
            if ($mapping[$field] === null) {
                foreach ($normalised as $header => $key) {
                    foreach ($targets as $target) {
                        if ($key !== '' && (str_contains($key, $target) || str_contains($target, $key)) && strlen($key) > 3) {
                            $mapping[$field] = $header;
                            break 2;
                        }
                    }
                }
            }
        }

        return $mapping;
    }

    /** @param array<string, string|null> $mapping */
    public function applyMapping(UploadBatch $batch, array $mapping, ?string $saveName, User $actor): void
    {
        $rows = $batch->stagingRows()->orderBy('row_number')->get();

        $existing = DebtCase::query()
            ->where('client_id', $batch->client_id)
            ->pluck('reference')
            ->map(fn ($ref) => (string) $ref)
            ->flip()
            ->all();

        $seen = [];

        foreach ($rows as $row) {
            $raw = $row->raw_data ?? [];
            $mapped = [];
            $errors = [];

            foreach (array_keys(self::FIELDS) as $field) {
                $source = $mapping[$field] ?? null;
                $value = $source ? ($raw[$source] ?? null) : null;
                if (is_string($value)) {
                    $value = trim($value);
                }
                $mapped[$field] = $value === '' ? null : $value;
            }

            if (! $mapped['reference']) {
                $errors['reference'][] = 'Reference is required.';
            }
            if (! $mapped['debtor_name']) {
                $errors['debtor_name'][] = 'Debtor name is required.';
            }

            if ($mapped['amount_owed'] === null || $mapped['amount_owed'] === '') {
                $mapped['amount_owed'] = '0.00';
            } else {
                $amount = $this->normaliseNumber($mapped['amount_owed']);
                if ($amount === null) {
                    $errors['amount_owed'][] = 'Amount owed must be a number.';
                } else {
                    $mapped['amount_owed'] = $amount;
                }
            }

            foreach (['due_date', 'date_of_default'] as $dateField) {
                if (! empty($mapped[$dateField])) {
                    $parsed = $this->normaliseDate((string) $mapped[$dateField]);
                    if ($parsed === null) {
                        $errors[$dateField][] = self::FIELDS[$dateField]['label'].' is not a valid date.';
                    } else {
                        $mapped[$dateField] = $parsed;
                    }
                }
            }

            $mapped['currency'] = $mapped['currency']
                ? strtoupper(substr((string) $mapped['currency'], 0, 3))
                : (string) config('falcon.default_currency', 'ZMW');

            // Preserve HESLB-specific columns that don't have dedicated DB fields.
            $extraNotes = [];
            $extraMap = [
                'TPIN' => ['tpin'],
                'Employer Name' => ['employer name', 'employer'],
                'Employer Town' => ['employer town', 'town'],
                'Employer Province' => ['employer province', 'province'],
                'Employer Email' => ['employer email'],
                'Result' => ['result'],
            ];
            $normalizedRaw = [];
            foreach (array_keys($raw) as $k) {
                $normalizedRaw[preg_replace('/[^a-z0-9]/', '', strtolower((string) $k))] = $k;
            }
            foreach ($extraMap as $label => $synonyms) {
                $rawKey = null;
                foreach ($synonyms as $syn) {
                    $key = preg_replace('/[^a-z0-9]/', '', strtolower($syn));
                    if (isset($normalizedRaw[$key]) && trim((string) ($raw[$normalizedRaw[$key]] ?? '')) !== '') {
                        $rawKey = $normalizedRaw[$key];
                        break;
                    }
                }
                if ($rawKey === null) {
                    continue;
                }
                $alreadyMapped = in_array($rawKey, array_filter($mapping), true);
                // Always preserve Result in notes; skip others only when mapped to a dedicated field.
                if ($alreadyMapped && $label !== 'Result') {
                    continue;
                }
                $extraNotes[] = $label.': '.trim((string) $raw[$rawKey]);
            }
            if ($extraNotes) {
                $mapped['notes'] = trim(implode(' | ', $extraNotes).($mapped['notes'] ? ' | '.$mapped['notes'] : ''));
            }

            $isDuplicate = false;
            if ($mapped['reference']) {
                $ref = (string) $mapped['reference'];
                if (isset($seen[$ref]) || isset($existing[$ref])) {
                    $isDuplicate = true;
                }
                $seen[$ref] = true;
            }

            $row->update([
                'mapped_data' => $mapped,
                'validation_errors' => $errors ?: null,
                'is_duplicate' => $isDuplicate,
            ]);
        }

        $attributes = ['status' => BatchStatus::AwaitingConfirmation];

        if ($saveName) {
            $importMapping = ImportMapping::create([
                'client_id' => $batch->client_id,
                'name' => $saveName,
                'mapping' => $mapping,
                'created_by' => $actor->id,
            ]);
            $attributes['mapping_id'] = $importMapping->id;
        }

        $batch->update($attributes);
        $this->refreshCounts($batch);
    }

    /** Update counts from the current staging rows. */
    public function refreshCounts(UploadBatch $batch): void
    {
        $rows = $batch->stagingRows()->get();

        $rejected = 0;
        $duplicates = 0;
        $accepted = 0;

        foreach ($rows as $row) {
            if (! empty($row->validation_errors)) {
                $rejected++;
            } elseif ($row->is_duplicate) {
                $duplicates++;
            } elseif ($row->is_excluded) {
                $rejected++;
            } else {
                $accepted++;
            }
        }

        $batch->update([
            'total_rows' => $rows->count(),
            'accepted_rows' => $accepted,
            'rejected_rows' => $rejected,
            'duplicate_rows' => $duplicates,
        ]);
    }

    /** Import valid rows into debt cases. @return array{accepted:int,rejected:int,duplicate:int} */
    public function import(UploadBatch $batch, User $actor): array
    {
        $batch->update(['status' => BatchStatus::Importing]);

        $counts = ['accepted' => 0, 'rejected' => 0, 'duplicate' => 0];

        foreach ($batch->stagingRows()->orderBy('row_number')->get() as $row) {
            if (! empty($row->validation_errors) || $row->is_excluded) {
                $counts['rejected']++;

                continue;
            }

            if ($row->is_duplicate) {
                $counts['duplicate']++;

                continue;
            }

            $data = $row->mapped_data ?? [];
            if (empty($data['reference']) || empty($data['debtor_name']) || ! isset($data['amount_owed'])) {
                $counts['rejected']++;

                continue;
            }

            $categoryId = null;
            if (! empty($data['beneficiary_category'])) {
                $categoryId = BeneficiaryCategory::query()
                    ->where(fn ($query) => $query
                        ->whereNull('client_id')
                        ->orWhere('client_id', $batch->client_id))
                    ->whereRaw('lower(name) = ?', [mb_strtolower(trim((string) $data['beneficiary_category']))])
                    ->value('id');
            }

            DebtCase::updateOrCreate(
                ['client_id' => $batch->client_id, 'reference' => (string) $data['reference']],
                [
                    'batch_id' => $batch->id,
                    'debtor_name' => (string) $data['debtor_name'],
                    'beneficiary_category_id' => $categoryId,
                    'debtor_phone' => $data['debtor_phone'] ?? null,
                    'debtor_alt_phone' => $data['debtor_alt_phone'] ?? null,
                    'debtor_email' => $data['debtor_email'] ?? null,
                    'debtor_address' => $data['debtor_address'] ?? null,
                    'debtor_national_id' => $data['debtor_national_id'] ?? null,
                    'amount_owed' => $data['amount_owed'],
                    'currency' => $data['currency'] ?? 'ZMW',
                    'due_date' => $data['due_date'] ?? null,
                    'date_of_default' => $data['date_of_default'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]
            );

            $counts['accepted']++;
        }

        $batch->update([
            'status' => BatchStatus::Completed,
            'accepted_rows' => $counts['accepted'],
            'rejected_rows' => $counts['rejected'],
            'duplicate_rows' => $counts['duplicate'],
            'confirmed_at' => now(),
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
        ]);

        return $counts;
    }

    private function detectDelimiter(string $path): string
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return ',';
        }

        $line = (string) fgets($handle);
        fclose($handle);

        $candidates = [',' => substr_count($line, ','), ';' => substr_count($line, ';'), "\t" => substr_count($line, "\t")];
        arsort($candidates);

        return (string) array_key_first($candidates);
    }

    /** @param array<int, mixed> $cols */
    private function isBlankRow(array $cols): bool
    {
        foreach ($cols as $col) {
            if (trim((string) $col) !== '') {
                return false;
            }
        }

        return true;
    }

    private function normaliseNumber(mixed $value): ?string
    {
        $clean = preg_replace('/[^0-9.\-]/', '', (string) $value);

        if ($clean === '' || $clean === '-' || ! is_numeric($clean)) {
            return null;
        }

        return $clean;
    }

    private function normaliseDate(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        // Handle HESLB-style period formats like "2026/12" (year/month).
        if (preg_match('/^\d{4}[\/\-]\d{1,2}$/', $value)) {
            $normalized = str_replace('-', '/', $value);
            [$year, $month] = explode('/', $normalized);
            $month = str_pad($month, 2, '0', STR_PAD_LEFT);
            if ((int) $month >= 1 && (int) $month <= 12) {
                return $year.'-'.$month.'-01';
            }
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
