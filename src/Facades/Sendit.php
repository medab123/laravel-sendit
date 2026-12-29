<?php

declare(strict_types=1);

namespace Medox\Sendit\Facades;

use Illuminate\Support\Facades\Facade;
use Medox\Sendit\Sendit as SenditManager;

/**
 * @method static \Medox\Sendit\Resources\DeliveryResource deliveries()
 * @method static \Medox\Sendit\Resources\DistrictResource districts()
 * @method static \Medox\Sendit\Resources\PickupResource pickups()
 * @method static \Medox\Sendit\Resources\ReturnResource returns()
 * @method static \Medox\Sendit\Resources\ProductResource products()
 * @method static \Medox\Sendit\Resources\StockInResource stockIn()
 * @method static \Medox\Sendit\Resources\StockOutResource stockOut()
 * @method static \Medox\Sendit\Resources\PackagingResource packagings()
 * @method static \Medox\Sendit\Resources\InvoiceResource invoices()
 * @method static \Medox\Sendit\SenditClient client()
 *
 * @see SenditManager
 */
class Sendit extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SenditManager::class;
    }
}
