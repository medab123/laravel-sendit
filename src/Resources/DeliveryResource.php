<?php

declare(strict_types=1);

namespace Medox\Sendit\Resources;

use InvalidArgumentException;
use Medox\Sendit\DTO\NewDelivery;

/** Parcels (colis). */
class DeliveryResource extends Resource
{
    /** Sendit prints 50 labels at most in one file. */
    public const MAX_LABELS = 50;

    protected function path(): string
    {
        return 'deliveries';
    }

    /**
     * Creates the parcel. `code` is its tracking code, `labelUrl` its label (valid 24 hours).
     *
     * After a timeout the parcel may exist: look for your `reference` in the list before trying again.
     *
     * @return array<string, mixed>
     */
    public function create(NewDelivery $delivery): array
    {
        return $this->data($this->client->post($this->path(), $delivery->toArray()));
    }

    /**
     * @param  array<string, mixed>  $data  only what changes, with Sendit's own field names
     * @return array<string, mixed>
     */
    public function update(string $code, array $data): array
    {
        return $this->data($this->client->put($this->one($code), $data));
    }

    public function delete(string $code): void
    {
        $this->client->delete($this->one($code));
    }

    /**
     * A link to one PDF with the labels of these parcels.
     *
     * @param  list<string>  $codes
     * @param  bool  $thermal  10 × 10 cm labels; false for A4
     */
    public function labels(array $codes, bool $thermal = true): string
    {
        if ($codes === [] || count($codes) > self::MAX_LABELS) {
            throw new InvalidArgumentException('Ask for 1 to '.self::MAX_LABELS.' labels at a time.');
        }

        return (string) ($this->client->post('deliveries/getlabels', [
            'codesToPrint' => implode(',', $codes),
            'printFormat' => $thermal ? 1 : 0,
        ])['fileUrl'] ?? '');
    }

    /**
     * The statuses your account can see, code => French name.
     *
     * @return array<string, string>
     */
    public function statuses(): array
    {
        return $this->data($this->client->get('all-status-deliveries'));
    }
}
