<?php

declare(strict_types=1);

namespace Medox\Sendit\Resources;

/** A part of the API whose items can also be created, changed and deleted. */
abstract class WritableResource extends Resource
{
    /**
     * @param  array<string, mixed>  $data  Sendit's own field names
     * @return array<string, mixed>
     */
    public function create(array $data): array
    {
        return $this->data($this->client->post($this->path(), $this->joinCodes($data)));
    }

    /**
     * @param  array<string, mixed>  $data  only what changes
     * @return array<string, mixed>
     */
    public function update(string|int $code, array $data): array
    {
        return $this->data($this->client->put($this->one($code), $this->joinCodes($data)));
    }

    public function delete(string|int $code): void
    {
        $this->client->delete($this->one($code));
    }
}
