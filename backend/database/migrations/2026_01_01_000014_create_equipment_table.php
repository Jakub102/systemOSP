<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('firehouse_id')->constrained('firehouse')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();

            $table->string('category', 40);
            $table->string('name', 150);
            $table->string('inventory_number', 50)->nullable();
            $table->string('serial_number', 80)->nullable();

            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('min_quantity')->default(1);
            $table->string('unit', 20)->default('szt.');
            $table->string('location', 120)->nullable();
            $table->string('status', 20)->default('operational');

            $table->date('last_inspection_at')->nullable();
            $table->date('inspection_expires_at')->nullable();
            $table->string('notes', 500)->nullable();

            $table->timestamps();

            $table->unique(['firehouse_id', 'inventory_number'], 'equipment_firehouse_inv_unique');
            $table->index(['firehouse_id', 'category'], 'equipment_firehouse_category_idx');
            $table->index(['firehouse_id', 'status'], 'equipment_firehouse_status_idx');
            $table->index('vehicle_id', 'equipment_vehicle_idx');
            $table->index('inspection_expires_at', 'equipment_inspection_expires_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment');
    }
};
