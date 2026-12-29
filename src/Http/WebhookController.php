<?php

declare(strict_types=1);

namespace Medox\Sendit\Http;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Medox\Sendit\Events\DeliveryStatusUpdated;

/**
 * Receives Sendit's notices. Sendit tries again on 5xx, 408 and 429, and gives up on any other 4xx,
 * so a failing listener must end in a 5xx and a notice already handled in a 2xx.
 */
class WebhookController
{
    /** Longer than Sendit keeps trying (about 1 h 15). */
    private const REMEMBER_SECONDS = 86400;

    private const LOCK_SECONDS = 120;

    public function __construct(
        private readonly CacheFactory $cache,
        private readonly Dispatcher $events,
    ) {}

    public function __invoke(Request $request): Response
    {
        $secret = (string) config('sendit.secret_key');
        abort_if($secret === '', 500, 'SENDIT_SECRET_KEY is not set.');

        $body = $request->getContent();
        $signature = (string) $request->header('X-Sendit-Signature');
        abort_unless(hash_equals(hash_hmac('sha256', $body, $secret), $signature), 401, 'Wrong signature.');

        $payload = json_decode($body, true);
        abort_unless(is_array($payload) && is_string($payload['code'] ?? null), 422, 'Not a parcel notice.');

        // Another kind of notice, added by Sendit later: nothing to do, and nothing to send again.
        if (($payload['event'] ?? null) !== 'delivery.status.update') {
            return response()->noContent();
        }

        $eventId = $request->header('X-Sendit-Event-Id');
        // The event id is not covered by the signature, so the body is part of the key.
        $key = 'sendit:webhook:'.hash('sha256', $eventId.'|'.$body);
        $cache = $this->cache->store(config('sendit.cache_store'));

        $lock = $cache->lock($key.':lock', self::LOCK_SECONDS);
        abort_unless($lock->get(), 503, 'Still handling this notice.');

        try {
            if (! $cache->has($key)) {
                $this->events->dispatch(DeliveryStatusUpdated::fromPayload($payload, $eventId));
                $cache->put($key, true, self::REMEMBER_SECONDS);
            }
        } finally {
            $lock->release();
        }

        return response()->noContent();
    }
}
