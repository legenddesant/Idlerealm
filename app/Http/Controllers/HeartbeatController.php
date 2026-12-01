<?php

namespace App\Http\Controllers;

use App\Domain\Presence\Services\PresenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HeartbeatController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, PresenceService $presence): JsonResponse
    {
        $request->validate(['active' => ['required', 'boolean']]);

        $active = $request->boolean('active');
        $result = $presence->heartbeat($request->user(), $active, now());

        return response()->json([
            'show_return_modal' => $active && $result->absence->wasAway,
            'away_seconds' => $result->absence->awaySeconds,
            'credited_seconds' => $result->absence->creditedSeconds,
            'capped' => $result->absence->capped,
            'gains' => $result->gains,
        ]);        
    }
}
