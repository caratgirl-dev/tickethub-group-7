<?php

namespace App\Http\Requests\Api\V1;

use App\Data\EventFilters;
use App\Enums\EventCategory;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListEventsRequest extends FormRequest
{
    public const SORTS = ['starts_at', '-starts_at', 'title', '-title', 'price', '-price'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array:city,category,starts_after,starts_before,price_max,available'],
            'filter.city' => ['sometimes', 'string', 'max:100'],
            'filter.category' => ['sometimes', Rule::enum(EventCategory::class)],
            'filter.starts_after' => ['sometimes', 'date'],
            'filter.starts_before' => ['sometimes', 'date', 'after_or_equal:filter.starts_after'],
            'filter.price_max' => ['sometimes', 'integer', 'min:0'],
            'filter.available' => ['sometimes', 'boolean'],
            'q' => ['sometimes', 'string', 'min:3', 'max:100'], // BIL-203
            'sort' => ['sometimes', Rule::in(self::SORTS)],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
            'q' => ['sometimes', 'string', 'min:3', 'max:100'],
        ];
    }

    public function filters(): EventFilters
    {
        /** @var array<string, string> $filter */
        $filter = $this->validated('filter', []);

        return new EventFilters(
            city: $filter['city'] ?? null,
            category: isset($filter['category']) ? EventCategory::from($filter['category']) : null,
            startsAfter: isset($filter['starts_after'])
                ? CarbonImmutable::parse($filter['starts_after'])->startOfDay()
                : null,
            startsBefore: isset($filter['starts_before'])
                ? CarbonImmutable::parse($filter['starts_before'])->endOfDay()
                : null,
            sort: $this->validated('sort', 'starts_at'),
            search: $this->validated('q'), // BIL-203
            priceMax: isset($filter['price_max']) ? (int) $filter['price_max'] : null,
            available: $this->boolean('filter.available'),
        );
    }

    public function perPage(): int
    {
        return (int) $this->validated('per_page', 15);
    }
}
