<?php

namespace App\Http\Resources;

use App\Models\Participant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Participant */
class ParticipantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'display_name' => $this->display_name,
            'role' => $this->role->value,
            'status' => $this->status->value,
            'is_muted' => $this->is_muted,
            'muted_at' => $this->muted_at?->toIso8601String(),
            'joined_at' => $this->joined_at?->toIso8601String(),
        ];
    }
}
