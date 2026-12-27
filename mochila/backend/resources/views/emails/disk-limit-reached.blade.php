@php
    $gb = fn (int $bytes) => number_format($bytes / 1024 ** 3, 2, ',', '.').' GB';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; background: #f4f4f5; padding: 24px;">
    <table role="presentation" width="100%" style="max-width: 480px; margin: 0 auto; background: #ffffff; border-radius: 8px; padding: 32px;">
        <tr>
            <td>
                <h2 style="margin-top: 0; color: #b91c1c;">Disco casi lleno</h2>
                <p>Hola {{ $recipientName }},</p>
                <p>El almacenamiento de <strong>Mochila</strong> ha alcanzado el límite configurado del <strong>{{ $limit }}%</strong>. Mientras no se libere espacio, el panel no aceptará nuevas subidas de contenido.</p>
                <table role="presentation" width="100%" style="background: #f4f4f5; border-radius: 6px; padding: 12px 16px; margin: 16px 0;">
                    <tr><td>Ocupado</td><td style="text-align: right;"><strong>{{ number_format($disk['percent'], 2, ',', '.') }}%</strong></td></tr>
                    <tr><td>Usado</td><td style="text-align: right;">{{ $gb($disk['used']) }}</td></tr>
                    <tr><td>Libre</td><td style="text-align: right;">{{ $gb($disk['free']) }}</td></tr>
                    <tr><td>Total</td><td style="text-align: right;">{{ $gb($disk['total']) }}</td></tr>
                </table>
                <p>Elimina contenido que ya no se use o amplía la capacidad del disco.</p>
                <p style="margin-bottom: 0;">Saludos,<br>El equipo de Mochila</p>
            </td>
        </tr>
    </table>
</body>
</html>
