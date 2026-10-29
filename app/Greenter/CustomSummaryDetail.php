<?php

declare(strict_types=1);

namespace App\Greenter;

use Greenter\Model\Summary\SummaryDetail;

/**
 * Custom SummaryDetail que agrega tasaIgv y tasaIvap dinámicas.
 *
 * Estas propiedades se usan en la plantilla summary.xml.twig personalizada
 * para generar <cbc:Percent> con el valor correcto según el régimen
 * tributario de la empresa (Ley N° 32387 - MYPE RHT).
 */
class CustomSummaryDetail extends SummaryDetail
{
    private float $tasaIgv = 18.00;
    private float $tasaIvap = 4.00;

    public function getTasaIgv(): float
    {
        return $this->tasaIgv;
    }

    public function setTasaIgv(float $tasaIgv): self
    {
        $this->tasaIgv = $tasaIgv;
        return $this;
    }

    public function getTasaIvap(): float
    {
        return $this->tasaIvap;
    }

    public function setTasaIvap(float $tasaIvap): self
    {
        $this->tasaIvap = $tasaIvap;
        return $this;
    }
}
