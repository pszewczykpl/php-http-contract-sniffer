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
}
