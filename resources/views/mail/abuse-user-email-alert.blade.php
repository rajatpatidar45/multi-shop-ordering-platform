<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Abuse User Email Alert</title>
</head>
<body>
    <p>Hello,</p>

    <p>
        The following customer email has crossed the non-Stripe order abuse threshold for your shop.
    </p>

    <p>
        <strong>Shop:</strong> {{ $shop->name }}<br>
        <strong>Email:</strong> {{ $email }}<br>
        <strong>Non-Stripe orders:</strong> {{ $nonStripeOrderCount }}<br>
        <strong>Threshold:</strong> {{ $threshold }}
    </p>

    <p>
        Please review this customer activity from the <strong>Abuse User Email</strong> tab and block/unblock as needed.
    </p>

    <p>Thanks.</p>
</body>
</html>
