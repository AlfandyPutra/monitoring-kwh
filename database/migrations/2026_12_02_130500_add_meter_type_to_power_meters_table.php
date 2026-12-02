<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('power_meters', function (Blueprint $table) {
            $table->string('meter_type', 40)->default('larkin_lr3hd3y')->after('panel_name');
        });
    }

    public function down(): void
    {
        Schema::table('power_meters', function (Blueprint $table) {
            $table->dropColumn('meter_type');
        });
    }
};
