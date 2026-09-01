<?php

namespace App\Services;

class TaxCalculationInput
{
    public function __construct(
        public array $items,
        public string $discountType = 'none',
        public float $discountValue = 0,
        public float $vatRate = 7.0,
        public bool $vatIncluded = false,
        public float $whtRate = 0,
    ) {}
}
