@extends('layouts.petugas')
@section('title', 'Statistik & Riwayat')

@section('content')
<div class="p-5">
    <div class="mb-5">
        <h2 class="text-xl font-extrabold text-gray-900">Statistik & Riwayat</h2>
        <p class="text-sm text-gray-500">Rekap laporan dan penyaluran.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-5">
        {{-- Laporan per hari --}}
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <p class="text-sm font-bold text-gray-900 mb-4">Laporan per Hari</p>
            @php $maxDaily = max(1, (int) $dailyBars->max(fn ($b) => (int) $b[1])); @endphp
            <div class="flex items-end justify-around gap-3 h-28">
                @foreach($dailyBars as $b)
                <div class="flex flex-col items-center gap-1 flex-1">
                    <span class="text-sm font-bold text-gray-800">{{ $b[1] }}</span>
                    <div class="w-full rounded-t-lg {{ $b[2] }}" style="height:{{ max(6, (int) round(((int) $b[1] / $maxDaily) * 84)) }}px"></div>
                    <span class="text-xs text-gray-400">{{ $b[0] }}</span>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Status verifikasi donut --}}
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <p class="text-sm font-bold text-gray-900 mb-3">Status Verifikasi</p>
            @php
                $verifyTotal = max(1, $totalReports);
                $verifySegments = [
                    ['value' => $verificationCounts['verified'], 'color' => '#16a34a'],
                    ['value' => $verificationCounts['pending'], 'color' => '#f97316'],
                    ['value' => $verificationCounts['clarification'], 'color' => '#eab308'],
                    ['value' => $verificationCounts['rejected'], 'color' => '#dc2626'],
                ];
                $verifyOffset = 0;
            @endphp
            <div class="flex items-center gap-4">
                <div class="relative w-24 h-24 flex-shrink-0">
                    <svg viewBox="0 0 36 36" class="w-24 h-24 -rotate-90">
                        <circle cx="18" cy="18" r="15.9" fill="none" stroke="#e5e7eb" stroke-width="3"/>
                        @foreach($verifySegments as $segment)
                        @php
                            $len = $segment['value'] / $verifyTotal * 100;
                        @endphp
                        <circle cx="18" cy="18" r="15.9" fill="none" stroke="{{ $segment['color'] }}" stroke-width="3" stroke-dasharray="{{ round($len, 2) }} {{ round(100 - $len, 2) }}" stroke-dashoffset="{{ round(-$verifyOffset, 2) }}" stroke-linecap="round"/>
                        @php $verifyOffset += $len; @endphp
                        @endforeach
                    </svg>
                    <div class="absolute inset-0 flex items-center justify-center">
                        <p class="text-lg font-extrabold text-gray-900">{{ $totalReports }}</p>
                    </div>
                </div>
                <div class="space-y-1.5 text-xs">
                    <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-green-600"></span><span class="text-gray-700">Terverifikasi: <strong>{{ $verificationCounts['verified'] }}</strong></span></div>
                    <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-orange-400"></span><span class="text-gray-700">Menunggu Verifikasi: <strong>{{ $verificationCounts['pending'] }}</strong></span></div>
                    <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-yellow-400"></span><span class="text-gray-700">Perlu Klarifikasi: <strong>{{ $verificationCounts['clarification'] }}</strong></span></div>
                    <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-red-500"></span><span class="text-gray-700">Ditolak: <strong>{{ $verificationCounts['rejected'] }}</strong></span></div>
                </div>
            </div>
        </div>

        {{-- Tingkat bahaya donut --}}
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <p class="text-sm font-bold text-gray-900 mb-3">Tingkat Bahaya</p>
            @php
                $dangerTotal = max(1, $dangerTotals['high'] + $dangerTotals['medium'] + $dangerTotals['low']);
                $dangerSegments = [
                    ['value' => $dangerTotals['high'], 'color' => '#dc2626'],
                    ['value' => $dangerTotals['medium'], 'color' => '#f97316'],
                    ['value' => $dangerTotals['low'], 'color' => '#eab308'],
                ];
                $dangerOffset = 0;
            @endphp
            <div class="flex items-center gap-4">
                <div class="relative w-24 h-24 flex-shrink-0">
                    <svg viewBox="0 0 36 36" class="w-24 h-24 -rotate-90">
                        <circle cx="18" cy="18" r="15.9" fill="none" stroke="#e5e7eb" stroke-width="3"/>
                        @foreach($dangerSegments as $segment)
                        @php
                            $len = $segment['value'] / $dangerTotal * 100;
                        @endphp
                        <circle cx="18" cy="18" r="15.9" fill="none" stroke="{{ $segment['color'] }}" stroke-width="3" stroke-dasharray="{{ round($len, 2) }} {{ round(100 - $len, 2) }}" stroke-dashoffset="{{ round(-$dangerOffset, 2) }}" stroke-linecap="round"/>
                        @php $dangerOffset += $len; @endphp
                        @endforeach
                    </svg>
                    <div class="absolute inset-0 flex items-center justify-center">
                        <p class="text-lg font-extrabold text-gray-900">{{ $dangerTotals['high'] + $dangerTotals['medium'] + $dangerTotals['low'] }}</p>
                    </div>
                </div>
                <div class="space-y-1.5 text-xs">
                    <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-red-500"></span><span class="text-gray-700">Tinggi: <strong>{{ $dangerTotals['high'] }}</strong></span></div>
                    <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-orange-400"></span><span class="text-gray-700">Sedang: <strong>{{ $dangerTotals['medium'] }}</strong></span></div>
                    <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-yellow-400"></span><span class="text-gray-700">Rendah: <strong>{{ $dangerTotals['low'] }}</strong></span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Wilayah terbanyak --}}
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <p class="text-sm font-bold text-gray-900 mb-4">Wilayah dengan Laporan Terbanyak</p>
            <div class="space-y-3">
                @forelse($villageBars as $w)
                <div class="flex items-center gap-3">
                    <span class="text-xs text-gray-600 w-32 flex-shrink-0 truncate">{{ $w[0] }}</span>
                    <div class="flex-1 bg-gray-100 rounded-full h-2">
                        <div class="h-2 rounded-full bg-blue-500" style="width:{{ max(4, (int) $w[2]) }}%"></div>
                    </div>
                    <span class="text-xs font-semibold text-gray-700 w-4 text-right">{{ $w[1] }}</span>
                </div>
                @empty
                <p class="text-xs text-gray-400">Belum ada data wilayah.</p>
                @endforelse
                <p class="text-xs text-gray-400 mt-2">Menampilkan {{ $villageBars->count() }} wilayah terbanyak.</p>
            </div>
        </div>

        {{-- Riwayat kejadian tabel --}}
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-100"><p class="text-sm font-bold text-gray-900">Riwayat Kejadian</p></div>
            <table class="w-full text-xs">
                <thead class="bg-gray-50 border-b border-gray-100"><tr>@foreach(['No.','Lokasi','Waktu','Bahaya','Status'] as $h)<th class="text-left px-3 py-2 font-bold text-gray-500 uppercase tracking-wide" style="font-size:10px">{{ $h }}</th>@endforeach</tr></thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($recentReports as $r)
                    <tr class="hover:bg-gray-50">
                        <td class="px-3 py-2 font-mono text-blue-700">{{ $r[0] }}</td>
                        <td class="px-3 py-2 text-gray-700">{{ $r[1] }}</td>
                        <td class="px-3 py-2 text-gray-500">{{ $r[2] }}</td>
                        <td class="px-3 py-2"><span class="font-semibold px-1.5 py-0.5 rounded-full {{ ['red'=>'bg-red-100 text-red-700','orange'=>'bg-orange-100 text-orange-700','yellow'=>'bg-yellow-100 text-yellow-700','gray'=>'bg-gray-100 text-gray-600'][$r[4]] ?? 'bg-gray-100 text-gray-600' }}">{{ $r[3] }}</span></td>
                        <td class="px-3 py-2"><span class="font-medium {{ $r[5]==='Terverifikasi'?'text-green-700':'text-orange-600' }}">{{ $r[5]==='Terverifikasi'?'✓':'' }} {{ $r[5] }}</span></td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-3 py-6 text-center text-gray-400">Belum ada riwayat kejadian.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="px-3 py-2.5 text-xs text-gray-400 border-t border-gray-100 flex items-center justify-between">
                <span>Menampilkan {{ $recentReports->count() }} dari {{ $totalReports }} data.</span>
            </div>
        </div>
    </div>
</div>
@endsection
