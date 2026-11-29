<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('firehouse_id')->constrained('firehouse')->cascadeOnDelete();

            $table->string('operational_number', 30);
            $table->string('type', 20);
            $table->string('name', 120);
            $table->string('registration_number', 20)->unique();
            $table->string('vin', 30)->nullable();
            $table->unsignedSmallInteger('production_year')->nullable();
            $table->unsignedInteger('water_capacity_liters')->nullable();
            $table->unsignedTinyInteger('crew_capacity')->nullable();
            $table->string('status', 20)->default('operational');

            $table->date('inspection_expires_at')->nullable();
            $table->date('insurance_expires_at')->nullable();
            $table->string('insurance_policy_number', 100)->nullable();
            $table->string('notes', 500)->nullable();

            $table->timestamps();

            $table->unique(['firehouse_id', 'operational_number'], 'vehicles_firehouse_op_num_unique');
            $table->index(['firehouse_id', 'status'], 'vehicles_firehouse_status_idx');
            $table->index('inspection_expires_at', 'vehicles_inspection_expires_idx');
            $table->index('insurance_expires_at', 'vehicles_insurance_expires_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
