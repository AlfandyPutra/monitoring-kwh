<?php

namespace App\Http\Controllers;

use App\Models\Machine;
use App\Models\MaintenanceProject;
use App\Models\MaintenanceTicket;
use App\Services\MentorReportXlsxExportService;
use App\Services\TicketDetailImportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class MaintenanceDashboardController extends Controller
{
    /**
     * Ambil seluruh dataset langsung dari MySQL (db_monitoring_kwh)
     * dengan caching 5 menit agar loading dashboard eksekutif cepat.
     */
    private function buildDashboardPayload(): array
    {
        return Cache::store('file')->remember('maintenance_dashboard_payload_v2', 300, function () {
            $machines = Machine::with('branch:id,code')
                ->select(['id', 'branch_id', 'code', 'unit_name', 'category', 'jenis_size', 'operational_status'])
                ->orderBy('code')
                ->get()
                ->map(function (Machine $m) {
                    $jenisSize = strtoupper(trim((string) ($m->jenis_size ?: $m->category ?: 'OTHER')));
                    if ($jenisSize === 'LAIN-LAIN') {
                        $jenisSize = 'OTHER';
                    }

                    return [
                        'code' => $m->code,
                        'unitName' => $m->unit_name,
                        'category' => $m->category,
                        'jenisSize' => $jenisSize,
                        'branch' => $m->branch?->code ?? 'MMM',
                        'operationalStatus' => $m->operational_status,
                    ];
                })
                ->values()
                ->all();

            $statusReverseMap = [
                'OPEN' => 'OPEN',
                'ASSIGNMENT' => 'PROSES',
                'WAITING_TO_CLOSE' => 'OUTSTANDING',
                'CLOSED' => 'CLOSED',
            ];

            $tickets = MaintenanceTicket::with(['branch:id,code', 'machine:id,code,category,jenis_size,unit_name'])
                ->select([
                    'id',
                    'branch_id',
                    'machine_id',
                    'ticket_date',
                    'bulan',
                    'ticket_number',
                    'request_by',
                    'jenis_size',
                    'asset_name',
                    'type',
                    'dt_hours',
                    'pm_hours',
                    'cost_dt',
                    'cost_pm',
                    'problem_description',
                    'sparepart_action',
                    'status',
                ])
                ->orderByDesc('ticket_date')
                ->orderBy('id')
                ->get()
                ->map(function (MaintenanceTicket $t) use ($statusReverseMap) {
                    $hasReqByCol = $t->request_by !== null;
                    $reqBy = trim((string) ($t->request_by ?? ''));
                    $isEmpty = $t->type === 'EMPTY' || ($hasReqByCol && $reqBy === '');

                    // Aturan bisnis baru mentor:
                    // Request By mengandung "PLANNER" (case-insensitive) -> PM; selainnya (tidak kosong) -> DT
                    $isPm = false;
                    if (! $isEmpty) {
                        $isPm = $hasReqByCol
                            ? (stripos($reqBy, 'PLANNER') !== false)
                            : ($t->type === 'PM');
                    }

                    $dtHours = ($isEmpty || $isPm) ? 0.0 : (float) $t->dt_hours;
                    $pmHours = ($isEmpty || ! $isPm) ? 0.0 : (float) $t->pm_hours;

                    $rawJenis = $t->jenis_size ?: $t->machine?->jenis_size ?: $t->machine?->category ?: 'OTHER';
                    $jenisSize = strtoupper(trim((string) $rawJenis));
                    if ($jenisSize === 'LAIN-LAIN') {
                        $jenisSize = 'OTHER';
                    }

                    $ticketDateStr = $t->ticket_date?->format('Y-m-d') ?? '2026-11-01';
                    $bulan = strtoupper(trim((string) ($t->bulan ?: Carbon::parse($ticketDateStr)->format('M'))));

                    return [
                        'date' => $ticketDateStr,
                        'bulan' => $bulan,
                        'code' => $t->machine?->code ?? '-',
                        'assetName' => $t->asset_name ?: $t->machine?->unit_name ?: '-',
                        'jenisSize' => $jenisSize,
                        'ticketCode' => $t->ticket_number,
                        'requestBy' => $hasReqByCol ? $reqBy : null,
                        'branch' => $t->branch?->code ?? 'MMM',
                        'dtRepair' => $dtHours,
                        'pmRegular' => $pmHours,
                        'pmDaily' => 0,
                        'costDt' => ($isEmpty || $isPm) ? 0.0 : (float) $t->cost_dt,
                        'costPm' => ($isEmpty || ! $isPm) ? 0.0 : (float) $t->cost_pm,
                        'spkDt' => (! $isEmpty && ! $isPm) ? 1 : 0,
                        'spkPm' => (! $isEmpty && $isPm) ? 1 : 0,
                        'isEmpty' => $isEmpty,
                        'problem' => $t->problem_description ?? '-',
                        'sparepart' => $t->sparepart_action ?? '-',
                        'ticketStatus' => $statusReverseMap[$t->status] ?? 'CLOSED',
                    ];
                })
                ->values()
                ->all();

            $projects = MaintenanceProject::with('branch:id,code')
                ->select([
                    'id',
                    'branch_id',
                    'project_code',
                    'name',
                    'category',
                    'pic_name',
                    'progress_pct',
                    'status',
                    'target_date',
                    'description',
                    'machine_related',
                    'efficiency_impact',
                ])
                ->orderBy('id')
                ->get()
                ->values()
                ->map(fn (MaintenanceProject $p, int $idx) => [
                    'no' => $idx + 1,
                    'code' => $p->project_code,
                    'name' => $p->name,
                    'branch' => $p->branch?->code ?? 'MMM',
                    'category' => $p->category,
                    'pic' => $p->pic_name,
                    'progress' => (int) $p->progress_pct,
                    'status' => $p->status,
                    'target' => $p->target_date ?? '-',
                    'desc' => $p->description ?? '-',
                    'machine' => $p->machine_related ?? '-',
                    'impact' => $p->efficiency_impact ?? '-',
                ])
                ->all();

            $bulanOptions = collect($tickets)->pluck('bulan')->filter()->unique()->values()->all();
            $jenisSizeOptions = collect($tickets)->pluck('jenisSize')->filter()->unique()->sort()->values()->all();

            return [
                'masterMachines' => $machines,
                'dailyMaintenanceLogs' => $tickets,
                'maintenanceProjectsList' => $projects,
                'bulanOptions' => $bulanOptions,
                'jenisSizeOptions' => $jenisSizeOptions,
            ];
        });
    }

    public function index(): View
    {
        return view('maintenance.summary', $this->buildDashboardPayload());
    }

    public function apiSummary(): JsonResponse
    {
        return response()->json($this->buildDashboardPayload());
    }

    public function importExcel(Request $request, TicketDetailImportService $service): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:xlsx,xlsm,xls'],
        ]);

        $uploaded = $request->file('file');
        $tempPath = $uploaded->getRealPath();

        $stats = $service->import($tempPath, 'Ticket Detail');

        return response()->json([
            'status' => 'ok',
            'message' => "Berhasil mengimport {$stats['valid_rows']} baris valid ({$stats['dt_rows']} DT + {$stats['pm_rows']} PM).",
            'stats' => $stats,
        ]);
    }

    public function exportReport(Request $request, MentorReportXlsxExportService $exporter): Response
    {
        $scopeRaw = strtoupper((string) $request->query('scope', 'PRODUKSI'));
        $scope = $scopeRaw === 'UTILITY' ? 'UTILITY' : 'PRODUKSI';

        $branch = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $request->query('branch', 'ALL')) ?: 'ALL';
        $bulan = strtoupper((string) $request->query('bulan', 'ALL')) ?: 'ALL';
        $category = strtoupper((string) $request->query('category', 'ALL')) ?: 'ALL';
        $machineCode = (string) $request->query('machineCode', 'ALL');
        $startDate = preg_replace('/[^0-9-]/', '', (string) $request->query('startDate', '2026-11-01')) ?: '2026-11-01';
        $endDate = preg_replace('/[^0-9-]/', '', (string) $request->query('endDate', '2026-11-30')) ?: '2026-11-30';
        $mergeRobot = filter_var($request->query('mergeRobot', 'true'), FILTER_VALIDATE_BOOLEAN);

        $binary = $exporter->generateXlsxBinary($scope, [
            'branch' => $branch,
            'bulan' => $bulan,
            'category' => $category,
            'machineCode' => $machineCode,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'mergeRobot' => $mergeRobot,
        ]);

        $prefix = $scope === 'UTILITY' ? 'Laporan_Bulanan_Utility' : 'Laporan_Bulanan_Produksi';
        $filename = "{$prefix}_{$branch}_{$startDate}_sd_{$endDate}.xlsx";

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
