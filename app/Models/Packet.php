<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Packet extends Model
{
    // $fillable campos que se pueden asignar masivamente
    // Mejora la seguridad evitando que se pueda asignar campos no esperados
    protected $fillable = [
        'tracking_code',
        'recipient_name',
        'recipient_email',
        'destination_address',
        'weight_grams',
        'status',
    ];

    // Definimos unas transiciones entre estados válidas como constante del modelo
    // asi mantenemos la información en el del dominio de Packet
    const VALID_TRANSITIONS = [
        'created' => ['in_transit'],
        'in_transit' => ['delivered', 'failed'],
        'delivered' => [],
        'failed' => [],
    ];

    // Usamos este metodo para validar: ¿puede este packet ir a $newStatus?
    public function canTransitionTo(string $newStatus): bool
    {
        return in_array($newStatus, self::VALID_TRANSITIONS[$this->status] ?? []);
    }
}
