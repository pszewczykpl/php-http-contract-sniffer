<?php

declare(strict_types=1);

namespace ContractSniffer\Contract;

final class HttpResponseSample
{
    public string $method {
        set => strtoupper(trim($value));
    }
}
