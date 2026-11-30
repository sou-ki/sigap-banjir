@extends('layouts.koordinator')
@section('title', 'Riwayat Distribusi')

@section('content')
<div class="p-5">
    <div class="mb-5">
        <h2 class="text-xl font-extrabold text-gray-900">Riwayat Distribusi</h2>
        <p class="text-sm text-gray-500">Jejak perjalanan dan pengelolaan distribusi dan aktivitas logistik di lapangan.</p>
    </div>

    {{-- Tabs --}}
    <div class="flex gap-1 mb-5 bg-gray-100 rounded-xl p-1 w-fit">
        @foreach($statusLabels as $value => $label)
        <a href="{{ route('koordinator.riwayat-distribusi', ['status' => $value]) }}" class="text-xs font-medium px-3 py-1.5 rounded-lg {{ $status === $value ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700' }}">{{ $label }} ({{ $value === 'all' ? $distributionCounts->sum() : (int) ($distributionCounts[$value] ?? 0) }})</a>
        @endforeach
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        @foreach(['Nomor','Tanggal','Lokasi Asal','Lokasi Tujuan','Jenis Bantuan','Jumlah','Penanggung Jawab','Status','Catatan'] as $h)
                        <th class="text-left px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wide">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($distributions as $distribution)
                    @php
                        [$statusLabel, $statusColor] = match ($distribution->status) {
                            'confirmed' => ['Diterima', 'bg-teal-100 text-teal-700'],
                            'delivered' => ['Sampai di Lokasi', 'bg-blue-100 text-blue-700'],
                            'in_transit' => ['Dalam Pengiriman', 'bg-purple-100 text-purple-700'],
                            'cancelled' => ['Dibatalkan', 'bg-red-100 text-red-700'],
                            default => ['Disiapkan', 'bg-gray-100 text-gray-700'],
                        };
                    @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-xs font-mono font-bold text-gray-700">{{ $distribution->distribution_number }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600">{{ $distribution->shipped_at?->format('d M Y, H:i') ?? '-' }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600">{{ $distribution->origin }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600">{{ $distribution->destination }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600">{{ $distribution->allocation?->stockItem?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-xs font-semibold text-gray-900">{{ $distribution->quantity_sent }} {{ $distribution->allocation?->stockItem?->unit }}</td>
                        <td class="px-4 py-3 text-xs text-gray-500">{{ $distribution->responsible_team ?: ($distribution->preparer?->name ?? '-') }}</td>
                        <td class="px-4 py-3"><span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $statusColor }}">{{ $statusLabel }}</span></td>
                        <td class="px-4 py-3 text-xs text-gray-500">{{ $distribution->notes ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="9" class="px-4 py-6 text-center text-sm text-gray-400">Belum ada riwayat distribusi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-2.5 text-xs text-gray-400 border-t border-gray-100 flex items-center justify-between">
            <span>Menampilkan {{ $distributions->firstItem() ?? 0 }}–{{ $distributions->lastItem() ?? 0 }} dari {{ $distributions->total() }} data</span>
            {{ $distributions->links() }}
        </div>
    </div>
</div>
@endsection
