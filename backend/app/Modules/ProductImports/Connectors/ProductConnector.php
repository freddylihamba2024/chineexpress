<?php

namespace App\Modules\ProductImports\Connectors;

/**
 * Extraction automatique depuis une plateforme. Aucune n'est branchée aujourd'hui : Alibaba et 1688
 * exigent un accès API officiel. Pour en ajouter une, implémenter cette interface et l'inscrire
 * dans ConnectorRegistry.
 */
interface ProductConnector
{
    /** Code de external_platforms. */
    public function platformCode(): string;

    /**
     * @return array{title: string, price: ?string, currency: ?string, minimum_order_quantity: ?int} Données brutes, relues ensuite par l'équipe
     */
    public function fetch(string $url): array;
}
