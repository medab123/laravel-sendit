<?php

declare(strict_types=1);

namespace Medox\Sendit;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\Response;
use Medox\Sendit\Exceptions\AuthenticationException;
use Medox\Sendit\Exceptions\SenditException;

/**
 * Talks to Sendit: signs in, keeps the token, and turns every refusal into an exception.
 *
 * Nothing is retried on its own, except a call refused because the token had expired: after a
 * timeout Sendit may have created the parcel already, and a second try would create it twice.
 */
class SenditClient
{
    /** Tokens last 7 days; ours is renewed a day early. */
    private const TOKEN_SECONDS = 6 * 86400;

    private const TOKEN_REFUSED = 'Non authentifié';

    public function __construct(
        private readonly Http $http,
        private readonly Cache $cache,
        private readonly Encrypter $encrypter,
        private readonly string $baseUrl,
        private readonly string $publicKey,
        #[\SensitiveParameter] private readonly string $secretKey,
        private readonly int $timeout = 20,
    ) {}

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = []): array
    {
        return $this->call('GET', $path, ['query' => array_filter($query, fn ($value) => $value !== null)]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function post(string $path, array $data = []): array
    {
        return $this->call('POST', $path, ['json' => $data]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function put(string $path, array $data = []): array
    {
        return $this->call('PUT', $path, ['json' => $data]);
    }

    /** @return array<string, mixed> */
    public function delete(string $path): array
    {
        return $this->call('DELETE', $path);
    }

    /** Signs in again, whatever token is kept. */
    public function login(): string
    {
        if ($this->publicKey === '' || $this->secretKey === '') {
            throw new AuthenticationException('Set SENDIT_PUBLIC_KEY and SENDIT_SECRET_KEY to use Sendit.');
        }

        $body = $this->read($this->send('POST', 'login', ['json' => [
            'public_key' => $this->publicKey,
            'secret_key' => $this->secretKey,
        ]]));

        $token = $body['data']['token'] ?? null;
        if (! is_string($token) || $token === '') {
            throw new AuthenticationException('Sendit accepted the keys but gave no token.');
        }
        $this->cache->put($this->tokenKey(), $this->encrypter->encrypt($token), self::TOKEN_SECONDS);

        return $token;
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    private function call(string $method, string $path, array $options = []): array
    {
        $response = $this->send($method, $path, $options, $this->keptToken() ?? $this->login());

        if ($response->status() === 403 && $response->json('message') === self::TOKEN_REFUSED) {
            $response = $this->send($method, $path, $options, $this->login());
        }

        return $this->read($response);
    }

    /** @param  array<string, mixed>  $options */
    private function send(string $method, string $path, array $options, ?string $token = null): Response
    {
        $request = $this->http->baseUrl(rtrim($this->baseUrl, '/'))
            ->acceptJson()
            ->withoutRedirecting()
            ->timeout($this->timeout);
        if ($token !== null) {
            $request->withToken($token);
        }

        try {
            return $request->send($method, ltrim($path, '/'), $options);
        } catch (ConnectionException $e) {
            throw new SenditException('Sendit did not answer: '.$e->getMessage(), previous: $e);
        }
    }

    /** @return array<string, mixed> */
    private function read(Response $response): array
    {
        $body = $response->json();

        // Some refusals come with a 2xx code (250, 251, 252, 255): `success` decides.
        if (! $response->successful() || ! is_array($body) || ($body['success'] ?? true) === false) {
            throw SenditException::fromResponse($response->status(), is_array($body) ? $body : null);
        }

        return $body;
    }

    private function keptToken(): ?string
    {
        $kept = $this->cache->get($this->tokenKey());
        if (! is_string($kept)) {
            return null;
        }

        try {
            return $this->encrypter->decrypt($kept);
        } catch (DecryptException) {
            return null; // The application key changed.
        }
    }

    private function tokenKey(): string
    {
        return 'sendit:token:'.hash('sha256', $this->baseUrl.'|'.$this->publicKey.'|'.$this->secretKey);
    }
}
