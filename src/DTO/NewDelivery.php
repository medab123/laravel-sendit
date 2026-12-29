<?php

declare(strict_types=1);

namespace Medox\Sendit\DTO;

use Medox\Sendit\Support\Phone;

/** A parcel to create. */
readonly class NewDelivery
{
    /**
     * @param  int  $pickupDistrictId  city the parcel leaves from (`districts()->pickupCities()`)
     * @param  int  $districtId  city it goes to (`districts()->search()`)
     * @param  float  $amount  what the courier collects, in dirhams; 0 when already paid
     * @param  string  $phone  any usual Moroccan spelling; sent as 06XXXXXXXX
     * @param  ?string  $reference  your own order number
     * @param  ?string  $products  free text, or "CODE:quantity;CODE:quantity" with $fromStock
     * @param  bool  $fromStock  prepared by Sendit from the stock you keep with them
     * @param  ?string  $exchangeFor  code of the delivered parcel this one replaces
     */
    public function __construct(
        public int $pickupDistrictId,
        public int $districtId,
        public string $name,
        public string $phone,
        public string $address,
        public float $amount,
        public ?string $reference = null,
        public ?string $comment = null,
        public ?string $products = null,
        public bool $allowOpen = false,
        public bool $allowTry = false,
        public bool $fromStock = false,
        public ?int $packagingId = null,
        public ?string $exchangeFor = null,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return array_filter([
            'pickup_district_id' => $this->pickupDistrictId,
            'district_id' => $this->districtId,
            'name' => $this->name,
            'phone' => Phone::local($this->phone),
            'address' => $this->address,
            'amount' => $this->amount,
            'reference' => $this->reference,
            'comment' => $this->comment,
            'products' => $this->products,
            'allow_open' => (int) $this->allowOpen,
            'allow_try' => (int) $this->allowTry,
            'products_from_stock' => (int) $this->fromStock,
            'packaging_id' => $this->packagingId,
            'option_exchange' => (int) ($this->exchangeFor !== null),
            'delivery_exchange_id' => $this->exchangeFor,
        ], fn ($value) => $value !== null);
    }
}
