<?php

namespace App\Services\AI;

use App\Models\Device;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DeviceCatalogRefreshService
{
    public function __construct(
        private readonly AiDeviceCatalogService $catalog
    ) {}

    public function refresh(Device $device): array
    {
        $lock = Cache::lock(
            'device_catalog_refresh:' . $device->id,
            240
        );

        if (! $lock->get()) {
            return [
                'status' => 'unavailable',
                'reason' => 'refresh_in_progress',
            ];
        }

        try {
            return $this->refreshDevice($device);
        } finally {
            $lock->release();
        }
    }

    private function refreshDevice(Device $device): array
    {
        $brand = trim(
            (string) $device->manufacturer_name
        );

        $name = trim($device->name);

        $name = preg_replace(
            '/^' . preg_quote($brand, '/') . '\s+/iu',
            '',
            $name
        );

        $query = trim($brand . ' ' . $name);

        $catalogKey = Str::slug($query);

        $result = $this->catalog->searchDevices(
            $query,
            true
        );

        if ($result['status'] !== 'available') {
            return [
                'status' => 'unavailable',
                'reason' => $result['reason'],
            ];
        }

        $updatedData = collect($result['devices'])
            ->first(
                fn (array $item) =>
                    $item['catalog_key'] === $catalogKey
            );

        if (! $updatedData) {
            return [
                'status' => 'unavailable',
                'reason' => 'device_not_matched',
            ];
        }

        return DB::transaction(
            function () use ($device, $updatedData) {
                $device = Device::query()
                    ->lockForUpdate()
                    ->findOrFail($device->id);

                $fields = [
                    'model_numbers',
                    'colors',
                    'storage',
                    'screen_resolution',
                    'weight',
                    'thickness',
                    'release_date',
                    'camera',
                    'battery_capacity',
                    'image_url',
                ];

                $updates = [];

                foreach ($fields as $field) {
                    $value = $updatedData[$field] ?? null;

                    if (filled($value)) {
                        $updates[$field] = $value;
                    }
                }

                $newHardware = array_filter(
                $this->normalizeArray($updatedData['hardware'] ?? null),
                fn ($value) => filled($value)
            );

            if ($newHardware !== []) {
                $oldHardware = $this->normalizeArray(
                    $device->hardware
                );

                if (array_is_list($oldHardware)) {
                    $oldHardware = $oldHardware === []
                        ? []
                        : ['legacy_details' => $oldHardware];
                }

                $updates['hardware'] = array_replace(
                    $oldHardware,
                    $newHardware
                );
            }

                $newCapabilities = array_filter(
                    $updatedData['capabilities'] ?? [],
                    fn ($value) => is_bool($value)
                );

                if ($newCapabilities !== []) {
                    $updates['capabilities'] = array_replace(
                        $this->normalizeArray($device->capabilities),
                        $newCapabilities
                    );
                }

                $sources =
                    $updatedData['specification_sources'] ?? [];

                if ($sources !== []) {
                    $updates['specification_sources'] =
                        array_values(array_unique(array_merge(
                            $this->normalizeArray($device->specification_sources),
                            $sources
                        )));
                }

                if ($updates !== []) {
                    $updates['data_source'] =
                        Device::SOURCE_GEMINI;

                    $updates['specifications_verified_at'] =
                        null;

                    $device->update($updates);
                }

                $priceCount = 0;

                foreach (
                    $updatedData['market_values'] ?? []
                    as $marketValue
                ) {
                    $device->marketValues()->create(
                        $marketValue
                    );

                    $priceCount++;
                }

                return [
                    'status' => 'available',
                    'reason' => null,
                    'device_id' => $device->id,
                    'updated_fields' => array_keys($updates),
                    'market_values_created' => $priceCount,
                ];
            }
        );
    }

    private function normalizeArray(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            $value = trim($value);

            if ($value === '') {
                return [];
            }

            $decoded = json_decode($value, true);

            if (is_array($decoded)) {
                return $decoded;
            }

            return [$value];
        }

        return [];
    }

}
