<?php

namespace App\Http\Controllers;

use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class BackendController extends Controller
{
    public function __construct(protected ActivityLogger $activityLogger) {}

    protected function respond(
        Request $request,
        mixed $data,
        string $message,
        int $status = 200,
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'data' => $data,
            ], $status);
        }

        return back()->with('status', $message);
    }
}
