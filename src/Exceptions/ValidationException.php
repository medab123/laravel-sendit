<?php

declare(strict_types=1);

namespace Medox\Sendit\Exceptions;

/** Sendit refused the data. */
class ValidationException extends SenditException
{
    /**
     * Field => reason, when Sendit says which field.
     *
     * @return array<string, mixed>
     */
    public function errors(): array
    {
        $errors = $this->body['data'] ?? $this->body['errors'] ?? [];

        return is_array($errors) ? $errors : [];
    }
}
