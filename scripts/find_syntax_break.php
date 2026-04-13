<?php
$path = __DIR__ . '/../admin/product-certificates.php';
$lines = file($path);
$n = count($lines);
$lastGood = 0;
for ($i=1; $i<= $n; $i++) {
    $tmp = __DIR__ . '/tmp_test.php';
    file_put_contents($tmp, implode('', array_slice($lines, 0, $i)));
    $out = shell_exec('php -l ' . escapeshellarg($tmp) . ' 2>&1');
    if (strpos($out, 'Errors') === false && strpos($out, 'Parse error') === false) {
        $lastGood = $i;
    }
}
echo "Last good prefix length: $lastGood\n";
if ($lastGood > 0) {
    echo "Context around last good prefix:\n";
    $start = max(1, $lastGood - 10);
    $end = min($n, $lastGood + 20);
    for ($ln = $start; $ln <= $end; $ln++) {
        echo sprintf('%4d: %s', $ln, rtrim($lines[$ln-1])) . PHP_EOL;
    }
}
@unlink(__DIR__ . '/tmp_test.php');
