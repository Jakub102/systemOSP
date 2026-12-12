<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->onDelete('cascade');
            $table->foreignId('invitation_id')->nullable()->unique()->constrained('invitations')->nullOnDelete();
            $table->foreignId('firehouse_id')->nullable()->constrained('firehouse')->onDelete('set null');

            $table->string('first_name', 30);
            $table->string('last_name', 30);
            $table->string('phone_number', 15)->nullable();

            $table->string('postal_code', 20)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('street', 120)->nullable();
            $table->string('house_number', 20)->nullable();
            $table->string('apartment_number', 20)->nullable();

            $table->boolean('is_active')->default(true);
            $table->enum('readiness_status', ['active', 'in_active'])->default('active');

            $table->timestamp('last_login')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['firehouse_id', 'is_active', 'readiness_status'], 'users_readiness_lookup_idx');
            $table->index(['city', 'street'], 'users_address_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
