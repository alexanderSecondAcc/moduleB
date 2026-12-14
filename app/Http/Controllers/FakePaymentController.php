<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Тестовая страница оплаты — имитирует платёжный сервер чемпионата для локальной проверки.
 * Валидная карта: 123456789. На чемпионате в .env указывается настоящий PAYMENT_URL.
 */
class FakePaymentController extends Controller
{
    public function __invoke(Request $request)
    {
        return view('pay', [
            'orderId' => $request->order_id,
            'hash' => strtoupper(md5((string) $request->order_id)),
            'webhook' => $request->url,
        ]);
    }
}
