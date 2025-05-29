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
}
