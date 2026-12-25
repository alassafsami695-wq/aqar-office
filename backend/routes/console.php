<?php

use App\Models\User;
use App\Support\Platform;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('platform:init {domain} {email}', function () {
    if (config('platform.shared')) {
        $this->error('Use the existing MySQL registry and platform:mfa.');
        return 1;
    }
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
    if (config('platform.shared')) {
        $this->error('Shared MySQL migrations run once, not per office.');
        return 1;
    }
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

Artisan::command('platform:operator {email}', function () {
    $email = strtolower($this->argument('email'));
    if (! config('platform.shared') || ! filter_var($email, FILTER_VALIDATE_EMAIL)
        || Platform::table('operators')->exists() || ! $this->input->isInteractive()) {
        $this->error('Requires an empty shared operator registry and a valid address.');
        return 1;
    }
    $password = (string) $this->secret('Super Admin password (12-72 bytes)');
    if (strlen($password) < 12 || strlen($password) > 72) {
        $this->error('Invalid password length.');
        return 1;
    }
    Platform::table('operators')->insert(['email' => $email, 'password' => bcrypt($password)]);
    $this->info('Run platform:mfa for this operator before signing in.');
    return 0;
});

Artisan::command('platform:mfa {email}', function () {
    $query = Platform::table('operators')->where('email', strtolower($this->argument('email')));
    $operator = $query->first();
    if (! $operator || ! $this->input->isInteractive() ||
        ! \Illuminate\Support\Facades\Hash::check((string) $this->secret('Operator password'), $operator->password)) {
        $this->error('Authentication failed.');
        return 1;
    }
    $authenticator = new \PragmaRX\Google2FA\Google2FA();
    $secret = $authenticator->generateSecretKey(32);
    $this->line('Enter this setup key privately in your authenticator: '.$secret);
    $code = (string) $this->secret('Authenticator code');
    $step = $authenticator->verifyKeyNewer($secret, $code, 0, 1);
    if (! is_int($step) || ! $query->where('password', $operator->password)
        ->where('mfa_secret', $operator->mfa_secret)
        ->update(['mfa_secret' => encrypt($secret), 'last_otp' => $step])) {
        $this->error('Enrollment failed. No changes saved.');
        return 1;
    }
    $this->info('Authenticator linked. Sign in with the next code.');
    return 0;
});
