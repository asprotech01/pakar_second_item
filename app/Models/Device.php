<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Device extends Model
{
    public const SOURCE_LEGACY = 'legacy';

    public const SOURCE_MOBILE_API = 'mobile_api';

    public const SOURCE_GEMINI = 'gemini';

    public const SOURCE_MANUAL = 'manual';

    protected $fillable = [
        'mobile_api_id',
        'catalog_key',
        'data_source',
        'name',
        'manufacturer_name',
        'device_type',
        'model_numbers',
        'colors',
        'storage',
        'screen_resolution',
        'weight',
        'thickness',
        'release_date',
        'camera',
        'battery_capacity',
        'hardware',
        'image_url',
        'specification_sources',
        'capabilities',
        'specifications_verified_at',
    ];

    protected function casts(): array
    {
        return [
            'model_numbers' => 'json',
            'colors' => 'json',
            'storage' => 'json',
            'screen_resolution' => 'json',
            'weight' => 'json',
            'thickness' => 'json',
            'release_date' => 'json',
            'camera' => 'json',
            'battery_capacity' => 'json',
            'hardware' => 'json',
            'specification_sources' => 'array',
            'capabilities' => 'array',
            'specifications_verified_at' => 'datetime',
        ];
    }

    public function marketValues(): HasMany
    {
        return $this->hasMany(MarketValue::class);
    }

    /**
     * @return list<string>
     */
    public function storageVariants(): array
    {
        $storageValues = is_array($this->storage)
            ? collect($this->storage)->flatten()->all()
            : (is_string($this->storage) ? [$this->storage] : []);

        return collect($storageValues)
            ->filter(fn ($value): bool => is_string($value) || is_numeric($value))
            ->flatMap(fn ($value): array => explode(',', (string) $value))
            ->map(fn (string $variant): string => trim($variant))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function isAiGenerated(): bool
    {
        return $this->data_source === self::SOURCE_GEMINI;
    }

    public function hasVerifiedSpecifications(): bool
    {
        return $this->specifications_verified_at !== null;
    }

    public function supportsCapability(string $capability): ?bool
    {
        $value = data_get($this->capabilities, $capability);

        return is_bool($value) ? $value : null;
    }
}
