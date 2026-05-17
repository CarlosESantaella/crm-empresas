<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Phone;
use App\Models\Sector;
use Illuminate\Support\Facades\DB;

class CompanyImportService
{
    private const PHONE_PLACEHOLDERS = ['', 'n/d', 'pendienteconexion'];

    /**
     * Import a batch of contact rows, deduping companies by normalized name and
     * skipping placeholder phones. Idempotent: re-running with the same input
     * does not create duplicates.
     *
     * @param  list<array{empresa: string, telefono?: string|null, contact_name?: string|null, position?: string|null}>  $rows
     * @return array{companies_created:int, companies_reused:int, phones_created:int, phones_skipped_placeholder:int, phones_skipped_duplicate:int, rows_skipped_no_company:int}
     */
    public function importRows(array $rows, string $sectorName): array
    {
        $sector = $this->resolveSector($sectorName);

        $counters = [
            'companies_created' => 0,
            'companies_reused' => 0,
            'phones_created' => 0,
            'phones_skipped_placeholder' => 0,
            'phones_skipped_duplicate' => 0,
            'rows_skipped_no_company' => 0,
        ];

        DB::transaction(function () use ($rows, $sector, &$counters) {
            /** @var array<string, Company> $cache */
            $cache = [];

            foreach ($rows as $row) {
                $displayName = trim((string) ($row['empresa'] ?? ''));
                $key = $this->normalizeCompanyKey($displayName);

                if ($key === '') {
                    $counters['rows_skipped_no_company']++;

                    continue;
                }

                if (! isset($cache[$key])) {
                    $existing = Company::whereRaw('LOWER(TRIM(name)) = ?', [$key])->first();

                    if ($existing === null) {
                        $existing = Company::create(['name' => $displayName]);
                        $counters['companies_created']++;
                    } else {
                        $counters['companies_reused']++;
                    }

                    $existing->sectors()->syncWithoutDetaching([$sector->id]);
                    $cache[$key] = $existing;
                }

                $company = $cache[$key];

                $rawPhone = trim((string) ($row['telefono'] ?? ''));
                if ($this->isPlaceholderPhone($rawPhone)) {
                    $counters['phones_skipped_placeholder']++;

                    continue;
                }

                $contactName = $this->trimToNull((string) ($row['contact_name'] ?? ''));
                $position = $this->trimToNull((string) ($row['position'] ?? ''));

                $alreadyExists = $company->phones()
                    ->where('number', $rawPhone)
                    ->where(fn ($q) => $contactName === null
                        ? $q->whereNull('contact_name')
                        : $q->where('contact_name', $contactName))
                    ->where(fn ($q) => $position === null
                        ? $q->whereNull('position')
                        : $q->where('position', $position))
                    ->exists();

                if ($alreadyExists) {
                    $counters['phones_skipped_duplicate']++;

                    continue;
                }

                Phone::create([
                    'company_id' => $company->id,
                    'number' => $rawPhone,
                    'contact_name' => $contactName,
                    'position' => $position,
                ]);
                $counters['phones_created']++;
            }
        });

        return $counters;
    }

    private function resolveSector(string $name): Sector
    {
        $display = trim($name);
        $key = mb_strtolower($display);

        $existing = Sector::whereRaw('LOWER(name) = ?', [$key])->first();

        return $existing ?? Sector::create(['name' => $display]);
    }

    private function normalizeCompanyKey(string $name): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', trim($name)) ?? '';

        return mb_strtolower($collapsed);
    }

    private function isPlaceholderPhone(string $value): bool
    {
        $stripped = preg_replace('/\s+/u', '', $value) ?? '';
        $folded = strtr(mb_strtolower($stripped), ['ó' => 'o', 'í' => 'i', 'á' => 'a', 'é' => 'e', 'ú' => 'u']);

        return in_array($folded, self::PHONE_PLACEHOLDERS, true);
    }

    private function trimToNull(string $value): ?string
    {
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
