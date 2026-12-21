<?php

declare(strict_types=1);

namespace Imazeo\Http;

final class TransportConfig
{
    public function __construct(
        public readonly string $apiKey,
        public readonly string $baseUrl,
        public readonly string $apiVersion,
        public readonly int $timeoutMs,
        public readonly string $userAgent,
    ) {
    }
}
