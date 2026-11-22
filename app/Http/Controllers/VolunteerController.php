<?php

namespace App\Http\Controllers;

use App\Models\Volunteer;
use App\Models\VolunteerAssignment;
use App\Models\VolunteerNeed;
use App\Models\VolunteerSkill;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VolunteerController extends BackendController
{
    public function volunteers(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['available', 'assigned', 'unavailable'])],
            'search' => ['nullable', 'string', 'max:150'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $volunteers = Volunteer::query()
            ->with(['skills:id,name', 'user:id,email'])
            ->when($validated['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($validated['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(fn (Builder $query) => $query->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('domicile', 'like', "%{$search}%"));
            })
            ->orderBy('name')
            ->paginate(min(max($request->integer('per_page', 15), 1), 100))
            ->withQueryString();

        return response()->json($volunteers);
    }

    public function storeVolunteer(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id', 'unique:volunteers,user_id'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s().-]{8,30}$/', 'max:30'],
            'domicile' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'skills' => ['sometimes', 'array', 'max:50'],
            'skills.*' => ['required', 'string', 'exists:volunteer_skills,name', 'distinct'],
        ]);
        $volunteer = DB::transaction(function () use ($request, $validated): Volunteer {
            $skillNames = $validated['skills'] ?? [];
            unset($validated['skills']);
            $volunteer = Volunteer::create([
                ...$validated,
                'status' => 'available',
            ]);
            $volunteer->skills()->sync(VolunteerSkill::whereIn('name', $skillNames)->pluck('id'));
            $this->activityLogger->log($request, 'volunteer', 'created', $volunteer);

            return $volunteer->load('skills');
        });

        return $this->respond($request, $volunteer, 'Data relawan berhasil ditambahkan.', 201);
    }

    public function updateVolunteer(Request $request, Volunteer $volunteer)
    {
        $validated = $request->validate([
            'user_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id', Rule::unique('volunteers', 'user_id')->ignore($volunteer->id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['sometimes', 'required', 'string', 'regex:/^\+?[0-9\s().-]{8,30}$/', 'max:30'],
            'domicile' => ['sometimes', 'nullable', 'string', 'max:255'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'skills' => ['sometimes', 'array', 'max:50'],
            'skills.*' => ['required', 'string', 'exists:volunteer_skills,name', 'distinct'],
        ]);
        $volunteer = DB::transaction(function () use ($request, $volunteer, $validated): Volunteer {
            $skillNames = $validated['skills'] ?? null;
            unset($validated['skills']);
            $volunteer->update($validated);
            if ($skillNames !== null) {
                $volunteer->skills()->sync(VolunteerSkill::whereIn('name', $skillNames)->pluck('id'));
            }
            $this->activityLogger->log($request, 'volunteer', 'updated', $volunteer);

            return $volunteer->fresh()->load('skills');
        });

        return $this->respond($request, $volunteer, 'Data relawan berhasil diperbarui.');
    }

    public function updateVolunteerStatus(Request $request, Volunteer $volunteer)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['available', 'unavailable'])],
        ]);
        abort_if($volunteer->status === 'assigned', 409, 'Status relawan yang sedang bertugas tidak dapat diubah.');
        $volunteer->update($validated);
        $this->activityLogger->log($request, 'volunteer', 'status_changed', $volunteer, $validated);

        return $this->respond($request, $volunteer, 'Status relawan berhasil diperbarui.');
    }

    public function skills(): JsonResponse
    {
        return response()->json(VolunteerSkill::query()->withCount('volunteers')->orderBy('name')->get());
    }

    public function storeSkill(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:volunteer_skills,name'],
        ]);
        $skill = VolunteerSkill::create($validated);
        $this->activityLogger->log($request, 'volunteer_skill', 'created', $skill);

        return $this->respond($request, $skill, 'Keahlian relawan berhasil ditambahkan.', 201);
    }

    public function needs(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['open', 'partially_filled', 'filled', 'completed', 'cancelled'])],
            'priority' => ['nullable', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'search' => ['nullable', 'string', 'max:150'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $needs = VolunteerNeed::query()
            ->with(['shelter:id,name,village', 'floodReport:id,report_number,title', 'assignments.volunteer:id,name,phone'])
            ->when($validated['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($validated['priority'] ?? null, fn (Builder $query, string $priority) => $query->where('priority', $priority))
            ->when($validated['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(fn (Builder $query) => $query->where('title', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('need_number', 'like', "%{$search}%"));
            })
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->latest()
            ->paginate(min(max($request->integer('per_page', 15), 1), 100))
            ->withQueryString();

        return response()->json($needs);
    }

    public function storeNeed(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'location' => ['required', 'string', 'max:255'],
            'flood_report_id' => ['nullable', 'integer', 'exists:flood_reports,id'],
            'shelter_id' => ['nullable', 'integer', 'exists:shelters,id'],
            'volunteers_required' => ['required', 'integer', 'min:1', 'max:10000'],
            'required_skills' => ['sometimes', 'array', 'max:50'],
            'required_skills.*' => ['required', 'string', 'exists:volunteer_skills,name', 'distinct'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high', 'urgent'])],
        ]);
        $need = DB::transaction(function () use ($request, $validated): VolunteerNeed {
            $need = VolunteerNeed::create([
                ...$validated,
                'need_number' => 'TEMP-'.Str::uuid(),
                'created_by' => $request->user()->id,
            ]);
            $need->update(['need_number' => sprintf('RWT-%s-%06d', now()->format('ym'), $need->id)]);
            $this->activityLogger->log($request, 'volunteer_need', 'created', $need);

            return $need->fresh();
        });

        return $this->respond($request, $need, 'Kebutuhan relawan berhasil ditambahkan.', 201);
    }

    public function updateNeed(Request $request, VolunteerNeed $volunteerNeed)
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'location' => ['sometimes', 'required', 'string', 'max:255'],
            'flood_report_id' => ['sometimes', 'nullable', 'integer', 'exists:flood_reports,id'],
            'shelter_id' => ['sometimes', 'nullable', 'integer', 'exists:shelters,id'],
            'volunteers_required' => ['sometimes', 'required', 'integer', 'min:1', 'max:10000'],
            'required_skills' => ['sometimes', 'array', 'max:50'],
            'required_skills.*' => ['required', 'string', 'exists:volunteer_skills,name', 'distinct'],
            'priority' => ['sometimes', 'required', Rule::in(['low', 'medium', 'high', 'urgent'])],
        ]);
        if (isset($validated['volunteers_required']) && $validated['volunteers_required'] < $volunteerNeed->volunteers_assigned) {
            throw ValidationException::withMessages(['volunteers_required' => 'Jumlah yang dibutuhkan tidak boleh lebih kecil dari relawan yang telah ditugaskan.']);
        }
        $volunteerNeed->update($validated);
        $this->activityLogger->log($request, 'volunteer_need', 'updated', $volunteerNeed);

        return $this->respond($request, $volunteerNeed->fresh(), 'Kebutuhan relawan berhasil diperbarui.');
    }

    public function updateNeedStatus(Request $request, VolunteerNeed $volunteerNeed)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['open', 'completed', 'cancelled'])],
        ]);
        abort_unless(in_array($volunteerNeed->status, ['open', 'partially_filled', 'filled'], true), 409);
        if ($validated['status'] === 'completed' && $volunteerNeed->volunteers_assigned < $volunteerNeed->volunteers_required) {
            throw ValidationException::withMessages(['status' => 'Kebutuhan belum terpenuhi dan tidak dapat diselesaikan.']);
        }
        if ($validated['status'] === 'cancelled' && $volunteerNeed->assignments()->whereIn('status', ['assigned', 'en_route', 'in_progress'])->exists()) {
            throw ValidationException::withMessages(['status' => 'Batalkan penugasan aktif sebelum membatalkan kebutuhan.']);
        }
        $volunteerNeed->update($validated);
        $this->activityLogger->log($request, 'volunteer_need', 'status_changed', $volunteerNeed, $validated);

        return $this->respond($request, $volunteerNeed->fresh(), 'Status kebutuhan relawan berhasil diperbarui.');
    }

    public function assignments(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['assigned', 'en_route', 'in_progress', 'completed', 'cancelled'])],
            'volunteer_id' => ['nullable', 'integer', 'exists:volunteers,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $assignments = VolunteerAssignment::query()
            ->with(['need:id,need_number,title,location,priority', 'volunteer:id,name,phone,status', 'assigner:id,name'])
            ->when($validated['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($validated['volunteer_id'] ?? null, fn (Builder $query, int $volunteerId) => $query->where('volunteer_id', $volunteerId))
            ->latest('assigned_at')
            ->paginate(min(max($request->integer('per_page', 15), 1), 100))
            ->withQueryString();

        return response()->json($assignments);
    }

    public function assign(Request $request)
    {
        $validated = $request->validate([
            'volunteer_need_id' => ['required', 'integer', 'exists:volunteer_needs,id'],
            'volunteer_id' => ['required', 'integer', 'exists:volunteers,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $assignment = DB::transaction(function () use ($request, $validated): VolunteerAssignment {
            $need = VolunteerNeed::query()->lockForUpdate()->findOrFail($validated['volunteer_need_id']);
            $volunteer = Volunteer::query()->lockForUpdate()->with('skills')->findOrFail($validated['volunteer_id']);
            if (! in_array($need->status, ['open', 'partially_filled'], true)) {
                throw ValidationException::withMessages(['volunteer_need_id' => 'Kebutuhan ini tidak menerima penugasan baru.']);
            }
            if ($need->volunteers_assigned >= $need->volunteers_required) {
                throw ValidationException::withMessages(['volunteer_need_id' => 'Jumlah relawan yang dibutuhkan sudah terpenuhi.']);
            }
            if ($volunteer->status !== 'available') {
                throw ValidationException::withMessages(['volunteer_id' => 'Relawan tidak tersedia untuk ditugaskan.']);
            }
            $missingSkills = array_diff($need->required_skills ?? [], $volunteer->skills->pluck('name')->all());
            if ($missingSkills !== []) {
                throw ValidationException::withMessages(['volunteer_id' => 'Keahlian relawan belum memenuhi kebutuhan: '.implode(', ', $missingSkills).'.']);
            }
            if (VolunteerAssignment::where('volunteer_need_id', $need->id)->where('volunteer_id', $volunteer->id)->exists()) {
                throw ValidationException::withMessages(['volunteer_id' => 'Relawan ini sudah pernah ditugaskan pada kebutuhan tersebut.']);
            }

            $assignment = VolunteerAssignment::create([
                'assignment_number' => 'TEMP-'.Str::uuid(),
                'volunteer_need_id' => $need->id,
                'volunteer_id' => $volunteer->id,
                'assigned_by' => $request->user()->id,
                'assigned_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]);
            $assignment->update(['assignment_number' => sprintf('TGS-%s-%06d', now()->format('ym'), $assignment->id)]);
            $volunteer->update(['status' => 'assigned']);
            $assignedCount = $need->volunteers_assigned + 1;
            $need->update([
                'volunteers_assigned' => $assignedCount,
                'status' => $assignedCount >= $need->volunteers_required ? 'filled' : 'partially_filled',
            ]);
            $this->activityLogger->log($request, 'volunteer_assignment', 'assigned', $assignment);

            return $assignment->fresh()->load(['need', 'volunteer']);
        });

        return $this->respond($request, $assignment, 'Relawan berhasil ditugaskan.', 201);
    }

    public function updateAssignment(Request $request, VolunteerAssignment $volunteerAssignment)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['en_route', 'in_progress', 'completed', 'cancelled'])],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);
        $assignment = DB::transaction(function () use ($request, $volunteerAssignment, $validated): VolunteerAssignment {
            $assignment = VolunteerAssignment::query()->lockForUpdate()->findOrFail($volunteerAssignment->id);
            $transitions = [
                'assigned' => ['en_route', 'cancelled'],
                'en_route' => ['in_progress', 'cancelled'],
                'in_progress' => ['completed', 'cancelled'],
            ];
            abort_unless(in_array($validated['status'], $transitions[$assignment->status] ?? [], true), 409, 'Perubahan status penugasan tidak diizinkan.');

            if (array_key_exists('notes', $validated)) {
                $assignment->notes = $validated['notes'];
            }
            $assignment->status = $validated['status'];
            if ($validated['status'] === 'in_progress') {
                $assignment->started_at = now();
            }
            if (in_array($validated['status'], ['completed', 'cancelled'], true)) {
                $assignment->completed_at = $validated['status'] === 'completed' ? now() : null;
                $assignment->volunteer()->update(['status' => 'available']);
            }
            if ($validated['status'] === 'cancelled') {
                $need = VolunteerNeed::query()->lockForUpdate()->findOrFail($assignment->volunteer_need_id);
                $assignedCount = max(0, $need->volunteers_assigned - 1);
                $need->update([
                    'volunteers_assigned' => $assignedCount,
                    'status' => $assignedCount === 0 ? 'open' : 'partially_filled',
                ]);
            }
            $assignment->save();
            $this->activityLogger->log($request, 'volunteer_assignment', $validated['status'], $assignment);

            return $assignment->fresh()->load(['need', 'volunteer']);
        });

        return $this->respond($request, $assignment, 'Status penugasan berhasil diperbarui.');
    }
}
