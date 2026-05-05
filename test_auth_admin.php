<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;

$user = User::where('username', 'admin')->first();
$token = $user->createToken('test')->plainTextToken;
echo $token . "\n";
