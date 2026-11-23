@extends('layouts.admin')
@section('title', 'Log Aktivitas')

@section('content')
<div class="p-6">
    <div class="mb-5">
        <h2 class="text-xl font-extrabold text-gray-900">Log Aktivitas</h2>
        <p class="text-sm text-gray-500">Jejak aktivitas pengguna dan perubahan operasional.</p>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        {{-- Filters --}}
        <form method="GET" action="{{ route('admin.log-aktivitas') }}" class="flex items-center gap-3 px-5 py-3 border-b border-gray-100 flex-wrap">
            <div class="relative flex-1 min-w-48">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari aktivitas atau pengguna..." class="w-full text-sm border border-gray-200 rounded-lg pl-9 pr-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <select name="category" class="text-sm border border-gray-200 rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">Semua kategori</option>
                @foreach(['auth'=>'Autentikasi','user'=>'Pengguna','flood_report'=>'Laporan banjir','road_condition'=>'Kondisi jalan','evacuation_request'=>'Evakuasi','shelter'=>'Pengungsian','logistics'=>'Logistik','logistics_need'=>'Kebutuhan logistik','relief_allocation'=>'Alokasi bantuan','relief_distribution'=>'Penyaluran bantuan','volunteer'=>'Relawan','volunteer_need'=>'Kebutuhan relawan','volunteer_assignment'=>'Penugasan relawan','permission'=>'Hak akses','system_setting'=>'Pengaturan sistem','profile'=>'Profil'] as $value => $label)
                <option value="{{ $value }}" @selected(request('category') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="text-sm font-semibold bg-blue-600 hover:bg-blue-700 text-white rounded-lg px-4 py-2">Terapkan</button>
        </form>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        @foreach(['Waktu','Pengguna','Kategori','Aktivitas'] as $h)
                        <th class="text-left px-5 py-3 text-xs font-bold text-gray-500 uppercase tracking-wide">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($logs as $log)
                    @php
                        $categoryLabels = ['auth'=>'Autentikasi','user'=>'Pengguna','flood_report'=>'Laporan banjir','road_condition'=>'Kondisi jalan','evacuation_request'=>'Evakuasi','shelter'=>'Pengungsian','logistics'=>'Logistik','logistics_need'=>'Kebutuhan logistik','relief_allocation'=>'Alokasi bantuan','relief_distribution'=>'Penyaluran bantuan','volunteer'=>'Relawan','volunteer_need'=>'Kebutuhan relawan','volunteer_assignment'=>'Penugasan relawan','permission'=>'Hak akses','system_setting'=>'Pengaturan sistem','profile'=>'Profil'];
                        $category = $categoryLabels[$log->category] ?? str_replace('_', ' ', ucfirst($log->category));
                        $catBadge = in_array($log->category, ['auth','profile'], true) ? 'bg-blue-100 text-blue-700' : (in_array($log->category, ['user','permission','system_setting'], true) ? 'bg-purple-100 text-purple-700' : (str_contains($log->category, 'logistic') || str_contains($log->category, 'relief') ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-700'));
                    @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3.5 text-gray-500 whitespace-nowrap">{{ $log->created_at?->format('d M Y, H:i') ?? '-' }}</td>
                        <td class="px-5 py-3.5">
                            <p class="font-semibold text-gray-900">{{ $log->user?->name ?? 'Sistem' }}</p>
                            <p class="text-xs text-gray-400">{{ $log->user?->roleLabel() ?? 'Otomatis' }}</p>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="text-xs font-bold px-2.5 py-1 rounded-full {{ $catBadge }}">{{ $category }}</span>
                        </td>
                        <td class="px-5 py-3.5 text-gray-700">{{ str_replace('_', ' ', ucfirst($log->action)) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="px-5 py-8 text-center text-sm text-gray-400">Belum ada aktivitas yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 text-xs text-gray-400 border-t border-gray-100 flex items-center justify-between">
            <span>Menampilkan {{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }} dari {{ $logs->total() }} entri.</span>
            {{ $logs->links() }}
        </div>
    </div>
</div>
@endsection
