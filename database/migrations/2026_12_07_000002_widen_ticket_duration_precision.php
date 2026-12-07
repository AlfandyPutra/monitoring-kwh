<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('maintenance_tickets') && DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `maintenance_tickets` MODIFY `dt_hours` DECIMAL(12, 6) NOT NULL DEFAULT 0.000000, MODIFY `pm_hours` DECIMAL(12, 6) NOT NULL DEFAULT 0.000000');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('maintenance_tickets') && DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `maintenance_tickets` MODIFY `dt_hours` DECIMAL(8, 2) NOT NULL DEFAULT 0.00, MODIFY `pm_hours` DECIMAL(8, 2) NOT NULL DEFAULT 0.00');
        }
    }
};
