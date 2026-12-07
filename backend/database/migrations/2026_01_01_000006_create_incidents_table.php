<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->string('external_id')->nullable()->unique();
            $table->enum('main_category', ['F', 'LT', 'A', 'M', 'FA']);
            $table->string('sub_category', 100);
            $table->text('description')->nullable();
            $table->timestamp('incident_time');
            $table->timestamp('departed_at')->nullable();
            $table->timestamp('ended_at')->nullable();

            $table->string('address', 255);
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);

            $table->enum('status', ['ACTIVE', 'END'])->default('ACTIVE');

            $table->json('raw_payload')->nullable();
            $table->string('fcm_message_id')->nullable();
            $table->unsignedInteger('fcm_sent_count')->default(0);
            $table->timestamp('fcm_dispatched_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'incident_time'], 'incidents_status_time_idx');
            $table->index(['main_category', 'created_at'], 'incidents_category_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incidents');
    }
};
