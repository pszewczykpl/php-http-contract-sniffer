<?php

declare(strict_types=1);

namespace ContractSniffer\Contract;

final class EndpointContract
{
    public string $method {
        set => strtoupper(trim($value));
    }

    public string $path {
        set => '/' . ltrim(trim($value), '/');
    }

    public string $signature {
        get => $this->method . ' ' . $this->path;
    }

    /**
     * @param array<string, mixed> $responses
     * @param array<string, mixed> $requestBodySchema
     */
    public function __construct(
        string $method,
        string $path,
        public private(set) array $responses = [],
        public private(set) array $requestBodySchema = [],
    ) {
        $this->method = $method;
        $this->path = $path;
    }
}
