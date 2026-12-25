<?php

namespace Classivo\Transport\Http\Controllers;

use Classivo\Transport\Models\Vehicle;
use Classivo\Transport\Models\VehiclePosition;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

/**
 * POST /api/transport/gps. A tracker (or a small gateway in front of one)
 * pushes positions for ONE vehicle, authenticated by that vehicle's device
 * token (Authorization: Bearer <token> or X-Device-Token). Accepts a single fix
 * or {"positions": [...]} (up to 50, for buffered offline fixes).
 */
class GpsIngestController extends Controller
{
    private const MAX_BATCH = 50;

    public function __invoke(Request $request): JsonResponse
    {
        $token = (string) ($request->bearerToken() ?? $request->header('X-Device-Token', ''));
        $vehicle = Vehicle::findByGpsToken($token);

        if ($vehicle === null || ! $vehicle->status) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $fixes = $request->has('positions') ? $request->input('positions') : [$request->all()];

        if (! is_array($fixes) || $fixes === [] || count($fixes) > self::MAX_BATCH) {
            return response()->json(['message' => 'Send 1 to '.self::MAX_BATCH.' positions.'], 422);
        }

        $rules = [
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'speed_kmph' => ['nullable', 'numeric', 'between:0,400'],
            'heading' => ['nullable', 'numeric', 'between:0,360'],
            'recorded_at' => ['nullable', 'date'],
        ];

        $rows = [];

        foreach ($fixes as $fix) {
            $validator = Validator::make(is_array($fix) ? $fix : [], $rules);

            if ($validator->fails()) {
                return response()->json(['message' => 'Invalid position.', 'errors' => $validator->errors()], 422);
            }

            $data = $validator->validated();
            $recorded = isset($data['recorded_at']) ? Carbon::parse($data['recorded_at']) : now();

            // A device clock running ahead must not pin a "future" fix as the newest.
            if ($recorded->isFuture()) {
                $recorded = now();
            }

            $rows[] = [
                'school_id' => $vehicle->school_id,
                'branch_id' => $vehicle->branch_id,
                'vehicle_id' => $vehicle->id,
                'latitude' => $data['lat'],
                'longitude' => $data['lng'],
                'speed_kmph' => $data['speed_kmph'] ?? null,
                'heading' => $data['heading'] ?? null,
                'recorded_at' => $recorded,
            ];
        }

        foreach ($rows as $row) {
            VehiclePosition::create($row);
        }

        return response()->json(['stored' => count($rows)], 201);
    }
}
