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
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class PortalController extends Controller
{
    public function index(): View
    {
        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfDay();

        // Ringkasan Energy Monitoring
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
                $lastLog = EnergyLog::orderByDesc('recorded_at')->first();
                if ($lastLog) {
                    $energyStats['last_update'] = Carbon::parse($lastLog->recorded_at)->format('d M Y, H:i') . ' WIB';
                }
            }
        } catch (Throwable) {
            // Biarkan fallback default jika tabel belum dimigrasi
        }

        // Ringkasan Maintenance Downtime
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
                $maintStats['tickets_count'] = MaintenanceTicket::count();
                $maintStats['dt_hours'] = round((float) MaintenanceTicket::sum('dt_hours'), 1);
                $maintStats['projects_count'] = Schema::hasTable('maintenance_projects') ? MaintenanceProject::count() : 0;
            }
        } catch (Throwable) {
            $maintStats['ready'] = false;
        }

        return view('portal', compact('energyStats', 'maintStats'));
    }
}
