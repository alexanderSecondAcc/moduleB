<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use Illuminate\Http\Request;

/**
 * POST /webhook — платёжный сервер сообщает результат оплаты.
 * purchase_id приходит как md5 от нашего номера заказа, status: paid / failed.
 */
class WebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        $request->validate([
            'purchase_id' => ['required'],
            'status' => ['required', 'in:paid,failed'],
        ]);

        $hash = strtolower((string) $request->purchase_id);
        $purchase = Purchase::whereRaw('MD5(id) = ?', [$hash])->first();

        if (! $purchase) {
            return response()->json(['message' => 'Purchase not found'], 404);
        }
        if ($purchase->status === Purchase::STATUS_PAID) {
            return response()->json(['message' => 'Recipe already purchased'], 409);
        }
        if ($purchase->status === Purchase::STATUS_FAILED) {
            return response()->json(['message' => 'You cannot purchase an order if a payment error occurs'], 408);
        }
        if ($purchase->status === Purchase::STATUS_EXPIRED || $purchase->expires_at?->isPast()) {
            $purchase->update(['status' => Purchase::STATUS_EXPIRED]);

            return response()->json(['message' => 'Time is left'], 419);
        }

        $purchase->update([
            'status' => $request->status,
            'paid_at' => $request->status === Purchase::STATUS_PAID ? now() : null,
        ]);

        return response()->json(['message' => 'Success']);
    }
}
