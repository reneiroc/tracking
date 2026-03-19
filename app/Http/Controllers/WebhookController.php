<?php

namespace App\Http\Controllers;

use App\Models\Packet;
use App\Services\PacketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{

    public function __construct(
        private PacketService $packetService
    ) {
    }

    public function carrier(Request $request): JsonResponse
    {
        // Tomamos la firma que envía el conductor
        $receivedSignature = $request->input('signature');

        // Construimos el payload SIN el campo signature segun el requerimiento
        $bodyWithoutSignature = $request->except('signature');
        // dd(['Body' => $request->all()]);
        // Generamos la firma esperada con nuestro secreto
        $expectedSignature = 'sha256=' . hash_hmac(
            'sha256',
            json_encode($bodyWithoutSignature),
            config('app.carrier_webhook_secret')
        );

        //dd Temporal para revision de firma
        /*
            $payload = json_encode($bodyWithoutSignature);
            $expectedSignature = 'sha256=' . hash_hmac(
                'sha256',
                $payload,
                config('app.carrier_webhook_secret')
            );

            dd([
                'payload' => $payload,
                'expected' => $expectedSignature,
                'received' => $receivedSignature,
                'secret' => config('app.carrier_webhook_secret'),
            ]);
        */
        // comparamos con hash_equals
        if (!hash_equals($expectedSignature, $receivedSignature ?? '')) {
            return response()->json(['error' => 'Firma inválida.'], 401);
        }

        // Buscamos el packet
        $packet = Packet::where('tracking_code', $request->input('tracking_code'))->first();

        if (!$packet) {
            return response()->json(['error' => 'Envío no encontrado.'], 404);
        }

        // Actualizamos el estado
        try {
            $updated = $this->packetService->changeStatus($packet, $request->input('status'));
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => $e->errors()], 422);
        }

        return response()->json([
            'message' => 'Estado actualizado correctamente.',
            'packet' => [
                'tracking_code' => $updated->tracking_code,
                'status' => $updated->status,
            ]
        ]);
    }
}
