<?php

namespace Tests\Feature;

use App\Services\TicketDetailImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class TicketDetailImportTest extends TestCase
{
    use RefreshDatabase;

    private string $tempXlsxPath = '';

    protected function tearDown(): void
    {
        if ($this->tempXlsxPath !== '' && is_file($this->tempXlsxPath)) {
            @unlink($this->tempXlsxPath);
        }
        parent::tearDown();
    }

    public function test_sample_20_rows_import_matches_mentor_rules_and_ringkasan_dt(): void
    {
        $this->tempXlsxPath = $this->buildSample20RowWorkbook();

        /** @var TicketDetailImportService $service */
        $service = app(TicketDetailImportService::class);
        $stats = $service->import($this->tempXlsxPath, 'Ticket Detail');

        // 1. Verifikasi Ringkasan Jumlah Baris & Total Jam
        $this->assertSame(20, $stats['total_rows_scanned']);
        $this->assertSame(1, $stats['skipped_empty']);
        $this->assertSame(19, $stats['valid_rows']);
        $this->assertSame(11, $stats['dt_rows']);
        $this->assertSame(8, $stats['pm_rows']);

        $this->assertEqualsWithDelta(58.08, $stats['dt_hours'], 0.001);
        $this->assertEqualsWithDelta(50.42, $stats['pm_hours'], 0.001);
        $this->assertEqualsWithDelta(108.50, $stats['total_hours'], 0.001);

        // 2. Verifikasi Rincian per Branch sesuai Sheet Ringkasan DT
        $this->assertSame(1, $stats['by_branch']['MMG']['dt_rows']);
        $this->assertSame(2, $stats['by_branch']['MMG']['pm_rows']);
        $this->assertEqualsWithDelta(22.50, $stats['by_branch']['MMG']['dt_hours'], 0.001);
        $this->assertEqualsWithDelta(4.50, $stats['by_branch']['MMG']['pm_hours'], 0.001);

        $this->assertSame(6, $stats['by_branch']['MMM']['dt_rows']);
        $this->assertSame(3, $stats['by_branch']['MMM']['pm_rows']);
        $this->assertEqualsWithDelta(23.08, $stats['by_branch']['MMM']['dt_hours'], 0.001);
        $this->assertEqualsWithDelta(33.00, $stats['by_branch']['MMM']['pm_hours'], 0.001);

        $this->assertSame(2, $stats['by_branch']['MMN']['dt_rows']);
        $this->assertSame(2, $stats['by_branch']['MMN']['pm_rows']);
        $this->assertEqualsWithDelta(5.50, $stats['by_branch']['MMN']['dt_hours'], 0.001);
        $this->assertEqualsWithDelta(12.00, $stats['by_branch']['MMN']['pm_hours'], 0.001);

        $this->assertSame(2, $stats['by_branch']['MMS']['dt_rows']);
        $this->assertSame(1, $stats['by_branch']['MMS']['pm_rows']);
        $this->assertEqualsWithDelta(7.00, $stats['by_branch']['MMS']['dt_hours'], 0.001);
        $this->assertEqualsWithDelta(0.92, $stats['by_branch']['MMS']['pm_hours'], 0.001);

        // 3. Verifikasi Rincian per JENIS/SIZE sesuai Sheet Ringkasan DT
        $this->assertSame(4, $stats['by_jenis_size']['INJECTION']['dt_rows']);
        $this->assertSame(4, $stats['by_jenis_size']['INJECTION']['pm_rows']);
        $this->assertEqualsWithDelta(29.75, $stats['by_jenis_size']['INJECTION']['dt_hours'], 0.001);
        $this->assertEqualsWithDelta(37.92, $stats['by_jenis_size']['INJECTION']['pm_hours'], 0.001);
        $this->assertEqualsWithDelta(67.67, $stats['by_jenis_size']['INJECTION']['total_hours'], 0.001);

        $this->assertSame(3, $stats['by_jenis_size']['ROBOT']['dt_rows']);
        $this->assertSame(1, $stats['by_jenis_size']['ROBOT']['pm_rows']);
        $this->assertEqualsWithDelta(21.83, $stats['by_jenis_size']['ROBOT']['dt_hours'], 0.001);
        $this->assertEqualsWithDelta(0.00, $stats['by_jenis_size']['ROBOT']['pm_hours'], 0.001);

        $this->assertSame(2, $stats['by_jenis_size']['PRINTING']['dt_rows']);
        $this->assertSame(1, $stats['by_jenis_size']['PRINTING']['pm_rows']);
        $this->assertEqualsWithDelta(1.00, $stats['by_jenis_size']['PRINTING']['dt_hours'], 0.001);
        $this->assertEqualsWithDelta(9.00, $stats['by_jenis_size']['PRINTING']['pm_hours'], 0.001);

        $this->assertSame(1, $stats['by_jenis_size']['UTILITY']['dt_rows']);
        $this->assertSame(2, $stats['by_jenis_size']['UTILITY']['pm_rows']);
        $this->assertEqualsWithDelta(2.00, $stats['by_jenis_size']['UTILITY']['dt_hours'], 0.001);
        $this->assertEqualsWithDelta(3.50, $stats['by_jenis_size']['UTILITY']['pm_hours'], 0.001);

        $this->assertSame(1, $stats['by_jenis_size']['OTHER']['dt_rows']);
        $this->assertSame(0, $stats['by_jenis_size']['OTHER']['pm_rows']);
        $this->assertEqualsWithDelta(3.50, $stats['by_jenis_size']['OTHER']['dt_hours'], 0.001);
        $this->assertEqualsWithDelta(0.00, $stats['by_jenis_size']['OTHER']['pm_hours'], 0.001);

        // 4. Verifikasi Endpoint API & View Blade merender data yang sama (aturan Request By)
        $apiResponse = $this->getJson('/api/maintenance/summary');
        $apiResponse->assertOk();

        $logs = collect($apiResponse->json('dailyMaintenanceLogs'));
        $this->assertCount(19, $logs);

        $this->assertEqualsWithDelta(58.08, round($logs->sum('dtRepair'), 2), 0.001);
        $this->assertEqualsWithDelta(50.42, round($logs->sum('pmRegular'), 2), 0.001);

        // Kasus khusus baris 2: Request By = ERI WAHYU SISWANTO, Problem = PERAWATAN HARIAN -> wajib DT (bukan PM)
        $eriTicket = $logs->firstWhere('ticketCode', 'OTRQS/26/11/MMN/00030');
        $this->assertNotNull($eriTicket);
        $this->assertEqualsWithDelta(2.00, $eriTicket['dtRepair'], 0.001);
        $this->assertEqualsWithDelta(0.00, $eriTicket['pmRegular'], 0.001);
        $this->assertSame(1, $eriTicket['spkDt']);
        $this->assertSame(0, $eriTicket['spkPm']);

        // Kasus khusus baris 3: Code kosong & Total Time kosong, Request By = PLANNER MTC -> PM = 0.00, bukan error/NaN
        $chlTicket = $logs->firstWhere('code', 'APMSA00CHL-10');
        $this->assertNotNull($chlTicket);
        $this->assertSame('-', $chlTicket['ticketCode']);
        $this->assertSame(0, $chlTicket['spkDt']);
        $this->assertSame(1, $chlTicket['spkPm']);
        $this->assertEqualsWithDelta(0.00, $chlTicket['pmRegular'], 0.001);
        $this->assertEqualsWithDelta(1870462.38, $chlTicket['costPm'], 0.01);

        // Halaman HTML utama dan portal
        $this->get('/maintenance')->assertOk()->assertSee('filterBulan')->assertSee('dtHeaderDtVal');
        $this->get('/')->assertOk();
    }

    public function test_upload_endpoint_accepts_xlsx_and_returns_verified_stats(): void
    {
        $this->tempXlsxPath = $this->buildSample20RowWorkbook();
        $uploadedFile = new UploadedFile(
            $this->tempXlsxPath,
            'Sample_20_Baris_Kartu_Mesin_Nov_26.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->get('/maintenance')->assertOk();

        $response = $this->postJson('/maintenance/import', [
            'file' => $uploadedFile,
        ], [
            'X-CSRF-TOKEN' => csrf_token(),
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('stats.valid_rows', 19)
            ->assertJsonPath('stats.skipped_empty', 1)
            ->assertJsonPath('stats.dt_rows', 11)
            ->assertJsonPath('stats.pm_rows', 8);

        $this->assertEqualsWithDelta(58.08, $response->json('stats.dt_hours'), 0.001);
        $this->assertEqualsWithDelta(50.42, $response->json('stats.pm_hours'), 0.001);
    }

    public function test_dashboard_payload_uses_file_cache_even_when_default_cache_is_database(): void
    {
        config(['cache.default' => 'database']);
        \Illuminate\Support\Facades\Cache::store('file')->forget('maintenance_dashboard_payload_v2');

        $this->tempXlsxPath = $this->buildSample20RowWorkbook();
        app(TicketDetailImportService::class)->import($this->tempXlsxPath, 'Ticket Detail');

        $this->get('/maintenance/summary')->assertOk();

        $this->assertTrue(\Illuminate\Support\Facades\Cache::store('file')->has('maintenance_dashboard_payload_v2'));
        $this->assertSame(0, \Illuminate\Support\Facades\DB::table('cache')->count());
    }

    public function test_inj62_machine_is_automatically_mapped_to_mmn_even_if_excel_says_mms(): void
    {
        $headers = [
            'B' => 'Code', 'C' => 'Branch Code', 'D' => 'Request Date',
            'E' => 'Request By', 'G' => 'Asset Code', 'H' => 'Asset Name',
            'I' => 'Problem Summary', 'W' => 'Total Time', 'Y' => 'Total Cost',
            'AA' => 'Status', 'AC' => 'BULAN', 'AY' => 'JENIS/SIZE',
        ];
        $rows = [[
            'B' => 'OTRQS/26/11/MMN/00423', 'C' => 'MMS', 'D' => '18-11-2026',
            'E' => 'INJECTION MACHINE NGANJUK', 'G' => 'I62-LY555',
            'H' => 'INJ-62 INJECTION MOULDING LIEN YU (LY155SV)',
            'I' => 'Perbaikan mesin', 'W' => 0.75, 'Y' => 0,
            'AA' => 'DONE', 'AC' => 'NOV', 'AY' => 'INJECTION',
        ]];

        $this->tempXlsxPath = $this->buildWorkbookFromRows($headers, $rows);
        $stats = app(TicketDetailImportService::class)->import($this->tempXlsxPath, 'Ticket Detail');

        $this->assertSame(1, $stats['valid_rows']);
        $this->assertArrayHasKey('MMN', $stats['by_branch']);
        $this->assertArrayNotHasKey('MMS', $stats['by_branch']);
        $this->assertEqualsWithDelta(0.75, $stats['by_branch']['MMN']['dt_hours'], 0.001);

        $machine = \App\Models\Machine::with('branch')->where('code', 'I62-LY555')->first();
        $this->assertNotNull($machine);
        $this->assertSame('MMN', $machine->branch?->code);
    }

    public function test_raw_web_download_format_header_row4_subrow_total_and_auto_classification(): void
    {
        $service = app(TicketDetailImportService::class);
        $this->assertSame('OTHER', $service->classifyJenisSize('AOKI', 'IB01-AOKI'));
        $this->assertSame('ROBOT', $service->classifyJenisSize('RBT-05 ROBOT TENSO', 'MSNSDA0277'));
        $this->assertSame('PRINTING', $service->classifyJenisSize('PRT-02 PRINTER KASE', 'MSNSDA0003'));
        $this->assertSame('UTILITY', $service->classifyJenisSize('CMP-06 SCREW COMPRESSOR', 'MSNSDA0114'));
        $this->assertSame('INJECTION', $service->classifyJenisSize('LIEN YU 305', 'I20-LY305'));

        // Uji format mentah web: 3 baris judul, header di baris 4 (Total Time di X, Total Cost di Z), sub-baris multi-task, dan baris TOTAL
        $files = glob('C:/Users/Aru/.gemini/antigravity/brain/268c9b93-823c-43c9-af8c-7f5aa7fd8b9c/.user_uploaded/media_1796868693612_*.xlsx');
        if (! empty($files) && is_file($files[0])) {
            $stats = $service->import($files[0], 'Ticket Detail');
            $this->assertSame(20, $stats['valid_rows']);
            $this->assertSame(13, $stats['dt_rows']);
            $this->assertSame(7, $stats['pm_rows']);
            $this->assertEqualsWithDelta(78.55, $stats['dt_hours'], 0.001);
            $this->assertEqualsWithDelta(48.83, $stats['pm_hours'], 0.001);
            $this->assertEqualsWithDelta(127.38, $stats['total_hours'], 0.001);
        }
    }

    /**
     * Membuat file .xlsx identik dengan 20 baris sampel sheet "Ticket Detail"
     * (termasuk cell sharedStrings, inlineStr, numeric, dan kolom AS/AT palsu
     * yang nilainya sengaja digandakan untuk memastikan importer mengabaikan AS/AT).
     */
    private function buildSample20RowWorkbook(): string
    {
        $headers = [
            'A' => 'No.', 'B' => 'Code', 'C' => 'Branch Code', 'D' => 'Request Date',
            'E' => 'Request By', 'G' => 'Asset Code', 'H' => 'Asset Name',
            'I' => 'Problem Summary', 'W' => 'Total Time', 'Y' => 'Total Cost',
            'AA' => 'Status', 'AC' => 'BULAN', 'AS' => 'DT', 'AT' => 'PM', 'AY' => 'JENIS/SIZE',
        ];

        $sampleRows = [
            ['B' => 'OTRQS/26/11/MMN/00030', 'C' => 'MMN', 'D' => '02-11-2026', 'E' => 'ERI WAHYU SISWANTO', 'G' => 'APF2310ADR-09', 'H' => 'Air dryer', 'I' => 'PERAWATAN HARIAN UTILITY ADR-09', 'W' => 2, 'Y' => 0, 'AA' => 'DONE', 'AC' => 'NOV', 'AS' => 999, 'AT' => 999, 'AY' => 'UTILITY'],
            ['B' => '', 'C' => 'MMN', 'D' => '02-11-2026', 'E' => 'PLANNER MTC', 'G' => 'APMSA00CHL-10', 'H' => 'CHL-10 CHILLER WENSUI 181 00021', 'I' => 'PERAWATAN REGULAR UTILITY', 'W' => '', 'Y' => 1870462.38, 'AA' => 'DONE', 'AC' => 'NOV', 'AS' => 999, 'AT' => 999, 'AY' => 'UTILITY'],
            ['B' => 'OTRQS/26/11/MMM/00389', 'C' => 'MMM', 'D' => '02-11-2026', 'E' => 'PLANNER MTC', 'G' => 'I161-HWD308', 'H' => 'INJ-161 INJECTION MOULDING HWAMDA (HWD-308M8-SPV)', 'I' => 'PERAWATAN REGULAR', 'W' => 24, 'Y' => 0, 'AA' => 'DONE', 'AC' => 'NOV', 'AS' => 24, 'AT' => 24, 'AY' => 'INJECTION'],
            ['B' => 'OTRQS/26/11/MMM/00159', 'C' => 'MMM', 'D' => '02-11-2026', 'E' => 'BAGOES MT', 'G' => 'MSNSDA0208', 'H' => 'RBT-01 ROBOT JEII-LML-20', 'I' => 'ROBOT ALARM MAIN ALARM AND LOAD ALARM NOT BACK', 'W' => 1, 'Y' => 0, 'AA' => 'DONE', 'AC' => 'NOV', 'AS' => 2, 'AT' => 1, 'AY' => 'ROBOT'],
            ['B' => 'OTRQS/26/11/MMM/00076', 'C' => 'MMM', 'D' => '02-11-2026', 'E' => 'TOTOK SULASMONO MTC', 'G' => 'MSNSDA0268', 'H' => 'RBT-03 ROBOT E2', 'I' => 'Vacum error', 'W' => 15.833333, 'Y' => 0, 'AA' => 'DONE', 'AC' => 'NOV', 'AS' => 30, 'AT' => 0, 'AY' => 'ROBOT'],
            ['B' => 'OTRQS/26/11/MMM/00074', 'C' => 'MMM', 'D' => '02-11-2026', 'E' => 'PRINTING', 'G' => 'MSNSDA0003', 'H' => 'PRT-02 PRINTER KASE KSP815', 'I' => 'MOTOR VARNIS MACET', 'W' => 0.5, 'Y' => 0, 'AA' => 'DONE', 'AC' => 'NOV', 'AS' => 1, 'AT' => 0, 'AY' => 'PRINTING'],
            ['B' => 'OTRQS/26/11/MMM/00073', 'C' => 'MMM', 'D' => '02-11-2026', 'E' => 'PRINTING', 'G' => 'MSNSDA0008', 'H' => 'PRT-03 PRINTER KASE K908H', 'I' => 'ORIENTOR HANDEL MACET', 'W' => 0.5, 'Y' => 34400, 'AA' => 'DONE', 'AC' => 'NOV', 'AS' => 1, 'AT' => 0, 'AY' => 'PRINTING'],
            ['B' => 'OTRQS/26/11/MMM/00070', 'C' => 'MMM', 'D' => '02-11-2026', 'E' => 'TOTOK SULASMONO MTC', 'G' => 'MSNSDA0420', 'H' => 'RBT-02 ROBOT E2', 'I' => 'ROBOT ALARM MAIN ARM IN MOTION AND LOAD ARM NOT BACK', 'W' => 5, 'Y' => 0, 'AA' => 'DONE', 'AC' => 'NOV', 'AS' => 10, 'AT' => 0, 'AY' => 'ROBOT'],
            ['B' => 'OTRQS/26/11/MMG/00026', 'C' => 'MMG', 'D' => '02-11-2026', 'E' => 'INJECTION MACHINE', 'G' => 'I125-LY155', 'H' => 'LIEN YU 155', 'I' => 'AS TIEBAR PUTUS', 'W' => 22.5, 'Y' => 0, 'AA' => 'DONE', 'AC' => 'NOV', 'AS' => 45, 'AT' => 0, 'AY' => 'INJECTION'],
            ['B' => '', 'C' => '', 'D' => '', 'E' => '', 'G' => '', 'H' => '', 'I' => '', 'W' => '', 'Y' => '', 'AA' => '', 'AC' => 'NOV', 'AS' => '', 'AT' => '', 'AY' => ''],
            ['B' => 'OTRQS/26/11/MMN/00216', 'C' => 'MMN', 'D' => '03-11-2026', 'E' => 'PLANNER MTC', 'G' => 'I173-HWD268', 'H' => 'INJ-173 INJECTION MOULDING HWAMDA (HWD-268M8-SII)', 'I' => 'PERAWATAN REGULAR', 'W' => 12, 'Y' => 0, 'AA' => 'DONE', 'AC' => 'NOV', 'AS' => 12, 'AT' => 12, 'AY' => 'INJECTION'],
            ['B' => 'OTRQS/26/11/MMM/00086', 'C' => 'MMM', 'D' => '03-11-2026', 'E' => 'BOBY PRASETYO', 'G' => 'MSNSDA0188', 'H' => 'INJ-104 INJECTION MOULDING LIEN YU (LY305)', 'I' => 'Baut spey as togel kendor', 'W' => 0.25, 'Y' => 0, 'AA' => 'DONE', 'AC' => 'NOV', 'AS' => 0.5, 'AT' => 0, 'AY' => 'INJECTION'],
            ['B' => 'OTRQS/26/11/MMG/00031', 'C' => 'MMG', 'D' => '03-11-2026', 'E' => 'PLANNER MTC', 'G' => 'I34-LY305', 'H' => 'LIEN YU 305', 'I' => 'PERAWATAN REGULAR', 'W' => 1, 'Y' => 0, 'AA' => 'DONE', 'AC' => 'NOV', 'AS' => 1, 'AT' => 1, 'AY' => 'INJECTION'],
            ['B' => 'OTRQS/26/11/MMS/00074', 'C' => 'MMS', 'D' => '04-11-2026', 'E' => 'PLANNER MTC', 'G' => 'MSNSRG0016', 'H' => 'INJ-110 INJECTION MOULDING LIEN YU (LY305)', 'I' => 'PERAWATAN REGULAR', 'W' => 0.916666, 'Y' => 0, 'AA' => 'DONE', 'AC' => 'NOV', 'AS' => 0, 'AT' => 2, 'AY' => 'INJECTION'],
            ['B' => 'OTRQS/26/11/MMM/00184', 'C' => 'MMM', 'D' => '04-11-2026', 'E' => 'PLANNER MTC', 'G' => 'MSNSDA0397', 'H' => 'RBT-45 ROBOT WELLLIH HSIML-1900-1', 'I' => 'PERAWATAN REGULAR', 'W' => 0, 'Y' => 0, 'AA' => 'DONE', 'AC' => 'NOV', 'AS' => 99, 'AT' => 99, 'AY' => 'ROBOT'],
            ['B' => 'OTRQS/26/11/MMN/00232', 'C' => 'MMN', 'D' => '07-11-2026', 'E' => 'INJECTION MACHINE NGANJUK', 'G' => 'IB01-AOKI', 'H' => 'AOKI', 'I' => 'Penambahan oli mesin', 'W' => 3.5, 'Y' => 0, 'AA' => 'DONE', 'AC' => 'NOV', 'AS' => 7, 'AT' => 0, 'AY' => 'OTHER'],
            ['B' => 'OTRQS/26/11/MMS/00150', 'C' => 'MMS', 'D' => '11-11-2026', 'E' => 'INJECTION MACHINE SERANG', 'G' => 'MSNSRG0031', 'H' => 'INJ-150 INJECTION MOULDING HWAMDA (HWD-308 ID044X)', 'I' => 'Suara srew saat carge bunyi kasar', 'W' => 3.666666, 'Y' => 0, 'AA' => 'DONE', 'AC' => 'NOV', 'AS' => 7, 'AT' => 0, 'AY' => 'INJECTION'],
            ['B' => 'OTRQS/26/11/MMS/00195', 'C' => 'MMS', 'D' => '16-11-2026', 'E' => 'INJECTION MACHINE SERANG', 'G' => 'MSNSRG0014', 'H' => 'INJ-130 INJECTION MOULDING LIEN YU (LY305)', 'I' => 'Baut klamping kendor', 'W' => 3.333333, 'Y' => 0, 'AA' => 'DONE', 'AC' => 'NOV', 'AS' => 7, 'AT' => 0, 'AY' => 'INJECTION'],
            ['B' => 'OTRQS/26/11/MMG/00117', 'C' => 'MMG', 'D' => '19-11-2026', 'E' => 'PLANNER MTC', 'G' => 'APMSA00CLT-07', 'H' => 'CLT-07 COOLING TOWER LIANG CHI (LBC 200)', 'I' => 'PERAWATAN REGULAR UTILITY', 'W' => 3.5, 'Y' => 0, 'AA' => 'DONE', 'AC' => 'NOV', 'AS' => 0, 'AT' => 7, 'AY' => 'UTILITY'],
            ['B' => 'OTRQS/26/11/MMM/00850', 'C' => 'MMM', 'D' => '26-11-2026', 'E' => 'PLANNER MTC', 'G' => 'MSNSDA0003', 'H' => 'PRT-02 PRINTER KASE KSP815', 'I' => 'PERAWATAN REGULAR', 'W' => 9, 'Y' => 3823254.18, 'AA' => 'DONE', 'AC' => 'NOV', 'AS' => 0, 'AT' => 18, 'AY' => 'PRINTING'],
        ];

        return $this->buildWorkbookFromRows($headers, $sampleRows);
    }

    /**
     * @param  array<string, string>  $headers
     * @param  array<int, array<string, mixed>>  $sampleRows
     */
    private function buildWorkbookFromRows(array $headers, array $sampleRows): string
    {
        $sharedStrings = [];
        $intern = static function (string $text) use (&$sharedStrings): int {
            $idx = array_search($text, $sharedStrings, true);
            if ($idx !== false) {
                return $idx;
            }
            $sharedStrings[] = $text;

            return count($sharedStrings) - 1;
        };

        $sheetRowsXml = '<row r="1">';
        foreach ($headers as $col => $label) {
            $idx = $intern($label);
            $sheetRowsXml .= "<c r=\"{$col}1\" t=\"s\"><v>{$idx}</v></c>";
        }
        $sheetRowsXml .= '</row>';

        foreach ($sampleRows as $i => $rowData) {
            $rNum = $i + 2;
            $sheetRowsXml .= "<row r=\"{$rNum}\">";
            foreach ($rowData as $col => $val) {
                $ref = "{$col}{$rNum}";
                if (is_int($val) || is_float($val)) {
                    $sheetRowsXml .= "<c r=\"{$ref}\"><v>{$val}</v></c>";
                } else {
                    $str = (string) $val;
                    // Uji kombinasi sharedStrings (baris genap) dan inlineStr (baris ganjil)
                    if ($rNum % 2 === 1) {
                        $esc = htmlspecialchars($str, ENT_XML1);
                        $sheetRowsXml .= "<c r=\"{$ref}\" t=\"inlineStr\"><is><t>{$esc}</t></is></c>";
                    } else {
                        $idx = $intern($str);
                        $sheetRowsXml .= "<c r=\"{$ref}\" t=\"s\"><v>{$idx}</v></c>";
                    }
                }
            }
            $sheetRowsXml .= '</row>';
        }

        $ssItemsXml = '';
        foreach ($sharedStrings as $s) {
            $ssItemsXml .= '<si><t>' . htmlspecialchars($s, ENT_XML1) . '</t></si>';
        }

        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/></Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Ticket Detail" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/></Relationships>',
            'xl/sharedStrings.xml' => '<?xml version="1.0" encoding="UTF-8"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . count($sharedStrings) . '" uniqueCount="' . count($sharedStrings) . '">' . $ssItemsXml . '</sst>',
            'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>' . $sheetRowsXml . '</sheetData></worksheet>',
        ];

        $tmpZip = tempnam(sys_get_temp_dir(), 'sample_xlsx_') . '.xlsx';
        $this->writeZipArchive($tmpZip, $files);

        return $tmpZip;
    }

    /**
     * @param  array<string, string>  $entries
     */
    private function writeZipArchive(string $path, array $entries): void
    {
        $out = '';
        $cd = '';
        $offset = 0;

        foreach ($entries as $name => $content) {
            $compressed = gzdeflate($content);
            $crc = crc32($content);
            $compSize = strlen($compressed);
            $uncompSize = strlen($content);
            $nameLen = strlen($name);

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50, 20, 0, 8, 0, 0,
                $crc, $compSize, $uncompSize, $nameLen, 0
            ) . $name;

            $out .= $localHeader . $compressed;

            $cd .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50, 20, 20, 0, 8, 0, 0,
                $crc, $compSize, $uncompSize, $nameLen, 0, 0, 0, 0, 0, $offset
            ) . $name;

            $offset += strlen($localHeader) + $compSize;
        }

        $eocd = pack(
            'VvvvvVVv',
            0x06054B50, 0, 0, count($entries), count($entries),
            strlen($cd), $offset, 0
        );

        file_put_contents($path, $out . $cd . $eocd);
    }

    public function test_export_report_produces_multi_sheet_xlsx_for_utility_and_produksi(): void
    {
        $utilRes = $this->get('/maintenance/export?scope=UTILITY&branch=ALL&bulan=NOV&startDate=2026-11-01&endDate=2026-11-30');
        $utilRes->assertStatus(200);
        $utilRes->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $utilSheets = $this->extractXlsxSheetNames($utilRes->getContent());
        $this->assertSame(['COST', 'DOWNTIME'], $utilSheets);

        $prodRes = $this->get('/maintenance/export?scope=PRODUKSI&branch=ALL&bulan=NOV&startDate=2026-11-01&endDate=2026-11-30');
        $prodRes->assertStatus(200);
        $prodRes->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $prodSheets = $this->extractXlsxSheetNames($prodRes->getContent());
        $this->assertSame(['COST', 'DOWNTIME', 'FREKUENSI DT'], $prodSheets);
    }

    /**
     * @return list<string>
     */
    private function extractXlsxSheetNames(string $zipBinary): array
    {
        $offset = 0;
        $len = strlen($zipBinary);
        $workbookXml = null;

        while ($offset + 30 <= $len) {
            $sig = unpack('V', substr($zipBinary, $offset, 4))[1];
            if ($sig !== 0x04034B50) {
                break;
            }
            $header = unpack('vver/vflag/vmethod/vmtime/vmdate/Vcrc/Vcomp/Vuncomp/vnamelen/vextralen', substr($zipBinary, $offset + 4, 26));
            $nameStart = $offset + 30;
            $name = substr($zipBinary, $nameStart, $header['namelen']);
            $dataStart = $nameStart + $header['namelen'] + $header['extralen'];
            $compressed = substr($zipBinary, $dataStart, $header['comp']);
            $offset = $dataStart + $header['comp'];

            if ($name === 'xl/workbook.xml') {
                $workbookXml = $header['method'] === 8 ? gzinflate($compressed) : $compressed;
                break;
            }
        }

        $this->assertNotNull($workbookXml, 'xl/workbook.xml not found in XLSX archive');
        $xml = simplexml_load_string($workbookXml);
        $this->assertNotFalse($xml);

        $names = [];
        foreach ($xml->sheets->sheet as $sheet) {
            $names[] = (string) $sheet['name'];
        }

        return $names;
    }
}
