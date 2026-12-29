<?php

declare(strict_types=1);

namespace Medox\Sendit\Events;

use Medox\Sendit\Enums\DeliveryStatus;
use Medox\Sendit\Enums\ReturnStatus;

/**
 * Sendit says a parcel moved. Notices may arrive late or out of order: when it matters, read the
 * parcel again with `deliveries()->find($event->code)`.
 */
readonly class DeliveryStatusUpdated
{
    /**
     * @param  ?DeliveryStatus  $status  null when Sendit uses a status this package does not know: see $payload
     * @param  ?ReturnStatus  $returnStatus  only when the return moved
     * @param  string  $lastActionAt  Sendit's own "YYYY-MM-DD HH:MM:SS", which names no time zone
     * @param  array<string, mixed>  $payload  everything Sendit sent
     */
    public function __construct(
        public string $code,
        public ?DeliveryStatus $status,
        public ?DeliveryStatus $previousStatus,
        public ?ReturnStatus $returnStatus,
        public string $lastActionAt,
        public ?string $message,
        public ?string $eventId,
        public array $payload,
    ) {}

    /** @param  array<string, mixed>  $payload */
    public static function fromPayload(array $payload, ?string $eventId): self
    {
        $text = fn (string $key): ?string => is_string($payload[$key] ?? null) ? $payload[$key] : null;

        return new self(
            code: (string) $text('code'),
            status: DeliveryStatus::tryFrom((string) $text('newStatus')),
            previousStatus: DeliveryStatus::tryFrom((string) $text('oldStatus')),
            returnStatus: ReturnStatus::tryFrom((string) $text('statusReturn')),
            lastActionAt: (string) $text('lastActionAt'),
            message: $text('message'),
            eventId: $eventId,
            payload: $payload,
        );
    }
}
