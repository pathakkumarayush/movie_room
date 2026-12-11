<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')
                ->constrained('rooms')
                ->cascadeOnDelete();
            $table->foreignId('participant_id')
                ->constrained('participants')
                ->cascadeOnDelete();
            $table->text('body');
            $table->foreignId('deleted_by_participant_id')
                ->nullable()
                ->constrained('participants')
                ->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['room_id', 'id'], 'idx_chat_room_id');
            $table->index('participant_id', 'idx_chat_participant');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
    }
};
