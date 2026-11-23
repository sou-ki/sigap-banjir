<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\EvacuationRequest;
use App\Models\FloodReport;
use App\Models\LogisticsNeed;
use App\Models\ReliefAllocation;
use App\Models\ReliefDistribution;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\Volunteer;
use App\Models\VolunteerAssignment;
use App\Models\VolunteerNeed;
use App\Models\VolunteerSkill;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\RoadCondition;
use App\Models\Shelter;
use App\Models\EvacuationRoute;

class BladeIntegrationController extends Controller
{
    public function staffDashboard()
    {
        $activeReports = FloodReport::query()->whereIn('status', ['verified', 'in_progress']);
        $dashboardStats = [
            'reports_total' => FloodReport::count(),
            'reports_waiting' => FloodReport::whereIn('status', ['pending', 'needs_clarification'])->count(),
            'reports_active' => (clone $activeReports)->count(),
            'evacuation_requests' => EvacuationRequest::whereIn('status', ['pending', 'accepted', 'in_progress'])->count(),
            'roads_affected' => RoadCondition::whereIn('access_status', ['limited', 'closed'])->count(),
            'shelters_active' => Shelter::whereIn('status', ['active', 'full'])->count(),
            'danger_high' => (clone $activeReports)->where('danger_level', 'high')->count(),
            'danger_medium' => (clone $activeReports)->where('danger_level', 'medium')->count(),
            'danger_low' => (clone $activeReports)->where('danger_level', 'low')->count(),
        ];
        $pendingReports = FloodReport::query()
            ->whereIn('status', ['pending', 'needs_clarification'])
            ->latest('occurred_at')
            ->limit(5)
            ->get()
            ->map(fn (FloodReport $report): array => [
                $report->title,
                trim(($report->village ?? 'Lokasi tidak disebutkan').' · '.($report->occurred_at?->format('d M Y, H:i') ?? '')),
                $this->dangerColorName($report->danger_level),
            ]);
        $warnings = collect();
        $pendingRequests = EvacuationRequest::where('status', 'pending')->count();
        if ($pendingRequests > 0) {
            $warnings->push($pendingRequests.' permintaan evakuasi menunggu penanganan');
        }
        Shelter::query()
            ->whereIn('status', ['active', 'full'])
            ->where('capacity', '>', 0)
            ->get()
            ->filter(fn (Shelter $shelter): bool => $shelter->occupant_count >= $shelter->capacity * 0.9)
            ->each(fn (Shelter $shelter) => $warnings->push($shelter->name.': kapasitas hampir penuh'));
        FloodReport::query()
            ->whereIn('status', ['verified', 'in_progress'])
            ->where('danger_level', 'high')
            ->latest('occurred_at')
            ->limit(3)
            ->get(['report_number', 'village'])
            ->each(fn (FloodReport $report) => $warnings->push($report->report_number.' membutuhkan perhatian di '.($report->village ?: 'lokasi tidak disebutkan')));
        $evacuationSummary = EvacuationRequest::query()
            ->latest()
            ->limit(4)
            ->get()
            ->map(fn (EvacuationRequest $request): array => [
                $request->request_number,
                $request->village,
                $request->people_count.' orang',
                match ($request->status) {
                    'accepted', 'in_progress' => 'Dalam Penanganan',
                    'completed' => 'Selesai',
                    'cancelled' => 'Dibatalkan',
                    default => 'Menunggu',
                },
                match ($request->status) {
                    'accepted', 'in_progress' => 'blue',
                    'completed' => 'green',
                    default => 'gray',
                },
            ]);
        $recentActivity = ActivityLog::query()
            ->with('user:id,name')
            ->latest()
            ->limit(4)
            ->get()
            ->map(fn (ActivityLog $log): array => [
                $log->action,
                $log->user?->name ?? 'Sistem',
                $log->created_at?->format('d M Y, H:i') ?? '-',
            ]);
        $mapReports = FloodReport::query()
            ->whereIn('status', ['verified', 'in_progress'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->latest('occurred_at')
            ->get(['latitude', 'longitude', 'danger_level'])
            ->map(fn (FloodReport $report): array => [
                (float) $report->latitude,
                (float) $report->longitude,
                $this->dangerColor($report->danger_level),
            ])->values();
        $mapShelters = Shelter::query()
            ->whereIn('status', ['active', 'full'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get(['latitude', 'longitude'])
            ->map(fn (Shelter $shelter): array => [(float) $shelter->latitude, (float) $shelter->longitude])
            ->values();

        return view('petugas.dashboard', compact(
            'dashboardStats',
            'pendingReports',
            'warnings',
            'evacuationSummary',
            'recentActivity',
            'mapReports',
            'mapShelters',
        ));
    }

    public function publicFloodMap()
    {
        $reports = FloodReport::query()
            ->where('status', 'verified')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->latest('occurred_at')
            ->get();
        $shelters = Shelter::query()
            ->with('facilities:id,shelter_id,name')
            ->whereIn('status', ['active', 'full'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('name')
            ->get();

        $mapFloodReports = $reports->map(fn (FloodReport $report): array => [
            'lat' => (float) $report->latitude,
            'lng' => (float) $report->longitude,
            'title' => $report->title,
            'loc' => $report->village,
            'level' => $this->dangerLabel($report->danger_level),
            'water' => $this->waterLevelLabel($report->water_level_cm),
            'color' => $this->dangerColor($report->danger_level),
            'verified' => true,
        ])->values();
        $mapShelters = $shelters->map(fn (Shelter $shelter): array => [
            'lat' => (float) $shelter->latitude,
            'lng' => (float) $shelter->longitude,
            'name' => $shelter->name,
            'cap' => number_format($shelter->capacity - $shelter->occupant_count).' orang tersedia',
        ])->values();
        $reports = $reports->map(fn (FloodReport $report): array => [
            'loc' => $report->village ?: 'Lokasi tidak disebutkan',
            'desc' => $report->title,
            'date' => $report->occurred_at?->format('d M Y, H.i') ?? '-',
            'level' => $this->dangerLabel($report->danger_level),
            'color' => $this->dangerColorName($report->danger_level),
            'verified' => true,
        ]);

        return view('peta-banjir', compact('reports', 'mapFloodReports', 'mapShelters'));
    }

    public function publicShelters()
    {
        $shelters = Shelter::query()
            ->with('facilities:id,shelter_id,name')
            ->whereIn('status', ['standby', 'active', 'full'])
            ->orderBy('name')
            ->get()
            ->map(fn (Shelter $shelter): array => [
                'name' => $shelter->name,
                'address' => $shelter->address,
                'capacity' => $shelter->capacity,
                'occupied' => $shelter->occupant_count,
                'status' => match ($shelter->status) {
                    'active' => 'Aktif',
                    'full' => 'Penuh',
                    default => 'Siaga',
                },
                'status_type' => match ($shelter->status) {
                    'active' => 'aktif',
                    'full' => 'penuh',
                    default => 'siaga',
                },
                'facilities' => $shelter->facilities->pluck('name')->all(),
            ]);

        return view('lokasi-pengungsian', compact('shelters'));
    }

    public function incidentData()
    {
        $kejadian = FloodReport::query()
            ->latest('occurred_at')
            ->get()
            ->map(fn (FloodReport $report): array => [
                'id' => $report->id,
                'no' => $report->report_number,
                'title' => $report->title,
                'loc' => trim(($report->village ?? 'Lokasi tidak disebutkan').', '.($report->occurred_at?->format('d M Y, H:i') ?? '')),
                'level' => $this->dangerColorName($report->danger_level),
                'est' => $this->waterLevelLabel($report->water_level_cm),
                'status' => $this->reportStatusLabel($report->status),
                'status_code' => $report->status,
            ]);

        return view('petugas.data-kejadian', compact('kejadian'));
    }

    public function roadConditions()
    {
        $roads = RoadCondition::query()
            ->latest('observed_at')
            ->get();
        $jalan = $roads->map(fn (RoadCondition $road): array => [
                $road->road_name,
                match ($road->access_status) {
                    'open' => 'Dapat Dilalui',
                    'limited' => 'Terbatas',
                    'closed' => 'Tidak Dapat Dilalui',
                    default => 'Belum Diketahui',
                },
                match ($road->access_status) {
                    'open' => 'green',
                    'limited' => 'yellow',
                    'closed' => 'red',
                    default => 'gray',
                },
                $road->notes ?: '-',
                $road->observed_at?->format('d M Y, H:i') ?? '-',
                $road->id,
                $road->access_status,
            ]);
        $roadMapData = $roads->filter(fn (RoadCondition $road): bool => is_array($road->coordinates) && count($road->coordinates) > 0)
            ->map(fn (RoadCondition $road): array => [
                'name' => $road->road_name,
                'status' => $road->access_status,
                'coordinates' => $road->coordinates,
            ])->values();
        $selectedRoad = $roads->first();

        return view('petugas.kondisi-jalan', compact('jalan', 'roadMapData', 'selectedRoad'));
    }

    public function evacuationRoutes()
    {
        $roads = RoadCondition::query()
            ->latest('observed_at')
            ->get()
            ->filter(fn (RoadCondition $road): bool => is_array($road->coordinates) && count($road->coordinates) > 1)
            ->map(fn (RoadCondition $road): array => [
                'name' => $road->road_name,
                'status' => $road->access_status,
                'coordinates' => $road->coordinates,
            ])
            ->values();
        $shelters = Shelter::query()
            ->whereIn('status', ['active', 'full'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('name')
            ->get(['id', 'name', 'address', 'village', 'latitude', 'longitude', 'capacity', 'occupant_count']);

        return view('petugas.rute-evakuasi', compact('roads', 'shelters'));
    }

    public function staffShelters()
    {
        $shelters = Shelter::query()
            ->with('facilities:id,shelter_id,name')
            ->where('status', '!=', 'closed')
            ->orderBy('name')
            ->get()
            ->map(fn (Shelter $shelter): array => [
                $shelter->name,
                $shelter->address,
                $shelter->capacity,
                $shelter->occupant_count,
                match ($shelter->status) {
                    'active' => 'aktif',
                    'full' => 'penuh',
                    default => 'siaga',
                },
                $shelter->facilities->pluck('name')->all(),
                $shelter->id,
            ]);

        return view('petugas.lokasi-pengungsian', compact('shelters'));
    }

    public function staffStocks()
    {
        $stockItems = StockItem::query()
            ->withSum(['allocations as reserved_quantity' => fn (Builder $query) => $query->where('status', 'approved')], 'quantity')
            ->orderBy('name')
            ->get();
        $allocated = (float) $stockItems->sum(fn (StockItem $item): float => (float) ($item->reserved_quantity ?? 0));
        $total = (float) $stockItems->sum(fn (StockItem $item): float => (float) $item->quantity);
        $distributed = (float) StockMovement::query()->where('movement_type', 'dispatched')->sum('quantity');
        $stockStats = [
            'total' => number_format($total, 0, ',', '.'),
            'allocated' => number_format($allocated, 0, ',', '.'),
            'available' => number_format($total, 0, ',', '.'),
            'distributed' => number_format($distributed, 0, ',', '.'),
            'types' => $stockItems->count(),
        ];
        $stocks = $stockItems->map(fn (StockItem $item): array => [
            $item->item_code,
            $this->stockIcon($item->category),
            $item->name,
            $item->category ?: 'Lainnya',
            $this->quantityLabel($item->quantity),
            $item->unit,
            $item->source ?: '-',
            $item->storage_location ?: '-',
            $this->quantityLabel($item->quantity),
            (float) $item->quantity > 0 ? 'Tersedia' : 'Habis',
            $item->id,
        ]);

        return view('petugas.stok-bantuan', compact('stocks', 'stockStats'));
    }

    public function staffLogisticsNeeds()
    {
        $needs = LogisticsNeed::query()
            ->with('floodReport:id,report_number')
            ->orderByRaw("CASE urgency WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->latest('reported_at')
            ->get();
        $kebutuhan = $needs->map(fn (LogisticsNeed $need): array => [
            $need->need_number,
            $need->location,
            $need->floodReport?->report_number ?? '–',
            $need->item_name,
            $this->quantityLabel($need->quantity_required).' '.$need->unit,
            $this->quantityLabel($need->quantity_allocated),
            $this->quantityLabel(max(0, (float) $need->quantity_required - (float) $need->quantity_allocated)),
            match ($need->urgency) {
                'urgent' => 'Mendesak',
                'high' => 'Tinggi',
                'medium' => 'Sedang',
                default => 'Rendah',
            },
            match ($need->urgency) {
                'urgent' => 'red',
                'high' => 'orange',
                'medium' => 'yellow',
                default => 'gray',
            },
            match ($need->status) {
                'fulfilled' => 'Terpenuhi',
                'cancelled' => 'Dibatalkan',
                default => 'Belum Terpenuhi',
            },
            $need->id,
        ]);
        $availableReports = FloodReport::query()->latest('occurred_at')->get(['id', 'report_number']);
        $availableShelters = Shelter::query()->where('status', '!=', 'closed')->orderBy('name')->get(['id', 'name', 'village']);

        $needRecords = $needs;
        $needRecordsJson = $needs->mapWithKeys(fn (LogisticsNeed $need): array => [
            (string) $need->id => [
                'id' => $need->id,
                'number' => $need->need_number,
                'location' => $need->location,
                'item' => $need->item_name,
                'category' => $need->category,
                'required' => (float) $need->quantity_required,
                'allocated' => (float) $need->quantity_allocated,
                'unit' => $need->unit,
                'urgency' => $need->urgency,
                'people' => $need->people_affected,
                'description' => $need->description,
                'information_source' => $need->information_source,
                'status' => $need->status,
                'shelter_id' => $need->shelter_id,
                'flood_report_id' => $need->flood_report_id,
            ],
        ]);

        return view('petugas.kebutuhan-logistik', compact(
            'kebutuhan',
            'availableReports',
            'availableShelters',
            'needRecords',
            'needRecordsJson',
        ));
    }

    public function staffAllocations()
    {
        $needs = LogisticsNeed::query()
            ->whereIn('status', ['open', 'partially_fulfilled'])
            ->orderByRaw("CASE urgency WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->latest('reported_at')
            ->get();
        $stocks = StockItem::query()
            ->withSum(['allocations as reserved_quantity' => fn (Builder $query) => $query->where('status', 'approved')], 'quantity')
            ->orderBy('name')
            ->get()
            ->filter(fn (StockItem $item): bool => (float) $item->quantity - (float) ($item->reserved_quantity ?? 0) > 0);
        $allocations = ReliefAllocation::query()
            ->with(['stockItem:id,item_code,name,unit,quantity', 'logisticsNeed:id,need_number,item_name,location', 'shelter:id,name,village', 'allocator:id,name'])
            ->latest()
            ->get();

        return view('petugas.alokasi-bantuan', compact('needs', 'stocks', 'allocations'));
    }

    public function staffDistributions()
    {
        $distributions = ReliefDistribution::query()
            ->with(['allocation.stockItem:id,item_code,name,unit', 'allocation.logisticsNeed:id,item_name,location', 'allocation.shelter:id,name,address', 'preparer:id,name'])
            ->latest('shipped_at')
            ->get();

        return view('petugas.penyaluran-bantuan', compact('distributions'));
    }

    public function staffLogisticsHistory()
    {
        $distributions = ReliefDistribution::query()
            ->with(['allocation.stockItem:id,name,unit', 'preparer:id,name'])
            ->latest('shipped_at')
            ->get();

        return view('petugas.riwayat-logistik', compact('distributions'));
    }

    public function staffLogisticsDashboard()
    {
        $stocks = StockItem::query()->withSum([
            'allocations as reserved_quantity' => fn (Builder $query) => $query->where('status', 'approved'),
        ], 'quantity')->orderBy('name')->get();
        $needs = LogisticsNeed::query()
            ->with(['floodReport:id,report_number', 'reporter:id,name'])
            ->whereNotIn('status', ['fulfilled', 'cancelled'])
            ->orderByRaw("CASE urgency WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->latest('reported_at')
            ->get();
        $distributions = ReliefDistribution::query()
            ->with(['allocation.stockItem:id,name,unit', 'preparer:id,name'])
            ->latest('shipped_at')
            ->limit(5)
            ->get();
        $stats = [
            ['Jenis Bantuan Tersedia', (string) $stocks->count(), 'jenis inventaris', 'blue', '<path d="M20 7l-8-4-8 4v10l8 4 8-4V7z"/>'],
            ['Stok Total Tersedia', $this->quantityLabel($stocks->sum(fn (StockItem $stock) => max(0, (float) $stock->quantity - (float) ($stock->reserved_quantity ?? 0)))), 'unit yang dikelola', 'teal', '<path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 14l-5-5 1.41-1.41L12 14.17l7.59-7.59L21 8l-9 9z"/>'],
            ['Kebutuhan Belum Terpenuhi', (string) $needs->count(), 'masih memerlukan bantuan', 'orange', '<path d="M12 5.99L19.53 19H4.47L12 5.99M12 2L1 21h22L12 2zm1 14h-2v2h2v-2zm0-6h-2v4h2v-4z"/>'],
            ['Kebutuhan Prioritas Tinggi', (string) $needs->whereIn('urgency', ['urgent', 'high'])->count(), 'mendesak atau tinggi', 'red', '<path d="M12 5.99L19.53 19H4.47L12 5.99M12 2L1 21h22L12 2zm1 14h-2v2h2v-2zm0-6h-2v4h2v-4z"/>'],
            ['Bantuan Dalam Penyaluran', (string) ReliefDistribution::where('status', 'in_transit')->count(), 'pengiriman aktif', 'purple', '<path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>'],
            ['Penyaluran Selesai', (string) ReliefDistribution::where('status', 'confirmed')->count(), 'telah dikonfirmasi', 'green', '<path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16l-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z"/>'],
        ];
        $categoryColors = ['bg-orange-400', 'bg-blue-500', 'bg-green-500', 'bg-purple-400', 'bg-teal-400', 'bg-pink-400', 'bg-yellow-400'];
        $stockCategories = $stocks->take(7)->map(fn (StockItem $stock): array => [
            $stock->category ?: $stock->name,
            $this->quantityLabel(max(0, (float) $stock->quantity - (float) ($stock->reserved_quantity ?? 0))),
            $categoryColors[$stocks->search($stock) % count($categoryColors)],
        ])->values();
        $needRows = $needs->take(5)->map(fn (LogisticsNeed $need): array => [
            $need->location,
            ($need->floodReport?->report_number ?? 'Tanpa referensi kejadian').' · '.$need->need_number,
            $need->item_name,
            $this->quantityLabel(max(0, (float) $need->quantity_required - (float) $need->quantity_allocated)).'/'.$this->quantityLabel($need->quantity_required).' '.$need->unit.' belum terpenuhi',
            match ($need->urgency) {
                'urgent' => 'Mendesak',
                'high' => 'Tinggi',
                'medium' => 'Sedang',
                default => 'Rendah',
            },
            in_array($need->urgency, ['urgent', 'high'], true) ? 'red' : 'orange',
        ]);
        $distributionRows = $distributions->map(fn (ReliefDistribution $distribution): array => [
            $distribution->distribution_number,
            $distribution->shipped_at?->format('d M Y') ?? '-',
            $distribution->origin,
            $distribution->destination,
            $distribution->allocation?->stockItem?->name ?? 'Bantuan',
            $this->quantityLabel($distribution->quantity_sent).' '.($distribution->allocation?->stockItem?->unit ?? ''),
            $distribution->responsible_team ?: ($distribution->preparer?->name ?? '-'),
            match ($distribution->status) {
                'confirmed' => 'Diterima',
                'delivered' => 'Sampai di Lokasi',
                'in_transit' => 'Dalam Pengiriman',
                default => 'Disiapkan',
            },
            match ($distribution->status) {
                'confirmed' => 'green',
                'delivered' => 'blue',
                default => 'orange',
            },
        ]);

        return view('petugas.dashboard-logistik', compact('stats', 'stockCategories', 'needRows', 'distributionRows'));
    }

    public function staffPriorityNeeds()
    {
        $needs = LogisticsNeed::query()
            ->with(['reporter:id,name'])
            ->whereNotIn('status', ['fulfilled', 'cancelled'])
            ->orderByRaw("CASE urgency WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->latest('reported_at')
            ->get();
        $labels = ['urgent' => 'Mendesak', 'high' => 'Tinggi', 'medium' => 'Sedang', 'low' => 'Rendah'];
        $groups = collect([
            ['Mendesak', 'red', $needs->where('urgency', 'urgent')],
            ['Prioritas Tinggi', 'orange', $needs->where('urgency', 'high')],
            ['Prioritas Normal', 'gray', $needs->whereIn('urgency', ['medium', 'low'])],
        ])->map(fn (array $group): array => [
            $group[0],
            $group[1],
            $group[2]->map(fn (LogisticsNeed $need): array => [
                $need->location,
                $need->item_name,
                $need->need_number,
                $this->quantityLabel(max(0, (float) $need->quantity_required - (float) $need->quantity_allocated)).' '.$need->unit.' belum terpenuhi dari '.$this->quantityLabel($need->quantity_required),
                $need->quantity_required > 0 ? (int) round((float) $need->quantity_allocated / (float) $need->quantity_required * 100).'%' : '0%',
                ($need->reported_at?->format('d M Y, H:i') ?? '-').' oleh '.($need->reporter?->name ?? 'Pelapor'),
                $labels[$need->urgency] ?? $need->urgency,
                $need->description ?: ($need->people_affected ? $need->people_affected.' jiwa terdampak; kebutuhan masih belum terpenuhi.' : 'Segera tinjau ketersediaan stok dan alokasi.'),
            ]),
        ])->all();

        return view('petugas.prioritas-kebutuhan', compact('groups'));
    }

    public function coordinatorLogisticsNeeds(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(['open', 'partially_fulfilled', 'fulfilled', 'cancelled'])],
            'urgency' => ['nullable', Rule::in(['low', 'medium', 'high', 'urgent'])],
        ]);
        $needs = LogisticsNeed::query()
            ->with(['shelter:id,name,village', 'floodReport:id,report_number', 'reporter:id,name', 'allocations'])
            ->when($validated['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(fn (Builder $query) => $query->where('need_number', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('item_name', 'like', "%{$search}%"));
            })
            ->when($validated['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($validated['urgency'] ?? null, fn (Builder $query, string $urgency) => $query->where('urgency', $urgency))
            ->orderByRaw("CASE urgency WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->latest('reported_at')
            ->get();

        return view('koordinator.kebutuhan-lapangan', compact('needs'));
    }

    public function coordinatorDistributions()
    {
        $distributions = ReliefDistribution::query()
            ->with(['allocation.stockItem:id,item_code,name,unit', 'allocation.logisticsNeed:id,need_number,item_name,location', 'allocation.shelter:id,name,village', 'preparer:id,name', 'confirmer:id,name'])
            ->latest('shipped_at')
            ->get();
        $allocations = ReliefAllocation::query()
            ->with(['stockItem:id,item_code,name,unit', 'logisticsNeed:id,need_number,item_name,location', 'shelter:id,name,village', 'allocator:id,name'])
            ->latest()
            ->get();
        $needs = LogisticsNeed::query()->whereIn('status', ['open', 'partially_fulfilled'])->orderBy('location')->get();
        $stocks = StockItem::query()
            ->withSum(['allocations as reserved_quantity' => fn (Builder $query) => $query->where('status', 'approved')], 'quantity')
            ->orderBy('name')
            ->get()
            ->filter(fn (StockItem $item): bool => (float) $item->quantity - (float) ($item->reserved_quantity ?? 0) > 0);

        return view('koordinator.alokasi-penyaluran', compact('distributions', 'allocations', 'needs', 'stocks'));
    }

    public function coordinatorReceiptConfirmations()
    {
        $readyDistributions = ReliefDistribution::query()
            ->with(['allocation.stockItem:id,name,unit', 'allocation.logisticsNeed:id,item_name,location', 'allocation.shelter:id,name,village'])
            ->where('status', 'delivered')
            ->latest('shipped_at')
            ->get();
        $recentDistributions = ReliefDistribution::query()
            ->with(['allocation.stockItem:id,name,unit', 'allocation.logisticsNeed:id,item_name,location', 'allocation.shelter:id,name,village', 'confirmer:id,name'])
            ->where('status', 'confirmed')
            ->latest('received_at')
            ->limit(20)
            ->get();

        return view('koordinator.konfirmasi-penerimaan', compact('readyDistributions', 'recentDistributions'));
    }

    public function coordinatorCollectedAid(Request $request)
    {
        $validated = $request->validate([
            'scope' => ['nullable', Rule::in(['mine', 'all'])],
        ]);
        $scope = $validated['scope'] ?? 'mine';
        $stocks = StockItem::query()
            ->with(['contributor:id,name', 'responsible:id,name'])
            ->when($scope === 'mine', fn (Builder $query) => $query->where('contributed_by', $request->user()->id))
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->get();

        return view('koordinator.bantuan-dihimpun', compact('stocks', 'scope'));
    }

    public function coordinatorLogisticsDashboard()
    {
        $stocks = StockItem::query()->withSum([
            'allocations as reserved_quantity' => fn (Builder $query) => $query->where('status', 'approved'),
        ], 'quantity')->orderBy('name')->get();
        $needs = LogisticsNeed::query()
            ->with(['shelter:id,name,village,latitude,longitude', 'floodReport:id,report_number,latitude,longitude'])
            ->whereNotIn('status', ['fulfilled', 'cancelled'])
            ->orderByRaw("CASE urgency WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->latest('reported_at')
            ->get();
        $distributions = ReliefDistribution::query()
            ->with(['allocation.stockItem:id,name,unit', 'preparer:id,name'])
            ->latest('shipped_at')
            ->limit(8)
            ->get();
        $stats = [
            ['Bantuan Dihimpun', $this->quantityLabel($stocks->sum('quantity')), 'unit di inventaris'],
            ['Kebutuhan Dilaporkan', (string) LogisticsNeed::count(), 'kebutuhan tercatat'],
            ['Kebutuhan Mendesak', (string) $needs->where('urgency', 'urgent')->count(), 'belum terpenuhi'],
            ['Alokasi Ditugaskan', (string) ReliefAllocation::count(), 'seluruh status'],
            ['Dalam Pengiriman', (string) ReliefDistribution::where('status', 'in_transit')->count(), 'belum diterima'],
            ['Penyaluran Selesai', (string) ReliefDistribution::where('status', 'confirmed')->count(), 'telah dikonfirmasi'],
        ];
        $colors = ['bg-orange-400', 'bg-teal-500', 'bg-green-500', 'bg-blue-400', 'bg-purple-400', 'bg-yellow-400', 'bg-pink-400'];
        $stockCategories = $stocks->take(7)->values()->map(fn (StockItem $stock, int $index): array => [
            $stock->category ?: $stock->name,
            $this->quantityLabel(max(0, (float) $stock->quantity - (float) ($stock->reserved_quantity ?? 0))),
            $colors[$index % count($colors)],
        ]);
        $stockHighlights = $stocks->take(3)->map(fn (StockItem $stock): array => [
            $stock->name,
            $this->quantityLabel(max(0, (float) $stock->quantity - (float) ($stock->reserved_quantity ?? 0))).' '.$stock->unit,
        ]);
        $urgentNeeds = $needs->take(3)->map(fn (LogisticsNeed $need): array => [
            $need->location,
            $need->floodReport?->report_number ?? $need->need_number,
            $need->item_name,
            $this->quantityLabel(max(0, (float) $need->quantity_required - (float) $need->quantity_allocated)).' '.$need->unit,
            $this->quantityLabel($need->quantity_allocated).'/'.$this->quantityLabel($need->quantity_required),
            match ($need->urgency) {
                'urgent' => 'Mendesak',
                'high' => 'Tinggi',
                'medium' => 'Sedang',
                default => 'Rendah',
            },
            $need->urgency === 'urgent' ? 'red' : 'orange',
        ]);
        $distributionRows = $distributions->map(fn (ReliefDistribution $distribution): array => [
            $distribution->distribution_number,
            $distribution->shipped_at?->format('d M Y') ?? '-',
            $distribution->origin,
            $distribution->destination,
            $distribution->allocation?->stockItem?->name ?? 'Bantuan',
            $this->quantityLabel($distribution->quantity_sent).' '.($distribution->allocation?->stockItem?->unit ?? ''),
            $distribution->responsible_team ?: ($distribution->preparer?->name ?? '-'),
            match ($distribution->status) {
                'confirmed' => 'Diterima',
                'delivered' => 'Sampai di Lokasi',
                'in_transit' => 'Dalam Pengiriman',
                default => 'Disiapkan',
            },
            match ($distribution->status) {
                'confirmed' => 'green',
                'delivered' => 'blue',
                default => 'purple',
            },
        ]);
        $activities = ActivityLog::query()
            ->with('user:id,name')
            ->whereIn('category', ['logistics', 'logistics_need', 'relief_allocation', 'relief_distribution'])
            ->latest('created_at')
            ->limit(5)
            ->get();

        return view('koordinator.dashboard-logistik', compact(
            'stats',
            'stockCategories',
            'stockHighlights',
            'urgentNeeds',
            'distributionRows',
            'activities',
        ));
    }

    public function coordinatorVolunteers(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(['available', 'assigned', 'unavailable'])],
        ]);
        $volunteers = Volunteer::query()
            ->with('skills:id,name')
            ->when($validated['search'] ?? null, fn (Builder $query, string $search) => $query->where('name', 'like', "%{$search}%"))
            ->when($validated['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->orderBy('name')
            ->get();
        $relawan = $volunteers->map(fn (Volunteer $volunteer): array => [
            $volunteer->name,
            $volunteer->phone,
            $volunteer->domicile ?: '-',
            match ($volunteer->status) {
                'assigned' => 'Bertugas',
                'unavailable' => 'Tidak Tersedia',
                default => 'Tersedia',
            },
            $volunteer->id,
            $volunteer->status,
            $volunteer->skills->pluck('name')->all(),
        ]);
        $skills = VolunteerSkill::query()->orderBy('name')->get(['id', 'name']);

        return view('koordinator.data-relawan', compact('relawan', 'skills'));
    }

    public function coordinatorVolunteerNeeds()
    {
        $volunteerNeeds = VolunteerNeed::query()
            ->whereIn('status', ['open', 'partially_filled', 'filled'])
            ->latest()
            ->get();
        $rows = $volunteerNeeds->map(fn (VolunteerNeed $need): array => [
            $need->need_number,
            $need->title,
            $need->location,
            implode(', ', $need->required_skills ?? []),
            $need->volunteers_assigned.'/'.$need->volunteers_required,
            'Prioritas '.match ($need->priority) {
                'urgent' => 'Mendesak',
                'high' => 'Tinggi',
                'medium' => 'Sedang',
                default => 'Rendah',
            },
            match ($need->priority) {
                'urgent', 'high' => 'red',
                'medium' => 'orange',
                default => 'yellow',
            },
            $need->id,
        ]);
        $skills = VolunteerSkill::query()->orderBy('name')->get(['id', 'name']);
        $shelters = Shelter::query()->where('status', '!=', 'closed')->orderBy('name')->get(['id', 'name', 'village']);
        $reports = FloodReport::query()->latest('occurred_at')->get(['id', 'report_number']);

        return view('koordinator.kebutuhan-relawan', compact('rows', 'skills', 'shelters', 'reports'));
    }

    public function coordinatorAssignments()
    {
        $assignments = VolunteerAssignment::query()
            ->with(['need:id,need_number,title,location,priority,required_skills', 'volunteer:id,name,phone'])
            ->whereIn('status', ['assigned', 'en_route', 'in_progress'])
            ->latest('assigned_at')
            ->get();
        $aktif = $assignments->map(fn (VolunteerAssignment $assignment): array => [
            $assignment->assignment_number,
            $assignment->volunteer?->name ?? 'Relawan tidak tersedia',
            $assignment->need?->title ?? 'Kebutuhan tidak tersedia',
            $assignment->need?->location ?? '-',
            match ($assignment->status) {
                'en_route' => 'Menuju Lokasi',
                'in_progress' => 'Berlangsung',
                default => 'Ditugaskan',
            },
            implode(', ', $assignment->need?->required_skills ?? []),
            $assignment->assigned_at?->format('d M Y, H:i') ?? '-',
            $assignment->id,
            $assignment->status,
        ]);

        return view('koordinator.penugasan-aktif', compact('aktif'));
    }

    public function coordinatorAssignmentHistory(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(['completed', 'cancelled'])],
        ]);
        $assignments = VolunteerAssignment::query()
            ->with(['need:id,title,location,required_skills', 'volunteer:id,name'])
            ->whereIn('status', ['completed', 'cancelled'])
            ->when($validated['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->whereHas('volunteer', fn (Builder $volunteer) => $volunteer->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('need', fn (Builder $need) => $need->where('title', 'like', "%{$search}%")->orWhere('location', 'like', "%{$search}%"));
                });
            })
            ->when($validated['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest('completed_at')
            ->get();

        return view('koordinator.riwayat-penugasan', compact('assignments'));
    }

    public function coordinatorDistributionHistory()
    {
        $distributions = ReliefDistribution::query()
            ->with(['allocation.stockItem:id,name,unit', 'preparer:id,name', 'confirmer:id,name'])
            ->latest('shipped_at')
            ->get();

        return view('koordinator.riwayat-distribusi', compact('distributions'));
    }

    public function coordinatorVolunteerAllocation(\Illuminate\Http\Request $request)
    {
        $kebutuhan = VolunteerNeed::query()
            ->with(['shelter:id,latitude,longitude', 'floodReport:id,latitude,longitude'])
            ->whereIn('status', ['open', 'partially_filled'])
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->latest()
            ->get();
        $volunteers = Volunteer::query()->with('skills:id,name')->where('status', 'available')->orderBy('name')->get();
        $selectedNeedId = $kebutuhan->contains('id', $request->integer('need_id'))
            ? $request->integer('need_id')
            : $kebutuhan->first()?->id;
        $selectedNeed = $kebutuhan->firstWhere('id', $selectedNeedId);
        $selectedCoordinates = $selectedNeed?->shelter?->latitude && $selectedNeed?->shelter?->longitude
            ? [(float) $selectedNeed->shelter->latitude, (float) $selectedNeed->shelter->longitude]
            : ($selectedNeed?->floodReport?->latitude && $selectedNeed?->floodReport?->longitude
                ? [(float) $selectedNeed->floodReport->latitude, (float) $selectedNeed->floodReport->longitude]
                : null);
        $selectedVolunteerId = $volunteers->first()?->id;
        $aktif = VolunteerAssignment::query()
            ->with(['need:id,title,location,priority', 'volunteer:id,name'])
            ->whereIn('status', ['assigned', 'en_route', 'in_progress'])
            ->latest('assigned_at')
            ->get()
            ->map(fn (VolunteerAssignment $assignment): array => [
                $assignment->volunteer?->name ?? '-',
                $assignment->need?->title ?? '-',
                $assignment->need?->location ?? '-',
                match ($assignment->need?->priority) {
                    'urgent' => 'Mendesak',
                    'high' => 'Tinggi',
                    'medium' => 'Sedang',
                    default => 'Rendah',
                },
                match ($assignment->status) {
                    'en_route' => 'Menuju Lokasi',
                    'in_progress' => 'Berlangsung',
                    default => 'Ditugaskan',
                },
                $assignment->assigned_at?->format('d M Y, H:i') ?? '-',
            ]);

        return view('koordinator.alokasi-relawan', compact('kebutuhan', 'volunteers', 'aktif', 'selectedNeedId', 'selectedNeed', 'selectedCoordinates', 'selectedVolunteerId'));
    }

    private function dangerLabel(?string $level): string
    {
        return match ($level) {
            'high' => 'Bahaya Tinggi',
            'medium' => 'Bahaya Sedang',
            'low' => 'Bahaya Rendah',
            default => 'Bahaya tidak diketahui',
        };
    }

    private function dangerColor(?string $level): string
    {
        return match ($level) {
            'high' => '#dc2626',
            'medium' => '#f97316',
            'low' => '#eab308',
            default => '#6b7280',
        };
    }

    private function dangerColorName(?string $level): string
    {
        return match ($level) {
            'high' => 'red',
            'medium' => 'orange',
            'low' => 'yellow',
            default => 'gray',
        };
    }

    private function waterLevelLabel(?int $centimeters): string
    {
        if ($centimeters === null) {
            return 'Tidak diketahui';
        }

        return match (true) {
            $centimeters <= 30 => 'Kurang dari 30 cm',
            $centimeters <= 60 => '30–60 cm',
            $centimeters <= 100 => '61–100 cm',
            default => '>100 cm',
        };
    }

    private function reportStatusLabel(string $status): string
    {
        return match ($status) {
            'pending', 'needs_clarification' => 'Belum Ditangani',
            'verified', 'in_progress' => 'Dalam Penanganan',
            'resolved' => 'Selesai',
            default => $status,
        };
    }

    private function quantityLabel(float|int|string $quantity): string
    {
        return number_format((float) $quantity, 0, ',', '.');
    }

    private function stockIcon(?string $category): string
    {
        return match (mb_strtolower($category ?? '')) {
            'bahan makanan' => '🍚',
            'air minum' => '💧',
            'obat-obatan' => '💊',
            'pakaian' => '👕',
            'selimut' => '🛏️',
            default => '📦',
        };
    }
}
