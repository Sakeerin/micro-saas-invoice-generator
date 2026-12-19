<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Per-company cache for the invoice list page.
 *
 * Uses a version number in the cache key instead of cache tags, so it works
 * with every cache store (database, file, redis). Bumping the version makes
 * all cached pages for that company unreachable; they expire on their own.
 */
class InvoiceListCache
{
    private const TTL_SECONDS = 60;

    /**
     * @template TValue
     *
     * @param  array<string, mixed>  $params
     * @param  Closure(): TValue  $callback
     * @return TValue
     */
    public static function remember(string $companyId, array $params, Closure $callback): mixed
    {
        $key = sprintf(
            'invoice_list.%s.v%d.%s',
            $companyId,
            self::version($companyId),
            md5((string) json_encode($params)),
        );

        return Cache::remember($key, self::TTL_SECONDS, $callback);
    }

    public static function flush(string $companyId): void
    {
        // Seed with the current time so a lost version key never brings back old pages
        Cache::add(self::versionKey($companyId), time());
        Cache::increment(self::versionKey($companyId));
    }

    private static function version(string $companyId): int
    {
        return (int) Cache::rememberForever(self::versionKey($companyId), fn () => time());
    }

    private static function versionKey(string $companyId): string
    {
        return "invoice_list_version.{$companyId}";
    }
}
