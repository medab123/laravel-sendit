<?php

declare(strict_types=1);

namespace Medox\Sendit\Exceptions;

use RuntimeException;
use Throwable;

/** Sendit refused, failed or did not answer. The message is Sendit's own when it gave one. */
class SenditException extends RuntimeException
{
    /** @param  ?array<string, mixed>  $body */
    final public function __construct(
        string $message,
        public readonly ?int $status = null,
        public readonly ?array $body = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /** @param  ?array<string, mixed>  $body */
    public static function fromResponse(int $status, ?array $body): self
    {
        $class = match (true) {
            $status === 429 => RateLimitException::class,
            // Not JSON: a maintenance page or Sendit's bot protection, not an answer of the API.
            $body === null => self::class,
            $status === 401, $status === 403 => AuthenticationException::class,
            $status === 404 => NotFoundException::class,
            $status === 409 => ConflictException::class,
            $status === 422, $status >= 200 && $status < 300 => ValidationException::class,
            default => self::class,
        };
        $message = is_string($body['message'] ?? null) ? $body['message'] : "Sendit gave no usable answer (HTTP {$status}).";

        return new $class($message, $status, $body);
    }
}
