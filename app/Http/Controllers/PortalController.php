<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\EnergyLog;
use App\Models\KvaPanel;
use App\Models\Machine;
use App\Models\MaintenanceProject;
use App\Models\MaintenanceTicket;
use App\Models\PowerMeter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class PortalController extends Controller
{
    public function index(): View
    {
        $stats = Cache::remember('portal_summary_stats', 60, function () {
            $now = Carbon::now();
            $monthStart = $now->copy()->startOfMonth();
            $monthEnd = $now->copy()->endOfDay();

            $energyStats = [
                'meters_count'   => 0,
                'total_kva'      => 0,
                'month_kwh'      => 0.0,
                'last_update'    => 'Belum ada data',
            ];

            try {
                if (Schema::hasTable('power_meters')) {
                    $energyStats['meters_count'] = PowerMeter::where('is_active', true)->count();
                }
                if (Schema::hasTable('kva_panels')) {
                    $energyStats['total_kva'] = (int) KvaPanel::sum('capacity_kva');
                }
                if (Schema::hasTable('energy_logs')) {
                    $energyStats['month_kwh'] = round((float) EnergyLog::whereBetween('recorded_at', [$monthStart, $monthEnd])->sum('kwh_usage'), 2);
                    $lastRecorded = EnergyLog::max('recorded_at');
                    if ($lastRecorded) {
                        $energyStats['last_update'] = Carbon::parse($lastRecorded)->format('d M Y, H:i') . ' WIB';
                    }
                }
            } catch (Throwable) {
                // Biarkan fallback default jika tabel belum dimigrasi
            }

            $maintStats = [
                'ready'          => false,
                'branches_count' => 0,
                'machines_count' => 0,
                'tickets_count'  => 0,
                'dt_hours'       => 0.0,
                'projects_count' => 0,
            ];

            try {
                if (Schema::hasTable('machines') && Schema::hasTable('maintenance_tickets')) {
                    $maintStats['ready'] = true;
                    $maintStats['branches_count'] = Branch::count();
                    $maintStats['machines_count'] = Machine::count();
                    $maintStats['tickets_count'] = MaintenanceTicket::where('type', '!=', 'EMPTY')->count();
                    $maintStats['dt_hours'] = round((float) MaintenanceTicket::sum('dt_hours'), 2);
                    $maintStats['projects_count'] = Schema::hasTable('maintenance_projects') ? MaintenanceProject::count() : 0;
                }
            } catch (Throwable) {
                $maintStats['ready'] = false;
            }

            return compact('energyStats', 'maintStats');
        });

        return view('portal', $stats);
    }
}
