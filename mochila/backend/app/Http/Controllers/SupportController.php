<?php

namespace App\Http\Controllers;

use App\Mail\SupportRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SupportController extends Controller
{
    /**
     * Enviar al buzón de soporte una consulta que el chatbot no supo responder (público)
     * POST /api/support/contact
     */
    public function contact(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'message' => 'required|string|min:5|max:2000',
            'conversation' => 'nullable|array|max:30',
            'conversation.*.from' => 'required|in:user,bot',
            'conversation.*.text' => 'required|string|max:1000',
        ]);

        $address = config('services.support.address');
        if (! $address) {
            Log::error('Consulta de soporte sin enviar: falta MAIL_SUPPORT_ADDRESS');

            return response()->json(['message' => 'El soporte por correo no está disponible en este momento'], 503);
        }

        // La ruta es pública, pero si llega un token se indica quién escribe
        $user = auth('sanctum')->user();

        Mail::to($address)->send(new SupportRequest(
            $validated['name'],
            $validated['email'],
            $validated['message'],
            $validated['conversation'] ?? [],
            $user?->id,
        ));

        return response()->json([
            'message' => 'Tu consulta fue enviada. Te responderemos por correo lo antes posible.',
        ], 201);
    }
}
