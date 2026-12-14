<?php
declare(strict_types=1);

namespace MedSupply\Models;

use DomainException;
use PDO;
use Throwable;

// AI contribution: Codex implemented the domain queries, pricing, checkout and order state rules.
final class Store
{
    public const CATEGORIES = ['Protective wear', 'Wound care', 'Clinical supplies', 'Diagnostics', 'Workwear'];
    public const STATUS = ['Confirmed', 'Packed', 'Out for delivery', 'Delivered'];
    public const DELIVERY = 2000;

    public function __construct(private PDO $db) {}

    private function query(string $sql, array $values = []): \PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($values);
        return $statement;
    }

    public function user(int $id): ?array
    {
        return $this->query('SELECT * FROM ms_users WHERE id = ?', [$id])->fetch() ?: null;
    }

    public function account(string $email): ?array
    {
        return $this->query('SELECT * FROM ms_users WHERE email = ?', [$email])->fetch() ?: null;
    }

    public function register(string $name, string $email, string $password): int
    {
        if ($this->account($email)) {
            throw new DomainException('An account already uses that email.');
        }
        try {
            $this->query("INSERT INTO ms_users (name,email,password_hash,role) VALUES (?,?,?,'customer')",
                [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        } catch (\PDOException $error) {
            if ($error->getCode() === '23000') {
                throw new DomainException('An account already uses that email.');
            }
            throw $error;
        }
        return (int) $this->db->lastInsertId();
    }

    public function apply(int $id, string $name, string $licence): void
    {
        $updated = $this->query("UPDATE ms_users SET business_name=?, licence=?, business_status='pending'
            WHERE id=? AND role='customer' AND business_status IN ('none','rejected')", [$name, $licence, $id]);
        if (!$updated->rowCount()) {
            throw new DomainException('Your business account is already under review or approved.');
        }
    }

    public function applications(): array
    {
        return $this->query("SELECT id,name,email,business_name,licence,business_status FROM ms_users
            WHERE role='customer' AND business_status <> 'none' ORDER BY id DESC")->fetchAll();
    }

    public function review(int $id, string $decision): void
    {
        if (!in_array($decision, ['approved','rejected'], true)) {
            throw new DomainException('Choose approve or reject.');
        }
        $updated = $this->query("UPDATE ms_users SET business_status=? WHERE id=? AND role='customer'
            AND business_status='pending'", [$decision, $id]);
        if (!$updated->rowCount()) {
            throw new DomainException('This application is no longer awaiting a decision.');
        }
    }

    public function products(string $search = '', string $category = '', bool $admin = false): array
    {
        if ($admin) {
            return $this->query('SELECT * FROM ms_products ORDER BY name')->fetchAll();
        }
        $term = '%' . $search . '%';
        $today = gmdate('Y-m-d');
        return $this->query("SELECT p.*, m.asset_key FROM ms_products p LEFT JOIN ms_product_media m ON m.product_id=p.id WHERE p.active=1 AND (p.expiry IS NULL OR p.expiry >= ?)
            AND (? = '' OR category = ?) AND (LOWER(name) LIKE ? OR LOWER(description) LIKE ?) ORDER BY p.id",
            [$today, $category, $category, strtolower($term), strtolower($term)])->fetchAll();
    }

    /** Staff stock warnings include expired items still physically in stock. */
    public function expiryAlerts(): array
    {
        $now = new \DateTimeImmutable('today', new \DateTimeZone('UTC'));
        $today = $now->format('Y-m-d');
        $cutoff = $now->modify('+30 days')->format('Y-m-d');
        $items = $this->query(
            'SELECT id, name, expiry, stock FROM ms_products
             WHERE stock > 0 AND expiry IS NOT NULL AND expiry <= ?
             ORDER BY expiry ASC, id ASC',
            [$cutoff]
        )->fetchAll();
        foreach ($items as &$item) {
            $item['expired'] = $item['expiry'] < $today;
        }
        unset($item);
        return $items;
    }

    public function product(int $id): ?array
    {
        return $this->query('SELECT p.*, m.asset_key FROM ms_products p LEFT JOIN ms_product_media m ON m.product_id=p.id WHERE p.id=?', [$id])->fetch() ?: null;
    }

    public static function available(?array $product): bool
    {
        return $product && $product['active'] && $product['stock'] > 0 &&
            (!$product['expiry'] || $product['expiry'] >= gmdate('Y-m-d'));
    }

    public function saveProduct(int $id, array $values): void
    {
        if ($id) {
            if (!$this->product($id)) {
                throw new DomainException('Product could not be found.');
            }
            $this->query('UPDATE ms_products SET name=?,category=?,description=?,pack=?,price=?,bulk_price=?,bulk_min=?,stock=?,expiry=?,active=? WHERE id=?', [...$values, $id]);
            return;
        }
        $this->query('INSERT INTO ms_products (name,category,description,pack,price,bulk_price,bulk_min,stock,expiry,active) VALUES (?,?,?,?,?,?,?,?,?,?)', $values);
    }

    public function quote(array $cart, ?array $user, bool $lock = false): array
    {
        $lines = [];
        $subtotal = 0;
        if ($lock) {
            ksort($cart);
        }
        foreach ($cart as $id => $quantity) {
            $product = $lock
                ? $this->query('SELECT * FROM ms_products WHERE id=? FOR UPDATE', [$id])->fetch() ?: null
                : $this->product((int) $id);
            $valid = self::available($product) && $quantity <= $product['stock'];
            $bulk = ($user['business_status'] ?? '') === 'approved' && $quantity >= ($product['bulk_min'] ?? PHP_INT_MAX);
            $price = (int) ($product[$bulk ? 'bulk_price' : 'price'] ?? 0);
            $subtotal += $valid ? $quantity * $price : 0;
            $lines[] = compact('id', 'product', 'quantity', 'price', 'bulk', 'valid');
        }
        $delivery = $subtotal > 0 ? self::DELIVERY : 0;
        return ['lines' => $lines, 'subtotal' => $subtotal, 'delivery' => $delivery, 'total' => $subtotal + $delivery];
    }

    public function checkout(int $userId, array $cart, string $address, string $method, string $outcome, bool $paystack = false): int
    {
        if (!$cart) {
            throw new DomainException('Add an item to your basket before checking out.');
        }
        if ($outcome === 'declined') {
            throw new DomainException('Payment was declined. Your cart is ready to retry.');
        }

        $this->db->beginTransaction();
        try {
            $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
            $user = $this->query('SELECT * FROM ms_users WHERE id=?' . ($mysql ? ' FOR UPDATE' : ''), [$userId])->fetch();
            $quote = $this->quote($cart, $user, $mysql);
            foreach ($quote['lines'] as $line) {
                if (!$line['valid']) {
                    throw new DomainException('Stock changed. Update your basket and try again.');
                }
            }
            if (!$user || $user['role'] !== 'customer' || $quote['total'] > 2147483647) {
                throw new DomainException('This checkout is not available for this account or amount.');
            }
            $reference = 'MS-' . strtoupper(bin2hex(random_bytes(10)));
            $status = $paystack ? 'Awaiting payment' : 'Confirmed';
            $now = gmdate('Y-m-d H:i:s');
            $this->query('INSERT INTO ms_orders (reference,user_id,subtotal,delivery,total,address,payment_method,payment_status,status,created_at)
                VALUES (?,?,?,?,?,?,?,?,?,?)', [$reference, $userId, $quote['subtotal'], $quote['delivery'],
                $quote['total'], $address, $method, $paystack ? 'Paystack pending' : 'Test paid', $status, $now]);
            $id = (int) $this->db->lastInsertId();
            foreach ($quote['lines'] as $line) {
                $updated = $this->query('UPDATE ms_products SET stock=stock-? WHERE id=? AND stock>=? AND active=1
                    AND (expiry IS NULL OR expiry>=?)', [$line['quantity'], $line['id'], $line['quantity'], gmdate('Y-m-d')]);
                if (!$updated->rowCount()) {
                    throw new DomainException('Stock changed. Update your basket and try again.');
                }
                $this->query('INSERT INTO ms_order_items (order_id,product_id,product_name,quantity,price) VALUES (?,?,?,?,?)',
                    [$id, $line['id'], $line['product']['name'], $line['quantity'], $line['price']]);
            }
            $this->query('INSERT INTO ms_order_events (order_id,status,occurred_at) VALUES (?,?,?)', [$id, $status, $now]);
            $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function paystackOrder(string $reference, ?int $owner = null): ?array
    {
        if (!preg_match('/^MS-[A-F0-9]{20}$/D', $reference)) return null;
        return $this->query(
            "SELECT o.*, u.email FROM ms_orders o JOIN ms_users u ON o.user_id=u.id
             WHERE o.reference=? AND o.payment_status IN ('Paystack pending','Paystack paid','Paystack failed')"
                . ($owner === null ? '' : ' AND o.user_id=?'),
            $owner === null ? [$reference] : [$reference, $owner],
        )->fetch() ?: null;
    }

    public function reconcilePaystack(array $order, array $verified): void
    {
        if (($verified['reference'] ?? null) !== $order['reference'] ||
            ($verified['domain'] ?? null) !== 'test' ||
            ($verified['currency'] ?? null) !== 'GHS' ||
            ($verified['amount'] ?? null) !== (int) $order['total'] ||
            strcasecmp((string) ($verified['customer']['email'] ?? ''), $order['email']) !== 0) {
            throw new DomainException('The provider details do not match this order. It has not been confirmed.');
        }
        $providerStatus = $verified['status'] ?? '';
        if (!in_array($providerStatus, ['success', 'failed'], true)) return;
        $paid = $providerStatus === 'success';
        if ($paid && $order['payment_status'] === 'Paystack failed') {
            throw new DomainException('Payment arrived after the order was released. Review required.');
        }
        $status = $paid ? 'Confirmed' : 'Payment failed';
        $this->db->beginTransaction();
        try {
            $updated = $this->query(
                "UPDATE ms_orders SET payment_status=?, status=? WHERE id=? AND payment_status='Paystack pending' AND status='Awaiting payment'",
                [$paid ? 'Paystack paid' : 'Paystack failed', $status, $order['id']],
            );
            if ($updated->rowCount()) {
                if (!$paid) {
                    $items = $this->query('SELECT product_id, quantity FROM ms_order_items WHERE order_id=? ORDER BY product_id', [$order['id']])->fetchAll();
                    foreach ($items as $item) {
                        $this->query('UPDATE ms_products SET stock=stock+? WHERE id=?', [$item['quantity'], $item['product_id']]);
                    }
                }
                $this->query('INSERT INTO ms_order_events (order_id,status,occurred_at) VALUES (?,?,?)', [$order['id'], $status, gmdate('Y-m-d H:i:s')]);
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function orders(?int $userId = null): array
    {
        if ($userId === null) {
            return $this->query('SELECT o.*,u.name AS customer FROM ms_orders o JOIN ms_users u ON o.user_id=u.id ORDER BY o.id DESC')->fetchAll();
        }
        return $this->query('SELECT * FROM ms_orders WHERE user_id=? ORDER BY id DESC', [$userId])->fetchAll();
    }

    public function order(int $id, ?int $owner): ?array
    {
        $order = $owner === null
            ? $this->query('SELECT * FROM ms_orders WHERE id=?', [$id])->fetch()
            : $this->query('SELECT * FROM ms_orders WHERE id=? AND user_id=?', [$id, $owner])->fetch();
        if (!$order) {
            return null;
        }
        $order['items'] = $this->query('SELECT * FROM ms_order_items WHERE order_id=? ORDER BY product_id', [$id])->fetchAll();
        $order['events'] = $this->query('SELECT * FROM ms_order_events WHERE order_id=? ORDER BY id', [$id])->fetchAll();
        return $order;
    }

    public function advance(int $id, string $current): void
    {
        $index = array_search($current, self::STATUS, true);
        $next = $index === false ? null : (self::STATUS[$index + 1] ?? null);
        if ($next === null) {
            throw new DomainException('This order has no next delivery milestone.');
        }
        $this->db->beginTransaction();
        try {
            $updated = $this->query('UPDATE ms_orders SET status=? WHERE id=? AND status=?', [$next, $id, $current]);
            if (!$updated->rowCount()) {
                throw new DomainException('This order has already changed. Refresh and try again.');
            }
            $this->query('INSERT INTO ms_order_events (order_id,status,occurred_at) VALUES (?,?,?)', [$id, $next, gmdate('Y-m-d H:i:s')]);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
