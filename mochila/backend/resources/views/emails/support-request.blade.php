<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; background: #f4f4f5; padding: 24px;">
    <table role="presentation" width="100%" style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 8px; padding: 32px;">
        <tr>
            <td>
                <h2 style="margin-top: 0;">Nueva consulta de soporte</h2>
                <p>El chatbot de <strong>Mochila</strong> no encontró respuesta y el visitante pidió ayuda por correo.</p>
                <p style="margin-bottom: 4px;"><strong>Nombre:</strong> {{ $senderName }}</p>
                <p style="margin: 0 0 4px;"><strong>Correo:</strong> {{ $senderEmail }}</p>
                <p style="margin: 0 0 16px;"><strong>Usuario registrado:</strong> {{ $userId ? '#' . $userId : 'No (invitado)' }}</p>

                <p style="margin-bottom: 4px;"><strong>Mensaje:</strong></p>
                <p style="white-space: pre-line; background: #f4f4f5; padding: 12px 16px; border-radius: 6px; margin-top: 0;">{{ $userMessage }}</p>

                @if (count($conversation))
                    <p style="margin-bottom: 4px;"><strong>Conversación con el chatbot:</strong></p>
                    <table role="presentation" width="100%" style="font-size: 0.9rem; border-collapse: collapse;">
                        @foreach ($conversation as $entry)
                            <tr>
                                <td style="padding: 4px 8px 4px 0; vertical-align: top; color: #6b7280; white-space: nowrap;">
                                    {{ $entry['from'] === 'user' ? 'Visitante' : 'Bot' }}
                                </td>
                                <td style="padding: 4px 0; white-space: pre-line;">{{ $entry['text'] }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif

                <p style="margin-bottom: 0; margin-top: 24px; color: #6b7280; font-size: 0.85rem;">Responde a este correo para contestarle directamente al visitante.</p>
            </td>
        </tr>
    </table>
</body>
</html>
