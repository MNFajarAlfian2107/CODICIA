<?php

namespace App\Http\Controllers;

use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransController
{
    /**
     * Webhook "Payment Notification URL" Midtrans.
     * Atur di Dashboard Midtrans > Settings > Payment > Notification URL:
     * https://DOMAIN-ANDA/midtrans/notification
     */
    public function notification(Request $request, MidtransService $midtrans)
    {
        $payload = $request->json()->all() ?: $request->all();

        if (!$midtrans->validSignature($payload)) {
            Log::warning('Midtrans: signature tidak valid', ['ip' => $request->ip()]);

            return response()->json(['message' => 'invalid signature'], 403);
        }

        $order = $midtrans->apply($payload);

        // 200 agar Midtrans tidak mengulang kiriman untuk order yang tak dikenal.
        return response()->json(['message' => $order ? 'ok' : 'ignored']);
    }
}
