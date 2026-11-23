<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\LogisticsNeed;
use App\Models\ReliefAllocation;
use App\Models\ReliefDistribution;
use App\Models\StockItem;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LogisticsController extends BackendController
{
    public function stocks(Request $request): JsonResponse
    {
        $stocks = StockItem::query()
            ->with(['responsible:id,name', 'contributor:id,name'])
            ->when($request->filled('category'), fn (Builder $query) => $query->where('category', $request->string('category')->trim()->toString()))
            ->when($request->filled('search'), function (Builder $query) use ($request): void {
                $search = $request->string('search')->trim()->toString();
                $query->where(fn (Builder $query) => $query->where('name', 'like', "%{$search}%")
                    ->orWhere('item_code', 'like', "%{$search}%"));
            })
            ->orderBy('name')
            ->paginate(min(max($request->integer('per_page', 15), 1), 100))
            ->withQueryString();

        return response()->json($stocks);
    }

    public function storeStock(Request $request)
    {
        $validated = $request->validate([
            'item_code' => ['nullable', 'string', 'max:100', 'unique:stock_items,item_code'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'unit' => ['required', 'string', 'max:40'],
            'source' => ['nullable', 'string', 'max:255'],
            'storage_location' => ['nullable', 'string', 'max:255'],
            'received_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:received_at'],
            'condition' => ['nullable', 'string', 'max:100'],
        ]);
        $stock = DB::transaction(function () use ($request, $validated): StockItem {
            $stock = StockItem::create([
                ...$validated,
                'item_code' => $validated['item_code'] ?? 'TEMP-'.Str::uuid(),
                'responsible_user_id' => $request->user()->id,
                'contributed_by' => $request->user()->id,
            ]);

            if (! isset($validated['item_code'])) {
                $stock->update(['item_code' => sprintf('STK-%s-%06d', now()->format('ym'), $stock->id)]);
            }

            StockMovement::create([
                'stock_item_id' => $stock->id,
                'movement_type' => 'received',
                'quantity' => $stock->quantity,
                'performed_by' => $request->user()->id,
                'notes' => 'Stok awal dicatat.',
            ]);
            $this->activityLogger->log($request, 'logistics', 'stock_received', $stock, [
                'quantity' => $stock->quantity,
                'unit' => $stock->unit,
            ]);

            return $stock->fresh();
        });

        return $this->respond($request, $stock, 'Stok bantuan berhasil dicatat.', 201);
    }

    public function updateStock(Request $request, StockItem $stockItem)
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'category' => ['sometimes', 'nullable', 'string', 'max:100'],
            'unit' => ['sometimes', 'required', 'string', 'max:40'],
            'source' => ['sometimes', 'nullable', 'string', 'max:255'],
            'storage_location' => ['sometimes', 'nullable', 'string', 'max:255'],
            'received_at' => ['sometimes', 'nullable', 'date'],
            'expires_at' => ['sometimes', 'nullable', 'date', 'after_or_equal:received_at'],
            'condition' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);
        $stockItem->update($validated);
        $this->activityLogger->log($request, 'logistics', 'stock_item_updated', $stockItem);

        return $this->respond($request, $stockItem->fresh(), 'Data barang bantuan berhasil diperbarui.');
    }

    public function adjustStock(Request $request, StockItem $stockItem)
    {
        $validated = $request->validate([
            'movement_type' => ['required', Rule::in(['received', 'adjustment'])],
            'quantity' => ['required', 'numeric', 'not_in:0', 'between:-9999999999,9999999999'],
            'notes' => ['required', 'string', 'max:2000'],
        ]);
        if ($validated['movement_type'] === 'received' && $validated['quantity'] <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Penambahan stok harus bernilai positif.']);
        }

        $stockItem = DB::transaction(function () use ($request, $stockItem, $validated): StockItem {
            $stock = StockItem::query()->lockForUpdate()->findOrFail($stockItem->id);
            $newQuantity = (float) $stock->quantity + (float) $validated['quantity'];
            if ($newQuantity < 0) {
                throw ValidationException::withMessages(['quantity' => 'Stok tidak mencukupi untuk penyesuaian ini.']);
            }
            $reserved = (float) ReliefAllocation::query()
                ->where('stock_item_id', $stock->id)
                ->where('status', 'approved')
                ->sum('quantity');
            if ($newQuantity < $reserved) {
                throw ValidationException::withMessages(['quantity' => 'Penyesuaian ini akan mengurangi stok di bawah jumlah alokasi yang telah disetujui.']);
            }

            $stock->update(['quantity' => $newQuantity]);
            StockMovement::create([
                'stock_item_id' => $stock->id,
                'movement_type' => $validated['movement_type'],
                'quantity' => $validated['quantity'],
                'performed_by' => $request->user()->id,
                'notes' => $validated['notes'],
            ]);
            $this->activityLogger->log($request, 'logistics', 'stock_adjusted', $stock, [
                'movement_type' => $validated['movement_type'],
                'quantity' => $validated['quantity'],
            ]);

            return $stock->fresh();
        });

        return $this->respond($request, $stockItem, 'Perubahan stok berhasil dicatat.');
    }

    public function movements(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'stock_item_id' => ['nullable', 'integer', 'exists:stock_items,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $movements = StockMovement::query()
            ->with(['stockItem:id,item_code,name,unit', 'performer:id,name'])
            ->when($validated['stock_item_id'] ?? null, fn (Builder $query, int $id) => $query->where('stock_item_id', $id))
            ->latest()
            ->paginate(min(max($request->integer('per_page', 25), 1), 100))
            ->withQueryString();

        return response()->json($movements);
    }

    public function needs(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['open', 'partially_fulfilled', 'fulfilled', 'cancelled'])],
            'urgency' => ['nullable', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'search' => ['nullable', 'string', 'max:150'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $needs = LogisticsNeed::query()
            ->with(['shelter:id,name,village', 'floodReport:id,report_number,title', 'reporter:id,name', 'reviewer:id,name'])
            ->when($validated['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($validated['urgency'] ?? null, fn (Builder $query, string $urgency) => $query->where('urgency', $urgency))
            ->when($validated['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(fn (Builder $query) => $query->where('item_name', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('need_number', 'like', "%{$search}%"));
            })
            ->orderByRaw("CASE urgency WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->latest('reported_at')
            ->paginate(min(max($request->integer('per_page', 15), 1), 100))
            ->withQueryString();

        return response()->json($needs);
    }

    public function storeNeed(Request $request)
    {
        $validated = $request->validate([
            'location' => ['required', 'string', 'max:255'],
            'flood_report_id' => ['nullable', 'integer', 'exists:flood_reports,id'],
            'shelter_id' => ['nullable', 'integer', 'exists:shelters,id'],
            'category' => ['nullable', 'string', 'max:100'],
            'item_name' => ['required', 'string', 'max:255'],
            'quantity_required' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'unit' => ['required', 'string', 'max:40'],
            'urgency' => ['required', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'people_affected' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'description' => ['nullable', 'string', 'max:5000'],
            'information_source' => ['nullable', 'string', 'max:255'],
        ]);
        $need = DB::transaction(function () use ($request, $validated): LogisticsNeed {
            $need = LogisticsNeed::create([
                ...$validated,
                'need_number' => 'TEMP-'.Str::uuid(),
                'reported_by' => $request->user()->id,
                'reported_at' => now(),
            ]);
            $need->update(['need_number' => sprintf('KBT-%s-%06d', now()->format('ym'), $need->id)]);
            $this->activityLogger->log($request, 'logistics_need', 'reported', $need);

            return $need->fresh();
        });

        return $this->respond($request, $need, 'Kebutuhan logistik berhasil dicatat.', 201);
    }

    public function updateNeed(Request $request, LogisticsNeed $logisticsNeed)
    {
        $validated = $request->validate([
            'location' => ['sometimes', 'required', 'string', 'max:255'],
            'flood_report_id' => ['sometimes', 'nullable', 'integer', 'exists:flood_reports,id'],
            'shelter_id' => ['sometimes', 'nullable', 'integer', 'exists:shelters,id'],
            'category' => ['sometimes', 'nullable', 'string', 'max:100'],
            'item_name' => ['sometimes', 'required', 'string', 'max:255'],
            'quantity_required' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:9999999999'],
            'unit' => ['sometimes', 'required', 'string', 'max:40'],
            'urgency' => ['sometimes', 'required', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'people_affected' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1000000'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'information_source' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $need = DB::transaction(function () use ($request, $logisticsNeed, $validated): LogisticsNeed {
            $need = LogisticsNeed::query()->lockForUpdate()->findOrFail($logisticsNeed->id);
            $quantityRequired = (float) ($validated['quantity_required'] ?? $need->quantity_required);
            $approvedAllocated = (float) $need->allocations()
                ->whereIn('status', ['approved', 'dispatched', 'received'])
                ->sum('quantity');
            $protectedAllocated = max((float) $need->quantity_allocated, $approvedAllocated);

            if ($quantityRequired < $protectedAllocated) {
                throw ValidationException::withMessages([
                    'quantity_required' => 'Jumlah dibutuhkan tidak boleh kurang dari '.$protectedAllocated.' yang sudah dialokasikan.',
                ]);
            }

            $need->update($validated);
            $allocated = (float) $need->allocations()
                ->whereIn('status', ['approved', 'dispatched', 'received'])
                ->sum('quantity');
            $need->update([
                'quantity_allocated' => $allocated,
                'status' => $allocated >= (float) $need->quantity_required
                    ? 'fulfilled'
                    : ($allocated > 0 ? 'partially_fulfilled' : 'open'),
            ]);
            $this->activityLogger->log($request, 'logistics_need', 'updated', $need);

            return $need->fresh();
        });

        return $this->respond($request, $need, 'Kebutuhan logistik berhasil diperbarui.');
    }

    public function reviewNeed(Request $request, LogisticsNeed $logisticsNeed)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['open', 'cancelled'])],
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);
        DB::transaction(function () use ($request, $logisticsNeed, $validated): void {
            $need = LogisticsNeed::query()->lockForUpdate()->findOrFail($logisticsNeed->id);
            abort_unless(in_array($need->status, ['open', 'partially_fulfilled'], true), 409);
            if ($validated['status'] === 'cancelled'
                && $need->allocations()->whereIn('status', ['approved', 'dispatched'])->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Batalkan atau selesaikan alokasi aktif sebelum membatalkan kebutuhan.',
                ]);
            }
            $need->update([
                'status' => $validated['status'],
                'reviewed_by' => $request->user()->id,
            ]);
            $this->activityLogger->log($request, 'logistics_need', 'reviewed', $need, $validated);
        });

        return $this->respond($request, $logisticsNeed->fresh(), 'Status kebutuhan logistik berhasil diperbarui.');
    }

    public function allocations(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['requested', 'approved', 'rejected', 'dispatched', 'received', 'cancelled'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $allocations = ReliefAllocation::query()
            ->with(['stockItem:id,item_code,name,unit,quantity', 'logisticsNeed:id,need_number,item_name,location', 'shelter:id,name,village', 'allocator:id,name', 'approver:id,name'])
            ->when($validated['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest()
            ->paginate(min(max($request->integer('per_page', 15), 1), 100))
            ->withQueryString();

        return response()->json($allocations);
    }

    public function storeAllocation(Request $request)
    {
        $validated = $request->validate([
            'stock_item_id' => ['required', 'integer', 'exists:stock_items,id'],
            'logistics_need_id' => ['nullable', 'integer', 'exists:logistics_needs,id', 'required_without:shelter_id'],
            'shelter_id' => ['nullable', 'integer', 'exists:shelters,id', 'required_without:logistics_need_id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $allocation = DB::transaction(function () use ($request, $validated): ReliefAllocation {
            $allocation = ReliefAllocation::create([
                ...$validated,
                'allocation_number' => 'TEMP-'.Str::uuid(),
                'allocated_by' => $request->user()->id,
                'status' => 'requested',
            ]);
            $allocation->update(['allocation_number' => sprintf('ALK-%s-%06d', now()->format('ym'), $allocation->id)]);
            $this->activityLogger->log($request, 'relief_allocation', 'requested', $allocation);

            return $allocation->fresh()->load(['stockItem', 'logisticsNeed', 'shelter']);
        });

        return $this->respond($request, $allocation, 'Alokasi bantuan berhasil diajukan.', 201);
    }

    public function updateAllocationStatus(Request $request, ReliefAllocation $reliefAllocation)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected', 'cancelled'])],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);
        $allocation = DB::transaction(function () use ($request, $reliefAllocation, $validated): ReliefAllocation {
            $allocation = ReliefAllocation::query()->lockForUpdate()->findOrFail($reliefAllocation->id);
            abort_unless($allocation->status === 'requested' || ($allocation->status === 'approved' && $validated['status'] === 'cancelled'), 409, 'Status alokasi tidak dapat diubah ke status tersebut.');

            if ($validated['status'] === 'approved') {
                if ($allocation->logistics_need_id) {
                    $need = LogisticsNeed::query()->lockForUpdate()->findOrFail($allocation->logistics_need_id);
                    if (! in_array($need->status, ['open', 'partially_fulfilled'], true)) {
                        throw ValidationException::withMessages(['status' => 'Kebutuhan tidak lagi menerima persetujuan alokasi.']);
                    }
                }
                $stock = StockItem::query()->lockForUpdate()->findOrFail($allocation->stock_item_id);
                $reserved = ReliefAllocation::query()
                    ->where('stock_item_id', $stock->id)
                    ->where('status', 'approved')
                    ->whereKeyNot($allocation->id)
                    ->sum('quantity');
                if ((float) $stock->quantity - (float) $reserved < (float) $allocation->quantity) {
                    throw ValidationException::withMessages(['status' => 'Stok tersedia tidak mencukupi untuk menyetujui alokasi.']);
                }
                $allocation->approved_by = $request->user()->id;
                $allocation->approved_at = now();
            }

            $allocation->status = $validated['status'];
            if (array_key_exists('notes', $validated)) {
                $allocation->notes = $validated['notes'];
            }
            $allocation->save();

            if ($allocation->logistics_need_id) {
                $need = LogisticsNeed::query()->lockForUpdate()->findOrFail($allocation->logistics_need_id);
                $allocated = (float) ReliefAllocation::query()
                    ->where('logistics_need_id', $need->id)
                    ->whereIn('status', ['approved', 'dispatched', 'received'])
                    ->sum('quantity');
                $need->update([
                    'quantity_allocated' => $allocated,
                    'status' => $allocated >= (float) $need->quantity_required
                        ? 'fulfilled'
                        : ($allocated > 0 ? 'partially_fulfilled' : 'open'),
                ]);
            }
            $this->activityLogger->log($request, 'relief_allocation', $validated['status'], $allocation);

            return $allocation->fresh()->load(['stockItem', 'logisticsNeed', 'shelter']);
        });

        return $this->respond($request, $allocation, 'Status alokasi bantuan berhasil diperbarui.');
    }

    public function dispatch(Request $request, ReliefAllocation $reliefAllocation)
    {
        $validated = $request->validate([
            'responsible_team' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $distribution = DB::transaction(function () use ($request, $reliefAllocation, $validated): ReliefDistribution {
            $allocation = ReliefAllocation::query()->lockForUpdate()->findOrFail($reliefAllocation->id);
            abort_unless($allocation->status === 'approved', 409, 'Hanya alokasi yang disetujui dapat dikirim.');
            $stock = StockItem::query()->lockForUpdate()->findOrFail($allocation->stock_item_id);
            if ((float) $stock->quantity < (float) $allocation->quantity) {
                throw ValidationException::withMessages(['quantity' => 'Stok aktual tidak mencukupi untuk pengiriman.']);
            }

            $need = $allocation->logistics_need_id
                ? LogisticsNeed::query()->lockForUpdate()->findOrFail($allocation->logistics_need_id)
                : null;
            if ($need && ! in_array($need->status, ['open', 'partially_fulfilled', 'fulfilled'], true)) {
                throw ValidationException::withMessages(['logistics_need_id' => 'Kebutuhan ini tidak lagi menerima alokasi.']);
            }

            $stock->decrement('quantity', $allocation->quantity);
            StockMovement::create([
                'stock_item_id' => $stock->id,
                'movement_type' => 'dispatched',
                'quantity' => $allocation->quantity,
                'reference_type' => ReliefAllocation::class,
                'reference_id' => $allocation->id,
                'performed_by' => $request->user()->id,
                'notes' => $validated['notes'] ?? 'Stok dikirim berdasarkan alokasi.',
            ]);
            $distribution = ReliefDistribution::create([
                'distribution_number' => 'TEMP-'.Str::uuid(),
                'relief_allocation_id' => $allocation->id,
                'origin' => $stock->storage_location ?: 'Gudang bantuan',
                'destination' => $allocation->shelter?->address
                    ?: $need?->location
                    ?: $allocation->shelter?->name
                    ?: 'Tujuan alokasi',
                'quantity_sent' => $allocation->quantity,
                'responsible_team' => $validated['responsible_team'] ?? null,
                'status' => 'in_transit',
                'prepared_by' => $request->user()->id,
                'shipped_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]);
            $distribution->update([
                'distribution_number' => sprintf('PNY-%s-%06d', now()->format('ym'), $distribution->id),
            ]);
            $allocation->update(['status' => 'dispatched']);
            $this->activityLogger->log($request, 'relief_distribution', 'dispatched', $distribution, [
                'allocation_number' => $allocation->allocation_number,
            ]);

            return $distribution->fresh()->load(['allocation.stockItem', 'allocation.logisticsNeed', 'allocation.shelter']);
        });

        return $this->respond($request, $distribution, 'Bantuan berhasil dicatat dalam pengiriman.', 201);
    }

    public function distributions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['prepared', 'in_transit', 'delivered', 'confirmed', 'cancelled'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $distributions = ReliefDistribution::query()
            ->with(['allocation.stockItem:id,item_code,name,unit', 'allocation.logisticsNeed:id,need_number,item_name,location', 'allocation.shelter:id,name,village', 'preparer:id,name', 'confirmer:id,name'])
            ->when($validated['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest('shipped_at')
            ->paginate(min(max($request->integer('per_page', 15), 1), 100))
            ->withQueryString();

        return response()->json($distributions);
    }

    public function updateDistribution(Request $request, ReliefDistribution $reliefDistribution)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['delivered', 'confirmed'])],
            'quantity_received' => ['required_if:status,confirmed', 'nullable', 'numeric', 'min:0', 'max:9999999999'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);
        $distribution = DB::transaction(function () use ($request, $reliefDistribution, $validated): ReliefDistribution {
            $distribution = ReliefDistribution::query()->lockForUpdate()->findOrFail($reliefDistribution->id);
            $allowed = [
                'in_transit' => ['delivered'],
                'delivered' => ['confirmed'],
            ];
            abort_unless(in_array($validated['status'], $allowed[$distribution->status] ?? [], true), 409, 'Perubahan status pengiriman tidak diizinkan.');

            $distribution->status = $validated['status'];
            if ($validated['status'] === 'confirmed') {
                if ((float) $validated['quantity_received'] > (float) $distribution->quantity_sent) {
                    throw ValidationException::withMessages(['quantity_received' => 'Jumlah diterima tidak boleh melebihi jumlah yang dikirim.']);
                }
                $distribution->quantity_received = $validated['quantity_received'];
                $distribution->confirmed_by = $request->user()->id;
                $distribution->received_at = now();
                $distribution->allocation()->update(['status' => 'received']);
            }
            if (array_key_exists('notes', $validated)) {
                $distribution->notes = $validated['notes'];
            }
            $distribution->save();
            $this->activityLogger->log($request, 'relief_distribution', $validated['status'], $distribution);

            return $distribution->fresh()->load('allocation');
        });

        return $this->respond($request, $distribution, 'Status pengiriman berhasil diperbarui.');
    }

    public function history(Request $request): JsonResponse
    {
        $logs = ActivityLog::query()
            ->with('user:id,name')
            ->whereIn('category', ['logistics', 'logistics_need', 'relief_allocation', 'relief_distribution'])
            ->when($request->filled('action'), fn (Builder $query) => $query->where('action', $request->string('action')->toString()))
            ->latest()
            ->paginate(min(max($request->integer('per_page', 25), 1), 100))
            ->withQueryString();

        return response()->json($logs);
    }
}
