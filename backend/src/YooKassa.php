<?php
declare(strict_types=1);

namespace App;

final class YooKassa
{
    public function __construct(
        public readonly string $shop,
        private readonly string $secret,
        public readonly string $mode,
        private readonly string $base,
    ) {}

    public static function configured(string $base): ?self
    {
        $mode = (string)getenv('YOOKASSA_MODE');
        $shop = (string)getenv('YOOKASSA_SHOP_ID');
        $key = (string)getenv('YOOKASSA_SECRET_KEY');
        if (!in_array($mode, ['test','live'], true) || !ctype_digit($shop) || !str_starts_with($key, $mode.'_')
            || !str_starts_with($base, 'https://')) return null;
        return new self($shop, $key, $mode, rtrim($base, '/'));
    }

    public function create(array $order): array
    {
        return $this->request('', [
            'amount'=>['value'=>$order['amount'], 'currency'=>'RUB'],
            'capture'=>true,
            'description'=>'MyLittleFairy — доступ на месяц, тариф '.ucfirst($order['plan']),
            'confirmation'=>['type'=>'redirect','return_url'=>$this->base.'/cabinet?payment='.$order['order_id']],
            'metadata'=>['order_id'=>$order['order_id']],
        ], $order['order_id']);
    }

    public function get(string $id): array
    {
        return $this->request('/'.rawurlencode($id));
    }

    private function request(string $path, ?array $payload = null, string $key = ''): array
    {
        $headers = ['Authorization: Basic '.base64_encode($this->shop.':'.$this->secret)];
        if ($payload) {
            $headers[] = 'Content-Type: application/json';
            $headers[] = 'Idempotence-Key: '.$key;
        }
        $context = stream_context_create(['http'=>[
            'method'=>$payload ? 'POST' : 'GET', 'header'=>$headers,
            'content'=>$payload ? json_encode($payload, JSON_THROW_ON_ERROR) : '',
            'timeout'=>10, 'follow_location'=>0,
        ]]);
        $raw = @file_get_contents('https://api.yookassa.ru/v3/payments'.$path, false, $context);
        $data = $raw ? json_decode($raw, true) : null;
        if (!is_array($data) || !isset($data['id'], $data['status'])) {
            throw new \RuntimeException('Payment service unavailable');
        }
        return $data;
    }
}
