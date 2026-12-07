<?php

namespace App\Console\Commands;

use App\Services\TicketDetailImportService;
use Illuminate\Console\Command;

class ImportTicketDetailCommand extends Command
{
    protected $signature = 'maintenance:import-tickets {file : Path ke file Excel Kartu Mesin (.xlsx)} {--sheet=Ticket Detail : Nama sheet sumber}';

    protected $description = 'Import data Ticket Detail Excel ke database sesuai aturan Request By (PLANNER = PM, selainnya = DT)';

    public function handle(TicketDetailImportService $service): int
    {
        $file = (string) $this->argument('file');
        $sheet = (string) $this->option('sheet');

        $this->info("Mengimport sheet [{$sheet}] dari: {$file}");

        $stats = $service->import($file, $sheet);

        $this->newLine();
        $this->table(
            ['Metrik', 'Nilai'],
            [
                ['Baris Dipindai', $stats['total_rows_scanned']],
                ['Baris Kosong Diabaikan', $stats['skipped_empty']],
                ['Baris Valid Diimport', $stats['valid_rows'] . " ({$stats['dt_rows']} DT + {$stats['pm_rows']} PM)"],
                ['Total Jam DT', number_format($stats['dt_hours'], 2) . ' jam'],
                ['Total Jam PM', number_format($stats['pm_hours'], 2) . ' jam'],
                ['Total DT + PM', number_format($stats['total_hours'], 2) . ' jam'],
            ]
        );

        $branchRows = [];
        foreach ($stats['by_branch'] as $branch => $b) {
            $branchRows[] = [
                $branch,
                $b['dt_rows'],
                $b['pm_rows'],
                number_format($b['dt_hours'], 2),
                number_format($b['pm_hours'], 2),
                number_format($b['total_hours'], 2),
            ];
        }
        $this->table(['Branch', 'Baris DT', 'Baris PM', 'Jam DT', 'Jam PM', 'Total DT+PM'], $branchRows);

        $jenisRows = [];
        foreach ($stats['by_jenis_size'] as $jenis => $j) {
            $jenisRows[] = [
                $jenis,
                $j['dt_rows'],
                $j['pm_rows'],
                number_format($j['dt_hours'], 2),
                number_format($j['pm_hours'], 2),
                number_format($j['total_hours'], 2),
            ];
        }
        $this->table(['JENIS/SIZE', 'Baris DT', 'Baris PM', 'Jam DT', 'Jam PM', 'Total DT+PM'], $jenisRows);

        return self::SUCCESS;
    }
}
