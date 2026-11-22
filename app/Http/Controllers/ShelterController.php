<?php

namespace App\Http\Controllers;

use App\Models\Shelter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ShelterController extends BackendController
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['standby', 'active', 'full', 'closed'])],
            'search' => ['nullable', 'string', 'max:150'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $shelters = Shelter::query()
            ->with('facilities:id,shelter_id,name')
            ->when($validated['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($validated['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('village', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return response()->json($shelters);
    }

    public function store(Request $request)
    {
        $validated = $this->validatedData($request);
        $shelter = DB::transaction(function () use ($request, $validated): Shelter {
            $facilities = $validated['facilities'] ?? [];
            unset($validated['facilities']);
            $shelter = Shelter::create([
                ...$validated,
                'managed_by' => $request->user()->id,
            ]);
            $shelter->facilities()->createMany(
                collect($facilities)->map(fn (string $name): array => ['name' => $name])->all()
            );
            $this->activityLogger->log($request, 'shelter', 'created', $shelter);

            return $shelter->load('facilities');
        });

        return $this->respond($request, $shelter, 'Lokasi pengungsian berhasil ditambahkan.', 201);
    }

    public function update(Request $request, Shelter $shelter)
    {
        $validated = $this->validatedData($request, $shelter);
        $shelter = DB::transaction(function () use ($request, $shelter, $validated): Shelter {
            $lockedShelter = Shelter::query()->lockForUpdate()->findOrFail($shelter->id);
            $hasFacilities = array_key_exists('facilities', $validated);
            $facilities = $validated['facilities'] ?? null;
            unset($validated['facilities']);
            if (($validated['capacity'] ?? $lockedShelter->capacity) < $lockedShelter->occupant_count) {
                throw ValidationException::withMessages([
                    'capacity' => 'Kapasitas tidak boleh lebih kecil dari jumlah penghuni saat ini.',
                ]);
            }
            $lockedShelter->update($validated);

            if ($hasFacilities) {
                $lockedShelter->facilities()->delete();
                $lockedShelter->facilities()->createMany(
                    collect($facilities ?? [])->map(fn (string $name): array => ['name' => $name])->all()
                );
            }

            $this->activityLogger->log($request, 'shelter', 'updated', $lockedShelter);

            return $lockedShelter->fresh()->load('facilities');
        });

        return $this->respond($request, $shelter, 'Data lokasi pengungsian berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Shelter $shelter)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['standby', 'active', 'full', 'closed'])],
        ]);
        $shelter = DB::transaction(function () use ($request, $shelter, $validated): Shelter {
            $lockedShelter = Shelter::query()->lockForUpdate()->findOrFail($shelter->id);
            if (in_array($validated['status'], ['standby', 'closed'], true) && $lockedShelter->occupant_count > 0) {
                throw ValidationException::withMessages([
                    'status' => 'Pengungsian dengan penghuni tidak dapat dinonaktifkan atau ditutup.',
                ]);
            }
            if ($validated['status'] === 'full' && $lockedShelter->occupant_count < $lockedShelter->capacity) {
                throw ValidationException::withMessages([
                    'status' => 'Status penuh hanya dapat digunakan saat kapasitas sudah tercapai.',
                ]);
            }
            $lockedShelter->update($validated);
            $this->activityLogger->log($request, 'shelter', 'status_changed', $lockedShelter, $validated);

            return $lockedShelter->fresh();
        });

        return $this->respond($request, $shelter, 'Status lokasi pengungsian berhasil diperbarui.');
    }

    public function adjustOccupancy(Request $request, Shelter $shelter)
    {
        $validated = $request->validate([
            'occupant_delta' => ['required', 'integer', 'not_in:0', 'between:-100000,100000'],
            'notes' => ['required', 'string', 'max:2000'],
        ]);
        $shelter = DB::transaction(function () use ($request, $shelter, $validated): Shelter {
            $lockedShelter = Shelter::query()->lockForUpdate()->findOrFail($shelter->id);
            $occupants = $lockedShelter->occupant_count + $validated['occupant_delta'];
            if ($occupants < 0 || $occupants > $lockedShelter->capacity) {
                throw ValidationException::withMessages([
                    'occupant_delta' => 'Jumlah penghuni harus berada di antara 0 dan kapasitas pengungsian.',
                ]);
            }
            if (in_array($lockedShelter->status, ['closed', 'standby'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Jumlah penghuni hanya dapat disesuaikan pada pengungsian aktif.',
                ]);
            }

            $lockedShelter->update([
                'occupant_count' => $occupants,
                'status' => $occupants === $lockedShelter->capacity ? 'full' : 'active',
            ]);
            $this->activityLogger->log($request, 'shelter', 'occupancy_adjusted', $lockedShelter, $validated);

            return $lockedShelter->fresh();
        });

        return $this->respond($request, $shelter, 'Jumlah penghuni berhasil diperbarui.');
    }

    private function validatedData(Request $request, ?Shelter $shelter = null): array
    {
        $required = $shelter ? 'sometimes|required' : 'required';
        $validated = $request->validate([
            'name' => [$required, 'string', 'max:255'],
            'address' => [$required, 'string', 'max:255'],
            'village' => [$shelter ? 'sometimes' : 'nullable', 'nullable', 'string', 'max:100'],
            'latitude' => [$shelter ? 'sometimes' : 'nullable', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => [$shelter ? 'sometimes' : 'nullable', 'nullable', 'numeric', 'between:-180,180'],
            'capacity' => [$required, 'integer', 'min:1', 'max:100000'],
            'occupant_count' => [$shelter ? 'prohibited' : 'sometimes', 'integer', 'min:0'],
            'status' => [$shelter ? 'sometimes' : 'nullable', Rule::in(['standby', 'active', 'full', 'closed'])],
            'notes' => [$shelter ? 'sometimes' : 'nullable', 'nullable', 'string', 'max:5000'],
            'facilities' => ['sometimes', 'array', 'max:50'],
            'facilities.*' => ['required', 'string', 'max:100', 'distinct'],
        ]);

        $capacity = $validated['capacity'] ?? $shelter?->capacity;
        $occupants = $validated['occupant_count'] ?? $shelter?->occupant_count ?? 0;
        if ($occupants > $capacity) {
            throw ValidationException::withMessages([
                'capacity' => 'Kapasitas tidak boleh lebih kecil dari jumlah penghuni saat ini.',
            ]);
        }

        if ($shelter === null && ! array_key_exists('occupant_count', $validated)) {
            $validated['occupant_count'] = 0;
        }

        return $validated;
    }
}
