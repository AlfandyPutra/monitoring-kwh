<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('machines') && ! Schema::hasColumn('machines', 'jenis_size')) {
            Schema::table('machines', function (Blueprint $table) {
                $table->string('jenis_size', 100)->nullable()->after('category');
                $table->index('jenis_size', 'machines_jenis_size_idx');
            });
        }

        if (Schema::hasTable('maintenance_tickets')) {
            Schema::table('maintenance_tickets', function (Blueprint $table) {
                if (! Schema::hasColumn('maintenance_tickets', 'request_by')) {
                    $table->string('request_by', 100)->nullable()->after('ticket_number');
                }
                if (! Schema::hasColumn('maintenance_tickets', 'bulan')) {
                    $table->string('bulan', 30)->nullable()->after('ticket_date');
                }
                if (! Schema::hasColumn('maintenance_tickets', 'jenis_size')) {
                    $table->string('jenis_size', 100)->nullable()->after('machine_id');
                }
                if (! Schema::hasColumn('maintenance_tickets', 'asset_name')) {
                    $table->string('asset_name', 150)->nullable()->after('jenis_size');
                }

                $table->index(['bulan', 'jenis_size'], 'tickets_bulan_jenis_idx');
                $table->index('request_by', 'tickets_request_by_idx');
            });

            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE `maintenance_tickets` MODIFY `type` ENUM('DT', 'PM', 'EMPTY') NOT NULL DEFAULT 'DT'");
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('maintenance_tickets')) {
            if (DB::getDriverName() === 'mysql') {
                DB::table('maintenance_tickets')->where('type', 'EMPTY')->delete();
                DB::statement("ALTER TABLE `maintenance_tickets` MODIFY `type` ENUM('DT', 'PM') NOT NULL DEFAULT 'DT'");
            }

            Schema::table('maintenance_tickets', function (Blueprint $table) {
                $table->dropIndex('tickets_bulan_jenis_idx');
                $table->dropIndex('tickets_request_by_idx');
                foreach (['request_by', 'bulan', 'jenis_size', 'asset_name'] as $col) {
                    if (Schema::hasColumn('maintenance_tickets', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('machines') && Schema::hasColumn('machines', 'jenis_size')) {
            Schema::table('machines', function (Blueprint $table) {
                $table->dropIndex('machines_jenis_size_idx');
                $table->dropColumn('jenis_size');
            });
        }
    }
};
