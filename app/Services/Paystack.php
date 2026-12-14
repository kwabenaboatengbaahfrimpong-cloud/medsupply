<?php
declare(strict_types=1);

namespace MedSupply\Services;

use DomainException;
use RuntimeException;

// AI contribution: Codex implemented the hosted checkout adapter and webhook verification.
final class Paystack
{
    public static function enabled(): bool
    {
        return match (getenv('MEDSUPPLY_PAYMENT_MODE') ?: 'mock') {
            'mock' => false,
            'paystack-test' => true,
            default => throw new RuntimeException('Unknown payment mode.'),
        };
    }

    public function assertConfigured(): void
    {
        $this->secret();
        $this->endpoint('payment-return');
    }

    private function secret(): string
    {
        $secret = getenv('PAYSTACK_SECRET_KEY') ?: '';
        if (!self::enabled() || !preg_match('/^sk_test_[A-Za-z0-9]+$/D', $secret)) {
            throw new DomainException('Paystack test checkout is not configured.');
        }
        return $secret;
    }

    public function endpoint(string $page): string
    {
        if (!in_array($page, ['payment-return', 'paystack-webhook'], true)) {
            throw new DomainException('Unknown Paystack endpoint.');
        }
        $base = rtrim(getenv('MEDSUPPLY_PUBLIC_BASE_URL') ?: (getenv('MEDSUPPLY_PUBLIC_ORIGIN') ?: ''), '/');
        $parts = parse_url($base);
        $path = $parts['path'] ?? '';
        // The school server only serves HTTP. MEDSUPPLY_ALLOW_HTTP=1 (private config) permits it for test mode only.
        $schemes = getenv('MEDSUPPLY_ALLOW_HTTP') === '1' ? ['https', 'http'] : ['https'];
        if (!$parts || !in_array($parts['scheme'] ?? '', $schemes, true) || empty($parts['host']) ||
            array_diff(array_keys($parts), ['scheme', 'host', 'port', 'path']) ||
            !filter_var($base, FILTER_VALIDATE_URL) ||
            !preg_match('#^(?:/[A-Za-z0-9_~-][A-Za-z0-9._~-]*)*$#D', $path)) {
            throw new DomainException('Paystack test checkout needs a configured base URL.');
        }
        return $base . '/?page=' . $page;
    }

    public function initialize(array $order, string $email): string
    {
        $data = $this->request('/transaction/initialize', [
            'email' => $email, 'amount' => (string) $order['total'], 'currency' => 'GHS',
            'reference' => $order['reference'], 'channels' => [$order['payment_method'] === 'momo' ? 'mobile_money' : 'card'],
            'callback_url' => $this->endpoint('payment-return'),
        ]);
        $url = $data['authorization_url'] ?? '';
        if (($data['reference'] ?? null) !== $order['reference'] || !is_string($url)
            || !preg_match('~^https://checkout\.paystack\.com/[A-Za-z0-9_-]+$~D', $url)) {
            throw new RuntimeException('Unexpected hosted checkout response.');
        }
        return $url;
    }

    public function verify(string $reference): array
    {
        return $this->request('/transaction/verify/' . rawurlencode($reference));
    }

    public function validWebhook(string $raw, string $legacy, string $current = ''): bool
    {
        if ($current !== '') {
            $secret = getenv('PAYSTACK_WEBHOOK_SIGNING_SECRET') ?: '';
            if (!self::enabled() || !str_starts_with($secret, 'whsec_')) return false;
            $parts = explode(',', $current);
            $times = [];
            $signatures = [];
            foreach ($parts as $part) {
                $part = trim($part);
                if (preg_match('/^t=([0-9]{10})$/D', $part, $match)) $times[] = $match[1];
                if (preg_match('/^v1=whk_[A-Za-z0-9]+:([a-f0-9]{128})$/D', $part, $match)) $signatures[] = $match[1];
            }
            if (count($times) !== 1 || abs(time() - (int) $times[0]) > 300) return false;
            $expected = hash_hmac('sha512', $times[0] . '.' . $raw, $secret);
            foreach ($signatures as $signature) if (hash_equals($expected, $signature)) return true;
            return false;
        }
        return preg_match('/^[a-f0-9]{128}$/D', $legacy) === 1 &&
            hash_equals(hash_hmac('sha512', $raw, $this->secret()), $legacy);
    }

    private function request(string $path, ?array $payload = null): array
    {
        $curl = curl_init('https://api.paystack.co' . $path);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 12,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $this->secret(), 'Accept: application/json', 'Content-Type: application/json'],
        ]);
        if ($payload !== null) {
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($payload, JSON_THROW_ON_ERROR));
        }
        $raw = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if ($status !== 200 || ($decoded['status'] ?? false) !== true || !is_array($decoded['data'] ?? null)) {
            throw new RuntimeException('Paystack did not return a confirmed API response.');
        }
        return $decoded['data'];
    }
}
