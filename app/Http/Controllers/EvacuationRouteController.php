<?php

namespace App\Http\Controllers;

use App\Models\EvacuationRoute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EvacuationRouteController extends BackendController
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['draft', 'active', 'closed'])],
            'search' => ['nullable', 'string', 'max:150'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $routes = EvacuationRoute::query()
            ->with('shelter:id,name,village,latitude,longitude,status')
            ->when($validated['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($validated['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('origin_name', 'like', "%{$search}%")
                        ->orWhere('destination_name', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return response()->json($routes);
    }

    public function store(Request $request)
    {
        $validated = $this->validatedData($request);
        $route = DB::transaction(function () use ($request, $validated): EvacuationRoute {
            $route = EvacuationRoute::create([
                ...$validated,
                'created_by' => $request->user()->id,
            ]);
            $this->activityLogger->log($request, 'evacuation_route', 'created', $route);

            return $route;
        });

        return $this->respond($request, $route, 'Rute evakuasi berhasil ditambahkan.', 201);
    }

    public function update(Request $request, EvacuationRoute $evacuationRoute)
    {
        $validated = $this->validatedData($request, true);
        $evacuationRoute = DB::transaction(function () use ($request, $evacuationRoute, $validated): EvacuationRoute {
            $evacuationRoute->update($validated);
            $this->activityLogger->log($request, 'evacuation_route', 'updated', $evacuationRoute);

            return $evacuationRoute->fresh();
        });

        return $this->respond($request, $evacuationRoute, 'Rute evakuasi berhasil diperbarui.');
    }

    public function updateStatus(Request $request, EvacuationRoute $evacuationRoute)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['draft', 'active', 'closed'])],
        ]);
        $evacuationRoute->update($validated);
        $this->activityLogger->log($request, 'evacuation_route', 'status_changed', $evacuationRoute, $validated);

        return $this->respond($request, $evacuationRoute, 'Status rute evakuasi berhasil diperbarui.');
    }

    private function validatedData(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes|required' : 'required';
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'origin_name' => [$required, 'string', 'max:255'],
            'origin_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'origin_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'shelter_id' => ['nullable', 'integer', 'exists:shelters,id'],
            'destination_name' => [$required, 'string', 'max:255'],
            'destination_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'destination_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'route_coordinates' => ['nullable', 'array', 'max:1000'],
            'route_coordinates.*' => ['required', 'array', 'size:2'],
            'route_coordinates.*.0' => ['required', 'numeric', 'between:-90,90'],
            'route_coordinates.*.1' => ['required', 'numeric', 'between:-180,180'],
            'distance_km' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'status' => ['sometimes', Rule::in(['draft', 'active', 'closed'])],
        ]);

        return $validated;
    }
}
