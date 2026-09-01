<?php

namespace App\Services;

class TaxResult
{
    public function __construct(
        public float $subtotal,
        public float $discountAmount,
        public float $subtotalAfterDiscount,
        public float $vatRate,
        public float $vatAmount,
        public float $whtRate,
        public float $whtAmount,
        public float $total,
    ) {}

    public function toArray(): array
    {
        return [
            'subtotal'                => $this->subtotal,
            'discount_amount'         => $this->discountAmount,
            'subtotal_after_discount' => $this->subtotalAfterDiscount,
            'vat_rate'                => $this->vatRate,
            'vat_amount'              => $this->vatAmount,
            'wht_rate'                => $this->whtRate,
            'wht_amount'              => $this->whtAmount,
            'total'                   => $this->total,
        ];
    }
}
