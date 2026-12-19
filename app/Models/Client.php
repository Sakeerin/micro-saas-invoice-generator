<?php

namespace App\Models;

use App\Support\InvoiceListCache;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'company_id',
        'name',
        'name_en',
        'address',
        'address_en',
        'tax_id',
        'contact_name',
        'contact_email',
        'contact_phone',
        'default_currency',
        'notes',
    ];

    protected static function booted(): void
    {
        // The invoice list caches clients for its filter and shows client names
        static::saved(fn (Client $client) => InvoiceListCache::flush($client->company_id));
        static::deleted(fn (Client $client) => InvoiceListCache::flush($client->company_id));
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
