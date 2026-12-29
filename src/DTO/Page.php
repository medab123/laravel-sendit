<?php

declare(strict_types=1);

namespace Medox\Sendit\DTO;

/** One page of a list. */
readonly class Page
{
    /** @param  list<array<string, mixed>>  $items */
    public function __construct(
        public array $items,
        public int $total,
        public int $currentPage,
        public int $lastPage,
    ) {}

    /** @param  array<string, mixed>  $body */
    public static function fromResponse(array $body): self
    {
        $data = is_array($body['data'] ?? null) ? $body['data'] : [];
        // With packaged parcels Sendit sends {"0": …, "1": …, "packaging_fee": …} instead of a list.
        $items = array_values(array_filter($data, fn ($item, $key) => is_int($key) && is_array($item), ARRAY_FILTER_USE_BOTH));

        return new self(
            $items,
            (int) ($body['total'] ?? count($items)),
            (int) ($body['current_page'] ?? 1),
            (int) ($body['last_page'] ?? 1),
        );
    }

    public function hasMore(): bool
    {
        return $this->currentPage < $this->lastPage;
    }
}
