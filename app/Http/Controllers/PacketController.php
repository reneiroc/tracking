<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePacketRequest;
use App\Http\Requests\UpdateStatusRequest;
use App\Http\Resources\PacketResource;
use App\Models\Packet;
use App\Services\PacketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PacketController extends Controller
{




    public function __construct(
        private PacketService $packetService
    ) {
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        // Tomamos el filtro opcional de la query string: ?status=in_transit
        $status = $request->query('status');

        $packets = $this->packetService->getPackets($status);

        // Transforma una colección de packet completo
        return PacketResource::collection($packets);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePacketRequest $request): JsonResponse
    {
        // $request->validated() devuelve SOLO los campos que pasaron validación

        $packet = $this->packetService->createPacket($request->validated());

        return (new PacketResource($packet))
            ->response()
            ->setStatusCode(201); // 201 Created 
    }

    /**
     * Display the specified resource.
     */
    public function show(Packet $packet): PacketResource
    {
        // Laravel busca el Packet por ID automáticamente

        return new PacketResource($packet);
    }

    /**
     * Update the specified resource in storage.
     */
    public function updateStatus(UpdateStatusRequest $request, Packet $packet): PacketResource
    {
        $updated = $this->packetService->changeStatus($packet, $request->validated('status'));

        return new PacketResource($updated);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
