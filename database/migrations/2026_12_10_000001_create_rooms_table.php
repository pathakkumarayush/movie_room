<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 32)->unique('uq_rooms_slug');
            $table->foreignId('host_user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('video_url', 2048);
            $table->enum('status', ['waiting', 'active', 'ended'])
                ->default('waiting')
                ->index('idx_rooms_status');
            $table->boolean('requires_approval')->default(false);
            $table->boolean('chat_enabled')->default(true);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['host_user_id', 'status'], 'idx_rooms_host_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
