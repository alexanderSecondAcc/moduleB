<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Purchase;

/** Просмотр заказов пользователей */
class OrderController extends Controller
{
    public function index()
    {
        Purchase::expireOverdue(); // актуализируем статусы «истекло время»

        $orders = Purchase::with(['user', 'recipe'])->latest()->paginate(5);

        return view('admin.orders.index', compact('orders'));
    }

    /** Удалить можно только заказ с ошибкой оплаты или истёкшим временем */
    public function destroy(Purchase $purchase)
    {
        if (! $purchase->canBeDeleted()) {
            return back()->with('error', 'Удалить можно только заказ со статусом «ошибка оплаты» или «истекло время на оплату»');
        }

        $purchase->delete();

        return back()->with('success', 'Заказ удалён');
    }
}
