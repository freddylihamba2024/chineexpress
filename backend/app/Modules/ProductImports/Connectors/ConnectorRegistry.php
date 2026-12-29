<?php

namespace App\Modules\ProductImports\Connectors;

final class ConnectorRegistry
{
    /** @param list<ProductConnector> $connectors */
    public function __construct(private readonly array $connectors = [])
    {
    }

    public function for(string $platformCode): ?ProductConnector
    {
        foreach ($this->connectors as $connector) {
            if ($connector->platformCode() === $platformCode) {
                return $connector;
            }
        }

        return null;
    }
}
