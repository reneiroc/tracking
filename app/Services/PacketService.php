<?php

namespace App\Services;

use App\Models\Packet;
use App\Jobs\SendStatusWebhook;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class PacketService
{
    /**
     * Crear un nuevo envío.
     * El Service recibe datos ya validados (vienen del FormRequest).
     */
    public function createPacket(array $data): Packet
    {
        $packet = Packet::create($data);
        // Refresh para obtener los valores por defecto de la base de datos (como el status "created")
        $packet->refresh();

        // Invalidamos el caché de la lista porque hay un nuevo packet
        $this->clearListCache();

        return $packet;
    }

    /**
     * Cambia el estado de un envío.
     * Aquí vive la regla de negocio de transiciones.
     */
    public function changeStatus(Packet $packet, string $newStatus): Packet
    {
        // Preguntamos al modelo si la transición es válida
        if (!$packet->canTransitionTo($newStatus)) {
            // ValidationException hace que Laravel devuelva 422 automáticamente
            throw ValidationException::withMessages([
                'status' => "Transición inválida: no se puede pasar de '{$packet->status}' a '{$newStatus}'."
            ]);
        }

        $oldStatus = $packet->status;

        $packet->update(['status' => $newStatus]);
        //Revisamos campos es en packet
        // dd($packet);
        //******************** */

        // Invalidamos el caché porque el estado cambió
        $this->clearListCache();

        // Disparamos el Job asíncrono DESPUÉS de guardar en BD
        // ¿Por qué después? Para asegurarnos de que el dato esté persistido
        SendStatusWebhook::dispatch($packet, $oldStatus, $newStatus);

        return $packet;
    }

    /**
     * Obtiene la lista de packets, con caché.
     * El parámetro $status es opcional (filtro).
     */
    public function getPackets(?string $status = null): \Illuminate\Database\Eloquent\Collection
    {
        // La cache key incluye el filtro para que cada combinación tenga su caché
        $cacheKey = 'packets_list_' . ($status ?? 'all');

        // Cache::remember: "si existe en caché devuélvelo, si no ejecuta y lo guarda"
        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($status) {
            $query = Packet::query();

            if ($status) {
                $query->where('status', $status);
            }

            return $query->orderBy('created_at', 'desc')->get();
        });
    }

    /**
     * Limpia el caché de la lista de packets.
     * La llamamos cuando algo cambia (crear o actualizar estado).
     */
    private function clearListCache(): void
    {
        // Limpiamos todas las variantes posibles del caché de lista
        Cache::forget('packets_list_all');
        Cache::forget('packets_list_created');
        Cache::forget('packets_list_in_transit');
        Cache::forget('packets_list_delivered');
        Cache::forget('packets_list_failed');
    }
}