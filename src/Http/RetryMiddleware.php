<?php

declare(strict_types=1);

namespace Histats\Http;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;

class RetryMiddleware
{
    private int $retryCount = 0;

    public function __construct(
        private int $maxRetries = 3,
        private int $delayMs = 1000
    ) {}

    public function __invoke(callable $handler): callable
    {
        return function (Request $request, array $options) use ($handler) {
            return $this->retry($handler, $request, $options, 0);
        };
    }

    private function retry(callable $handler, Request $request, array $options, int $attempt): mixed
    {
        return $handler($request, $options)->then(
            function (Response $response) {
                $this->retryCount = 0;
                return $response;
            },
            function ($reason) use ($handler, $request, $options, $attempt) {
                if ($attempt >= $this->maxRetries) {
                    $this->retryCount = $attempt;
                    throw $reason;
                }

                if ($this->shouldRetry($reason)) {
                    $this->retryCount = $attempt + 1;
                    $delay = $this->calculateDelay($attempt);
                    usleep($delay * 1000);
                    return $this->retry($handler, $request, $options, $attempt + 1);
                }

                throw $reason;
            }
        );
    }

    private function shouldRetry($reason): bool
    {
        if ($reason instanceof ConnectException) {
            return true;
        }

        if ($reason instanceof RequestException) {
            $response = $reason->getResponse();
            if ($response) {
                $statusCode = $response->getStatusCode();
                return in_array($statusCode, [429, 500, 502, 503, 504]);
            }
        }

        return false;
    }

    private function calculateDelay(int $attempt): int
    {
        return $this->delayMs * (2 ** $attempt);
    }

    public function getRetryCount(): int
    {
        return $this->retryCount;
    }
}
