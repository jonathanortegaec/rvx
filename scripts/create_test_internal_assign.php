<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    // Import classes
    \App\Models\InternalAssign::unguard();

    $user = \App\Models\User::whereHas('role', function($q){ $q->where('name','delivery'); })->first() ?? \App\Models\User::first();
    $pt = \App\Models\Catalog::byGroup('package_type')->active()->ordered()->first();

    if (!$user) {
        echo "No users found to assign.\n";
        exit(1);
    }
    if (!$pt) {
        echo "No package type catalog entry found.\n";
        exit(1);
    }

    $ia = \App\Models\InternalAssign::create([
        'user_id' => $user->id,
        'plan_delivery_date' => date('Y-m-d'),
        'route' => 'TEST',
        'sequences' => '1,2,3',
        'missing_packages' => '',
        'missed_packages' => '',
        'refund_sequences' => '',
        'driver_name' => $user->name,
        'status' => 'pending',
        'notes' => 'automated test',
    ]);

    $ia->packageTypes()->attach([
        $pt->id => ['quantity' => 3, 'price' => floatval($pt->value)],
    ]);

    echo 'created '.$ia->id."\n";
} catch (\Throwable $e) {
    echo 'Error: '.$e->getMessage()."\n";
    echo $e->getTraceAsString()."\n";
    exit(1);
}
