<?php

declare(strict_types=1);

namespace ContractSniffer\Contract;

final class HttpResponseSample
{
    public string $method {
        set => strtoupper(trim($value));
    }

    public string $path {
        set => '/' . ltrim(trim($value), '/');
    }

    public bool $isSuccess {
        get => $this->statusCode >= 200 && $this->statusCode < 300;
    }

    public string $contentType {
        get {
            $found = array_find(
                array_keys($this->headers),
                static fn (string $name): bool => strtolower(trim($name)) === 'content-type'
            );
            return $found !== null ? trim((string) $this->headers[$found]) : '';
        }
    }

    public string $mediaType {
        get => strtolower(trim(explode(';', $this->contentType)[0]));
    }

    public function __construct(
        string $method,
        string $path,
        public private(set) int $statusCode,
        public private(set) array $headers = [],
        public private(set) mixed $body = null,
    ) {
        $this->method = $method;
        $this->path = $path;
    }

    public static function fromArray(array $data): self
    {
        $headers = [];
        if (isset($data['headers']) && is_array($data['headers'])) {
            foreach ($data['headers'] as $k => $v) {
                $headers[trim((string) $k)] = trim((string) $v);
            }
        }

        return new self(
            method: (string) ($data['method'] ?? 'GET'),
            path: (string) ($data['path'] ?? '/'),
            statusCode: (int) ($data['status'] ?? 200),
            headers: $headers,
            body: $data['body'] ?? null,
        );
    }
}
