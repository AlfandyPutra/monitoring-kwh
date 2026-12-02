<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kva_panels', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();       // PANEL-1, PANEL-2, PANEL-3, PANEL-4
            $table->string('name', 120);                // Panel I (Utama), Panel 2, dst.
            $table->integer('capacity_kva');            // 2770 atau 197
            $table->integer('previous_kva')->nullable();// 1730 (kapasitas lama sebelum tambah daya)
            $table->integer('target_kwh_meters')->default(1); // 5 untuk Panel I, 1 untuk Panel 2-4
            $table->string('mdp_notes')->nullable();    // Contoh: "MDP 5, 6, 7, 8, 9"
            $table->integer('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::table('power_meters', function (Blueprint $table) {
            $table->foreignId('kva_panel_id')
                ->nullable()
                ->after('id')
                ->constrained('kva_panels')
                ->nullOnDelete();
        });

        Schema::table('energy_logs', function (Blueprint $table) {
            $table->decimal('active_power_kw', 10, 2)->nullable()->after('kwh_usage');
            $table->decimal('apparent_power_kva', 10, 2)->nullable()->after('active_power_kw');
            $table->decimal('thd_v', 6, 2)->nullable()->after('power_factor');
            $table->decimal('thd_i', 6, 2)->nullable()->after('thd_v');
        });

        // Seed 4 Grup Panel KVA sesuai sketsa manajemen
        $now = now();
        $panel2Id = DB::table('kva_panels')->insertGetId([
            'code'              => 'PANEL-2',
            'name'              => 'Panel KVA 2',
            'capacity_kva'      => 197,
            'previous_kva'      => null,
            'target_kwh_meters' => 1,
            'mdp_notes'         => '1 MDP (Distribusi / Mesin)',
            'sort_order'        => 1,
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        DB::table('kva_panels')->insert([
            [
                'code'              => 'PANEL-3',
                'name'              => 'Panel KVA 3',
                'capacity_kva'      => 197,
                'previous_kva'      => null,
                'target_kwh_meters' => 1,
                'mdp_notes'         => '1 MDP',
                'sort_order'        => 2,
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
            [
                'code'              => 'PANEL-4',
                'name'              => 'Panel KVA 4',
                'capacity_kva'      => 197,
                'previous_kva'      => null,
                'target_kwh_meters' => 1,
                'mdp_notes'         => '1 MDP',
                'sort_order'        => 3,
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
        ]);

        $panel1Id = DB::table('kva_panels')->insertGetId([
            'code'              => 'PANEL-1',
            'name'              => 'Panel Utama (I)',
            'capacity_kva'      => 2770,
            'previous_kva'      => 1730,
            'target_kwh_meters' => 5,
            'mdp_notes'         => '5 kWh / MDP (5, 6, 7, 8, 9)',
                'sort_order'    => 4,
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        // Otomatis petakan alat uji yang sudah ada sesuai kaidah:
        // INCOMING -> Panel Utama (I) 2770 kVA, lainnya -> Panel KVA 2 (197 kVA)
        DB::table('power_meters')
            ->where('panel_code', 'INCOMING')
            ->update(['kva_panel_id' => $panel1Id]);

        DB::table('power_meters')
            ->where('panel_code', '!=', 'INCOMING')
            ->whereNull('kva_panel_id')
            ->update(['kva_panel_id' => $panel2Id]);
    }

    public function down(): void
    {
        Schema::table('energy_logs', function (Blueprint $table) {
            $table->dropColumn(['active_power_kw', 'apparent_power_kva', 'thd_v', 'thd_i']);
        });

        Schema::table('power_meters', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kva_panel_id');
        });

        Schema::dropIfExists('kva_panels');
    }
};
