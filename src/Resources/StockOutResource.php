<?php

declare(strict_types=1);

namespace Medox\Sendit\Resources;

/** Goods taken out of the Sendit warehouse (sorties de stock). */
class StockOutResource extends WritableResource
{
    protected function path(): string
    {
        return 'movements/out';
    }
}
