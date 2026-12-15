<?php

namespace App\Http\Controllers;

use App\Services\AwardIntervalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProducerAwardIntervalController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(AwardIntervalService $service): JsonResponse
    {
        return response()->json($service->calculate());
    }
}
