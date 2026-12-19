<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use HasUuids;

    protected $fillable = [
        'company_id',
        'name',
        'name_en',
        'description',
        'unit',
        'unit_price',
        'currency',
        'default_wht_rate',
    ];

    protected $casts = [
        'unit_price' => 'decimal:4',
        'default_wht_rate' => 'decimal:2',
    ];

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
