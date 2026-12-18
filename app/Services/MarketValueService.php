<?php

namespace App\Services;

use App\Models\Device;
use App\Models\MarketValue;

class MarketValueService
{
    public function forDevice(
        Device $device,
        ?string $storageVariant = null,
        ?string $condition = null
    ): ?MarketValue {
        return $this->findForDevice(
            $device,
            $storageVariant,
            $condition,
            false
        );
    }

    public function forAssessment(
        Device $device,
        ?string $storageVariant = null,
        ?string $condition = null
    ): ?MarketValue {
        return $this->findForDevice(
            $device,
            $storageVariant,
            $condition,
            true
        );
    }

    private function findForDevice(
        Device $device,
        ?string $storageVariant,
        ?string $condition,
        bool $requireGenericStorageWhenUnspecified
    ): ?MarketValue {
        return $device->marketValues()
            ->when(
                $storageVariant !== null,
                fn ($query) => $query->where(
                    fn ($query) => $query
                        ->where('storage_variant', $storageVariant)
                        ->orWhereNull('storage_variant')
                )
            )
            ->when(
                $requireGenericStorageWhenUnspecified && $storageVariant === null,
                fn ($query) => $query->whereNull('storage_variant')
            )
            ->when(
                $condition !== null,
                fn ($query) => $query->where(
                    fn ($query) => $query
                        ->where('condition', $condition)
                        ->orWhereNull('condition')
                )
            )
            ->get()
            ->filter(
                fn (MarketValue $value) => $this->isUsable($value)
            )
            ->sort(function (
                MarketValue $left,
                MarketValue $right
            ) use ($storageVariant, $condition): int {
                $leftScore = $this->matchScore(
                    $left,
                    $storageVariant,
                    $condition
                );

                $rightScore = $this->matchScore(
                    $right,
                    $storageVariant,
                    $condition
                );

                if ($leftScore !== $rightScore) {
                    return $rightScore <=> $leftScore;
                }

                $leftQuality = $this->sourceScore($left);
                $rightQuality = $this->sourceScore($right);

                if ($leftQuality !== $rightQuality) {
                    return $rightQuality <=> $leftQuality;
                }

                $leftDate = $left->observed_at
                    ?? $left->created_at;

                $rightDate = $right->observed_at
                    ?? $right->created_at;

                return (
                    ($rightDate?->timestamp ?? 0)
                    <=>
                    ($leftDate?->timestamp ?? 0)
                ) ?: ($right->id <=> $left->id);
            })
            ->first();
    }

    public function isUsable(MarketValue $marketValue): bool
    {
        if ($marketValue->isExpired()) {
            return false;
        }

        if (
            $marketValue->market_price_min <= 0
            || $marketValue->market_price_max
                < $marketValue->market_price_min
        ) {
            return false;
        }

        if ($marketValue->isAiGenerated()) {
            return $marketValue->expires_at !== null;
        }

        if ($marketValue->observed_at !== null) {
            $maxAgeDays = (int) config(
                'purchase_economics.market_value_max_age_days',
                60
            );

            return $marketValue->observed_at->gte(
                now()->subDays($maxAgeDays)
            );
        }

        return true;
    }

    private function sourceScore(
        MarketValue $marketValue
    ): int {
        if ($marketValue->isAiGenerated()) {
            return 1;
        }

        if ($marketValue->observed_at !== null) {
            return 2;
        }

        return 0;
    }

    private function matchScore(
        MarketValue $marketValue,
        ?string $storageVariant,
        ?string $condition
    ): int {
        $score = 0;

        foreach ([
            [$marketValue->storage_variant, $storageVariant],
            [$marketValue->condition, $condition],
        ] as [$value, $requested]) {
            if ($requested !== null && $value === $requested) {
                $score += 2;
            } elseif ($value === null) {
                $score++;
            }
        }

        return $score;
    }
}
