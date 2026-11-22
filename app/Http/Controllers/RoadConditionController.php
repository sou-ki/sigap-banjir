<?php

namespace App\Http\Controllers;

use App\Models\RoadCondition;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RoadConditionController extends BackendController
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'access_status' => ['nullable', Rule::in(['open', 'limited', 'closed', 'unknown'])],
            'search' => ['nullable', 'string', 'max:150'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $roads = RoadCondition::query()
            ->with('reporter:id,name')
            ->when($validated['access_status'] ?? null, fn ($query, string $status) => $query->where('access_status', $status))
            ->when($validated['search'] ?? null, fn ($query, string $search) => $query->where('road_name', 'like', "%{$search}%"))
            ->latest('observed_at')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return response()->json($roads);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'road_name' => ['required', 'string', 'max:255'],
            'access_status' => ['required', Rule::in(['open', 'limited', 'closed', 'unknown'])],
            'notes' => ['nullable', 'string', 'max:5000'],
            'coordinates' => ['nullable', 'array', 'max:1000'],
            'coordinates.*' => ['required', 'array', 'size:2'],
            'coordinates.*.0' => ['required', 'numeric', 'between:-90,90'],
            'coordinates.*.1' => ['required', 'numeric', 'between:-180,180'],
            'observed_at' => ['nullable', 'date', 'before_or_equal:now'],
        ]);
        $road = DB::transaction(function () use ($request, $validated): RoadCondition {
            $road = RoadCondition::create([
                ...$validated,
                'reported_by' => $request->user()->id,
                'observed_at' => $validated['observed_at'] ?? now(),
            ]);
            $this->activityLogger->log($request, 'road_condition', 'reported', $road);

            return $road;
        });

        return $this->respond($request, $road, 'Kondisi jalan berhasil dicatat.', 201);
    }

    public function update(Request $request, RoadCondition $roadCondition)
    {
        $validated = $request->validate([
            'road_name' => ['sometimes', 'required', 'string', 'max:255'],
            'access_status' => ['sometimes', 'required', Rule::in(['open', 'limited', 'closed', 'unknown'])],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'coordinates' => ['sometimes', 'nullable', 'array', 'max:1000'],
            'coordinates.*' => ['required', 'array', 'size:2'],
            'coordinates.*.0' => ['required', 'numeric', 'between:-90,90'],
            'coordinates.*.1' => ['required', 'numeric', 'between:-180,180'],
            'observed_at' => ['sometimes', 'required', 'date', 'before_or_equal:now'],
        ]);
        $previousStatus = $roadCondition->access_status;
        $roadCondition = DB::transaction(function () use ($request, $roadCondition, $validated, $previousStatus): RoadCondition {
            $roadCondition->update($validated);
            $this->activityLogger->log($request, 'road_condition', 'updated', $roadCondition, [
                'previous_status' => $previousStatus,
            ]);

            return $roadCondition->fresh();
        });

        return $this->respond($request, $roadCondition, 'Kondisi jalan berhasil diperbarui.');
    }
}
