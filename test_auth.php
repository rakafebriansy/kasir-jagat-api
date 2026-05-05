<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Http\Request;
use App\Modules\Core\Http\Controllers\AuthController;

$user = User::where('username', 'siti')->first();
if ($user) {
    echo "Found user: " . $user->username . "\n";
    $token = $user->createToken('test')->plainTextToken;
    echo "Created token: " . $token . "\n";
} else {
    echo "User not found\n";
}
