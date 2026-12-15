<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$report = \App\Support\BookAudioAvailability::diagnostics();
foreach ($report['checks'] as $item) {
    $state = $item['ok'] === null ? 'INFO' : ($item['ok'] ? 'OK' : 'FAILED');
    echo $state . ' - ' . $item['name'] . PHP_EOL . $item['detail'] . PHP_EOL;
}
echo $report['ready'] ? "CLI audio-ready\n" : "CLI audio unavailable\n";
exit($report['ready'] ? 0 : 1);
