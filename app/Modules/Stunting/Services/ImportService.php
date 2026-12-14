<?php

namespace App\Modules\Stunting\Services;

use App\Modules\Stunting\Models\StuntingPatient;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class ImportService
{
    /**
     * Field tanggal yang dikonversi ke format Y-m-d saat mem-parsing file .sql.
     */
    private const SQL_DATE_FIELDS = ['tanggal_lahir', 'tanggal_pengukuran'];

    /**
     * Field numerik desimal saat mem-parsing file .sql.
     */
    private const SQL_FLOAT_FIELDS = ['bb_lahir', 'tb_lahir', 'berat', 'tinggi', 'lila', 'bbu_zscore', 'tbu_zscore', 'bbtb_zscore'];

    /**
     * Format sheet Excel yang didukung:
     * - SIGIXI : 42 kolom (A–AP) — menyisipkan NIK Orang Tua/No KK/No HP Orang Tua setelah Nama Ortu.
     * - NEW    : 39 kolom (A–AM) — e-PPGBM format baru.
     * - LEGACY : 27 kolom — format lama.
     */
    private const FORMAT_SIGIXI = 'sigixi';
    private const FORMAT_NEW    = 'new';
    private const FORMAT_LEGACY = 'legacy';

    /**
     * Daftar lengkap kolom template Stunting (39 kolom, format baru A–AM).
     * Posisi kolom dikunci sesuai parser fixed-position pada parseRow() (format 39 kolom),
     * sehingga berkas template dapat diunggah kembali tanpa kehilangan data (round-trip).
     */
    public const TEMPLATE_COLUMNS = [
        'No',
        'NIK',
        'Nama',
        'JK',
        'Tgl Lahir',
        'BB Lahir',
        'TB Lahir',
        'Nama Ortu',
        'Provinsi',
        'Kabupaten/Kota',
        'Kecamatan',
        'Puskesmas',
        'Desa',
        'Posyandu',
        'RT',
        'RW',
        'Alamat',
        'Usia Saat Ukur',
        'Tgl Ukur',
        'Berat',
        'Tinggi',
        'Cara Ukur',
        'LiLA',
        'BB/U',
        'ZS BB/U',
        'TB/U',
        'ZS TB/U',
        'BB/TB',
        'ZS BB/TB',
        'Naik BB',
        'Vit A',
        'KPSP',
        'KIA',
        'Kelas Ibu',
        'MBG',
        'Detail',
        'Test Mantoux',
        'Test Hemoglobin',
        'Konsul Spesialis Anak',
    ];

    /**
     * Buat berkas template Excel lengkap (semua kolom) untuk diunduh pengguna.
     * Mengembalikan path absolut berkas yang dihasilkan.
     */
    public function generateTemplate(): string
    {
        $headers = self::TEMPLATE_COLUMNS;

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Stunting');

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));

        // Baris judul
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', 'TEMPLATE IMPORT DATA BALITA STUNTING (e-PPGBM) — LENGKAP SELURUH KOLOM');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A1')->getFont()->getColor()->setARGB('FF14532D');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(24);

        // Baris header kolom (baris 2 — data mulai baris 3 sesuai parser fixed-position)
        foreach ($headers as $idx => $label) {
            $coord = Coordinate::stringFromColumnIndex($idx + 1) . '2';
            $sheet->setCellValue($coord, $label);
        }

        $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 9],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF16A34A']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFBBF7D0']]],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(34);

        for ($i = 1; $i <= count($headers); $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth(18);
        }

        $sheet->freezePane('A3');

        return $this->saveTemplate($spreadsheet, 'Template_Import_Stunting');
    }

    protected function saveTemplate(Spreadsheet $spreadsheet, string $baseName): string
    {
        $dir = storage_path('app/temp_templates');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $path = $dir . '/' . $baseName . '_' . date('Ymd_His') . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }

    /**
     * Parse a numeric cell that may be stored as a time fraction in Excel or comma decimal.
     */
    private function parseNumCell(mixed $val): ?float
    {
        if ($val === null || $val === '') {
            return null;
        }
        if (is_numeric($val)) {
            $val = (float) $val;
            if ($val > 0 && $val < 1) {
                // Time fraction: 0.3798... × 1440 = 547 min = 9h 7m → 9.07
                $totalMins = (int) round($val * 1440);
                $hours     = (int) floor($totalMins / 60);
                $mins      = $totalMins % 60;
                return (float) ($hours . '.' . str_pad((string) $mins, 2, '0', STR_PAD_LEFT));
            }
            return $val;
        }

        $str = trim((string) $val);
        $str = str_replace(',', '.', $str);
        if (is_numeric($str)) {
            return (float) $str;
        }

        return null;
    }

    /**
     * Parse an Excel date serial or date string into a Y-m-d string.
     */
    private function parseDate(mixed $val): ?string
    {
        if ($val === null || $val === '') {
            return null;
        }
        if ($val instanceof \DateTimeInterface) {
            return $val->format('Y-m-d');
        }
        if (is_numeric($val)) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $val)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }
        try {
            return Carbon::parse($val)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Deteksi format sheet (SIGIXI 42 kolom / NEW 39 kolom / LEGACY 27 kolom) beserta baris awal data.
     *
     * @return array{0: string, 1: int}
     */
    private function detectSheetFormat(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): array
    {
        $lastColIdx = Coordinate::columnIndexFromString($sheet->getHighestColumn());
        $row2 = [];
        for ($c = 1; $c <= $lastColIdx; $c++) {
            $row2[] = strtolower(trim((string) $sheet->getCell(Coordinate::stringFromColumnIndex($c) . '2')->getValue()));
        }

        // SIGIXI 42 kolom: menyisipkan kolom identitas orang tua setelah Nama Ortu.
        if (in_array('nik orang tua', $row2, true) || in_array('no kk', $row2, true) || in_array('no hp orang tua', $row2, true)) {
            return [self::FORMAT_SIGIXI, 3];
        }

        // NEW 39 kolom: header "Desa" / "Desa/Kel" pada baris 2.
        if (in_array('desa', $row2, true) || in_array('desa/kel', $row2, true)) {
            return [self::FORMAT_NEW, 3];
        }

        // LEGACY 27 kolom: header memuat "desa" pada baris 5.
        if (str_contains(strtolower((string) $sheet->getCell('J5')->getValue()), 'desa')) {
            return [self::FORMAT_LEGACY, 6];
        }

        return [self::FORMAT_NEW, 3];
    }

    /**
     * Parse satu baris sesuai format sheet (SIGIXI 42 kolom / NEW 39 kolom / LEGACY 27 kolom).
     */
    private function parseRow(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $rowNum, string $format): ?array
    {
        $cell = fn(string $col) => $sheet->getCell($col . $rowNum)->getValue();

        $nama = trim((string) $cell('C'));
        if (empty($nama) || strtolower($nama) === 'nama') {
            return null;
        }

        if ($format === self::FORMAT_SIGIXI) {
            // SIGIXI 42 kolom (A–AP) — 3 kolom identitas orang tua disisipkan setelah Nama Ortu,
            // sehingga Provinsi bergeser dari I ke L dan seterusnya (+3).
            // I=9: NIK Orang Tua, J=10: No KK, K=11: No HP Orang Tua
            // L=12: Prov, M=13: Kab/Kota, N=14: Kec, O=15: Puskesmas, P=16: Desa/Kel, Q=17: Posyandu
            // R=18: RT, S=19: RW, T=20: Alamat, U=21: Usia, V=22: Tgl Ukur, W=23: Berat, X=24: Tinggi, Y=25: Cara Ukur
            // Z=26: LiLA, AA=27: BB/U, AB=28: ZS BB/U, AC=29: TB/U, AD=30: ZS TB/U, AE=31: BB/TB, AF=32: ZS BB/TB
            // AG=33: Naik BB, AH=34: Vit A, AI=35: KPSP, AJ=36: KIA, AK=37: Kelas Ibu, AL=38: MBG, AM=39: Detail
            // AN=40: Test Mantoux, AO=41: Test Hemoglobin, AP=42: Konsul Spesialis Anak
            $bbLahir = $this->parseNumCell($cell('F'));
            $tbLahir = $this->parseNumCell($cell('G'));
            $berat   = $this->parseNumCell($cell('W'));
            $tinggi  = $this->parseNumCell($cell('X'));
            $lila    = $this->parseNumCell($cell('Z'));

            $vitA = $cell('AH');
            $vitA = is_numeric($vitA) ? (int) $vitA : null;

            return [
                'nik'                => trim((string) ($cell('B') ?? '')),
                'nama'               => $nama,
                'jenis_kelamin'      => trim((string) ($cell('D') ?? '')),
                'tanggal_lahir'      => $this->parseDate($cell('E')),
                'bb_lahir'           => $bbLahir,
                'tb_lahir'           => $tbLahir,
                'nama_ortu'          => trim((string) ($cell('H') ?? '')),
                'no_telepon'         => trim((string) ($cell('K') ?? '')),
                'prov'               => trim((string) ($cell('L') ?? '')),
                'kab_kota'           => trim((string) ($cell('M') ?? '')),
                'kec'                => trim((string) ($cell('N') ?? '')),
                'puskesmas'          => trim((string) ($cell('O') ?? '')),
                'desa'               => trim((string) ($cell('P') ?? '')),
                'posyandu'           => trim((string) ($cell('Q') ?? '')),
                'rt'                 => trim((string) ($cell('R') ?? '')),
                'rw'                 => trim((string) ($cell('S') ?? '')),
                'alamat'             => trim((string) ($cell('T') ?? '')),
                'usia_saat_ukur'     => trim((string) ($cell('U') ?? '')),
                'tanggal_pengukuran' => $this->parseDate($cell('V')),
                'berat'              => $berat,
                'tinggi'             => $tinggi,
                'cara_ukur'          => trim((string) ($cell('Y') ?? '')),
                'lila'               => $lila,
                'bbu_kategori'       => trim((string) ($cell('AA') ?? '')),
                'bbu_zscore'         => $this->parseNumCell($cell('AB')),
                'tbu_kategori'       => trim((string) ($cell('AC') ?? '')),
                'tbu_zscore'         => $this->parseNumCell($cell('AD')),
                'bbtb_kategori'      => trim((string) ($cell('AE') ?? '')),
                'bbtb_zscore'        => $this->parseNumCell($cell('AF')),
                'naik_berat_badan'   => trim((string) ($cell('AG') ?? '')),
                'jml_vit_a'          => $vitA,
                'kpsp'               => trim((string) ($cell('AI') ?? '')),
                'kia'                => trim((string) ($cell('AJ') ?? '')),
                'kelas_ibu'          => trim((string) ($cell('AK') ?? '')),
                'mbg'                => trim((string) ($cell('AL') ?? '')),
                'test_mantoux'       => trim((string) ($cell('AN') ?? 'Ya')),
                'test_hemoglobin'    => trim((string) ($cell('AO') ?? 'Ya')),
                'konsul_spa'         => trim((string) ($cell('AP') ?? 'Ya')),
            ];
        }

        if ($format === self::FORMAT_NEW) {
            // New format (e.g. Jumlah Kasus Stunting Perbulan 2026 / Total Balita)
            // A=1: No, B=2: NIK, C=3: Nama, D=4: JK, E=5: Tgl Lahir, F=6: BB Lahir, G=7: TB Lahir, H=8: Nama Ortu
            // I=9: Prov, J=10: Kab/Kota, K=11: Kec, L=12: Puskesmas, M=13: Desa, N=14: Posyandu
            // O=15: RT, P=16: RW, Q=17: Alamat, R=18: Usia, S=19: Tgl Ukur, T=20: Berat, U=21: Tinggi, V=22: Cara Ukur
            // W=23: LiLA, X=24: BB/U, Y=25: ZS BB/U, Z=26: TB/U, AA=27: ZS TB/U, AB=28: BB/TB, AC=29: ZS BB/TB, AD=30: Naik BB
            // AE=31: Vit A, AF=32: KPSP, AG=33: KIA, AH=34: Kelas Ibu, AI=35: MBG, AJ=36: Detail
            // AK=37: Test Mantoux, AL=38: Test Hemoglobin, AM=39: Konsul Spesialis Anak
            $bbLahir = $this->parseNumCell($cell('F'));
            $tbLahir = $this->parseNumCell($cell('G'));
            $berat   = $this->parseNumCell($cell('T'));
            $tinggi  = $this->parseNumCell($cell('U'));
            $lila    = $this->parseNumCell($cell('W'));

            $vitA = $cell('AE');
            $vitA = is_numeric($vitA) ? (int)$vitA : null;

            return [
                'nik'                => trim((string) ($cell('B') ?? '')),
                'nama'               => $nama,
                'jenis_kelamin'      => trim((string) ($cell('D') ?? '')),
                'tanggal_lahir'      => $this->parseDate($cell('E')),
                'bb_lahir'           => $bbLahir,
                'tb_lahir'           => $tbLahir,
                'nama_ortu'          => trim((string) ($cell('H') ?? '')),
                'prov'               => trim((string) ($cell('I') ?? 'BANTEN')),
                'kab_kota'           => trim((string) ($cell('J') ?? 'KABUPATEN TANGERANG')),
                'kec'                => trim((string) ($cell('K') ?? 'PAGEDANGAN')),
                'puskesmas'          => trim((string) ($cell('L') ?? 'PAGEDANGAN')),
                'desa'               => trim((string) ($cell('M') ?? '')),
                'posyandu'           => trim((string) ($cell('N') ?? '')),
                'rt'                 => trim((string) ($cell('O') ?? '')),
                'rw'                 => trim((string) ($cell('P') ?? '')),
                'alamat'             => trim((string) ($cell('Q') ?? '')),
                'usia_saat_ukur'     => trim((string) ($cell('R') ?? '')),
                'tanggal_pengukuran' => $this->parseDate($cell('S')),
                'berat'              => $berat,
                'tinggi'             => $tinggi,
                'cara_ukur'          => trim((string) ($cell('V') ?? '')),
                'lila'               => $lila,
                'bbu_kategori'       => trim((string) ($cell('X') ?? '')),
                'bbu_zscore'         => $this->parseNumCell($cell('Y')),
                'tbu_kategori'       => trim((string) ($cell('Z') ?? '')),
                'tbu_zscore'         => $this->parseNumCell($cell('AA')),
                'bbtb_kategori'      => trim((string) ($cell('AB') ?? '')),
                'bbtb_zscore'        => $this->parseNumCell($cell('AC')),
                'naik_berat_badan'   => trim((string) ($cell('AD') ?? '')),
                'jml_vit_a'          => $vitA,
                'kpsp'               => trim((string) ($cell('AF') ?? '')),
                'kia'                => trim((string) ($cell('AG') ?? '')),
                'kelas_ibu'          => trim((string) ($cell('AH') ?? '')),
                'mbg'                => trim((string) ($cell('AI') ?? '')),
                'test_mantoux'       => trim((string) ($cell('AK') ?? 'Ya')),
                'test_hemoglobin'    => trim((string) ($cell('AL') ?? 'Ya')),
                'konsul_spa'         => trim((string) ($cell('AM') ?? 'Ya')),
            ];
        } else {
            // Legacy 27-column format
            $bbLahir = $this->parseNumCell($cell('F'));
            $tbLahir = $this->parseNumCell($cell('G'));
            $berat   = $this->parseNumCell($cell('Q'));
            $tinggi  = $this->parseNumCell($cell('R'));
            $lila    = $this->parseNumCell($cell('T'));

            return [
                'nik'                => trim((string) ($cell('B') ?? '')),
                'nama'               => $nama,
                'jenis_kelamin'      => trim((string) ($cell('D') ?? '')),
                'tanggal_lahir'      => $this->parseDate($cell('E')),
                'bb_lahir'           => $bbLahir,
                'tb_lahir'           => $tbLahir,
                'nama_ortu'          => trim((string) ($cell('H') ?? '')),
                'puskesmas'          => trim((string) ($cell('I') ?? '')),
                'desa'               => trim((string) ($cell('J') ?? '')),
                'posyandu'           => trim((string) ($cell('K') ?? '')),
                'rt'                 => trim((string) ($cell('L') ?? '')),
                'rw'                 => trim((string) ($cell('M') ?? '')),
                'alamat'             => trim((string) ($cell('N') ?? '')),
                'usia_saat_ukur'     => trim((string) ($cell('O') ?? '')),
                'tanggal_pengukuran' => $this->parseDate($cell('P')),
                'berat'              => $berat,
                'tinggi'             => $tinggi,
                'cara_ukur'          => trim((string) ($cell('S') ?? '')),
                'lila'               => $lila,
                'bbu_kategori'       => trim((string) ($cell('U') ?? '')),
                'bbu_zscore'         => $this->parseNumCell($cell('V')),
                'tbu_kategori'       => trim((string) ($cell('W') ?? '')),
                'tbu_zscore'         => $this->parseNumCell($cell('X')),
                'bbtb_kategori'      => trim((string) ($cell('Y') ?? '')),
                'bbtb_zscore'        => $this->parseNumCell($cell('Z')),
                'naik_berat_badan'   => trim((string) ($cell('AA') ?? '')),
                'test_mantoux'       => 'Ya',
                'test_hemoglobin'    => 'Ya',
                'konsul_spa'         => 'Ya',
            ];
        }
    }

    /**
     * Deteksi apakah berkas berupa dump SQL (pg_dump / mysqldump) alih-alih Excel.
     */
    private function isSqlFile(string $filePath): bool
    {
        if (strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) === 'sql') {
            return true;
        }

        $head = @file_get_contents($filePath, false, null, 0, 4096);
        if ($head === false) {
            return false;
        }

        return (bool) preg_match(
            '/(PostgreSQL database dump|MySQL dump|CREATE TABLE\s|COPY\s+\S*stunting_patients\s*\(|INSERT INTO\s+[`"]?stunting_patients)/i',
            $head
        );
    }

    /**
     * Ambil seluruh baris data dari berkas .sql (mendukung PostgreSQL COPY & MySQL INSERT).
     * Mengembalikan array baris dengan nama field mengikuti atribut model StuntingPatient.
     */
    private function parseSqlRows(string $filePath): array
    {
        $sql = @file_get_contents($filePath);
        if ($sql === false || $sql === '') {
            return [];
        }

        $rawRows = array_merge(
            $this->parsePostgresCopyBlocks($sql),
            $this->parseMysqlInsertStatements($sql)
        );

        $rows = [];
        foreach ($rawRows as $assoc) {
            $mapped = $this->mapSqlRow($assoc);
            if ($mapped !== null) {
                $rows[] = $mapped;
            }
        }

        return $rows;
    }

    /**
     * Parse blok `COPY ... FROM stdin; ... \.` (format pg_dump).
     * Nilai kolom dipisah TAB, `\N` berarti NULL.
     */
    private function parsePostgresCopyBlocks(string $sql): array
    {
        $rows  = [];
        $lines = preg_split('/\r\n|\r|\n/', $sql);
        $total = count($lines);

        for ($i = 0; $i < $total; $i++) {
            if (!preg_match('/^COPY\s+\S*stunting_patients\S*\s*\(\s*(.*?)\s*\)\s+FROM\s+stdin;/i', $lines[$i], $m)) {
                continue;
            }

            $cols = array_map(fn($c) => strtolower(trim(trim($c), '"`')), explode(',', $m[1]));

            for ($i++; $i < $total; $i++) {
                $line = rtrim($lines[$i], "\r");
                if ($line === '\\\.') {
                    break;
                }
                if ($line === '') {
                    continue;
                }

                $vals  = explode("\t", $line);
                $assoc = [];
                foreach ($cols as $idx => $col) {
                    $raw = $vals[$idx] ?? null;
                    $assoc[$col] = ($raw === null || $raw === '\\N') ? null : $this->decodePostgresCopyValue($raw);
                }
                $rows[] = $assoc;
            }
        }

        return $rows;
    }

    /**
     * Decode escape sequence nilai pada format COPY PostgreSQL.
     */
    private function decodePostgresCopyValue(string $value): string
    {
        return preg_replace_callback('/\\\\(x[0-9A-Fa-f]{2}|[0-7]{1,3}|.)/s', function ($m) {
            $esc = $m[1];
            return match ($esc[0]) {
                'x' => chr(hexdec(substr($esc, 1))),
                '0', '1', '2', '3', '4', '5', '6', '7' => chr(octdec($esc)),
                'b' => "\x08",
                'f' => "\x0C",
                'n' => "\n",
                'r' => "\r",
                't' => "\t",
                'v' => "\x0B",
                '\\' => '\\',
                default => $esc,
            };
        }, $value) ?? $value;
    }

    /**
     * Parse statement `INSERT INTO stunting_patients (...) VALUES (...), (...);`
     * (format mysqldump / SQL standar). Mengembalikan array baris asosiatif.
     */
    private function parseMysqlInsertStatements(string $sql): array
    {
        $rows = [];
        $len  = strlen($sql);
        $pos  = 0;

        while (($pos = stripos($sql, 'INSERT INTO', $pos)) !== false) {
            $p = $pos + 11;

            [$table, $p] = $this->readSqlIdentifier($sql, $p, $len);
            if (stripos($table, 'stunting_patients') === false) {
                $pos = $p;
                continue;
            }

            $p = $this->skipSqlWhitespace($sql, $p, $len);
            if (($sql[$p] ?? '') !== '(') {
                $pos = $p;
                continue;
            }

            [$colStr, $p] = $this->readSqlParenthesis($sql, $p, $len);
            $cols = array_map(
                fn($c) => strtolower(trim(trim(trim($c), '`'), '"')),
                explode(',', $colStr)
            );

            $p = $this->skipSqlWhitespace($sql, $p, $len);
            if (stripos(substr($sql, $p, 6), 'VALUES') !== 0) {
                $pos = $p;
                continue;
            }
            $p += 6;

            $p   = $this->collectSqlValueTuples($sql, $p, $len, $cols, $rows);
            $pos = $p;
        }

        return $rows;
    }

    /**
     * Baca identifier (backtick/quote/plain) pada posisi $p.
     *
     * @return array{0: string, 1: int}
     */
    private function readSqlIdentifier(string $sql, int $p, int $len): array
    {
        $p = $this->skipSqlWhitespace($sql, $p, $len);
        $ch = $sql[$p] ?? '';

        if ($ch === '`' || $ch === '"') {
            $name = '';
            for ($p++; $p < $len; $p++) {
                if ($sql[$p] === $ch) {
                    if (($sql[$p + 1] ?? '') === $ch) {
                        $name .= $ch;
                        $p++;
                        continue;
                    }
                    $p++;
                    break;
                }
                $name .= $sql[$p];
            }
            return [$name, $p];
        }

        $name = '';
        while ($p < $len && preg_match('/[A-Za-z0-9_.]/', $sql[$p])) {
            $name .= $sql[$p];
            $p++;
        }

        return [$name, $p];
    }

    private function skipSqlWhitespace(string $sql, int $p, int $len): int
    {
        while ($p < $len && ctype_space($sql[$p])) {
            $p++;
        }
        return $p;
    }

    /**
     * Baca isi pasangan tanda kurung seimbang (menghormati string literal).
     *
     * @return array{0: string, 1: int}
     */
    private function readSqlParenthesis(string $sql, int $p, int $len): array
    {
        $depth = 0;
        $inner = '';
        $inStr = false;
        $quote = '';

        for (; $p < $len; $p++) {
            $ch = $sql[$p];

            if ($inStr) {
                if ($ch === '\\' && $p + 1 < $len) {
                    $inner .= $ch . $sql[$p + 1];
                    $p++;
                    continue;
                }
                if ($ch === $quote) {
                    if (($sql[$p + 1] ?? '') === $quote) {
                        $inner .= $quote . $quote;
                        $p++;
                        continue;
                    }
                    $inStr = false;
                }
                $inner .= $ch;
                continue;
            }

            if ($ch === "'" || $ch === '"') {
                $inStr = true;
                $quote = $ch;
                $inner .= $ch;
                continue;
            }
            if ($ch === '(') {
                $depth++;
                if ($depth === 1) {
                    continue;
                }
            }
            if ($ch === ')') {
                $depth--;
                if ($depth === 0) {
                    return [$inner, $p + 1];
                }
            }
            $inner .= $ch;
        }

        return [$inner, $p];
    }

    /**
     * Kumpulkan tuple nilai SETELAH klausa VALUES hingga tanda `;`.
     *
     * @param  array<int, string>  $cols
     * @param  array<int, array>   $rows  (referensi, hasil ditambahkan)
     */
    private function collectSqlValueTuples(string $sql, int $p, int $len, array $cols, array &$rows): int
    {
        while ($p < $len) {
            $p  = $this->skipSqlWhitespace($sql, $p, $len);
            $ch = $sql[$p] ?? '';

            if ($ch === ';') {
                return $p + 1;
            }
            if ($ch === ',') {
                $p++;
                continue;
            }
            if ($ch === '(') {
                [$values, $p] = $this->readSqlParenthesis($sql, $p, $len);
                $assoc = [];
                foreach ($this->splitSqlTupleValues($values) as $idx => $raw) {
                    if (!isset($cols[$idx])) {
                        continue;
                    }
                    $assoc[$cols[$idx]] = $this->decodeMysqlValue($raw);
                }
                $rows[] = $assoc;
                continue;
            }

            return $p;
        }

        return $p;
    }

    /**
     * Pisahkan isi tuple menjadi nilai individual dengan menghormati string literal.
     *
     * @return array<int, string>
     */
    private function splitSqlTupleValues(string $inner): array
    {
        $values = [];
        $cur    = '';
        $inStr  = false;
        $quote  = '';
        $len    = strlen($inner);

        for ($i = 0; $i < $len; $i++) {
            $ch = $inner[$i];

            if ($inStr) {
                if ($ch === '\\' && $i + 1 < $len) {
                    $cur .= $ch . $inner[$i + 1];
                    $i++;
                    continue;
                }
                if ($ch === $quote) {
                    if (($inner[$i + 1] ?? '') === $quote) {
                        $cur .= $quote . $quote;
                        $i++;
                        continue;
                    }
                    $inStr = false;
                }
                $cur .= $ch;
                continue;
            }

            if ($ch === "'" || $ch === '"') {
                $inStr = true;
                $quote = $ch;
                $cur .= $ch;
                continue;
            }
            if ($ch === ',') {
                $values[] = $cur;
                $cur = '';
                continue;
            }
            $cur .= $ch;
        }

        $values[] = $cur;

        return $values;
    }

    /**
     * Decode satu nilai SQL (string literal, NULL, atau angka).
     */
    private function decodeMysqlValue(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        if (strcasecmp($raw, 'NULL') === 0) {
            return null;
        }

        $first = $raw[0];
        if ($first === "'" || $first === '"') {
            $inner = substr($raw, 1);
            if (substr($inner, -1) === $first) {
                $inner = substr($inner, 0, -1);
            }
            $inner = str_replace($first . $first, $first, $inner);

            return preg_replace_callback('/\\\\(.)/s', function ($m) {
                return match ($m[1]) {
                    'n' => "\n",
                    'r' => "\r",
                    't' => "\t",
                    '0' => "\0",
                    'b' => "\x08",
                    'Z' => "\x1a",
                    default => $m[1],
                };
            }, $inner) ?? $inner;
        }

        return $raw;
    }

    /**
     * Petakan baris SQL (kolom => nilai mentah) ke atribut model StuntingPatient.
     */
    private function mapSqlRow(array $assoc): ?array
    {
        $fillable = (new StuntingPatient())->getFillable();

        $parsed = [];
        foreach ($fillable as $field) {
            if (!array_key_exists($field, $assoc)) {
                continue;
            }
            $parsed[$field] = $this->castSqlValue($field, $assoc[$field]);
        }

        $nama = trim((string) ($parsed['nama'] ?? ''));
        if ($nama === '' || strtolower($nama) === 'nama') {
            return null;
        }
        $parsed['nama'] = $nama;

        return $parsed;
    }

    /**
     * Konversi tipe nilai SQL sesuai field target.
     */
    private function castSqlValue(string $field, ?string $value): mixed
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (in_array($field, self::SQL_DATE_FIELDS, true)) {
            return $this->parseDate($value);
        }
        if (in_array($field, self::SQL_FLOAT_FIELDS, true)) {
            return $this->parseNumCell($value);
        }
        if ($field === 'jml_vit_a') {
            return is_numeric($value) ? (int) $value : null;
        }

        return $value;
    }

    /**
     * Bersihkan nilai teks dari whitespace tak terlihat (NBSP, mojibake Â+NBSP, zero-width, BOM).
     */
    private function cleanText(string $value): string
    {
        $value = str_replace(
            ["\xC3\x82\xC2\xA0", "\xC2\xA0", "\xE2\x80\x8B", "\xE2\x80\x8C", "\xEF\xBB\xBF"],
            ' ',
            $value
        );

        return trim($value);
    }

    /**
     * Simpan sekumpulan baris hasil parsing secara batch (upsert per 500 baris).
     * Menggantikan upsert per-baris agar jumlah query tidak meledak (N+1) pada file besar
     * yang menjadi penyebab timeout / koneksi database terputus saat import di produksi.
     *
     * @param  array<int, array>  $rows
     * @return array{inserted: int, updated: int}
     */
    private function persistParsedRows(array $rows): array
    {
        $inserted = 0;
        $updated  = 0;

        foreach (array_chunk($rows, 500) as $chunk) {
            $result    = $this->persistChunk($chunk);
            $inserted += $result['inserted'];
            $updated  += $result['updated'];
        }

        return ['inserted' => $inserted, 'updated' => $updated];
    }

    /**
     * Tulis satu chunk: pre-load data existing (satu query), lalu insert/update massal
     * dalam satu transaksi.
     *
     * @param  array<int, array>  $chunk
     * @return array{inserted: int, updated: int}
     */
    private function persistChunk(array $chunk): array
    {
        $now = now()->toDateTimeString();

        // Bersihkan teks dan buang duplikat dalam satu chunk (entri terakhir menang).
        $unique = [];
        foreach ($chunk as $row) {
            $row = array_map(
                fn($value) => is_string($value) ? $this->cleanText($value) : $value,
                $row
            );
            $unique[$this->dedupeKey($row)] = $row;
        }

        if (empty($unique)) {
            return ['inserted' => 0, 'updated' => 0];
        }

        $existing = $this->loadExistingMap($unique);

        $toInsert = [];
        $toUpdate = [];
        foreach ($unique as $key => $row) {
            if (isset($existing[$key])) {
                $row['id']         = $existing[$key];
                $row['updated_at'] = $now;
                $toUpdate[]        = $row;
            } else {
                $row['created_at'] = $now;
                $row['updated_at'] = $now;
                $toInsert[]        = $row;
            }
        }

        DB::transaction(function () use ($toInsert, $toUpdate) {
            if (!empty($toInsert)) {
                StuntingPatient::insert($toInsert);
            }
            if (!empty($toUpdate)) {
                StuntingPatient::upsert($toUpdate, ['id'], (new StuntingPatient())->getFillable());
            }
        });

        return ['inserted' => count($toInsert), 'updated' => count($toUpdate)];
    }

    /**
     * Kunci dedup/upsert: NIK + tanggal pengukuran bila NIK ada, jika tidak Nama + Desa.
     */
    private function dedupeKey(array $row): string
    {
        return $this->baseKey($row) . '|' . ($row['tanggal_pengukuran'] ?? '');
    }

    private function baseKey(array $row): string
    {
        if (!empty($row['nik'])) {
            return 'nik:' . $row['nik'];
        }

        return 'nm:' . ($row['nama'] ?? '') . '|' . ($row['desa'] ?? '');
    }

    /**
     * Ambil peta id data existing untuk seluruh kunci pada chunk dalam SATU query.
     *
     * @param  array<string, array>  $rows
     * @return array<string, int>
     */
    private function loadExistingMap(array $rows): array
    {
        $niks     = [];
        $namaDesa = [];

        foreach ($rows as $row) {
            if (!empty($row['nik'])) {
                $niks[$row['nik']] = true;
            } else {
                $namaDesa[$row['nama'] . "\0" . ($row['desa'] ?? '')] = [$row['nama'], $row['desa'] ?? ''];
            }
        }

        if (empty($niks) && empty($namaDesa)) {
            return [];
        }

        $query = StuntingPatient::query();
        $query->where(function ($q) use ($niks, $namaDesa) {
            $hasClause = false;

            if (!empty($niks)) {
                $q->whereIn('nik', array_keys($niks));
                $hasClause = true;
            }

            foreach ($namaDesa as [$nama, $desa]) {
                if (!$hasClause) {
                    $q->where(fn($sub) => $sub->where('nama', $nama)->where('desa', $desa));
                    $hasClause = true;
                } else {
                    $q->orWhere(fn($sub) => $sub->where('nama', $nama)->where('desa', $desa));
                }
            }
        });

        $map      = []; // kunci pasti (base + tanggal)
        $fallback = []; // kunci tanpa tanggal, untuk baris yang tgl pengukurannya kosong

        foreach ($query->get(['id', 'nik', 'nama', 'desa', 'tanggal_pengukuran']) as $model) {
            $base = !empty($model->nik)
                ? 'nik:' . $model->nik
                : 'nm:' . $model->nama . '|' . ($model->desa ?? '');
            $date = $model->tanggal_pengukuran ? $model->tanggal_pengukuran->format('Y-m-d') : '';

            $map[$base . '|' . $date] ??= $model->id;
            $fallback[$base] ??= $model->id;
        }

        foreach ($fallback as $base => $id) {
            $map[$base . '|'] ??= $id;
        }

        return $map;
    }

    /**
     * Muat workbook Excel dengan read filter kolom (A–AP) untuk menekan pemakaian memori.
     */
    private function loadSpreadsheet(string $filePath): Spreadsheet
    {
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $reader->setReadFilter(new class implements IReadFilter {
            public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
            {
                return Coordinate::columnIndexFromString($columnAddress) <= 42;
            }
        });

        return $reader->load($filePath);
    }

    /**
     * Preview up to 10 rows from the Excel file across sheets.
     */
    public function previewFile(string $filePath): array
    {
        if ($this->isSqlFile($filePath)) {
            $rows = $this->parseSqlRows($filePath);

            return [
                'total_rows'      => count($rows),
                'preview_samples' => array_slice($rows, 0, 10),
            ];
        }

        $spreadsheet = $this->loadSpreadsheet($filePath);

        $preview = [];
        $total   = 0;

        foreach ($spreadsheet->getSheetNames() as $sheetName) {
            $sheet = $spreadsheet->getSheetByName($sheetName);
            [$format, $startRow] = $this->detectSheetFormat($sheet);

            $highestRow = $sheet->getHighestRow();
            for ($row = $startRow; $row <= $highestRow; $row++) {
                $parsed = $this->parseRow($sheet, $row, $format);
                if ($parsed !== null) {
                    $total++;
                    if (count($preview) < 10) {
                        $preview[] = $parsed;
                    }
                }
            }
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return [
            'total_rows'      => $total,
            'preview_samples' => $preview,
        ];
    }

    /**
     * Import all rows from the Excel file across sheets.
     */
    public function importFile(string $filePath): array
    {
        if ($this->isSqlFile($filePath)) {
            $result = $this->persistParsedRows($this->parseSqlRows($filePath));

            return [
                'total'    => $result['inserted'] + $result['updated'],
                'inserted' => $result['inserted'],
                'updated'  => $result['updated'],
            ];
        }

        $spreadsheet = $this->loadSpreadsheet($filePath);

        $inserted = 0;
        $updated  = 0;

        foreach ($spreadsheet->getSheetNames() as $sheetName) {
            $sheet     = $spreadsheet->getSheetByName($sheetName);
            [$format, $startRow] = $this->detectSheetFormat($sheet);

            $rows       = [];
            $highestRow = $sheet->getHighestRow();
            for ($row = $startRow; $row <= $highestRow; $row++) {
                $parsed = $this->parseRow($sheet, $row, $format);
                if ($parsed !== null) {
                    $rows[] = $parsed;
                }
            }

            // Upsert strategy: NIK + tanggal_pengukuran -> update or insert (batch per sheet)
            $result    = $this->persistParsedRows($rows);
            $inserted += $result['inserted'];
            $updated  += $result['updated'];
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return [
            'total'    => $inserted + $updated,
            'inserted' => $inserted,
            'updated'  => $updated,
        ];
    }
}
