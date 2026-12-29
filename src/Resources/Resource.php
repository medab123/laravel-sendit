<?php

declare(strict_types=1);

namespace Medox\Sendit\Resources;

use Illuminate\Support\LazyCollection;
use Medox\Sendit\DTO\Page;
use Medox\Sendit\SenditClient;

abstract class Resource
{
    public function __construct(protected readonly SenditClient $client) {}

    abstract protected function path(): string;

    /**
     * One page. Filters are Sendit's own query parameters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function list(array $filters = [], int $page = 1): Page
    {
        return Page::fromResponse($this->client->get($this->path(), [...$filters, 'page' => $page]));
    }

    /**
     * Every item, one page fetched at a time, only as far as you read.
     *
     * @param  array<string, mixed>  $filters
     * @return LazyCollection<int, array<string, mixed>>
     */
    public function all(array $filters = []): LazyCollection
    {
        return LazyCollection::make(function () use ($filters) {
            $number = 1;
            do {
                $page = $this->list($filters, $number);
                foreach ($page->items as $item) {
                    yield $item;
                }
                $number++;
            } while ($page->hasMore() && $page->items !== []);
        });
    }

    /** @return array<string, mixed> */
    public function find(string|int $code): array
    {
        return $this->data($this->client->get($this->one($code)));
    }

    protected function one(string|int $code): string
    {
        return $this->path().'/'.rawurlencode((string) $code);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    protected function data(array $body): array
    {
        return is_array($body['data'] ?? null) ? $body['data'] : [];
    }

    /**
     * Sendit takes lists of codes as "D1,D2".
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function joinCodes(array $data): array
    {
        foreach (['deliveries', 'movements'] as $key) {
            if (is_array($data[$key] ?? null)) {
                $data[$key] = implode(',', $data[$key]);
            }
        }

        return $data;
    }
}
