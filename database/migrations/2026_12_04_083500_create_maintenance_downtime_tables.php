<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('branches')) {
            Schema::create('branches', function (Blueprint $table) {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name', 100);
                $table->string('city', 50);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('machines')) {
            Schema::create('machines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete()->cascadeOnUpdate();
                $table->string('code', 50)->unique();
                $table->string('unit_name', 150);
                $table->enum('category', ['Injection', 'Printing', 'Blowing', 'Utility', 'Robot', 'Auxiliary', 'Lain-lain'])
                    ->default('Injection');
                $table->enum('operational_status', ['Running', 'Breakdown', 'No Order'])
                    ->default('No Order');
                $table->timestamps();

                $table->index(['branch_id', 'category'], 'machines_branch_category_idx');
                $table->index('operational_status', 'machines_status_idx');
            });
        }

        if (! Schema::hasTable('maintenance_tickets')) {
            Schema::create('maintenance_tickets', function (Blueprint $table) {
                $table->id();
                $table->string('ticket_number', 60);
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreignId('machine_id')->constrained('machines')->cascadeOnDelete()->cascadeOnUpdate();
                $table->date('ticket_date');
                $table->enum('type', ['DT', 'PM'])->default('DT');
                $table->decimal('dt_hours', 8, 2)->default(0.00);
                $table->decimal('pm_hours', 8, 2)->default(0.00);
                $table->decimal('cost_dt', 15, 2)->default(0.00);
                $table->decimal('cost_pm', 15, 2)->default(0.00);
                $table->enum('status', ['OPEN', 'ASSIGNMENT', 'WAITING_TO_CLOSE', 'CLOSED'])->default('CLOSED');
                $table->text('problem_description')->nullable();
                $table->text('sparepart_action')->nullable();
                $table->string('pic_technician', 100)->nullable();
                $table->timestamps();

                $table->index('ticket_number', 'tickets_number_idx');
                $table->index(['ticket_date', 'type', 'status'], 'tickets_date_type_status_idx');
                $table->index(['branch_id', 'machine_id'], 'tickets_branch_machine_idx');
            });

            if (DB::getDriverName() === 'mysql') {
                DB::statement('ALTER TABLE `maintenance_tickets` ADD COLUMN `total_cost` DECIMAL(15,2) GENERATED ALWAYS AS (`cost_dt` + `cost_pm`) STORED AFTER `cost_pm`');
            }
        }

        if (! Schema::hasTable('maintenance_projects')) {
            Schema::create('maintenance_projects', function (Blueprint $table) {
                $table->id();
                $table->string('project_code', 50)->unique();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete()->cascadeOnUpdate();
                $table->string('name', 200);
                $table->text('description')->nullable();
                $table->string('machine_related', 150)->nullable();
                $table->string('category', 50)->default('Injection');
                $table->string('pic_name', 100);
                $table->unsignedTinyInteger('progress_pct')->default(0);
                $table->enum('status', ['OPEN', 'PROSES', 'OUTSTANDING', 'SELESAI'])->default('OPEN');
                $table->string('target_date', 50)->nullable();
                $table->text('efficiency_impact')->nullable();
                $table->timestamps();

                $table->index(['branch_id', 'status'], 'projects_branch_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_projects');
        Schema::dropIfExists('maintenance_tickets');
        Schema::dropIfExists('machines');
        Schema::dropIfExists('branches');
    }
};
