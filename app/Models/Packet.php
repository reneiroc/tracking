<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Packet extends Model
{
    // $fillable campos que se pueden asignar masivamente para mejorar la seguridad
    protected $fillable = [
        'tracking_code',
        'recipient_name',
        'recipient_email',
        'destination_address',
        'weight_grams',
        'status',
    ];

    // Definimos las transiciones entre estados válidas como constante

    const VALID_TRANSITIONS = [
        'created' => ['in_transit'],
        'in_transit' => ['delivered', 'failed'],
        'delivered' => [],
        'failed' => [],
    ];

    // Usamos este metodo para validar las transiciones
    public function canTransitionTo(string $newStatus): bool
    {
        //dd(['Status Nuevo' => $newStatus, 'Status Actual' => $this->status]);
        return in_array($newStatus, self::VALID_TRANSITIONS[$this->status] ?? []);
    }
}
