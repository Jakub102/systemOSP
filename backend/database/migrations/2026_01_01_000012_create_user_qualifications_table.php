<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_qualifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->string('type', 30);
            $table->string('name', 150);
            $table->string('certificate_number', 100)->nullable();
            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('notes', 500)->nullable();

            $table->timestamps();

            $table->index(['user_id', 'type'], 'qualifications_user_type_idx');
            $table->index('expires_at', 'qualifications_expires_at_idx');
            $table->index(['type', 'expires_at'], 'qualifications_type_expires_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_qualifications');
    }
};
