<?php

declare(strict_types=1);

namespace Medox\Sendit\Tests\Feature;

use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Medox\Sendit\Exceptions\AuthenticationException;
use Medox\Sendit\Exceptions\ConflictException;
use Medox\Sendit\Exceptions\NotFoundException;
use Medox\Sendit\Exceptions\RateLimitException;
use Medox\Sendit\Exceptions\SenditException;
use Medox\Sendit\Exceptions\ValidationException;
use Medox\Sendit\Facades\Sendit;
use Medox\Sendit\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class ClientTest extends TestCase
{
    public function test_it_signs_in_once_and_reuses_the_token(): void
    {
        Http::fake([self::API.'login' => Http::response($this->loginBody()), '*' => Http::response(['success' => true, 'data' => []])]);

        Sendit::deliveries()->statuses();
        Sendit::deliveries()->statuses();

        Http::assertSentCount(3);
        Http::assertSent(fn (Request $r) => $r->url() === self::API.'login' && $r->data() === ['public_key' => 'public-test', 'secret_key' => 'secret-test']);
        Http::assertSent(fn (Request $r) => $r->url() === self::API.'all-status-deliveries' && $r->hasHeader('Authorization', 'Bearer token-1') && $r->hasHeader('Accept', 'application/json'));
    }

    public function test_the_kept_token_is_encrypted(): void
    {
        Http::fake([self::API.'login' => Http::response($this->loginBody())]);
        $written = [];
        Event::listen(function (KeyWritten $event) use (&$written) {
            $written[] = $event->key.$event->value;
        });

        $this->assertSame('token-1', Sendit::client()->login());
        $this->assertCount(1, $written);
        $this->assertStringNotContainsString('token-1', $written[0]);
        $this->assertStringNotContainsString('secret-test', $written[0]);
    }

    public function test_an_expired_token_is_renewed_and_the_call_sent_again_once(): void
    {
        Http::fake([
            self::API.'login' => Http::sequence()->push($this->loginBody('old'))->push($this->loginBody('new')),
            self::API.'deliveries/D1' => Http::sequence()->push(['message' => 'Non authentifié'], 403)->push(['success' => true, 'data' => ['code' => 'D1']]),
        ]);

        $this->assertSame('D1', Sendit::deliveries()->find('D1')['code']);
        Http::assertSentCount(4);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer new'));
    }

    public function test_a_token_refused_twice_stops_there(): void
    {
        Http::fake([self::API.'login' => Http::response($this->loginBody()), '*' => Http::response(['message' => 'Non authentifié'], 403)]);

        try {
            Sendit::deliveries()->find('D1');
            $this->fail('No exception.');
        } catch (AuthenticationException) {
            Http::assertSentCount(4);
        }
    }

    public function test_another_403_does_not_sign_in_again(): void
    {
        Http::fake([self::API.'login' => Http::response($this->loginBody()), '*' => Http::response(['message' => 'Utilisateur inactif'], 403)]);

        try {
            Sendit::deliveries()->find('D1');
            $this->fail('No exception.');
        } catch (AuthenticationException $e) {
            $this->assertSame('Utilisateur inactif', $e->getMessage());
            Http::assertSentCount(2);
        }
    }

    public function test_missing_keys_are_said_without_calling_sendit(): void
    {
        config(['sendit.secret_key' => null]);
        Http::fake();

        try {
            Sendit::deliveries()->statuses();
            $this->fail('No exception.');
        } catch (AuthenticationException $e) {
            $this->assertStringContainsString('SENDIT_SECRET_KEY', $e->getMessage());
            Http::assertNothingSent();
        }
    }

    /** @return array<string, array{int, mixed, class-string}> */
    public static function refusals(): array
    {
        $no = ['success' => false, 'message' => 'Non'];

        return [
            '2xx refusal 250' => [250, $no, ValidationException::class],
            '2xx refusal 252' => [252, $no, ValidationException::class],
            '2xx refusal 255' => [255, $no, ValidationException::class],
            '422' => [422, $no, ValidationException::class],
            '404' => [404, $no, NotFoundException::class],
            '409' => [409, $no, ConflictException::class],
            '429 as a page' => [429, '<html>', RateLimitException::class],
            '500' => [500, ['message' => 'Erreur'], SenditException::class],
            '503 as a page' => [503, '<html>', SenditException::class],
            '200 as a page' => [200, '<html>', SenditException::class],
            '302' => [302, '', SenditException::class],
        ];
    }

    #[DataProvider('refusals')]
    public function test_refusals_become_exceptions(int $status, mixed $body, string $exception): void
    {
        Http::fake([self::API.'login' => Http::response($this->loginBody()), '*' => Http::response($body, $status)]);

        try {
            Sendit::deliveries()->find('D1');
            $this->fail('No exception.');
        } catch (SenditException $e) {
            $this->assertSame($exception, $e::class);
            $this->assertSame($status, $e->status);
        }
    }

    public function test_a_bot_protection_page_is_not_taken_for_a_refused_account(): void
    {
        Http::fake([self::API.'login' => Http::response('<title>Just a moment...</title>', 403)]);

        try {
            Sendit::deliveries()->statuses();
            $this->fail('No exception.');
        } catch (SenditException $e) {
            $this->assertNotInstanceOf(AuthenticationException::class, $e);
        }
    }

    public function test_a_timeout_is_not_retried(): void
    {
        $calls = 0;
        Http::fake([self::API.'login' => Http::response($this->loginBody()), '*' => function () use (&$calls) {
            $calls++;
            throw new ConnectionException('timed out');
        }]);

        try {
            Sendit::pickups()->create(['name' => 'Shop']);
            $this->fail('No exception.');
        } catch (SenditException $e) {
            $this->assertNull($e->status);
            $this->assertSame(1, $calls);
        }
    }
}
