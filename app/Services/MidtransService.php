<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class MidtransService
{
    protected string $serverKey;
    protected bool $isProduction;

    public function __construct()
    {
        $this->serverKey = (string) config('services.midtrans.server_key', env('MIDTRANS_SERVER_KEY', ''));
        $this->isProduction = filter_var(
            config('services.midtrans.is_production', env('MIDTRANS_IS_PRODUCTION', false)),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    protected function baseUrl(): string
    {
        return $this->isProduction
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    protected function httpClient()
    {
        return Http::withBasicAuth($this->serverKey, '')
            ->withOptions([
                'force_ip_resolve' => 'v4',
            ])
            ->acceptJson()
            ->asJson()
            ->connectTimeout(20)
            ->timeout(45);
    }

    public function buatQris(object $order): array
    {
        return $this->chargeQris($order);
    }

    protected function parseMoney(mixed $val): int
    {
        if ($val === null || $val === '') {
            return 0;
        }

        if (is_string($val)) {
            $digits = preg_replace('/[^0-9]/', '', $val);
            return (int) ($digits ?: 0);
        }

        return (int) round((float) $val);
    }

    protected function resolveGrossAmount(object $order): int
    {
        $pembayaran = $order->pembayaran ?? null;

        $candidates = [
            $pembayaran->nominal ?? null,
            $pembayaran->jumlah ?? null,
            $pembayaran->jumlah_bayar ?? null,
            $pembayaran->total_bayar ?? null,
            $pembayaran->total_harga ?? null,
            $order->total_harga ?? null,
            $order->total_bayar ?? null,
            $order->total ?? null,
            $order->grand_total ?? null,
            $order->subtotal ?? null,
        ];

        foreach ($candidates as $val) {
            $num = $this->parseMoney($val);
            if ($num > 0) {
                return $num;
            }
        }

        $orderId = $order->id_pesanan ?? $order->id ?? null;
        if ($orderId !== null) {
            $candidateTables = [
                'detail_pesanan',
                'detail_pesanans',
                'item_pesanan',
                'item_pesanans',
                'pesanan_detail',
                'pesanan_items',
                'order_details',
                'order_items',
            ];

            foreach ($candidateTables as $table) {
                if (! Schema::hasTable($table)) {
                    continue;
                }

                $fkCol = Schema::hasColumn($table, 'id_pesanan')
                    ? 'id_pesanan'
                    : (Schema::hasColumn($table, 'pesanan_id') ? 'pesanan_id' : null);

                if (! $fkCol) {
                    continue;
                }

                $rows = DB::table($table)->where($fkCol, $orderId)->get();
                if ($rows->isEmpty()) {
                    continue;
                }

                $sum = 0;
                foreach ($rows as $row) {
                    $rowArr = (array) $row;
                    $subtotalVal = $this->parseMoney(
                        $rowArr['subtotal'] ?? $rowArr['total_harga'] ?? $rowArr['total'] ?? 0
                    );

                    if ($subtotalVal > 0) {
                        $sum += $subtotalVal;
                    } else {
                        $qty = max(1, $this->parseMoney($rowArr['jumlah'] ?? $rowArr['qty'] ?? 1));
                        $harga = $this->parseMoney($rowArr['harga'] ?? $rowArr['harga_satuan'] ?? $rowArr['price'] ?? 0);
                        $sum += ($qty * $harga);
                    }
                }

                if ($sum > 0) {
                    return $sum;
                }
            }
        }

        throw new RuntimeException('Nominal pembayaran tidak valid.');
    }

    public function chargeQris(object $order): array
    {
        if ($this->serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum diisi.');
        }

        $grossAmount = $this->resolveGrossAmount($order);
        if ($grossAmount < 1) {
            throw new RuntimeException('Nominal pembayaran tidak valid.');
        }

        $baseOrderNo = preg_replace(
            '/[^A-Za-z0-9\-_]/',
            '',
            (string) ($order->nomor_pesanan ?? $order->id_pesanan ?? $order->id)
        );
        $midtransOrderId = substr($baseOrderNo, 0, 35) . '-' . time();

        $customerName = substr(
            (string) ($order->nama_pemesan ?? $order->nama_penerima ?? $order->nama ?? 'Customer'),
            0,
            50
        );

        $payload = [
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id' => $midtransOrderId,
                'gross_amount' => $grossAmount,
            ],
            'qris' => [
                'acquirer' => 'gopay',
            ],
            'customer_details' => [
                'first_name' => $customerName !== '' ? $customerName : 'Customer',
                'phone' => '081234567890',
            ],
        ];

        $response = $this->httpClient()->post($this->baseUrl() . '/v2/charge', $payload);
        $data = $response->json() ?? [];

        if ($response->failed()) {
            $msg = $data['status_message']
                ?? (is_array($data['error_messages'] ?? null)
                    ? implode(', ', $data['error_messages'])
                    : ($data['error_messages'] ?? 'Gagal memproses QRIS'));
            throw new RuntimeException("Midtrans: {$msg} (kode {$response->status()})");
        }

        return $data;
    }

    public function sinkron(object $pesanan): ?array
    {
        if ($this->serverKey === '') {
            return null;
        }

        $pembayaran = $pesanan->pembayaran ?? null;
        $orderId = $pembayaran->referensi_gateway
            ?? $pembayaran->midtrans_order_id
            ?? $pembayaran->order_id
            ?? null;

        if (! $orderId) {
            return null;
        }

        $response = $this->httpClient()->get($this->baseUrl() . '/v2/' . urlencode((string) $orderId) . '/status');

        if ($response->failed()) {
            return null;
        }

        $data = $response->json() ?? [];
        $statusTransaksi = $data['transaction_status'] ?? null;

        if (in_array($statusTransaksi, ['settlement', 'capture'], true)) {
            if ($pembayaran) {
                $updatePay = [];
                if (isset($pembayaran->status_bayar)) {
                    $updatePay['status_bayar'] = 'lunas';
                } elseif (isset($pembayaran->status)) {
                    $updatePay['status'] = 'lunas';
                }
                if (array_key_exists('waktu_lunas', $pembayaran->getAttributes())) {
                    $updatePay['waktu_lunas'] = $pembayaran->waktu_lunas ?? now();
                }
                if (! empty($updatePay)) {
                    $pembayaran->update($updatePay);
                }
            }

            if (method_exists($pesanan, 'getAttributes') && array_key_exists('status_pesanan', $pesanan->getAttributes())) {
                $pesanan->update(['status_pesanan' => 'diproses']);
            }
        } elseif (in_array($statusTransaksi, ['expire', 'cancel', 'deny'], true)) {
            if ($pembayaran) {
                $currentPayStatus = $pembayaran->status_bayar ?? $pembayaran->status ?? '';
                if ($currentPayStatus !== 'lunas') {
                    if (isset($pembayaran->status_bayar)) {
                        $pembayaran->update(['status_bayar' => $statusTransaksi]);
                    } elseif (isset($pembayaran->status)) {
                        $pembayaran->update(['status' => $statusTransaksi]);
                    }
                }
            }
        }

        return $data;
    }
}