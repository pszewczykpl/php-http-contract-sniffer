<?php

declare(strict_types=1);

use ContractSniffer\Contract\EndpointContract;
use ContractSniffer\Contract\HttpResponseSample;

return [
    'endpoint contract property hooks normalize method and path' => static function (): void {
        $endpoint = new EndpointContract(' post ', 'v1/orders');
        Assertions::assertEquals('POST', $endpoint->method);
        Assertions::assertEquals('/v1/orders', $endpoint->path);
        Assertions::assertEquals('POST /v1/orders', $endpoint->signature);
    },
