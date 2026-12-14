<?php
declare(strict_types=1);
// AI contribution: Codex implemented periodic verification for interrupted test checkouts.
require dirname(__DIR__) . '/app/bootstrap.php';

use MedSupply\Models\Store;
use MedSupply\Services\Paystack;

if (PHP_SAPI !== 'cli' || !Paystack::enabled()) exit(1);
$provider = new Paystack();
$provider->assertConfigured();
$db = database();
$store = new Store($db);
$ref = $argv[1] ?? null;
if ($ref !== null) {
    $order = $store->paystackOrder($ref);
    if (!$order) {
        fwrite(STDERR, "No matching test payment.\n");
        exit(1);
    }
    $references = [$ref];
} else {
    // A bounded pass. Pending/unknown transactions are never interpreted as declines.
    $references = $db->query("SELECT reference FROM ms_orders WHERE payment_status='Paystack pending'
        ORDER BY id ASC LIMIT 20")->fetchAll(PDO::FETCH_COLUMN);
}
$failed = 0;
foreach ($references as $reference) {
    try {
        $order = $store->paystackOrder($reference);
        if ($order['payment_status'] === 'Paystack pending') {
            $store->reconcilePaystack($order, $provider->verify($reference));
        }
        echo $reference . ': ' . $store->paystackOrder($reference)['payment_status'] . PHP_EOL;
    } catch (Throwable) {
        ++$failed;
        fwrite(STDERR, $reference . ": could not reconcile. No unverified payment was applied.\n");
    }
}
exit($failed ? 1 : 0);
