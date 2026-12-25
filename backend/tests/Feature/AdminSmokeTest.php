<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Property;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleBrand;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:'
            || config('database.connections.sqlite.url')) {
            throw new \RuntimeException('Admin smoke tests require in-memory SQLite.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Settings::resetLoaded();
        $admin = User::factory()->create(['email' => 'admin@aqar.test', 'role' => 'admin', 'is_active' => true]);
        User::factory()->create(['email' => 'agent@aqar.test', 'role' => 'agent', 'is_active' => true]);
        $sample = ['name_ar' => 'Demo', 'slug' => 'demo'];
        $place = \App\Models\Governorate::create($sample);
        $type = \App\Models\PropertyType::create($sample);
        $brand = VehicleBrand::create($sample);
        $listing = ['title' => 'Demo', 'governorate_id' => $place->id];
        Project::create($listing + ['slug' => 'demo']);
        Property::create($listing + ['property_type_id' => $type->id, 'ownership_type' => 'green_tabo']);
        Vehicle::create($listing + ['vehicle_brand_id' => $brand->id]);
        $this->actingAs($admin)->withSession(['account_version' => $admin->sessionVersion()]);
    }

    public function test_admin_panel_pages_render_successfully(): void
    {
        $property = Property::query()->firstOrFail();
        $project = Project::query()->firstOrFail();
        $vehicle = Vehicle::query()->firstOrFail();
        $brand = VehicleBrand::query()->firstOrFail();

        $urls = [
            '/admin',
            '/admin/properties',
            '/admin/properties/create',
            "/admin/properties/{$property->id}/edit",
            '/admin/projects',
            '/admin/projects/create',
            "/admin/projects/{$project->id}/edit",
            '/admin/vehicles',
            '/admin/vehicles/create',
            "/admin/vehicles/{$vehicle->id}/edit",
            '/admin/vehicle-brands',
            '/admin/vehicle-brands/create',
            "/admin/vehicle-brands/{$brand->id}/edit",
            '/admin/vehicle-models',
            '/admin/governorates',
            '/admin/areas',
            '/admin/property-types',
            '/admin/testimonials',
            '/admin/leads',
            '/admin/users',
            '/admin/settings',
        ];

        foreach ($urls as $url) {
            $response = $this->get($url);
            $this->assertSame(200, $response->getStatusCode(), "فشل فتح الصفحة: {$url}");
        }
    }

    public function test_admin_widgets_and_livewire_components_render(): void
    {
        $property = Property::query()->firstOrFail();
        $project = Project::query()->firstOrFail();
        $vehicle = Vehicle::query()->firstOrFail();

        foreach ([
            \App\Filament\Widgets\StatsOverview::class,
            \App\Filament\Widgets\ActivityChart::class,
            \App\Filament\Widgets\LatestLeads::class,
            \App\Filament\Widgets\TopProperties::class,
        ] as $widget) {
            \Livewire\Livewire::test($widget)->assertOk();
        }

        \Livewire\Livewire::test(\App\Filament\Resources\PropertyResource\Pages\EditProperty::class, ['record' => $property->getRouteKey()])->assertOk();
        \Livewire\Livewire::test(\App\Filament\Resources\PropertyResource\Pages\ListProperties::class)->assertOk();
        \Livewire\Livewire::test(\App\Filament\Resources\ProjectResource\Pages\EditProject::class, ['record' => $project->getRouteKey()])->assertOk();
        \Livewire\Livewire::test(\App\Filament\Resources\VehicleResource\Pages\ListVehicles::class)->assertOk();
        \Livewire\Livewire::test(\App\Filament\Resources\VehicleResource\Pages\EditVehicle::class, ['record' => $vehicle->getRouteKey()])->assertOk();
        \Livewire\Livewire::test(\App\Filament\Resources\VehicleBrandResource\Pages\ListVehicleBrands::class)->assertOk();
        \Livewire\Livewire::test(\App\Filament\Resources\LeadResource\Pages\ManageLeads::class)->assertOk();
    }

    public function test_create_property_through_filament_form_converts_image_and_generates_code(): void
    {
        $this->actingAs(User::query()->where('email', 'admin@aqar.test')->firstOrFail());

        $title = 'عقار اختبار آلي '.now()->format('His');

        \Livewire\Livewire::test(\App\Filament\Resources\PropertyResource\Pages\CreateProperty::class)
            ->fillForm([
                'title' => $title,
                'listing_type' => 'sale',
                'property_type_id' => \App\Models\PropertyType::query()->value('id'),
                'status' => 'available',
                'governorate_id' => \App\Models\Governorate::query()->value('id'),
                'ownership_type' => 'green_tabo',
                'currency' => 'USD',
                'payment_method' => 'cash',
                'elevator' => 'none',
                'price' => null,
                'new_images' => [\Illuminate\Http\UploadedFile::fake()->image('test.jpg', 900, 600)],
                'new_tour_url' => 'https://kuula.co/share/example',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $property = Property::query()->where('title', $title)->first();

        $this->assertNotNull($property, 'لم يُنشأ العقار من نموذج Filament');
        $this->assertMatchesRegularExpression('/^AQ-\d+$/', $property->code);
        $this->assertTrue($property->isPriceHidden());
        $this->assertSame(1, $property->media()->where('type', 'image')->count());
        $this->assertSame(1, $property->media()->where('type', 'tour')->count());
        $this->assertStringEndsWith('.webp', (string) $property->media()->where('type', 'image')->value('path'));

        // تنظيف: حذف العقار وملفاته
        $property->delete();
    }

    public function test_create_vehicle_through_filament_form_converts_image_and_generates_code(): void
    {
        $this->actingAs(User::query()->where('email', 'admin@aqar.test')->firstOrFail());

        $title = 'سيارة اختبار آلي '.now()->format('His');
        $brand = VehicleBrand::query()->firstOrFail();

        \Livewire\Livewire::test(\App\Filament\Resources\VehicleResource\Pages\CreateVehicle::class)
            ->fillForm([
                'title' => $title,
                'vehicle_brand_id' => $brand->id,
                'condition' => 'used',
                'status' => 'available',
                'year' => 2022,
                'governorate_id' => \App\Models\Governorate::query()->value('id'),
                'currency' => 'USD',
                'price' => 12345,
                'mileage' => 1000,
                'new_images' => [\Illuminate\Http\UploadedFile::fake()->image('car-test.jpg', 900, 600)],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $vehicle = Vehicle::query()->where('title', $title)->first();

        $this->assertNotNull($vehicle, 'لم تُنشأ السيارة من نموذج Filament');
        $this->assertMatchesRegularExpression('/^CAR-\d+$/', $vehicle->code);
        $this->assertSame(1, $vehicle->media()->where('type', 'image')->count());
        $this->assertTrue((bool) $vehicle->media()->where('type', 'image')->value('is_cover'));
        $this->assertStringEndsWith('.webp', (string) $vehicle->media()->where('type', 'image')->value('path'));

        // تنظيف: حذف السيارة وملفاتها
        $vehicle->delete();
    }

    public function test_office_owner_cannot_submit_appearance_settings(): void
    {
        $page = \Livewire\Livewire::test(\App\Filament\Pages\SettingsPage::class);
        $keys = ['primary_color', 'accent_color', 'background_color', 'dark_background_color', 'font_family', 'office_logo', 'design'];
        foreach ($keys as $key) {
            $page->assertFormFieldDoesNotExist($key);
        }
        $page->set('data.primary_color', '#654321')->set('data.font_family', 'Tajawal')
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame(Settings::DEFAULTS['primary_color'], Settings::get('primary_color'));
        $this->assertSame('', Settings::get('font_family'));
    }

    public function test_office_owner_can_choose_default_currency_for_prices(): void
    {
        $original = Settings::defaultCurrency()->value;

        try {
            \Livewire\Livewire::test(\App\Filament\Pages\SettingsPage::class)
                ->fillForm(['default_currency' => 'SYP'])
                ->call('save')
                ->assertHasNoFormErrors();

            $this->assertSame('SYP', Settings::defaultCurrency()->value);

            $title = 'سيارة اختبار عملة '.now()->format('His');

            \Livewire\Livewire::test(\App\Filament\Resources\VehicleResource\Pages\CreateVehicle::class)
                ->fillForm([
                    'title' => $title,
                    'vehicle_brand_id' => VehicleBrand::query()->value('id'),
                    'condition' => 'used',
                    'status' => 'available',
                    'year' => 2023,
                    'governorate_id' => \App\Models\Governorate::query()->value('id'),
                    'price' => 125000000,
                ])
                ->call('create')
                ->assertHasNoFormErrors();

            $vehicle = Vehicle::query()->where('title', $title)->first();

            $this->assertNotNull($vehicle, 'لم تُنشأ السيارة عند اختيار الليرة السورية كعملة افتراضية');
            $this->assertSame('SYP', $vehicle->currency?->value);
            $this->assertStringEndsWith('ل.س', (string) $vehicle->priceFormatted());

            // تنظيف: حذف السيارة وإعادة العملة الافتراضية
            $vehicle->delete();
        } finally {
            Settings::set('default_currency', $original);
        }
    }

    public function test_agent_cannot_access_settings_or_users(): void
    {
        $agent = User::query()->where('email', 'agent@aqar.test')->firstOrFail();
        $this->actingAs($agent)->withSession(['account_version' => $agent->sessionVersion()]);

        $this->get('/admin/properties')->assertStatus(200);
        $this->get('/admin/settings')->assertStatus(403);
        $this->get('/admin/users')->assertStatus(403);
    }
}
