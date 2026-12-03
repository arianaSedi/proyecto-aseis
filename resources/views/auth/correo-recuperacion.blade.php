<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><title>Restablece tu contraseña de ASEIS</title></head>
<body>
    <h1>Restablece tu contraseña de ASEIS</h1>
    <p>Recibimos una solicitud para cambiar la contraseña de tu cuenta.</p>
    <p>Tu código de recuperación es <strong>{{ $codigo }}</strong>.</p>
    <p><a href="{{ $enlace }}">Introducir el código y definir una contraseña nueva</a></p>
    <p>El código vence {{ $minutos }} minutos después de la solicitud y solo se puede usar una vez.</p>
    <p>Si no hiciste esta solicitud, puedes ignorar este mensaje.</p>
    <p>ASEIS</p>
</body>
</html>
