<?php

use App\Models\User;
use App\Support\Platform;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('platform:init {domain} {email}', function () {
    $host = strtolower($this->argument('domain'));
    $email = strtolower($this->argument('email'));
    if (! config('platform.host') || config('platform.host') === $host ||
        ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) ||
        ! filter_var($email, FILTER_VALIDATE_EMAIL) || config('database.default') !== 'mysql') {
        return $this->error('Check PLATFORM_HOST, office domain, operator email and MySQL configuration.');
    }
    $owner = User::where('role', 'admin')->where('is_active', true)->oldest('id')->firstOrFail();
    $file = storage_path('app/platform.sqlite');
    if (! file_exists($file)) {
        touch($file);
    }
    if ($this->call('migrate', ['--database' => 'platform', '--path' => 'database/platform', '--force' => true])) {
        return 1;
    }
    $db = DB::connection('platform');
    if ($db->table('operators')->exists()) {
        return $this->error('Already initialized.');
    }
    $password = $this->secret('Super Admin password (12+ characters)');
    if (strlen($password) < 12) {
        return $this->error('Password too short.');
    }
    $db->transaction(function () use ($db, $email, $password, $host, $owner) {
        $db->table('operators')->insert(['email' => $email, 'password' => bcrypt($password)]);
        $db->table('agencies')->insert(['domain' => $host, 'email' => $owner->email, 'legacy' => true,
            'name' => $owner->name, 'database_name' => config('database.connections.mysql.database'),
            'state' => 'active', 'plan' => 'legacy']);
    });
    $this->info('Platform initialized. Existing agency linked.');
});

Artisan::command('platform:migrate {domain}', function () {
    $agency = Platform::table('agencies')->where('domain', $this->argument('domain'))->first();
    if (! $agency || ! in_array($agency->state, ['active', 'suspended'])) {
        $this->error('Unknown or incomplete agency.');

        return 1;
    }
    Platform::connect($agency);

    return $this->call('migrate', ['--database' => 'agency', '--force' => true]);
});

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
