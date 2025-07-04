<?php

declare(strict_types=1);

namespace ContractSniffer\Enum;

enum ChangeKind: string
{
    case BREAKING = 'breaking';
    case NON_BREAKING = 'non_breaking';
}
