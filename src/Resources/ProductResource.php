<?php

declare(strict_types=1);

namespace Medox\Sendit\Resources;

use Medox\Sendit\DTO\Page;

/** Products kept in the Sendit warehouse. */
class ProductResource extends WritableResource
{
    protected function path(): string
    {
        return 'products';
    }

    /**
     * A product's stock history.
     *
     * @param  array<string, mixed>  $filters
     */
    public function movements(string $code, array $filters = [], int $page = 1): Page
    {
        return Page::fromResponse($this->client->get($this->one($code).'/movements', [...$filters, 'page' => $page]));
    }
}
