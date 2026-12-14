<?php
declare(strict_types=1);
// AI contribution: Codex authored these synthetic, network-free payment regression cases.
require dirname(__DIR__) . '/app/bootstrap.php';

use MedSupply\Models\Store;
use MedSupply\Services\Paystack;

function check(bool $condition): void
{
    if (!$condition) throw new RuntimeException('Payment regression check failed at ' . debug_backtrace()[0]['line']);
}

putenv('MEDSUPPLY_PAYMENT_MODE=paystack-test');
putenv('PAYSTACK_SECRET_KEY=sk_test_SYNTHETICFIXTURE');
putenv('PAYSTACK_WEBHOOK_SIGNING_SECRET=whsec_SYNTHETICFIXTURE');
$provider = new Paystack();
$body = '{"event":"charge.success"}';
$legacy = hash_hmac('sha512', $body, 'sk_test_SYNTHETICFIXTURE');
$time = (string) time();
$modern = 't=' . $time . ',v1=whk_fixture:' . hash_hmac('sha512', $time . '.' . $body, 'whsec_SYNTHETICFIXTURE');
check($provider->validWebhook($body, $legacy));
check($provider->validWebhook($body, '', $modern));
check(!$provider->validWebhook($body . ' ', $legacy));
check(!$provider->validWebhook($body, $legacy, $modern . ',t=' . $time));
check(!$provider->validWebhook($body, $legacy, str_replace('t=' . $time, 't=1000000000', $modern)));
putenv('MEDSUPPLY_PUBLIC_BASE_URL=https://assessment.example.test:8443/student/medsupply/');
check($provider->endpoint('payment-return') === 'https://assessment.example.test:8443/student/medsupply/?page=payment-return');
check($provider->endpoint('paystack-webhook') === 'https://assessment.example.test:8443/student/medsupply/?page=paystack-webhook');
foreach (['http://assessment.example.test', 'https://user@assessment.example.test',
    'https://assessment.example.test/../test', 'https://assessment.example.test/a%2Fb',
    'https://assessment.example.test?bad=yes'] as $invalid) {
    putenv('MEDSUPPLY_PUBLIC_BASE_URL=' . $invalid);
    try {
        $provider->endpoint('payment-return');
        throw new RuntimeException('Accepted an invalid payment base URL');
    } catch (DomainException) {}
}
putenv('MEDSUPPLY_PUBLIC_BASE_URL');
putenv('MEDSUPPLY_PUBLIC_ORIGIN=https://192.0.2.25');
check($provider->endpoint('payment-return') === 'https://192.0.2.25/?page=payment-return');
$provider->assertConfigured();
putenv('PAYSTACK_SECRET_KEY=sk_live_NOTALIVEKEY');
try {
    $provider->assertConfigured();
    throw new RuntimeException('Unexpected live key acceptance');
} catch (DomainException) {}

$db = new PDO('sqlite::memory:', options: [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec(strtr(file_get_contents(ROOT . '/database/schema.sql'), ['{{id}}' => 'INTEGER PRIMARY KEY', '{{fk}}' => 'INTEGER']));
$db->exec("INSERT INTO ms_users(name,email,password_hash,role) VALUES ('Test','test@example.test','fixture','customer')");
$db->exec("INSERT INTO ms_products(name,category,description,pack,price,bulk_price,bulk_min,stock) VALUES ('Test','Workwear','Synthetic','one',1000,900,10,5)");
$store = new Store($db);
$orderId = $store->checkout(1, [1 => 2], 'Local sample address', 'momo', 'approved', true);
$order = $store->order($orderId, 1);
check($order['status'] === 'Awaiting payment');
check((int)$store->product(1)['stock'] === 3);
check($store->paystackOrder($order['reference'], 2) === null);
$attempt = $store->paystackOrder($order['reference'], 1);
$reply = ['reference' => $order['reference'], 'domain' => 'test', 'currency' => 'GHS', 'amount' => 4000, 'customer' => ['email' => 'test@example.test'], 'status' => 'success'];
foreach (['amount' => 100, 'currency' => 'NGN', 'domain' => 'live', 'customer' => ['email' => 'other@example.test'], 'reference' => 'different'] as $key => $value) {
    try {
        $store->reconcilePaystack($attempt, [$key => $value] + $reply);
        throw new RuntimeException('Accepted mismatched ' . $key);
    } catch (DomainException) {}
}
$store->reconcilePaystack($attempt, ['status' => 'pending'] + $reply);
check($store->order($orderId, 1)['status'] === 'Awaiting payment');
$store->reconcilePaystack($attempt, $reply);
$store->reconcilePaystack($attempt, $reply);
check($store->order($orderId, 1)['payment_status'] === 'Paystack paid');
check(count($store->order($orderId, 1)['events']) === 2);
$store->advance($orderId, 'Confirmed');
check($store->order($orderId, 1)['status'] === 'Packed');

$failedId = $store->checkout(1, [1 => 1], 'Local sample address', 'card', 'approved', true);
$failed = $store->order($failedId, 1);
$failedAttempt = $store->paystackOrder($failed['reference']);
$decline = ['reference' => $failed['reference'], 'amount' => 3000, 'status' => 'failed'] + $reply;
$store->reconcilePaystack($failedAttempt, $decline);
$store->reconcilePaystack($failedAttempt, $decline);
check($store->order($failedId, 1)['status'] === 'Payment failed');
check((int)$store->product(1)['stock'] === 3);

echo "Passed: checkout URLs, signatures, test-only mode, reservations, ownership, provider matching, duplicate success/failure, and fulfilment.\n";
