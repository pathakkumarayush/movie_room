<?php

namespace App\Http\Requests\Playback;

use Illuminate\Foundation\Http\FormRequest;

class SeekPlaybackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'position_seconds' => ['nullable', 'numeric', 'min:0', 'max:86400'],
        ];
    }
}
