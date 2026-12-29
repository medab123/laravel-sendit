<?php

declare(strict_types=1);

namespace Medox\Sendit\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use Medox\Sendit\Enums\DeliveryStatus;
use Medox\Sendit\Enums\ReturnStatus;
use Medox\Sendit\Events\DeliveryStatusUpdated;
use Medox\Sendit\Tests\TestCase;
use RuntimeException;

class WebhookTest extends TestCase
{
    /** @param  array<string, mixed>  $change */
    private function notice(array $change = [], ?string $signature = null, string $id = 'evt-1'): TestResponse
    {
        $body = json_encode([...[
            'event' => 'delivery.status.update', 'code' => 'D1', 'oldStatus' => 'DELIVERING', 'newStatus' => 'DELIVERED',
            'lastActionAt' => '2026-12-15 14:32:10', 'message' => 'Livré à la cliente',
        ], ...$change], JSON_UNESCAPED_UNICODE);

        return $this->call('POST', '/sendit/webhook', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SENDIT_SIGNATURE' => $signature ?? hash_hmac('sha256', $body, 'secret-test'),
            'HTTP_X_SENDIT_EVENT_ID' => $id,
        ], content: $body);
    }

    public function test_a_signed_notice_becomes_an_event_once(): void
    {
        Event::fake([DeliveryStatusUpdated::class]);

        $this->notice()->assertNoContent();
        $this->notice()->assertNoContent();

        Event::assertDispatchedTimes(DeliveryStatusUpdated::class, 1);
        Event::assertDispatched(fn (DeliveryStatusUpdated $e) => $e->code === 'D1' && $e->status === DeliveryStatus::Delivered
            && $e->previousStatus === DeliveryStatus::Delivering && $e->returnStatus === null && $e->message === 'Livré à la cliente' && $e->eventId === 'evt-1');
    }

    public function test_a_wrong_or_missing_signature_is_refused(): void
    {
        Event::fake([DeliveryStatusUpdated::class]);

        $this->notice(signature: str_repeat('0', 64))->assertUnauthorized();
        $this->notice(signature: '')->assertUnauthorized();

        Event::assertNotDispatched(DeliveryStatusUpdated::class);
    }

    public function test_without_a_secret_key_nothing_is_accepted(): void
    {
        config(['sendit.secret_key' => null]);
        $this->notice(signature: hash_hmac('sha256', '', ''))->assertServerError();
    }

    public function test_a_notice_that_failed_is_handled_when_sendit_sends_it_again(): void
    {
        $calls = 0;
        Event::listen(DeliveryStatusUpdated::class, function () use (&$calls) {
            if (++$calls === 1) {
                throw new RuntimeException('database down');
            }
        });

        $this->notice()->assertServerError();
        $this->notice()->assertNoContent();
        $this->notice()->assertNoContent();

        $this->assertSame(2, $calls);
    }

    public function test_statuses_it_does_not_know_and_returns(): void
    {
        Event::fake([DeliveryStatusUpdated::class]);

        $this->notice(['newStatus' => 'ON_THE_MOON', 'statusReturn' => 'RETURN_WAREHOUSE'])->assertNoContent();

        Event::assertDispatched(fn (DeliveryStatusUpdated $e) => $e->status === null && $e->payload['newStatus'] === 'ON_THE_MOON' && $e->returnStatus === ReturnStatus::Warehouse);
    }

    public function test_other_notices_are_accepted_and_ignored(): void
    {
        Event::fake([DeliveryStatusUpdated::class]);

        $this->notice(['event' => 'invoice.created'])->assertNoContent();
        $this->notice(['code' => null])->assertUnprocessable();

        Event::assertNotDispatched(DeliveryStatusUpdated::class);
    }
}
