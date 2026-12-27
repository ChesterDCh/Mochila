<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; background: #f4f4f5; padding: 24px;">
    <table role="presentation" width="100%" style="max-width: 480px; margin: 0 auto; background: #ffffff; border-radius: 8px; padding: 32px;">
        <tr>
            <td>
                <h2 style="margin-top: 0; color: #b91c1c;">Falló la conversión de un video</h2>
                <p>Hola {{ $recipientName }},</p>
                <p>No se pudo convertir a calidad adaptativa (HLS) el video de <strong>{{ $title }}</strong>.</p>
                <table role="presentation" width="100%" style="background: #f4f4f5; border-radius: 6px; padding: 12px 16px; margin: 16px 0;">
                    <tr><td>Formato original</td><td style="text-align: right;"><strong>{{ strtoupper($fileFormat) }}</strong></td></tr>
                    <tr><td>Archivo</td><td style="text-align: right;">#{{ $mediaFileId }}</td></tr>
                    <tr><td>Motivo</td><td style="text-align: right;">{{ $reason }}</td></tr>
                </table>
                <p>Si el formato original no es MP4 o WebM, los usuarios no podrán verlo en el navegador hasta que se convierta. Reintenta la conversión desde el panel o sube el video de nuevo en MP4 (H.264 + AAC).</p>
                <p style="margin-bottom: 0;">Saludos,<br>El equipo de Mochila</p>
            </td>
        </tr>
    </table>
</body>
</html>
