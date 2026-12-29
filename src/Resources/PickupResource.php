<?php

declare(strict_types=1);

namespace Medox\Sendit\Resources;

/** Pickup requests (ramassages). `deliveries` and `movements` take a list of codes. */
class PickupResource extends WritableResource
{
    protected function path(): string
    {
        return 'pickups';
    }
}
