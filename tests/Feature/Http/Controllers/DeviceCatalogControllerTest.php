<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Device;
use App\Models\User;
use App\Services\AI\AiDeviceCatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DeviceCatalogControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());

        Http::preventStrayRequests();
    }

    #[Test]
    public function android_search_renders_matching_ai_devices(): void
    {
        $device = $this->aiDevice();

        $this->mockCatalog(
            'Samsung Galaxy S24',
            [$device]
        );

        $this->post(route('devices.search'), [
            'name' => 'Samsung Galaxy S24',
        ])
            ->assertOk()
            ->assertSee('Galaxy S24')
            ->assertSee('Samsung')
            ->assertSee('SM-S921B')
            ->assertSee('Lihat Preview');

        $this->assertDatabaseCount('devices', 0);

        Http::assertNothingSent();
    }

    #[Test]
    public function iphone_search_renders_matching_ai_devices(): void
    {
        $device = $this->aiDevice([
            'catalog_key' => 'apple-iphone-15',
            'name' => 'iPhone 15',
            'manufacturer_name' => 'Apple',
            'model_numbers' => ['A3090'],
            'image_url' => 'https://example.com/iphone-15.jpg',
            'hardware' => [
                'processor' => 'A16 Bionic',
                'ram' => ['6GB'],
                'os' => 'iOS 17',
                'network' => ['5G'],
            ],
        ]);

        $this->mockCatalog('iPhone 15', [$device]);

        $this->post(route('devices.search'), [
            'name' => 'iPhone 15',
        ])
            ->assertOk()
            ->assertSee('iPhone 15')
            ->assertSee('Apple')
            ->assertSee('A3090')
            ->assertSee('128GB')
            ->assertSee('A16 Bionic')
            ->assertSee('https://example.com/iphone-15.jpg')
            ->assertSee('Lihat Preview')
            ->assertSee('Simpan ke Katalog');

        $this->assertDatabaseCount('devices', 0);

        Http::assertNothingSent();
    }

    #[Test]
    public function empty_search_keyword_redirects_with_validation_error(): void
    {
        $this->mock(
            AiDeviceCatalogService::class,
            function (MockInterface $mock) {
                $mock->shouldNotReceive('searchDevices');
            }
        );

        $this->from(route('devices.index'))
            ->post(route('devices.search'), [
                'name' => '',
            ])
            ->assertRedirect(route('devices.index'))
            ->assertSessionHasErrors('name');

        Http::assertNothingSent();
    }

    #[Test]
    public function search_with_no_matches_displays_an_empty_result_message(): void
    {
        $this->mockCatalog('Unknown model', []);

        $this->post(route('devices.search'), [
            'name' => 'Unknown model',
        ])
            ->assertOk()
            ->assertSee('Tidak ada perangkat yang cocok.');

        $this->assertDatabaseCount('devices', 0);
    }

    #[Test]
    public function ai_error_returns_a_safe_catalog_error(): void
    {
        $this->mock(
            AiDeviceCatalogService::class,
            function (MockInterface $mock) {
                $mock->shouldReceive('searchDevices')
                    ->once()
                    ->with('iPhone 15')
                    ->andReturn([
                        'status' => 'unavailable',
                        'provider' => 'gemini',
                        'reason' => 'provider_error',
                        'devices' => [],
                        'generated_at' => null,
                    ]);
            }
        );

        $this->from(route('devices.index'))
            ->post(route('devices.search'), [
                'name' => 'iPhone 15',
            ])
            ->assertRedirect(route('devices.index'))
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('devices', 0);

        Http::assertNothingSent();
    }

    #[Test]
    public function selecting_a_device_saves_canonical_ai_data(): void
    {
        $device = $this->aiDevice();

        $this->mockCatalog(
            'Samsung Galaxy S24',
            [$device]
        );

        $this->post(route('devices.search'), [
            'name' => 'Samsung Galaxy S24',
        ])->assertOk();

        $this->post(route('devices.select'), [
            'selection_key' => 'ai:samsung-galaxy-s24',
            'manufacturer_name' => 'Forged manufacturer',
            'hardware' => 'Forged hardware',
            'image_url' => 'https://attacker.example/image.jpg',
        ])->assertRedirect(route('devices.index'))
            ->assertSessionHas('swal.title', 'Perangkat berhasil disimpan');

        $this->get(route('devices.index'))
            ->assertOk()
            ->assertSee('data-swal-payload', false);
        $this->get(route('devices.index'))
            ->assertOk()
            ->assertDontSee('data-swal-payload', false);

        $savedDevice = Device::query()
            ->where('catalog_key', 'samsung-galaxy-s24')
            ->firstOrFail();

        $this->assertSame(
            'Samsung',
            $savedDevice->manufacturer_name
        );

        $this->assertSame(
            'SM-S921B',
            $savedDevice->model_numbers[0]
        );

        $this->assertSame(
            'https://example.com/galaxy-s24.jpg',
            $savedDevice->image_url
        );

        $this->assertSame(
            'gemini',
            $savedDevice->data_source
        );

        $this->assertNull($savedDevice->mobile_api_id);

        $this->assertDatabaseCount('devices', 1);

        $this->assertDatabaseHas('market_values', [
            'device_id' => $savedDevice->id,
            'storage_variant' => '128GB',
            'condition' => 'baik',
            'data_source' => 'gemini',
            'market_price_min' => 6000000,
            'market_price_max' => 7500000,
        ]);

        Http::assertNothingSent();
    }

    #[Test]
    public function selecting_a_saved_device_does_not_create_a_duplicate(): void
    {
        $device = Device::query()->create([
            'catalog_key' => 'oppo-reno',
            'name' => 'Reno',
            'manufacturer_name' => 'OPPO',
            'device_type' => 'smartphone',
            'data_source' => 'gemini',
        ]);

        $this->mock(
            AiDeviceCatalogService::class,
            function (MockInterface $mock) {
                $mock->shouldNotReceive('searchDevices');
            }
        );

        $this->post(route('devices.select'), [
            'selection_key' => 'local:'.$device->id,
        ])->assertRedirect(route('devices.index'))
            ->assertSessionHas('swal.title', 'Perangkat siap digunakan');

        $this->assertDatabaseCount('devices', 1);

        Http::assertNothingSent();
    }

    #[Test]
    public function selecting_an_ai_device_already_in_catalog_shows_existing_device_feedback(): void
    {
        Device::query()->create([
            'catalog_key' => 'samsung-galaxy-s24',
            'name' => 'Galaxy S24',
            'manufacturer_name' => 'Samsung',
            'device_type' => 'smartphone',
            'data_source' => 'gemini',
        ]);
        $this->mockCatalog('Samsung Galaxy S24 Ultra', [$this->aiDevice()]);

        $this->post(route('devices.search'), [
            'name' => 'Samsung Galaxy S24 Ultra',
        ])->assertOk();

        $this->post(route('devices.select'), [
            'selection_key' => 'ai:samsung-galaxy-s24',
        ])
            ->assertRedirect(route('devices.index'))
            ->assertSessionHas('swal.title', 'Perangkat sudah tersedia');

        $this->assertDatabaseCount('devices', 1);
    }

    #[Test]
    public function selecting_an_unknown_ai_device_does_not_save_it(): void
    {
        $this->mock(
            AiDeviceCatalogService::class,
            function (MockInterface $mock) {
                $mock->shouldNotReceive('searchDevices');
            }
        );

        $this->post(route('devices.select'), [
            'selection_key' => 'ai:unknown-device',
        ])
            ->assertRedirect(route('devices.index'))
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('devices', 0);

        Http::assertNothingSent();
    }

    #[Test]
    public function saved_catalog_displays_active_ai_market_prices(): void
    {
        $device = Device::query()->create([
            'catalog_key' => 'samsung-galaxy-s24',
            'name' => 'Galaxy S24',
            'manufacturer_name' => 'Samsung',
            'device_type' => 'smartphone',
            'data_source' => 'gemini',
            'storage' => ['128GB'],
        ]);

        $device->marketValues()->create(
            $this->aiMarketValue()
        );

        $this->get(route('devices.index'))
            ->assertOk()
            ->assertSee('Galaxy S24')
            ->assertSee('Rp 6.000.000')
            ->assertSee('Rp 7.500.000')
            ->assertSee('Estimasi Gemini AI')
            ->assertSee('Belum diverifikasi');

        Http::assertNothingSent();
    }

    #[Test]
    public function local_search_does_not_call_ai_service(): void
    {
        Device::query()->create([
            'catalog_key' => 'samsung-galaxy-s24',
            'name' => 'Galaxy S24',
            'manufacturer_name' => 'Samsung',
            'device_type' => 'smartphone',
            'data_source' => 'gemini',
        ]);

        $this->mock(
            AiDeviceCatalogService::class,
            function (MockInterface $mock) {
                $mock->shouldNotReceive('searchDevices');
            }
        );

        $this->post(route('devices.search'), [
            'name' => 'Samsung Galaxy S24',
        ])
            ->assertOk()
            ->assertSee('Galaxy S24');

        Http::assertNothingSent();
    }

    private function mockCatalog(
        string $query,
        array $devices
    ): void {
        $this->mock(
            AiDeviceCatalogService::class,
            function (MockInterface $mock) use ($query, $devices) {
                $mock->shouldReceive('searchDevices')
                    ->once()
                    ->with($query)
                    ->andReturn([
                        'status' => 'available',
                        'provider' => 'gemini',
                        'reason' => null,
                        'devices' => $devices,
                        'generated_at' => now()->toIso8601String(),
                    ]);
            }
        );
    }

    private function aiDevice(array $overrides = []): array
    {
        return array_replace([
            'catalog_key' => 'samsung-galaxy-s24',
            'name' => 'Galaxy S24',
            'manufacturer_name' => 'Samsung',
            'device_type' => 'smartphone',
            'data_source' => 'gemini',
            'model_numbers' => ['SM-S921B'],
            'colors' => ['Black'],
            'storage' => ['128GB', '256GB'],
            'screen_resolution' => ['2340 x 1080'],
            'weight' => ['167 g'],
            'thickness' => ['7.6 mm'],
            'release_date' => ['2024-01'],
            'camera' => ['50 MP'],
            'battery_capacity' => ['4000 mAh'],
            'hardware' => [
                'processor' => 'Exynos 2400',
                'ram' => ['8GB'],
                'os' => 'Android 14',
                'network' => ['5G'],
            ],
            'image_url' => 'https://example.com/galaxy-s24.jpg',
            'specification_sources' => [
                'https://example.com/specifications',
            ],
            'specifications_verified_at' => null,
            'capabilities' => [
                'fingerprint' => true,
                'nfc' => true,
                'five_g' => true,
            ],
            'market_values' => [
                $this->aiMarketValue(),
            ],
        ], $overrides);
    }

    private function aiMarketValue(): array
    {
        return [
            'storage_variant' => '128GB',
            'condition' => 'baik',
            'market_price_min' => 6000000,
            'market_price_max' => 7500000,
            'source' => 'Estimasi indikatif Gemini AI.',
            'data_source' => 'gemini',
            'valuation_method' => 'ai_estimation',
            'source_references' => null,
            'sample_count' => null,
            'observed_at' => null,
            'expires_at' => now()->addDays(30),
        ];
    }
}
