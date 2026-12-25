<?php

namespace Tests\Feature;

use App\Http\Controllers\PlatformController;
use App\Support\Platform;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PlatformTest extends TestCase
{
    private string $otp;

    protected function setUp(): void
    {
        parent::setUp();
        config(['platform.host' => 'panel.test', 'database.connections.platform.database' => ':memory:']);
        DB::purge('platform');
        $this->artisan('migrate', ['--database' => 'platform', '--path' => 'database/platform', '--force' => true])->assertSuccessful();
        $authenticator = new \PragmaRX\Google2FA\Google2FA();
        $secret = $authenticator->generateSecretKey(32);
        $this->otp = $authenticator->getCurrentOtp($secret);
        Platform::table('operators')->insert(['email' => 'operator@test.com', 'mfa_secret' => encrypt($secret), 'password' => bcrypt('secret')]);
        Platform::table('agencies')->insert(['domain' => 'office.test', 'name' => 'Office', 'email' => 'owner@test.com',
            'database_name' => 'office', 'plan' => 'monthly', 'state' => 'active']);
    }

    public function test_local_password_only_is_limited_to_the_local_panel(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        config(['platform.host' => 'panel.localhost', 'platform.local_password_only' => true]);
        Platform::table('operators')->update(['mfa_secret' => null]);
        $url = 'http://panel.localhost/super';
        $credentials = ['action' => 'login', 'email' => 'operator@test.com', 'password' => 'secret'];
        $this->get($url)->assertOk()->assertDontSee('name="otp"', false);
        $csrf = ['_token' => bin2hex(random_bytes(20))];
        $this->withSession($csrf)->post($url, ['password' => 'wrong'] + $credentials + $csrf)
            ->assertRedirect()->assertSessionMissing('operator');
        $this->withSession($csrf)->post($url, $credentials + $csrf)->assertRedirect();
        $this->withSession(['operator' => 1])->get($url)->assertSee('office.test');
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.12'])->get($url)
            ->assertSee('name="otp"', false)->assertDontSee('office.test');
        $this->app->detectEnvironment(fn () => 'production');
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->get($url)
            ->assertSee('name="otp"', false)->assertDontSee('office.test');
    }

    public function test_operator_requires_a_fresh_code(): void
    {
        $url = 'https://panel.test/super';
        $credentials = ['action' => 'login', 'email' => 'operator@test.com', 'password' => 'secret'];
        $this->post($url, $credentials)->assertSessionMissing('operator');
        $this->post($url, $credentials + ['otp' => $this->otp])->assertRedirect();
        $this->assertGreaterThan(0, Platform::table('operators')->value('last_otp'));
        $this->withSession(['operator' => 1])->post($url, ['action' => 'logout'])->assertRedirect();
        $this->post($url, $credentials + ['otp' => $this->otp])->assertSessionMissing('operator');
    }

    public function test_provisioning_runs_migrations_and_creates_only_the_owner(): void
    {
        config(['database.connections.mysql' => config('database.connections.sqlite'),
            'platform.cpanel' => 'server.test', 'platform.user' => 'demo', 'platform.token' => 'token']);
        Http::fake(['server.test*' => Http::response(['status' => 1])]);
        Http::preventStrayRequests();
        $agency = Platform::table('agencies')->first();
        $agency->database_name = ':memory:';
        Platform::provision($agency, 'test-password');
        $this->assertSame('agency', DB::getDefaultConnection());
        $this->assertSame(['owner@test.com'], DB::table('users')->pluck('email')->all());
        $this->assertSame('Office', Settings::get('office_name'));
        Http::assertSentCount(2);
        $this->assertSame('', Settings::get('phone_primary'));
        $ticket = str_repeat('a', 64);
        Platform::table('agencies')->update(['ticket' => hash('sha256', $ticket), 'deadline' => time() + 30, 'requested_by' => 'support@example.com']);
        $request = Request::create('/support-login', 'POST', ['ticket' => $ticket]);
        $request->attributes->set('agency', Platform::table('agencies')->first());
        $request->setLaravelSession(app('session')->driver());
        $controller = app(PlatformController::class);
        $controller->support($request);
        $this->assertAuthenticated();
        $this->assertNull(Platform::table('agencies')->value('ticket'));
        $this->expectException(HttpException::class);
        $controller->support($request);
    }

    public function test_registration_cannot_be_submitted_twice(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'registrant');
        try {
            file_put_contents($file, '{"FirstName":"Test"}');
            config(['platform.contact' => $file, 'platform.registrar' => 'example', 'platform.api_key' => 'test',
                'platform.ip' => '192.0.2.1', 'platform.live' => false]);
            Http::fake(['*' => Http::response(
                '<ApiResponse><CommandResponse><DomainCreateResult Registered="true" OrderID="51"/></CommandResponse></ApiResponse>')]);
            $this->post('https://panel.test/super', ['action' => 'login', 'otp' => $this->otp, 'email' => 'operator@test.com', 'password' => 'secret'])->assertRedirect();
            $params = ['action' => 'purchase', 'domain' => 'agency.com', 'confirm' => 'agency.com', 'approve' => 'on'];
            $this->withSession(['operator' => 1])->post('https://panel.test/super', $params)->assertRedirect();
            $this->assertSame('registered #51', Platform::table('orders')->value('status'));
            $this->withSession(['operator' => 1])->post('https://panel.test/super', $params)->assertStatus(409);
            Http::assertSentCount(1);
        } finally {
            unlink($file);
        }
    }

    public function test_public_data_and_feature_switches_follow_the_host(): void
    {
        $files = [];
        config(['database.connections.mysql' => config('database.connections.sqlite'), 'platform.proxy_key' => 'internal']);
        try {
            Platform::table('agencies')->delete();
            foreach (['alpha.test', 'beta.test'] as $domain) {
                $files[] = $file = tempnam(sys_get_temp_dir(), 'office');
                Platform::table('agencies')->insert(['name' => $domain, 'domain' => $domain, 'email' => 'admin@'.$domain,
                    'database_name' => $file, 'plan' => 'monthly', 'state' => 'active']);
                Platform::connect(Platform::table('agencies')->where('domain', $domain)->first());
                $this->artisan('migrate', ['--database' => 'agency', '--force' => true])->assertSuccessful();
                Settings::setMany(['office_name' => $domain, 'enable_vehicles' => $domain === 'beta.test']);
            }
            $this->getJson('https://alpha.test/api/v1/site')->assertOk()->assertJsonPath('data.settings.office_name', 'alpha.test');
            $this->getJson('https://alpha.test/api/v1/vehicles')->assertNotFound();
            $this->getJson('https://internal.test/api/v1/site', ['X-Agency' => 'beta.test', 'X-Platform-Key' => 'internal'])
                ->assertOk()->assertJsonPath('data.settings.office_name', 'beta.test');
            $this->getJson('https://beta.test/api/v1/vehicles')->assertOk();
            config(['platform.main' => 'main.test']);
            $headers = ['X-Agency' => 'main.test/beta', 'X-Platform-Key' => 'internal'];
            Platform::table('agencies')->where('domain', 'beta.test')->update(['mount' => 'beta', 'design' => 'modern']);
            $this->getJson('https://internal.test/api/v1/site', $headers)->assertOk()
                ->assertJsonPath('data.settings.design', 'modern')->assertJsonPath('data.settings.office_name', 'beta.test');
            $this->getJson('https://internal.test/office-api/session', $headers)->assertForbidden();
            $this->getJson('https://internal.test/api/v1/site', ['X-Agency' => 'main.test/missing', 'X-Platform-Key' => 'internal'])->assertNotFound();
            $this->getJson('https://alpha.test/api/v1/site')->assertJsonPath('data.settings.office_name', 'alpha.test');
        } finally {
            DB::purge('agency');
            foreach ($files as $file) {
                unlink($file);
            }
            Settings::resetLoaded();
        }
    }

    public function test_only_operator_can_change_design_and_existing_records_are_preserved(): void
    {
        config(['platform.main' => 'main.test']);
        $url = 'https://panel.test/super';
        $data = ['action' => 'design', 'design' => 'luxury', 'domain' => 'office.test'];
        $this->post($url, $data)->assertForbidden();
        $this->post($url, ['action' => 'login', 'otp' => $this->otp, 'email' => 'operator@test.com', 'password' => 'secret'])->assertRedirect();
        $this->withSession(['operator' => 1])->get($url)->assertSee('https://main.test/preview/modern');
        $this->withSession(['operator' => 1])->post($url, $data)->assertRedirect()->assertSessionHasNoErrors();
        $agency = Platform::table('agencies')->first();
        $this->assertSame('luxury', $agency->design);
        $this->assertSame('office', $agency->database_name);
        $this->withSession(['operator' => 1])->postJson($url, ['design' => 'invalid'] + $data)->assertUnprocessable();
    }

    public function test_existing_localhost_office_can_switch_designs_without_allowing_localhost_registration(): void
    {
        Platform::table('agencies')->update(['domain' => 'localhost', 'legacy' => true]);
        $panel = 'https://panel.test/super';
        $this->post($panel, ['action' => 'login', 'otp' => $this->otp, 'email' => 'operator@test.com', 'password' => 'secret'])->assertRedirect();
        foreach (['modern', 'luxury', 'classic'] as $design) {
            $this->withSession(['operator' => 1])->post($panel, [
                'action' => 'design', 'domain' => 'localhost', 'design' => $design,
            ])->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame($design, Platform::table('agencies')->sole()->design);
        }
        foreach (['create', 'purchase'] as $action) {
            $this->withSession(['operator' => 1])->postJson($panel, [
                'action' => $action, 'domain' => 'localhost',
            ])->assertJsonValidationErrors('domain');
        }
    }

    public function test_host_boundaries_and_subscription(): void
    {
        $this->get('https://office.test/super')->assertNotFound();
        $this->get('https://panel.test/admin')->assertNotFound();
        $this->get('https://unknown.test/api/v1/site')->assertNotFound();
        $this->get('https://office.test/', ['X-Agency' => 'other.test'])->assertForbidden();
        Platform::table('agencies')->update(['expires' => today()->subDay()->toDateString()]);
        $this->get('https://office.test/')->assertForbidden();
        $this->post('https://panel.test/super', ['action' => 'activate', 'domain' => 'office.test'])->assertForbidden();
    }

    public function test_operator_can_manage_agency_and_record_activities(): void
    {
        $url = 'https://panel.test/super';
        $this->get($url)->assertOk()->assertDontSee('office.test');
        $this->post($url, ['action' => 'login', 'otp' => $this->otp, 'email' => 'operator@test.com', 'password' => 'secret'])->assertRedirect();
        $this->withSession(['operator' => 1])->get($url)->assertOk()->assertSee('office.test');
        foreach (['plan', 'payment', 'support', 'suspend'] as $action) {
            $response = $this->withSession(['operator' => 1])->post($url, ['domain' => 'office.test', 'action' => $action,
                'plan' => 'trial', 'amount' => '10.50', 'currency' => 'USD']);
            if ($action === 'support') {
                $response->assertOk()->assertSee('https://office.test/support-login');
            } else {
                $response->assertRedirect()->assertSessionHasNoErrors();
            }
        }
        $this->assertEquals(4, Platform::table('activity')->count());
        $this->assertEquals(today()->addDays(14)->toDateString(), Platform::table('agencies')->value('expires'));
        $this->get('https://office.test/')->assertForbidden();
    }
}
