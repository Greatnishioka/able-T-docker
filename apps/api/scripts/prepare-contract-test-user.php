<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$email = getenv('CONTRACT_TEST_EMAIL') ?: 'contract-user@example.com';
$password = getenv('CONTRACT_TEST_PASSWORD') ?: 'password';

$user = User::query()->firstOrNew(['email' => $email]);
$user->forceFill([
    'user_uuid' => $user->user_uuid ?: (string) Str::uuid(),
    'name' => 'Contract Test User',
    'email' => $email,
    'email_verified_at' => now(),
    'password' => Hash::make($password),
]);
$user->save();

fwrite(STDOUT, "Prepared contract test user: {$email}\n");
