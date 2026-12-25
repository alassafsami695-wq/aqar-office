<?php

use App\Models\Lead;
use App\Models\User;
use App\Support\Platform;
use App\Support\Settings;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
function checkFixture(bool $ok): void {
    if (! $ok) {
        throw new RuntimeException('MySQL integration assertion failed.');
    }
}
$name = getenv('DB_DATABASE');
checkFixture(app()->environment('integration') && config('platform.shared') &&
    preg_match('/^office_test_[a-f0-9]{12}$/D', $name) && config('database.connections.mysql.database') === $name);
$pdo = new PDO('mysql:host=127.0.0.1;port=33189', 'root', '');
checkFixture(realpath($pdo->query('SELECT @@datadir')->fetchColumn()) === realpath(getenv('TEST_DATADIR')));
$pdo->exec("CREATE DATABASE $name CHARACTER SET utf8mb4");
checkFixture(realpath(DB::selectOne('SELECT @@datadir AS path')->path) === realpath(getenv('TEST_DATADIR')));
foreach (['migrations', 'platform', 'mysql'] as $dir) {
    checkFixture(Artisan::call('migrate', ['--path' => 'database/'.$dir, '--force' => true]) === 0);
}
DB::table('operators')->insert(['email' => 'operator@example.test', 'password' => bcrypt(getenv('TEST_PASSWORD')),
    'mfa_secret' => encrypt((new PragmaRX\Google2FA\Google2FA())->generateSecretKey(32))]);
foreach (['A' => 'office-alpha.localhost', 'B' => '127.0.0.1'] as $key => $domain) {
    $id = DB::table('agencies')->insertGetId(['name' => 'Fixture '.$key, 'email' => 'office@example.test',
        'domain' => $domain, 'mount' => $key === 'A' ? 'alpha' : null,
        'database_name' => $key, 'state' => 'active', 'plan' => 'monthly']);
    $agency = DB::table('agencies')->find($id);
    Platform::provision($agency, getenv('TEST_PASSWORD'));
    $lead = Lead::create(['name' => $agency->name, 'phone' => '000000000', 'source' => 'contact_form']);
    checkFixture(User::count() === 1 && Lead::count() === 1 && (int) $lead->office_id === $id);
    Settings::set('office_name', $agency->name);
    if ($key === 'A') {
        $first = $agency;
        $prior = $lead;
        $token = Password::createToken(User::firstOrFail());
    }
}
checkFixture(! Password::tokenExists(User::firstOrFail(), $token));
checkFixture(Lead::whereKey($prior->id)->update(['name' => 'wrong']) === 0);
checkFixture(Lead::whereKey($prior->id)->delete() === 0);
Platform::connect($first);
checkFixture(Lead::firstOrFail()->name === 'Fixture A' && Settings::get('office_name') === 'Fixture A');
checkFixture(Password::tokenExists(User::firstOrFail(), $token));
echo "Shared MySQL office scope, reset tokens and settings passed\n";
