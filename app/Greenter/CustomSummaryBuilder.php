<?php

declare(strict_types=1);

namespace App\Greenter;

use Greenter\Builder\BuilderInterface;
use Greenter\Model\DocumentInterface;
use Greenter\Xml\Builder\SummaryBuilder;
use Twig\Loader\FilesystemLoader;

/**
 * Custom SummaryBuilder que usa una plantilla personalizada con el fix
 * para el error SUNAT 2992: "Tasa del tributo faltante para código 1000".
 *
 * SUNAT ahora exige <cbc:Percent> dentro de <cac:TaxCategory> en el
 * Resumen Diario. La plantilla original de Greenter no lo incluye.
 *
 * Esta clase antepone el directorio resources/greenter/templates/ al loader
 * de Twig, de modo que nuestra plantilla summary.xml.twig tiene prioridad
 * sobre la del vendor, sin modificar archivos del vendor.
 */
class CustomSummaryBuilder extends SummaryBuilder implements BuilderInterface
{
    public function __construct(array $options = [])
    {
        parent::__construct($options);

        $loader = $this->twig->getLoader();

        if ($loader instanceof FilesystemLoader) {
            $customPath = resource_path('greenter/templates');
            $loader->prependPath($customPath);
        }
    }
}
