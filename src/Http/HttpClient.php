<?php

declare(strict_types=1);

namespace Histats\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Cookie\FileCookieJar;
use GuzzleHttp\HandlerStack;
use Histats\Config;
use Histats\Exception\NetworkException;
use Histats\Exception\TimeoutException;
use Psr\Http\Message\ResponseInterface;

class HttpClient
{
    private Client $client;
    private CookieJar $cookieJar;

    public function __construct(private Config $config)
    {
        $this->cookieJar = $config->cookieFile
            ? new FileCookieJar($config->cookieFile, true)
            : new CookieJar();

        $stack = HandlerStack::create();
        $stack->push(new RetryMiddleware($config->retryAttempts, $config->retryDelay));

        $this->client = new Client([
            'handler' => $stack,
            'cookies' => $this->cookieJar,
            'timeout' => $config->timeout,
            'headers' => [
                'User-Agent' => $config->userAgent,
            ],
        ]);
    }

    public function get(string $url, array $options = []): ResponseInterface
    {
        try {
            return $this->client->get($url, $options);
        } catch (\GuzzleHttp\Exception\ConnectException $e) {
            if (str_contains($e->getMessage(), 'timed out')) {
                throw new TimeoutException('Request timed out: ' . $e->getMessage(), 0, $e);
            }
            throw new NetworkException('Network error: ' . $e->getMessage(), 0, $e);
        }
    }

    public function post(string $url, array $options = []): ResponseInterface
    {
        try {
            return $this->client->post($url, $options);
        } catch (\GuzzleHttp\Exception\ConnectException $e) {
            if (str_contains($e->getMessage(), 'timed out')) {
                throw new TimeoutException('Request timed out: ' . $e->getMessage(), 0, $e);
            }
            throw new NetworkException('Network error: ' . $e->getMessage(), 0, $e);
        }
    }

    public function getCookieJar(): CookieJar
    {
        return $this->cookieJar;
    }

    public function getCookies(): array
    {
        return $this->cookieJar->toArray();
    }
}
