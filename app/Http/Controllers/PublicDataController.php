<?php

namespace App\Http\Controllers;

use App\Models\FloodReport;
use App\Models\Shelter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicDataController extends Controller
{
    public function evacuationOptions(): JsonResponse
    {
        return response()->json([
            'vulnerable_groups' => [
                ['value' => 'lansia', 'label' => 'Lansia'],
                ['value' => 'ibu_hamil', 'label' => 'Ibu hamil'],
                ['value' => 'sakit', 'label' => 'Sakit / butuh perawatan'],
                ['value' => 'anak', 'label' => 'Anak-anak'],
                ['value' => 'disabilitas', 'label' => 'Penyandang disabilitas'],
            ],
            'people_count' => ['min' => 1, 'max' => 500],
        ]);
    }

    public function floodReports(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'since' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);
        $reports = FloodReport::query()
            ->whereIn('status', ['verified', 'in_progress', 'resolved'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->when($validated['since'] ?? null, fn ($query, string $since) => $query->where('occurred_at', '>=', $since))
            ->latest('occurred_at')
            ->paginate(min(max($request->integer('per_page', 100), 1), 500), [
                'id', 'report_number', 'title', 'village', 'occurred_at',
                'latitude', 'longitude', 'water_level_cm', 'danger_level', 'status',
            ])
            ->withQueryString();

        return response()->json($reports);
    }

    public function shelters(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'village' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);
        $shelters = Shelter::query()
            ->whereIn('status', ['active', 'full'])
            ->with('facilities:id,shelter_id,name')
            ->when($validated['village'] ?? null, fn ($query, string $village) => $query->where('village', $village))
            ->orderBy('name')
            ->paginate(min(max($request->integer('per_page', 100), 1), 500), [
                'id', 'name', 'address', 'village', 'latitude', 'longitude',
                'capacity', 'occupant_count', 'status',
            ])
            ->withQueryString();

        return response()->json($shelters);
    }
}
