<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\EventCategory;
use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEventRequest extends FormRequest
{
    /**
     * Vérifié AVANT la validation : un non-propriétaire reçoit une 403, pas une 422.
     */
    public function authorize(): bool
    {
        /** @var Event $event */
        $event = $this->route('event');

        return $this->user()?->can('update', $event) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Event $event */
        $event = $this->route('event');

        // Si starts_at n'est pas envoyé, on compare ends_at à la date actuelle de l'événement
        $debut = $this->has('starts_at') ? 'starts_at' : $event->starts_at->toDateTimeString();

        return [
            'venue_id' => ['sometimes', 'integer', 'exists:venues,id'],
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'category' => ['sometimes', Rule::enum(EventCategory::class)],
            'starts_at' => ['sometimes', 'date', 'after:now'],
            'ends_at' => ['sometimes', 'nullable', 'date', 'after:'.$debut],
        ];
    }
}
