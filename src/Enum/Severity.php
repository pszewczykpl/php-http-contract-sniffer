<?php

declare(strict_types=1);

namespace ContractSniffer\Enum;

enum Severity: string
{
    case ERROR = 'error';
    case WARNING = 'warning';
}
