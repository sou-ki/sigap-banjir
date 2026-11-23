@extends('layouts.koordinator')
@section('title', 'Konfirmasi Penerimaan')

@section('content')
<div class="p-5">
    <div class="mb-5">
        <h2 class="text-xl font-extrabold text-gray-900">Konfirmasi Penerimaan</h2>
        <p class="text-sm text-gray-500">Konfirmasi bahwa bantuan telah diterima di lokasi tujuan. Konfirmasi laporan menjadi sejarah setelah dikonfirmasi.</p>
    </div>

    {{-- Info --}}
    <div class="bg-blue-50 border border-blue-200 rounded-xl px-4 py-3 mb-5 flex items-start gap-2 text-xs text-blue-700">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-blue-500 mt-0.5 flex-shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
        Konfirmasi hanya tersedia setelah bantuan ditandai sampai di lokasi. Catat jumlah yang benar-benar diterima sebelum menyelesaikan penyaluran.
    </div>

    {{-- Siap Dikonfirmasi --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm mb-5">
        <div class="px-5 py-3 border-b border-gray-100">
            <p class="text-sm font-bold text-gray-900">Siap Dikonfirmasi</p>
            <p class="text-xs text-gray-400 mt-0.5">Bantuan yang sudah sampai di lokasi tujuan.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        @foreach(['Nomor','Tujuan','Barang','Status','Aksi'] as $h)
                        <th class="text-left px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wide">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($readyDistributions as $distribution)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-xs font-mono font-bold text-gray-700">{{ $distribution->distribution_number }}</td>
                        <td class="px-4 py-3 text-xs text-gray-700">{{ $distribution->destination }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600">{{ $distribution->quantity_sent }} {{ $distribution->allocation?->stockItem?->unit }} {{ $distribution->allocation?->stockItem?->name ?? $distribution->allocation?->logisticsNeed?->item_name }}</td>
                        <td class="px-4 py-3"><span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-blue-100 text-blue-700">Sampai di Lokasi</span></td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('backend.logistics.distributions.update', $distribution) }}" class="flex items-center gap-2">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="confirmed">
                                <input type="number" name="quantity_received" min="0" max="{{ $distribution->quantity_sent }}" step="0.01" value="{{ $distribution->quantity_sent }}" required aria-label="Jumlah diterima" class="w-24 border border-gray-200 rounded px-2 py-1 text-xs">
                                <button class="text-xs font-bold text-white bg-teal-600 hover:bg-teal-700 px-3 py-1.5 rounded-lg transition-colors">Konfirmasi</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-sm text-gray-400">Belum ada bantuan yang menunggu konfirmasi penerimaan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-2.5 text-xs text-gray-400 border-t border-gray-100">Menampilkan {{ $readyDistributions->count() }} bantuan</div>
    </div>

    {{-- Konfirmasi Terkini --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm">
        <div class="px-5 py-3 border-b border-gray-100">
            <p class="text-sm font-bold text-gray-900">Konfirmasi Terkini</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        @foreach(['Nomor','Penerima','Diterima','Tanggal','Status'] as $h)
                        <th class="text-left px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wide">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentDistributions as $distribution)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-xs font-mono text-gray-500">{{ $distribution->distribution_number }}</td>
                        <td class="px-4 py-3 text-xs text-gray-700">{{ $distribution->confirmer?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600">{{ $distribution->quantity_received }} dari {{ $distribution->quantity_sent }} {{ $distribution->allocation?->stockItem?->unit }}</td>
                        <td class="px-4 py-3 text-xs text-gray-400">{{ $distribution->received_at?->format('d M Y, H:i') ?? '-' }}</td>
                        <td class="px-4 py-3"><span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-teal-100 text-teal-700">Dikonfirmasi</span></td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-sm text-gray-400">Belum ada konfirmasi penerimaan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-2.5 text-xs text-gray-400 border-t border-gray-100">Menampilkan {{ $recentDistributions->count() }} konfirmasi</div>
    </div>
</div>
@endsection
