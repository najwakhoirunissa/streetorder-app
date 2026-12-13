<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class PembayaranController extends Controller
{
    public function qris(Request $request, string $nomor, MidtransService $midtrans): JsonResponse
    {
        try {
            $pesanan = Pesanan::with('pembayaran')
                ->where('nomor_pesanan', $nomor)
                ->firstOrFail();

            $res = $midtrans->buatQris($pesanan);

            $qrString = $res['qr_string'] ?? null;
            $actions = $res['actions'] ?? [];
            $qrUrl = null;

            foreach ($actions as $action) {
                if (($action['name'] ?? '') === 'generate-qr-code' && ! empty($action['url'])) {
                    $qrUrl = $action['url'];
                    break;
                }
            }

            if (! $qrUrl && ! empty($actions[0]['url'])) {
                $qrUrl = $actions[0]['url'];
            }

            $qrImage = $qrUrl ?: ($qrString
                ? 'https://api.qrserver.com/v1/create-qr-code/?size=260x260&data=' . urlencode($qrString)
                : null);

            if (! $qrImage) {
                $midtransMsg = $res['status_message'] ?? json_encode($res);
                return response()->json([
                    'success' => false,
                    'pesan' => "Midtrans 200 tanpa QR: {$midtransMsg}",
                    'message' => "Midtrans 200 tanpa QR: {$midtransMsg}",
                ], 422);
            }

            if ($pesanan->pembayaran) {
                $updateData = [];
                $attrs = $pesanan->pembayaran->getAttributes();

                if (array_key_exists('referensi_gateway', $attrs) && $qrUrl) {
                    $updateData['referensi_gateway'] = $qrUrl;
                }

                if (! empty($updateData)) {
                    $pesanan->pembayaran->update($updateData);
                }
            }

            return response()->json([
                'success' => true,
                'qr' => $qrImage,
                'qr_url' => $qrUrl,
                'qr_string' => $qrString,
                'order_id' => $res['order_id'] ?? null,
                'expiry_time' => $res['expiry_time'] ?? null,
            ], 200);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'pesan' => $e->getMessage(),
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}