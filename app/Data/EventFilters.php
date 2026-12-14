<?php

namespace App\Data;

use App\Enums\EventCategory;
use Carbon\CarbonImmutable;

final readonly class EventFilters
{
    public function __construct(
        public ?string $city = null,
        public ?EventCategory $category = null,
        public ?CarbonImmutable $startsAfter = null,
        public ?CarbonImmutable $startsBefore = null,
        public string $sort = 'starts_at',
        public ?string $search = null, // BIL-203
        public ?int $priceMax = null,
        public bool $available = false,
    ) {}
}
