<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$domains = App\Models\Domain::query()->select('id','domain','shop_id')->limit(50)->get()->toArray();
echo json_encode($domains, JSON_PRETTY_PRINT);
