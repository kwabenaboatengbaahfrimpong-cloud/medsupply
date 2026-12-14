<?php
declare(strict_types=1);

namespace MedSupply\Controllers;

use DomainException;
use MedSupply\Models\Store;
use MedSupply\Services\Paystack;
use RuntimeException;

// AI contribution: Codex implemented routing, authorization, validation and session-bound checkout.
final class ShopController
{
    public function __construct(private Store $store) {}

    public function run(): void
    {
        $page = input('page', $_GET) ?: 'catalog';
        $id = max(0, (int) input('id', $_GET));
        $hostedPayment = Paystack::enabled();
        if ($page === 'paystack-webhook') $this->webhook();
        $user = isset($_SESSION['user_id']) ? $this->store->user((int) $_SESSION['user_id']) : null;
        $cart = $_SESSION['cart'] ?? [];
        $notice = $_SESSION['notice'] ?? null;
        unset($_SESSION['notice']);
        $error = null;
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            if (!hash_equals(token(), input('csrf', $_POST))) {
                http_response_code(403);
                exit('This form has expired. Go back and refresh the page before retrying.');
            }
            try {
                $this->post(input('action', $_POST), $user, $cart);
            } catch (DomainException $problem) {
                http_response_code(422);
                $error = $problem->getMessage();
            }
        }
        if ($page === 'payment-return') {
            if (!$user) go('signin');
            $order = $this->store->paystackOrder(input('reference', $_GET), (int) $user['id']);
            if (!$order) go('account');
            go('order', ['id' => $order['id']]);
        }
        if (in_array($page, ['account', 'order', 'admin'], true) && !$user) {
            $_SESSION['notice'] = 'Sign in to continue.';
            go('signin');
        }
        if ($page === 'admin' && ($user['role'] ?? '') !== 'admin') {
            http_response_code(403);
            $page = 'notfound';
        }
        $categories = Store::CATEGORIES;
        $search = substr(input('search', $_GET), 0, 100);
        $category = input('category', $_GET);
        if (!in_array($category, $categories, true)) $category = '';
        $cartCount = array_sum($cart);
        if ($page === 'catalog') {
            $products = $this->store->products($search, $category);
        } elseif ($page === 'product') {
            $product = $this->store->product($id);
            if (!$product || !$product['active'] || ($product['expiry'] && $product['expiry'] < gmdate('Y-m-d'))) {
                http_response_code(404);
                $page = 'notfound';
            }
        } elseif ($page === 'cart') {
            $quote = $this->store->quote($cart, $user);
        } elseif ($page === 'account') {
            $orders = $this->store->orders((int) $user['id']);
        } elseif ($page === 'order') {
            $order = $this->store->order($id, $user['role'] === 'admin' ? null : (int) $user['id']);
            if (!$order) {
                $page = 'notfound';
                http_response_code(404);
            }
        } elseif ($page === 'admin') {
            $products = $this->store->products(admin: true);
            $expiryAlerts = $this->store->expiryAlerts();
            $orders = $this->store->orders();
            $applications = $this->store->applications();
            $editProduct = $id ? $this->store->product($id) : null;
        } elseif (!in_array($page, ['signin', 'register', 'notfound', 'ai-declaration'], true)) {
            $page = 'notfound';
            http_response_code(404);
        }
        require ROOT . '/app/Views/page.php';
    }

    private function post(string $action, ?array $user, array $cart): never
    {
        $id = $this->number('id', 0, PHP_INT_MAX, 0);
        switch ($action) {
            case 'signin':
            case 'register':
                if ($user) go('account');
                $email = strtolower($this->field('email', 190));
                $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
                if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) > 72 || strlen($password) < 8) {
                    throw new DomainException('Enter a valid email and a password of 8 to 72 characters.');
                }
                if ($action === 'register') {
                    $userId = $this->store->register($this->field('name', 100), $email, $password);
                    $next = 'account';
                } else {
                    $account = $this->store->account($email);
                    if (!$account || !password_verify($password, $account['password_hash'])) {
                        throw new DomainException('That email and password combination did not match.');
                    }
                    $userId = (int) $account['id'];
                    $next = $account['role'] === 'admin' ? 'admin' : 'account';
                }
                session_regenerate_id(true);
                unset($_SESSION['csrf']);
                $_SESSION['user_id'] = $userId;
                go($next);

            case 'signout':
                $_SESSION = [];
                session_regenerate_id(true);
                go('catalog');

            case 'add':
            case 'quantity':
                $quantity = $this->number('quantity', $action === 'add' ? 1 : 0, 999);
                $quantity += $action === 'add' ? ($cart[$id] ?? 0) : 0;
                if ($quantity > 0) {
                    $product = $this->store->product($id);
                    if (!Store::available($product) || $quantity > $product['stock'] || $quantity > 999) {
                        throw new DomainException('That quantity is not available.');
                    }
                    if (!isset($cart[$id]) && count($cart) >= 50) {
                        throw new DomainException('Your basket can hold up to 50 different items.');
                    }
                    $cart[$id] = $quantity;
                } else {
                    unset($cart[$id]);
                }
                $_SESSION['cart'] = $cart;
                $_SESSION['notice'] = 'Basket updated.';
                go('cart');

            case 'checkout':
                $this->allow($user, 'customer');
                $method = input('method', $_POST);
                $outcome = input('outcome', $_POST);
                if (Paystack::enabled()) {
                    if (!in_array($method, ['momo', 'card'], true)) throw new DomainException('Choose a payment method.');
                    $provider = new Paystack();
                    $provider->assertConfigured();
                    $orderId = $this->store->checkout((int) $user['id'], $cart, $this->field('address', 220), $method, 'approved', true);
                    unset($_SESSION['cart']);
                    $order = $this->store->order($orderId, (int) $user['id']);
                    try {
                        $paymentUrl = $provider->initialize($order, $user['email']);
                    } catch (RuntimeException) {
                        $_SESSION['notice'] = 'Checkout did not open. No payment is confirmed. Check the order status before placing another order.';
                        go('order', ['id' => $orderId]);
                    }
                    $_SESSION['payment_links'][$orderId] = $paymentUrl;
                    header('Location: ' . $paymentUrl, true, 303);
                    exit;
                }
                if (!in_array($method, ['momo', 'card'], true) || !in_array($outcome, ['approved', 'declined'], true)) {
                    throw new DomainException('Choose Mobile Money or card to continue.');
                }
                $order = $this->store->checkout((int) $user['id'], $cart, $this->field('address', 220), $method, $outcome);
                unset($_SESSION['cart']);
                $_SESSION['notice'] = 'Order placed. No payment was collected.';
                go('order', ['id' => $order]);

            case 'verify_payment':
                $this->allow($user, 'customer');
                $order = $this->store->order($id, (int) $user['id']);
                if (!$order) { http_response_code(404); exit('Order not found.'); }
                $attempt = $this->store->paystackOrder($order['reference'], (int) $user['id']);
                if (!$attempt || !Paystack::enabled()) go('order', ['id' => $id]);
                if ($attempt['payment_status'] === 'Paystack pending') {
                    try {
                        $this->store->reconcilePaystack($attempt, (new Paystack())->verify($attempt['reference']));
                    } catch (RuntimeException) {
                        $_SESSION['notice'] = 'Payment verification is temporarily unavailable. Your order has not advanced.';
                    }
                }
                go('order', ['id' => $id]);

            case 'apply':
                $this->allow($user, 'customer');
                $this->store->apply((int) $user['id'], $this->field('business_name', 120), $this->field('licence', 80));
                $_SESSION['notice'] = 'Your business application was submitted.';
                go('account');

            case 'reorder':
                $this->allow($user, 'customer');
                if ($user['business_status'] !== 'approved') throw new DomainException('Reorder is available for approved businesses.');
                $order = $this->store->order($id, (int) $user['id']);
                if (!$order) { http_response_code(404); exit('Order not found.'); }
                if (!in_array($order['payment_status'], ['Test paid', 'Paystack paid'], true)) {
                    throw new DomainException('Only confirmed orders can be reordered.');
                }
                $next = $cart;
                foreach ($order['items'] as $item) {
                    $current = $this->store->product((int) $item['product_id']);
                    $qty = ($next[(int) $item['product_id']] ?? 0) + (int) $item['quantity'];
                    if (!Store::available($current) || $current['stock'] < $qty || $qty > 999) {
                        throw new DomainException('An item from this order is no longer available in that quantity.');
                    }
                    $next[(int) $item['product_id']] = $qty;
                }
                if (count($next) > 50) throw new DomainException('Your basket can hold up to 50 different items.');
                $_SESSION['cart'] = $next;
                $_SESSION['notice'] = 'Items added to your basket at current prices and availability.';
                go('cart');

            case 'review':
            case 'advance':
            case 'save_product':
                $this->allow($user, 'admin');
                if ($action === 'review') {
                    $this->store->review($id, input('decision', $_POST));
                } elseif ($action === 'advance') {
                    $this->store->advance($id, input('status', $_POST));
                } else {
                    $category = input('category', $_POST);
                    $expiry = input('expiry', $_POST);
                    $price = $this->price('price');
                    $bulk = $this->price('bulk_price');
                    if (!in_array($category, Store::CATEGORIES, true) || $bulk > $price) {
                        throw new DomainException('Select a category and keep the bulk price at or below retail.');
                    }
                    if ($expiry !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $expiry) ||
                        !checkdate((int) substr($expiry, 5, 2), (int) substr($expiry, 8, 2), (int) substr($expiry, 0, 4)))) {
                        throw new DomainException('Choose a valid expiry date.');
                    }
                    $this->store->saveProduct($id, [
                        $this->field('name', 120), $category, $this->field('description', 500),
                        $this->field('pack', 60), $price, $bulk,
                        $this->number('bulk_min', 1, 999), $this->number('stock', 0, 999999),
                        $expiry ?: null, input('active', $_POST) !== '' ? 1 : 0,
                    ]);
                }
                $_SESSION['notice'] = 'Admin update saved.';
                go('admin');

            default:
                http_response_code(400);
                exit('Unknown action.');
        }
    }

    private function webhook(): never
    {
        if (!Paystack::enabled() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(404);
            exit;
        }
        $provider = new Paystack();
        $raw = file_get_contents('php://input', false, null, 0, 65537);
        if (!is_string($raw) || strlen($raw) > 65536 || !$provider->validWebhook(
            $raw, $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '', $_SERVER['HTTP_PAYSTACK_SIGNATURE'] ?? ''
        )) {
            http_response_code(401);
            exit;
        }
        $event = json_decode($raw, true);
        $reference = $event['data']['reference'] ?? null;
        if (($event['event'] ?? '') === 'charge.success' && is_string($reference)) {
            $attempt = $this->store->paystackOrder($reference);
            if ($attempt && $attempt['payment_status'] !== 'Paystack paid') {
                try {
                    $this->store->reconcilePaystack($attempt, $provider->verify($reference));
                } catch (DomainException | RuntimeException) {
                    http_response_code(503);
                    exit;
                }
            }
        }
        http_response_code(200);
        exit;
    }

    private function allow(?array $user, string $role): void
    {
        if (!$user) {
            $_SESSION['notice'] = 'Sign in to continue.';
            go('signin');
        }
        if ($user['role'] !== $role) {
            http_response_code(403);
            exit('You do not have access to this action.');
        }
    }

    private function field(string $key, int $max): string
    {
        $value = input($key, $_POST);
        if ($value === '' || strlen($value) > $max) throw new DomainException('Please enter a valid ' . str_replace('_', ' ', $key) . '.');
        return $value;
    }

    private function number(string $key, int $min, int $max, ?int $default = null): int
    {
        $raw = input($key, $_POST);
        if ($raw === '' && $default !== null) return $default;
        $value = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        if ($value === false) throw new DomainException('Enter a valid ' . str_replace('_', ' ', $key) . '.');
        return $value;
    }

    private function price(string $key): int
    {
        $raw = input($key, $_POST);
        if (!preg_match('/^\d{1,6}(?:\.\d{1,2})?$/D', $raw)) throw new DomainException('Enter a valid price in cedis.');
        [$whole, $fraction] = array_pad(explode('.', $raw, 2), 2, '');
        $amount = (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
        if ($amount <= 0) throw new DomainException('The price must be greater than zero.');
        return $amount;
    }
}
