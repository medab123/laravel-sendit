<?php

declare(strict_types=1);

namespace Medox\Sendit;

use Medox\Sendit\Resources\DeliveryResource;
use Medox\Sendit\Resources\DistrictResource;
use Medox\Sendit\Resources\InvoiceResource;
use Medox\Sendit\Resources\PackagingResource;
use Medox\Sendit\Resources\PickupResource;
use Medox\Sendit\Resources\ProductResource;
use Medox\Sendit\Resources\ReturnResource;
use Medox\Sendit\Resources\StockInResource;
use Medox\Sendit\Resources\StockOutResource;

/** The way in: one method per part of the Sendit API. */
class Sendit
{
    public function __construct(private readonly SenditClient $client) {}

    public function deliveries(): DeliveryResource
    {
        return new DeliveryResource($this->client);
    }

    public function districts(): DistrictResource
    {
        return new DistrictResource($this->client);
    }

    public function pickups(): PickupResource
    {
        return new PickupResource($this->client);
    }

    public function returns(): ReturnResource
    {
        return new ReturnResource($this->client);
    }

    public function products(): ProductResource
    {
        return new ProductResource($this->client);
    }

    public function stockIn(): StockInResource
    {
        return new StockInResource($this->client);
    }

    public function stockOut(): StockOutResource
    {
        return new StockOutResource($this->client);
    }

    public function packagings(): PackagingResource
    {
        return new PackagingResource($this->client);
    }

    public function invoices(): InvoiceResource
    {
        return new InvoiceResource($this->client);
    }

    /** For anything the methods above do not cover. */
    public function client(): SenditClient
    {
        return $this->client;
    }
}
