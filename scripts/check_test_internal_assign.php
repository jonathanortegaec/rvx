<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$id = $argv[1] ?? null;
if (!$id) {
    echo "Usage: php check_test_internal_assign.php {id}\n";
    exit(1);
}

$ia = \App\Models\InternalAssign::with('packageTypes')->find($id);
if (!$ia) {
    echo "InternalAssign with id $id not found\n";
    exit(1);
}

echo "InternalAssign {$ia->id} - sequences: {$ia->sequences}\n";
foreach ($ia->packageTypes as $pt) {
    echo "PackageType: {$pt->value} (catalog id {$pt->id}) - quantity={$pt->pivot->quantity} price={$pt->pivot->price}\n";
}
