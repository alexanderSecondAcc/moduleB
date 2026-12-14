@extends('admin.layout')
@section('title', 'Заказы')
@section('content')
<div class="card"><h1 style="margin:0">Заказы пользователей</h1></div>
<table>
    <tr><th>№</th><th>Клиент (email)</th><th>Рецепт</th><th>Стоимость</th><th>Статус оплаты</th><th>Дата</th><th></th></tr>
    @forelse ($orders as $order)
        @php
            $badge = ['paid' => 'badge-green', 'failed' => 'badge-red', 'expired' => 'badge-orange'][$order->status] ?? '';
        @endphp
        <tr>
            <td>{{ $order->id }}</td>
            <td>{{ $order->user->email }}</td>
            <td>{{ $order->recipe->title }}</td>
            <td>{{ number_format($order->total_amount, 2, '.', ' ') }} ₽</td>
            <td><span class="badge {{ $badge }}">{{ $order->status_label }}</span></td>
            <td>{{ $order->created_at->format('d.m.Y H:i') }}</td>
            <td>
                @if ($order->canBeDeleted())
                    <form method="POST" action="{{ route('admin.orders.destroy', $order) }}" onsubmit="return confirm('Удалить заказ?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-danger">Удалить</button>
                    </form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="7">Заказов пока нет</td></tr>
    @endforelse
</table>
@include('admin.pagination', ['paginator' => $orders])
@endsection
