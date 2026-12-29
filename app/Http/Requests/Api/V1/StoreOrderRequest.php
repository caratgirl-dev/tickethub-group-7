<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Seuls les clients peuvent acheter (sinon 403)
        return $this->user()?->hasRole(UserRole::Customer) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ticket_category_id' => ['required', 'integer', 'exists:ticket_categories,id'],
            'quantity' => ['required', 'integer', 'between:1,6'],
            // Il faut autant de noms que de billets
            'holders' => ['required', 'array', 'list', 'size:'.$this->integer('quantity')],
            'holders.*' => ['required', 'string', 'max:255'],
        ];
    }
}
