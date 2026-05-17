<?php

namespace App\Console\Commands;

use App\Services\CompanyImportService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

#[Signature('app:import-alquiler-autos {file? : Path to the xlsx file (defaults to project root linkdin outreach.xlsx)}')]
#[Description('Import companies and contacts from the LinkedIn outreach xlsx for the "ALQUILER DE AUTOS" sector.')]
class ImportAlquilerAutos extends Command
{
    private const TARGET_SECTOR_RAW = 'ALQUILER DE AUTOS';

    private const TARGET_SECTOR_DISPLAY = 'Alquiler de autos';

    public function handle(CompanyImportService $importer): int
    {
        $file = (string) ($this->argument('file') ?? base_path('linkdin outreach.xlsx'));

        if (! is_file($file)) {
            $this->error("File not found: {$file}");

            return self::FAILURE;
        }

        $this->info("Reading {$file}…");
        $rows = $this->readSectorRows($file, self::TARGET_SECTOR_RAW);

        if ($rows === []) {
            $this->warn('No rows found for sector '.self::TARGET_SECTOR_RAW);

            return self::SUCCESS;
        }

        $this->info(count($rows).' row(s) matched sector '.self::TARGET_SECTOR_RAW.'. Importing…');

        $counters = $importer->importRows($rows, self::TARGET_SECTOR_DISPLAY);

        $this->newLine();
        $this->table(
            ['Metric', 'Count'],
            collect($counters)->map(fn ($v, $k) => [$k, $v])->values()->all(),
        );

        return self::SUCCESS;
    }

    /**
     * Parse the xlsx and return all rows whose Sector column equals $targetSector.
     *
     * @return list<array{empresa:string, contact_name:string, position:string, telefono:string}>
     */
    private function readSectorRows(string $path, string $targetSector): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException("Could not open xlsx archive: {$path}");
        }

        try {
            $strings = $this->readSharedStrings($zip);
            $sheets = $this->listWorksheetPaths($zip);

            $rows = [];
            $headerMap = null;
            foreach ($sheets as $sheetPath) {
                foreach ($this->iterateSheetRows($zip, $sheetPath, $strings) as $rowIndex => $cells) {
                    if ($rowIndex === 0) {
                        $headerMap = $this->buildHeaderMap($cells);

                        continue;
                    }

                    if ($headerMap === null) {
                        continue;
                    }

                    $sector = trim((string) ($cells[$headerMap['sector']] ?? ''));
                    if (mb_strtoupper($sector) !== mb_strtoupper($targetSector)) {
                        continue;
                    }

                    $rows[] = [
                        'empresa' => trim((string) ($cells[$headerMap['empresa']] ?? '')),
                        'contact_name' => trim((string) ($cells[$headerMap['contact_name']] ?? '')),
                        'position' => trim((string) ($cells[$headerMap['position']] ?? '')),
                        'telefono' => trim((string) ($cells[$headerMap['telefono']] ?? '')),
                    ];
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /**
     * @return list<string>
     */
    private function readSharedStrings(ZipArchive $zip): array
    {
        $raw = $zip->getFromName('xl/sharedStrings.xml');
        if ($raw === false) {
            return [];
        }

        $xml = new SimpleXMLElement($raw);
        $out = [];
        foreach ($xml->si as $si) {
            $text = '';
            if (isset($si->t)) {
                $text = (string) $si->t;
            } elseif (isset($si->r)) {
                foreach ($si->r as $r) {
                    $text .= (string) $r->t;
                }
            }
            $out[] = $text;
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    private function listWorksheetPaths(ZipArchive $zip): array
    {
        $paths = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (is_string($name) && str_starts_with($name, 'xl/worksheets/sheet') && str_ends_with($name, '.xml')) {
                $paths[] = $name;
            }
        }
        sort($paths);

        return $paths;
    }

    /**
     * Yield each row of a worksheet as [rowIndex => [colIndex => value]].
     *
     * @param  list<string>  $strings
     * @return iterable<int, array<int, string>>
     */
    private function iterateSheetRows(ZipArchive $zip, string $sheetPath, array $strings): iterable
    {
        $raw = $zip->getFromName($sheetPath);
        if ($raw === false) {
            return;
        }

        $xml = new SimpleXMLElement($raw);
        foreach ($xml->sheetData->row as $row) {
            $rowIdx = ((int) $row['r']) - 1;
            $cells = [];
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                if (! preg_match('/^([A-Z]+)/', $ref, $m)) {
                    continue;
                }
                $col = $this->columnLetterToIndex($m[1]);
                $type = (string) $c['t'];

                if ($type === 's') {
                    $cells[$col] = $strings[(int) $c->v] ?? '';
                } elseif ($type === 'inlineStr') {
                    $cells[$col] = isset($c->is->t) ? (string) $c->is->t : '';
                } else {
                    $cells[$col] = (string) $c->v;
                }
            }
            yield $rowIdx => $cells;
        }
    }

    private function columnLetterToIndex(string $letters): int
    {
        $num = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $num = $num * 26 + (ord($letters[$i]) - 64);
        }

        return $num - 1;
    }

    /**
     * @param  array<int, string>  $headerCells
     * @return array{empresa:int, contact_name:int, position:int, telefono:int, sector:int}
     */
    private function buildHeaderMap(array $headerCells): array
    {
        $byLabel = [];
        foreach ($headerCells as $colIdx => $value) {
            $label = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $value) ?? ''));
            if ($label !== '') {
                $byLabel[$label] = $colIdx;
            }
        }

        return [
            'empresa' => $byLabel['empresa'] ?? 2,
            'contact_name' => $byLabel['nombre completo'] ?? 0,
            'position' => $byLabel['cargo exacto'] ?? 1,
            'telefono' => $byLabel['teléfono'] ?? $byLabel['telefono'] ?? 7,
            'sector' => $byLabel['sector'] ?? 4,
        ];
    }
}
