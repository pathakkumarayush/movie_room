<?php

namespace App\Models;

use App\Enums\PlaybackStatus;
use Database\Factories\PlaybackStateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlaybackState extends Model
{
    /** @use HasFactory<PlaybackStateFactory> */
    use HasFactory;

    protected $fillable = [
        'room_id',
        'status',
        'current_time_seconds',
        'playback_rate',
        'version',
        'updated_by_participant_id',
        'last_event_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PlaybackStatus::class,
            'current_time_seconds' => 'float',
            'playback_rate' => 'float',
            'version' => 'integer',
            'last_event_at' => 'datetime:Y-m-d\TH:i:s.v\Z',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'updated_by_participant_id');
    }
}
