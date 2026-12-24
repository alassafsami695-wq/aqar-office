<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficeTest extends TestCase
{
    use RefreshDatabase;

    public function test_filament_login_opens_the_office_with_the_same_owner_session(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true, 'password' => 'local-test-pass']);
        $this->get('/admin/login?office=1')->assertOk()
            ->assertSessionHas('url.intended', url('/office-api/enter'));

        \Livewire\Livewire::test(\App\Filament\Pages\Auth\Login::class)
            ->set('data.email', $owner->email)
            ->set('data.password', 'local-test-pass')
            ->call('authenticate')
            ->assertRedirect(url('/office-api/enter'));

        $this->assertAuthenticatedAs($owner);
        $this->get('/office-api/enter')->assertRedirect(rtrim(config('platform.frontend'), '/').'/office');
        $this->getJson('/office-api/session')->assertJsonPath('name', $owner->name);
        $this->get('/admin')->assertOk();
    }

    public function test_only_admin_can_save_valid_site_backgrounds(): void
    {
        $path = '/office-api/settings/background';
        $colors = ['background_color' => '#efdfcf', 'dark_background_color' => '#213141'];
        $this->patchJson($path, $colors)->assertUnauthorized();
        $this->actingAs(User::factory()->create(['is_active' => true, 'role' => 'agent']));
        $this->patchJson($path, $colors)->assertUnauthorized();
        $this->actingAs(User::factory()->create(['is_active' => true, 'role' => 'admin']));
        $this->patchJson($path, ['background_color' => 'red'])->assertUnprocessable();
        $this->getJson('/api/v1/site')->assertJsonPath('data.settings.background_color', '#f7f4ee');
        $this->patchJson($path, $colors + ['office_name' => 'ignored'])->assertExactJson($colors);
        $this->assertDatabaseMissing('settings', ['key' => 'office_name', 'value' => 'ignored']);
        $this->getJson('/api/v1/site')->assertJsonPath('data.settings.background_color', '#efdfcf')
            ->assertJsonPath('data.settings.dark_background_color', '#213141');
        \App\Support\Settings::flush();
    }

    public function test_filament_resolves_public_media_urls(): void
    {
        $column = \App\Filament\Columns\MediaImageColumn::make('cover_preview');
        $path = '/storage/properties/25/cover.webp';
        $this->assertSame(url($path), $column->getImageUrl($path));
        $external = 'https://example.org/photo.jpg';
        $this->assertSame($external, $column->getImageUrl($external));
        $this->assertNull($column->getImageUrl(null));
    }

    public function test_property_photo_prefers_cover_then_first_image(): void
    {
        $this->actingAs(User::factory()->create(['is_active' => true, 'role' => 'admin']));
        $this->seed([\Database\Seeders\LocationSeeder::class, \Database\Seeders\PropertyTypeSeeder::class]);
        $property = Property::create([
            'title' => 'Apartment', 'ownership_type' => 'green_tabo',
            'property_type_id' => \App\Models\PropertyType::firstOrFail()->id,
            'governorate_id' => \App\Models\Governorate::firstOrFail()->id,
        ]);
        $url = '/office-api/properties';
        $this->getJson($url)->assertOk()->assertJsonPath('rows.0.thumbnail', null);
        $property->media()->create(['type' => 'video', 'path' => 'video.mp4']);
        $property->media()->create(['type' => 'image', 'path' => 'first.jpg']);
        $this->getJson($url)->assertJsonPath('rows.0.thumbnail', '/storage/first.jpg');
        $property->media()->create([
            'type' => 'image', 'path' => 'cover.jpg', 'thumb_path' => 'small.jpg', 'is_cover' => true,
        ]);
        $this->getJson($url)->assertJsonPath('rows.0.thumbnail', '/storage/small.jpg')
            ->assertJsonPath('rows.0.image', '/storage/cover.jpg')->assertJsonMissingPath('rows.0.media');
    }

    public function test_agent_cannot_access_office(): void
    {
        $agent = User::factory()->create(['is_active' => true, 'role' => 'agent']);
        $this->postJson('/office-api/login', ['email' => $agent->email, 'password' => 'password'])->assertUnauthorized();
        $this->actingAs($agent)->getJson('/office-api/session')->assertJsonPath('name', null);
        $this->getJson('/office-api/properties')->assertUnauthorized();
        $this->patchJson('/office-api/properties/1', [])->assertUnauthorized();
    }

    public function test_admin_session_and_permissions(): void
    {
        $this->getJson('/office-api/leads')->assertUnauthorized();
        $user = User::factory()->create(['is_active' => true, 'role' => 'admin']);
        $login = ['email' => $user->email, 'password' => 'password'];
        $this->postJson('/office-api/login', $login)->assertOk()->assertJsonPath('name', $user->name);
        foreach (['properties', 'vehicles', 'projects', 'leads'] as $section) {
            $this->getJson('/office-api/'.$section)->assertOk()->assertJsonStructure(['rows', 'counts', 'statuses']);
        }
        $this->getJson('/office-api/users')->assertNotFound();
        $lead = Lead::create(['name' => 'Sam', 'phone' => '123456789', 'status' => 'new', 'source' => 'contact_form']);
        $path = '/office-api/leads/'.$lead->id;
        $this->patchJson($path, ['status' => 'sold'])->assertUnprocessable();
        $this->patchJson($path, ['status' => 'closed', 'notes' => 'done', 'name' => 'Other'])->assertJsonPath('saved', true);
        $this->assertDatabaseHas('leads', ['name' => 'Sam', 'status' => 'closed', 'notes' => 'done']);
        $user->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();
        $this->patchJson($path, ['status' => 'new'])->assertUnauthorized();
        $this->postJson('/office-api/logout')->assertOk()->assertJsonPath('name', null);
        $this->postJson('/office-api/login', $login)->assertUnauthorized();
    }
}
