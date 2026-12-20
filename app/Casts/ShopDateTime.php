<?php

declare(strict_types=1);

namespace App\Casts;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * 日時を DB には UTC で入れ、読み出すときは店のタイムゾーン（config('shop.timezone')）にする。
 * 時刻の付いていない文字列（'2026-12-23 14:00' など）は、店のタイムゾーンの時刻として扱う。
 *
 * @implements CastsAttributes<CarbonImmutable, CarbonImmutable|DateTimeInterface|string>
 */
class ShopDateTime implements CastsAttributes
{
    private const STORAGE_FORMAT = 'Y-m-d H:i:s';

    public function get(Model $model, string $key, mixed $value, array $attributes): ?CarbonImmutable
    {
        if ($value === null) {
            return null;
        }

        return CarbonImmutable::createFromFormat(self::STORAGE_FORMAT, (string) $value, 'UTC')
            ->setTimezone(config('shop.timezone'));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return self::toUtc($value)->format(self::STORAGE_FORMAT);
    }

    /** DB の値や検索条件にそろえるため、UTC の日時にする */
    public static function toUtc(CarbonImmutable|DateTimeInterface|string $value): CarbonImmutable
    {
        $dateTime = is_string($value)
            ? CarbonImmutable::parse($value, config('shop.timezone'))
            : CarbonImmutable::instance($value);

        return $dateTime->utc();
    }
}
