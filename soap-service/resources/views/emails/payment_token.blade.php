<!DOCTYPE html>
<html>
<head>
    <title>Token de Pago</title>
</head>
<body>
    <h1>Confirmación de Pago</h1>
    <p>Has iniciado un proceso de pago por un valor de: <strong>${{ number_format($amount, 2) }}</strong></p>
    <p>Tu token de confirmación es:</p>
    <h2 style="background-color: #f0f0f0; padding: 10px; display: inline-block;">{{ $token }}</h2>
    <p>Este token es válido durante 30 minutos y expira automáticamente luego de ese tiempo.</p>
    <p>Si no has solicitado este pago, por favor ignora este correo.</p>
</body>
</html>
