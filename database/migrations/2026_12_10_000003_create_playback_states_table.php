<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('playback_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')
                ->unique('uq_playback_room_id')
                ->constrained('rooms')
                ->cascadeOnDelete();
            $table->enum('status', ['stopped', 'playing', 'paused'])->default('stopped');
            $table->decimal('current_time_seconds', 10, 3)->default(0.000);
            $table->decimal('playback_rate', 4, 2)->default(1.00);
            $table->unsignedBigInteger('version')->default(1);
            $table->foreignId('updated_by_participant_id')
                ->nullable()
                ->constrained('participants')
                ->nullOnDelete();
            $table->timestamp('last_event_at', 3)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('playback_states');
    }
};
