<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceType;
use App\Services\AI\AiDeviceCatalogService;
use App\Services\MarketValueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DeviceCatalogController extends Controller
{
    public function index(): View
    {
        return $this->catalogView(
            selectedDevice: Device::query()
                ->with('marketValues')
                ->find(session('selected_device_id'))
        );
    }

    public function marketValue(
        Request $request,
        MarketValueService $marketValueService
    ): JsonResponse {
        $validated = $request->validate([
            'device_id' => ['required', 'integer', 'exists:devices,id'],
        ]);
        $device = Device::query()->findOrFail($validated['device_id']);
        $storageVariants = $device->storageVariants();
        $storageRules = $storageVariants !== []
            ? ['required', 'string', 'max:100', Rule::in($storageVariants)]
            : ['nullable', 'string', 'max:100', Rule::in($storageVariants)];
        $storageVariant = $request->validate([
            'storage_variant' => $storageRules,
        ])['storage_variant'] ?? null;
        $marketValue = $marketValueService->forAssessment(
            $device,
            $storageVariant
        );

        return response()->json([
            'available' => $marketValue !== null,
            'market_value' => $marketValue === null ? null : [
                'min' => $marketValue->market_price_min,
                'max' => $marketValue->market_price_max,
            ],
        ]);
    }

    public function search(
        Request $request,
        AiDeviceCatalogService $catalog
    ): View|RedirectResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        $name = trim($validated['name']);

        $localDevices = Device::query()
            ->with('marketValues')
            ->where(function ($query) use ($name) {
                $query->where('name', 'like', '%'.$name.'%')
                    ->orWhere(
                        'manufacturer_name',
                        'like',
                        '%'.$name.'%'
                    )
                    ->orWhere(
                        'catalog_key',
                        'like',
                        '%'.Str::slug($name).'%'
                    )
                    ->orWhereRaw(
                        "LOWER(CONCAT(COALESCE(manufacturer_name, ''), ' ', name)) LIKE ?",
                        ['%'.Str::lower($name).'%']
                    );
            })
            ->limit(20)
            ->get();

        if ($localDevices->isNotEmpty()) {
            $results = $localDevices
                ->map(function (Device $device) {
                    return array_merge($device->toArray(), [
                        'selection_key' => 'local:'.$device->id,
                        'is_saved' => true,
                    ]);
                })
                ->all();

            return $this->catalogView(
                searchResults: $results,
                searchedName: $name
            );
        }

        $result = $catalog->searchDevices($name);

        if ($result['status'] !== 'available') {
            return redirect()
                ->route('devices.index')
                ->withInput()
                ->withErrors([
                    'catalog' => 'Pencarian AI sedang tidak tersedia. '
                        .'Silakan coba kembali beberapa saat.',
                ]);
        }

        $results = collect($result['devices'])
            ->map(function (array $device) {
                return array_merge($device, [
                    'selection_key' => 'ai:'.$device['catalog_key'],
                    'is_saved' => false,
                ]);
            })
            ->values()
            ->all();

        // Simpan hasil pencarian di server.
        // Jangan menerima spesifikasi dan harga dari browser.
        $request->session()->put('catalog_ai_results', [
            'devices' => $results,
            'expires_at' => now()->addMinutes(30)->timestamp,
        ]);

        return $this->catalogView(
            searchResults: $results,
            searchedName: $name
        );
    }

    public function select(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'selection_key' => [
                'required',
                'string',
                'max:255',
            ],
        ]);

        $selectionKey = $validated['selection_key'];

        if (Str::startsWith($selectionKey, 'local:')) {
            $id = Str::after($selectionKey, 'local:');

            if (! ctype_digit($id)) {
                return $this->selectionFailed();
            }

            $device = Device::query()->find($id);

            if (! $device) {
                return $this->selectionFailed();
            }

            return $this->selected($device, [
                'icon' => 'info',
                'title' => 'Perangkat siap digunakan',
                'text' => 'Perangkat ini sudah tersimpan di katalog dan siap untuk pemeriksaan.',
            ]);
        }

        if (! Str::startsWith($selectionKey, 'ai:')) {
            return $this->selectionFailed();
        }

        $sessionData = $request->session()->get(
            'catalog_ai_results',
            []
        );

        if (
            ($sessionData['expires_at'] ?? 0)
            < now()->timestamp
        ) {
            return $this->selectionFailed();
        }

        $selectedData = collect(
            $sessionData['devices'] ?? []
        )->first(
            fn (array $device) => $device['selection_key'] === $selectionKey
        );

        if (! $selectedData) {
            return $this->selectionFailed();
        }

        $wasCreated = false;
        $device = DB::transaction(function () use ($selectedData, &$wasCreated) {
            $existingDevice = Device::query()
                ->where(
                    'catalog_key',
                    $selectedData['catalog_key']
                )
                ->first();

            if ($existingDevice) {
                return $existingDevice;
            }

            // Cegah duplikasi dengan perangkat katalog lama.
            $existingDevice = Device::query()
                ->whereRaw(
                    'LOWER(manufacturer_name) = ?',
                    [Str::lower($selectedData['manufacturer_name'])]
                )
                ->where(function ($query) use ($selectedData) {
                    $query->whereRaw(
                        'LOWER(name) = ?',
                        [Str::lower($selectedData['name'])]
                    )->orWhereRaw(
                        'LOWER(name) = ?',
                        [Str::lower(
                            $selectedData['manufacturer_name']
                            .' '
                            .$selectedData['name']
                        )]
                    );
                })
                ->first();

            if ($existingDevice) {
                return $existingDevice;
            }

            $deviceData = collect($selectedData)
                ->except([
                    'market_values',
                    'selection_key',
                    'is_saved',
                ])
                ->all();

            $device = Device::query()->firstOrCreate(
                [
                    'catalog_key' => $selectedData['catalog_key'],
                ],
                $deviceData
            );
            $wasCreated = $device->wasRecentlyCreated;

            if ($wasCreated) {
                foreach (
                    $selectedData['market_values'] ?? [] as $marketValue
                ) {
                    $device->marketValues()->create(
                        $marketValue
                    );
                }
            }

            return $device;
        });

        return $this->selected($device, $wasCreated
            ? [
                'icon' => 'success',
                'title' => 'Perangkat berhasil disimpan',
                'text' => 'Perangkat telah ditambahkan ke katalog TILIK dan siap digunakan untuk pemeriksaan.',
            ]
            : [
                'icon' => 'info',
                'title' => 'Perangkat sudah tersedia',
                'text' => 'Perangkat ini sudah ada di katalog TILIK dan siap digunakan untuk pemeriksaan.',
            ]);
    }

    private function catalogView(
        array $searchResults = [],
        string $searchedName = '',
        ?Device $selectedDevice = null
    ): View {
        return view('devices.index', [
            'searchResults' => $searchResults,
            'searchedName' => $searchedName,
            'selectedDevice' => $selectedDevice,
            'savedDevices' => Device::query()
                ->with('marketValues')
                ->latest()
                ->paginate(9),
            'deviceTypes' => DeviceType::query()
                ->where('is_active', true)
                ->orderBy('platform')
                ->get(),
        ]);
    }

    private function selected(
        Device $device,
        array $notification
    ): RedirectResponse {
        return redirect()
            ->route('devices.index')
            ->with('selected_device_id', $device->id)
            ->with('swal', $notification);
    }

    private function selectionFailed(): RedirectResponse
    {
        return redirect()
            ->route('devices.index')
            ->withErrors([
                'catalog' => 'Perangkat tidak tersedia atau '
                    .'sesi pencarian telah berakhir. '
                    .'Silakan cari ulang.',
            ]);
    }
}
