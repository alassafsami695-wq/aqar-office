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

    public function test_office_admin_cannot_change_site_backgrounds(): void
    {
        $path = '/office-api/settings/background';
        $colors = ['background_color' => '#efdfcf', 'dark_background_color' => '#213141'];
        $admin = User::factory()->create(['is_active' => true, 'role' => 'admin']);
        $this->actingAs($admin)->withSession(['account_version' => $admin->sessionVersion()]);
        $this->patchJson($path, $colors)->assertNotFound();
        $this->getJson('/api/v1/site')->assertJsonPath('data.settings.background_color', '#f7f4ee');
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
        $admin = User::factory()->create(['is_active' => true, 'role' => 'admin']);
        $this->actingAs($admin)->withSession(['account_version' => $admin->sessionVersion()]);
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

    public function test_office_authenticator_protects_both_sign_in_routes(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $login = ['email' => $user->email, 'password' => 'password'];
        $this->postJson('/office-api/login', $login)->assertOk();
        $setup = '/office-api/authenticator';
        $key = $this->postJson($setup, ['password' => 'password'])->assertOk()->json('secret');
        $code = (new \PragmaRX\Google2FA\Google2FA())->getCurrentOtp($key);
        $backup = $this->postJson($setup, $login + ['otp' => $code])->assertOk()->assertJsonPath('enabled', true)->json('recovery');
        $this->postJson('/office-api/logout')->assertOk();
        $this->postJson('/office-api/login', $login)->assertUnauthorized();
        $this->postJson('/office-api/login', $login + ['otp' => $code])->assertUnauthorized();
        \Livewire\Livewire::test(\App\Filament\Pages\Auth\Login::class)
            ->set('data.email', $user->email)->set('data.password', 'password')
            ->call('authenticate')->assertHasErrors(['data.email']);
        $this->assertGuest();
        $this->postJson('/office-api/login', $login + ['otp' => $backup])->assertOk()->assertJsonPath('mfa', false);
        $this->assertNull($user->fresh()->mfa_recovery);
    }

    public function test_owner_invitations_expire_and_can_be_replaced_or_revoked(): void
    {
        config(['mail.default' => 'smtp']);
        $user = User::factory()->create(['role' => 'admin', 'is_active' => true, 'email_verified_at' => null]);
        $tokens = [];
        \Illuminate\Support\Facades\Mail::shouldReceive('raw')->times(3)->andReturnUsing(function ($body) use (&$tokens) {
            $this->assertStringContainsString('https://office.test/login#reset=', $body);
            $tokens[] = explode('#reset=', $body)[1];
        });
        $send = fn () => \App\Support\OfficeAccess::send($user->email, 'https://office.test', true);
        $broker = \Illuminate\Support\Facades\Password::broker();
        $send();
        $this->assertTrue($broker->tokenExists($user, $tokens[0]));
        $this->travel(2)->minutes();
        $send();
        $this->assertFalse($broker->tokenExists($user, $tokens[0]));
        $this->assertTrue($broker->tokenExists($user, $tokens[1]));
        $broker->deleteToken($user);
        $this->assertFalse($broker->tokenExists($user, $tokens[1]));
        $send();
        $this->travel(61)->minutes();
        $this->assertFalse($broker->tokenExists($user, $tokens[2]));
        $this->travelBack();
    }

    public function test_recovery_is_single_use_and_does_not_disclose_accounts(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'is_active' => true, 'email_verified_at' => null]);
        config(['mail.default' => 'smtp']);
        $token = null;
        \Illuminate\Support\Facades\Mail::shouldReceive('raw')->once()->andReturnUsing(function ($body) use (&$token) {
            $token = explode('#reset=', $body)[1];
        });
        $this->postJson('/office-api/forgot', ['email' => 'unknown@example.test'])->assertNoContent();
        $this->postJson('/office-api/forgot', ['email' => $user->email])->assertNoContent();
        $this->assertNotEmpty($token);
        $this->assertDatabaseMissing('password_reset_tokens', ['token' => $token]);
        $password = 'Changed-test-123';
        $data = ['email' => $user->email, 'token' => $token, 'password' => $password, 'password_confirmation' => $password];
        $this->postJson('/office-api/reset', $data)->assertOk();
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->postJson('/office-api/reset', $data)->assertUnprocessable();
        $this->postJson('/office-api/login', ['email' => $user->email, 'password' => $password])->assertOk();
        $user->update(['role' => 'agent']);
        $user->update(['role' => 'admin']);
        $this->app['auth']->forgetGuards();
        $this->getJson('/office-api/leads')->assertUnauthorized();
    }

    public function test_vehicle_rentals_filter_price_and_reject_sale_transitions(): void
    {
        $brand = \App\Models\VehicleBrand::create(['name_ar' => 'Demo', 'slug' => 'demo']);
        $attributes = ['vehicle_brand_id' => $brand->id, 'is_published' => true, 'price' => '45.25', 'currency' => 'USD'];
        $vehicle = \App\Models\Vehicle::create($attributes + ['title' => 'Rent', 'listing_type' => 'rent', 'rent_period' => 'day']);
        \App\Models\Vehicle::create($attributes + ['title' => 'Sale']);
        $this->getJson('/api/v1/vehicles?listing_type=rent&rent_period=day&min_price=45.25&currency=USD')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.price_decimal', '45.25')
            ->assertJsonPath('data.0.listing_type', 'rent');
        $this->getJson('/api/v1/vehicles?min_price=45.26&max_price=45.25')->assertUnprocessable();
        $this->getJson('/api/v1/properties?min_price=100&max_price=99')->assertUnprocessable();
        $this->getJson('/api/v1/vehicles?listing_type=sale&rent_period=day')->assertUnprocessable();
        $this->getJson('/api/v1/vehicles?listing_type=rent&rent_period=week')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/vehicles/'.$vehicle->code)->assertOk()->assertJsonPath('data.rent_period', 'day');
        $vehicle->fresh()->update(['is_rented' => true]);
        $this->getJson('/api/v1/vehicles/'.$vehicle->code)->assertNotFound();
        $vehicle->fresh()->update(['is_rented' => false, 'is_published' => true]);
        $this->assertFalse($vehicle->fresh()->is_published);
        foreach (['price' => 0, 'rent_period' => null, 'status' => 'sold'] as $key => $value) {
            try {
                $vehicle->fresh()->update([$key => $value]);
                $this->fail('Invalid rental allowed');
            } catch (\Illuminate\Validation\ValidationException $error) {
                $this->assertArrayHasKey($key, $error->errors());
            }
        }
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
        $this->getJson('/office-api/leads?status=sold')->assertUnprocessable();
        $this->getJson('/office-api/leads?status=closed&q=Sam')->assertJsonPath('total', 0);
        $this->getJson('/office-api/leads?status=new&q=Sam')
            ->assertJsonPath('total', 1)->assertJsonPath('rows.0.id', $lead->id);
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
