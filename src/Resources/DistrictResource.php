<?php

declare(strict_types=1);

namespace Medox\Sendit\Resources;

use Medox\Sendit\DTO\Page;

/** Delivery cities and districts, with their price and delay. */
class DistrictResource extends Resource
{
    protected function path(): string
    {
        return 'districts';
    }

    /** Pass the pickup city to get its prices and delays; Sendit counts from Casablanca otherwise. */
    public function search(string $name, ?int $pickupDistrictId = null, int $page = 1): Page
    {
        return $this->list(['querystring' => $name, 'pickup-district' => $pickupDistrictId], $page);
    }

    /** @return list<array<string, mixed>> */
    public function pickupCities(): array
    {
        return array_values($this->data($this->client->get('districts/pickup-cities')));
    }
}
