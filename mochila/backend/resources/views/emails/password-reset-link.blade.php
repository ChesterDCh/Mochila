<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; background: #f4f4f5; padding: 24px;">
    <table role="presentation" width="100%" style="max-width: 480px; margin: 0 auto; background: #ffffff; border-radius: 8px; padding: 32px;">
        <tr>
            <td>
                <h2 style="margin-top: 0;">Hola {{ $user->name }},</h2>
                <p>Recibimos una solicitud para restablecer la contraseña de tu cuenta en <strong>Mochila</strong>.</p>
                <p style="text-align: center; margin: 28px 0;">
                    <a href="{{ $url }}" style="display: inline-block; background: #7c3aed; color: #ffffff; text-decoration: none; font-weight: bold; padding: 12px 24px; border-radius: 6px;">
                        Crear nueva contraseña
                    </a>
                </p>
                <p>El enlace caduca en {{ $expiresInMinutes }} minutos. Si no fuiste tú, ignora este correo: tu contraseña no cambiará.</p>
                <p style="font-size: 0.8rem; color: #6b7280; word-break: break-all;">Si el botón no funciona, copia este enlace en tu navegador:<br>{{ $url }}</p>
                <p style="margin-bottom: 0;">Saludos,<br>El equipo de Mochila</p>
            </td>
        </tr>
    </table>
</body>
</html>
