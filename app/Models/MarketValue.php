<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketValue extends Model
{
    public const SOURCE_LEGACY = 'legacy';

    public const SOURCE_GEMINI = 'gemini';

    public const SOURCE_MANUAL = 'manual';

    protected $fillable = [
        'device_id',
        'storage_variant',
        'condition',
        'market_price_min',
        'market_price_max',
        'source',
        'observed_at',
        'data_source',
        'source_references',
        'sample_count',
        'valuation_method',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'market_price_min' => 'decimal:2',
            'market_price_max' => 'decimal:2',
            'observed_at' => 'datetime',
            'source_references' => 'array',
            'sample_count' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->isPast();
    }

    public function hasSourceReferences(): bool
    {
        return ! empty($this->source_references);
    }

    public function isAiGenerated(): bool
    {
        return $this->data_source === self::SOURCE_GEMINI;
    }
}
