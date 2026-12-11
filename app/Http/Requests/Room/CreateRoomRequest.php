<?php

namespace App\Http\Requests\Room;

use App\Services\VideoUrlValidator;
use Illuminate\Foundation\Http\FormRequest;

class CreateRoomRequest extends FormRequest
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
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'video_url' => [
                'required',
                'string',
                'max:2048',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! app(VideoUrlValidator::class)->isValid((string) $value)) {
                        $fail('The video URL must be a valid public HTTP or HTTPS URL.');
                    }
                },
            ],
            'requires_approval' => ['nullable', 'boolean'],
            'chat_enabled' => ['nullable', 'boolean'],
        ];
    }
}
