<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AppSetting extends Model
{
    protected $table = 'app_settings';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    public const CREATED_AT = null;

    protected $fillable = [
        'key',
        'value',
    ];

    public static function defaults(): array
    {
        return [
            'business_name' => "Junior's Laundry Cafe",
            'business_phone' => '',
            'business_address' => '',
            'laundry_max_kg_per_load' => '8',
            'receipt_footer' => "Thank you for choosing Junior's Laundry Cafe!",
        ];
    }

    public static function allMap(): array
    {
        $defaults = self::defaults();

        try {
            if (!Schema::hasTable('app_settings')) {
                return $defaults;
            }

            $stored = self::query()
                ->pluck('value', 'key')
                ->all();

            return array_merge($defaults, $stored);
        } catch (Throwable) {
            return $defaults;
        }
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $map = self::allMap();

        return $map[$key] ?? $default;
    }

    public static function setMany(array $pairs): void
    {
        $now = now();

        foreach ($pairs as $key => $value) {
            self::query()->updateOrInsert(
                ['key' => (string) $key],
                [
                    'value' => $value === null ? null : (string) $value,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
