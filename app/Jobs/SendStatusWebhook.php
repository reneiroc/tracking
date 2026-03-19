<?php

namespace App\Jobs;

use App\Models\Packet;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

//ShouldQueue par aque se ejecute en segundo plano
class SendStatusWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // Número de reintentos si falla
    public int $tries = 2;

    /**
     * Create a new job instance.
     */
    public function __construct(
        private Packet $packet,
        private string $oldStatus,
        private string $newStatus,
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $webhookUrl = config('app.webhook_url'); // Lo configuramos en config/app.php


        $payload = [
            'tracking_code' => $this->packet->tracking_code,
            'old_status' => $this->oldStatus,
            'new_status' => $this->newStatus,
            'updated_at' => $this->packet->updated_at->toISOString(),
        ];

        $response = Http::timeout(10)->post($webhookUrl, $payload);

        if (!$response->successful()) {
            // Lanzamos la excepción, Laravel reintentará el job automáticamente
            // según el número de reintentos que definimos en la propiedad $tries
            throw new \Exception("Webhook falló con status: {$response->status()}");
        }


    }
    // Si no se pudio enviar el webhook
    public function failed(\Throwable $exception): void
    {
        Log::error('Webhook fallido', [
            'tracking_code' => $this->packet->tracking_code,
            'error' => $exception->getMessage(),
        ]);
    }
}
