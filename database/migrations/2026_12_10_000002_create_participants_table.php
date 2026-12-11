<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')
                ->constrained('rooms')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('display_name', 60);
            $table->enum('role', ['host', 'viewer'])->default('viewer');
            $table->enum('status', ['pending', 'approved', 'rejected', 'left'])->default('pending');
            $table->char('session_token_hash', 64)->unique('uq_participants_token_hash');
            $table->boolean('is_muted')->default(false);
            $table->timestamp('muted_at')->nullable();
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();

            $table->unique(['room_id', 'user_id'], 'uq_participants_room_user');
            $table->index(['room_id', 'status'], 'idx_participants_room_status');
            $table->index(['room_id', 'is_muted'], 'idx_participants_room_muted');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
