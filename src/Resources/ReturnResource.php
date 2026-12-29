<?php

declare(strict_types=1);

namespace Medox\Sendit\Resources;

/** Return requests (retours). `deliveries` takes a list of codes. */
class ReturnResource extends WritableResource
{
    protected function path(): string
    {
        return 'returns';
    }
}
