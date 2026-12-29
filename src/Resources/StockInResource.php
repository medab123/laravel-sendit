<?php

declare(strict_types=1);

namespace Medox\Sendit\Resources;

/** Goods sent to the Sendit warehouse (entrées de stock). */
class StockInResource extends WritableResource
{
    protected function path(): string
    {
        return 'movements/in';
    }
}
