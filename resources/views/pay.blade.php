<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Тестовая оплата</title>
    <link rel="stylesheet" href="/css/admin.css">
</head>
<body>
{{-- Имитация платёжного сервера: отправляет на наш webhook purchase_id = md5(номер заказа) --}}
<div class="card login">
    <h1>Оплата заказа №{{ $orderId }}</h1>
    <p>Тестовая страница. Валидная карта: <b>123456789</b>, любая другая — ошибка оплаты.</p>
    <div class="form-group">
        <label>Номер карты</label>
        <input type="text" id="card" value="123456789">
    </div>
    <button class="btn" style="width:100%" onclick="pay()">Оплатить</button>
    <pre id="result" style="white-space:pre-wrap"></pre>
</div>
<script>
    async function pay() {
        const status = document.getElementById('card').value.trim() === '123456789' ? 'paid' : 'failed';
        const response = await fetch(@json($webhook), {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
            body: JSON.stringify({purchase_id: @json($hash), status: status}),
        });
        document.getElementById('result').textContent =
            'Ответ вебхука: ' + response.status + '\n' + await response.text();
    }
</script>
</body>
</html>
