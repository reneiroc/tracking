<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PacketApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_a_packet(): void
    {
        $response = $this->postJson('/api/packets', [
            'tracking_code' => 'TRK-001',
            'recipient_name' => 'Reneiro Cáceres',
            'recipient_email' => 'reneiroc@gmail.com',
            'destination_address' => 'Táchira - Venezuela',
            'weight_grams' => 500,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.tracking_code', 'TRK-001')
            ->assertJsonPath('data.status', 'created');
    }
}