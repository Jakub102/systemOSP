<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('firehouse_id')->constrained('firehouse')->cascadeOnDelete();
            $table->foreignId('author_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('title', 150);
            $table->text('content');
            $table->boolean('is_pinned')->default(false);

            $table->timestamps();

            $table->index(['firehouse_id', 'is_pinned', 'created_at'], 'announcements_board_order_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
