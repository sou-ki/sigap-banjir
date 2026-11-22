<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\EvacuationRequest;
use App\Models\FloodReport;
use App\Models\LogisticsNeed;
use App\Models\ReliefAllocation;
use App\Models\ReliefDistribution;
use App\Models\Shelter;
use App\Models\StockItem;
use App\Models\User;
use App\Models\Volunteer;
use App\Models\VolunteerAssignment;
use App\Models\VolunteerNeed;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function petugas(): JsonResponse
    {
        return response()->json([
            'reports' => [
                'waiting_verification' => FloodReport::whereIn('status', ['pending', 'needs_clarification'])->count(),
                'active' => FloodReport::whereIn('status', ['verified', 'in_progress'])->count(),
                'by_danger_level' => FloodReport::query()
                    ->whereIn('status', ['verified', 'in_progress'])
                    ->selectRaw('danger_level, count(*) as total')
                    ->groupBy('danger_level')
                    ->pluck('total', 'danger_level'),
            ],
            'evacuation_requests' => [
                'pending' => EvacuationRequest::where('status', 'pending')->count(),
                'in_progress' => EvacuationRequest::whereIn('status', ['accepted', 'in_progress'])->count(),
            ],
            'shelters' => [
                'active' => Shelter::whereIn('status', ['active', 'full'])->count(),
                'total_occupants' => Shelter::whereIn('status', ['active', 'full'])->sum('occupant_count'),
            ],
            'logistics' => [
                'open_needs' => LogisticsNeed::whereIn('status', ['open', 'partially_fulfilled'])->count(),
                'pending_allocations' => ReliefAllocation::where('status', 'requested')->count(),
                'stock_items' => StockItem::count(),
            ],
            'recent_reports' => FloodReport::query()
                ->latest('occurred_at')
                ->limit(8)
                ->get(['id', 'report_number', 'title', 'village', 'danger_level', 'status', 'occurred_at']),
        ]);
    }

    public function koordinator(): JsonResponse
    {
        return response()->json([
            'volunteers' => [
                'available' => Volunteer::where('status', 'available')->count(),
                'assigned' => Volunteer::where('status', 'assigned')->count(),
                'unavailable' => Volunteer::where('status', 'unavailable')->count(),
            ],
            'volunteer_needs' => VolunteerNeed::query()
                ->whereIn('status', ['open', 'partially_filled'])
                ->count(),
            'active_assignments' => VolunteerAssignment::whereIn('status', ['assigned', 'en_route', 'in_progress'])->count(),
            'logistics_needs' => LogisticsNeed::whereIn('status', ['open', 'partially_fulfilled'])->count(),
            'allocations' => ReliefAllocation::whereIn('status', ['requested', 'approved', 'dispatched'])->count(),
            'distributions' => ReliefDistribution::whereIn('status', ['prepared', 'in_transit', 'delivered'])->count(),
        ]);
    }

    public function admin(): JsonResponse
    {
        return response()->json([
            'users' => [
                'total' => User::count(),
                'active' => User::where('is_active', true)->count(),
                'by_role' => User::query()->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role'),
            ],
            'activity_logs_today' => ActivityLog::whereDate('created_at', today())->count(),
            'reports_open' => FloodReport::whereIn('status', ['pending', 'needs_clarification', 'verified', 'in_progress'])->count(),
        ]);
    }

    public function statistics(): JsonResponse
    {
        return response()->json([
            'reports_by_status' => FloodReport::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'reports_by_danger' => FloodReport::query()->selectRaw('danger_level, count(*) as total')->groupBy('danger_level')->pluck('total', 'danger_level'),
            'evacuations_by_status' => EvacuationRequest::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'distributions_by_status' => ReliefDistribution::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'reports_per_day' => FloodReport::query()
                ->selectRaw('date(occurred_at) as date, count(*) as total')
                ->where('occurred_at', '>=', now()->subDays(30)->startOfDay())
                ->groupByRaw('date(occurred_at)')
                ->orderBy('date')
                ->get(),
        ]);
    }
}
