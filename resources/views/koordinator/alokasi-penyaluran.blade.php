@extends('layouts.koordinator')
@section('title', 'Alokasi & Penyaluran')

@section('content')
<div class="p-5">
    <div class="flex items-center justify-between mb-5">
        <div>
            <h2 class="text-xl font-extrabold text-gray-900">Alokasi & Penyaluran</h2>
            <p class="text-sm text-gray-500">Alokasi yang ditugaskan kepada tim relawan beserta lokasi tujuannya.</p>
        </div>
        <button onclick="document.getElementById('modal-alokasi').classList.remove('hidden')" class="inline-flex items-center gap-2 border border-teal-300 text-teal-700 bg-teal-50 hover:bg-teal-100 text-sm font-semibold px-4 py-2 rounded-xl">
            + Ajukan Alokasi
        </button>
    </div>

    {{-- Dalam Pengiriman --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
        @forelse($distributions->whereIn('status', ['in_transit', 'delivered']) as $distribution)
        @php
            $destination = $distribution->destination ?: $distribution->allocation?->logisticsNeed?->location ?: $distribution->allocation?->shelter?->name ?: '-';
            $itemName = $distribution->allocation?->stockItem?->name ?? $distribution->allocation?->logisticsNeed?->item_name ?? 'Bantuan';
            $unit = $distribution->allocation?->stockItem?->unit ?? '';
        @endphp
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <div class="flex items-start justify-between mb-3">
                <div>
                    <span class="text-xs font-mono text-gray-400">{{ $distribution->distribution_number }}</span>
                    <p class="font-bold text-gray-900 mt-0.5">{{ $destination }}</p>
                </div>
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $distribution->status === 'delivered' ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700' }}">{{ $distribution->status === 'delivered' ? 'Sampai di Lokasi' : 'Dalam Pengiriman' }}</span>
            </div>
            <p class="text-sm text-gray-600 mb-1">{{ $distribution->quantity_sent }} {{ $unit }} {{ $itemName }}</p>
            <p class="text-xs text-gray-400 mb-4">{{ $distribution->allocation?->allocation_number ?? '-' }} · {{ $distribution->responsible_team ?: ($distribution->preparer?->name ?? 'Tim belum ditentukan') }}</p>

            {{-- Progress steps --}}
            <div class="flex items-center gap-1 mb-4">
                @foreach(['Alokasi Diterima','Bantuan Disiapkan','Dalam Pengiriman','Sampai di Lokasi','Penerimaan Dikonfirmasi'] as $i => $step)
                @php $completedStep = $distribution->status === 'delivered' ? $i <= 3 : $i <= 2; @endphp
                <div class="flex-1 flex flex-col items-center gap-1">
                    <div class="w-5 h-5 rounded-full flex items-center justify-center {{ $completedStep ? 'bg-teal-500' : 'bg-gray-200' }}">
                        @if($completedStep)
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 text-white" viewBox="0 0 24 24" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                        @else
                        <span class="w-1.5 h-1.5 bg-gray-400 rounded-full"></span>
                        @endif
                    </div>
                </div>
                @if(!$loop->last)<div class="flex-1 h-0.5 {{ $completedStep ? 'bg-teal-300' : 'bg-gray-200' }} -mt-3"></div>@endif
                @endforeach
            </div>

            @if($distribution->status === 'in_transit')
            <form method="POST" action="{{ route('backend.logistics.distributions.update', $distribution) }}">
                @csrf @method('PATCH')
                <input type="hidden" name="status" value="delivered">
                <button class="w-full text-xs font-semibold text-teal-700 border border-teal-200 bg-teal-50 hover:bg-teal-100 py-2 rounded-lg">Tandai Sampai di Lokasi</button>
            </form>
            @else
            <p class="text-xs text-teal-700 font-semibold">Siap dikonfirmasi di halaman Konfirmasi Penerimaan.</p>
            @endif
        </div>
        @empty
        <div class="md:col-span-2 bg-white rounded-xl border border-gray-100 shadow-sm p-6 text-sm text-gray-500">Belum ada bantuan dalam pengiriman atau menunggu konfirmasi.</div>
        @endforelse
    </div>

    {{-- Pengajuan Alokasi Saya --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm mb-5">
        <div class="px-5 py-3 border-b border-gray-100">
            <p class="text-sm font-bold text-gray-900">Pengajuan Alokasi Saya</p>
            <p class="text-xs text-gray-400 mt-0.5">Pengajuan yang dilakukan berbeda terhadap petugas sebelum dialokasikan.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        @foreach(['Kode','Tujuan','Barang','Tanggal','Status'] as $h)
                        <th class="text-left px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wide">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($allocations as $allocation)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-xs font-mono text-gray-500">{{ $allocation->allocation_number }}</td>
                        <td class="px-4 py-3 text-xs text-gray-700">{{ $allocation->logisticsNeed?->location ?? $allocation->shelter?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600">{{ $allocation->quantity }} {{ $allocation->stockItem?->unit }} {{ $allocation->stockItem?->name }}</td>
                        <td class="px-4 py-3 text-xs text-gray-400">{{ $allocation->created_at?->format('d M Y, H:i') ?? '-' }}</td>
                        <td class="px-4 py-3"><span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $allocation->status === 'approved' ? 'bg-teal-100 text-teal-700' : ($allocation->status === 'requested' ? 'bg-yellow-100 text-yellow-700' : 'bg-gray-100 text-gray-600') }}">{{ ['requested'=>'Menunggu Persetujuan','approved'=>'Disetujui','rejected'=>'Ditolak','dispatched'=>'Dikirim','received'=>'Diterima','cancelled'=>'Dibatalkan'][$allocation->status] ?? $allocation->status }}</span></td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-sm text-gray-400">Belum ada pengajuan alokasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-2.5 text-xs text-gray-400 border-t border-gray-100">Menampilkan {{ $allocations->count() }} alokasi</div>
    </div>

    {{-- Penyaluran Selesai atau Dibatalkan --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm">
        <div class="px-5 py-3 border-b border-gray-100">
            <p class="text-sm font-bold text-gray-900">Penyaluran Selesai atau Dibatalkan</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        @foreach(['Nomor','Tujuan','Jumlah','Status','Pencermatan'] as $h)
                        <th class="text-left px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wide">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($distributions->whereIn('status', ['confirmed', 'cancelled']) as $distribution)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-xs font-mono text-gray-500">{{ $distribution->distribution_number }}</td>
                        <td class="px-4 py-3 text-xs text-gray-700">{{ $distribution->destination }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600">{{ $distribution->quantity_received ?? $distribution->quantity_sent }} {{ $distribution->allocation?->stockItem?->unit }}</td>
                        <td class="px-4 py-3"><span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-teal-100 text-teal-700">{{ $distribution->status === 'confirmed' ? 'Diterima' : 'Dibatalkan' }}</span></td>
                        <td class="px-4 py-3"><span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-teal-50 text-teal-600">{{ $distribution->confirmer?->name ?? '-' }}</span></td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-sm text-gray-400">Belum ada penyaluran selesai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-2.5 text-xs text-gray-400 border-t border-gray-100">Menampilkan {{ $distributions->whereIn('status', ['confirmed', 'cancelled'])->count() }} penyaluran</div>
    </div>
</div>

<div id="modal-alokasi" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg mx-4 p-6">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-base font-bold text-gray-900">Ajukan Alokasi Bantuan</h3>
            <button type="button" onclick="document.getElementById('modal-alokasi').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">Tutup</button>
        </div>
        <form method="POST" action="{{ route('backend.logistics.allocations.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Kebutuhan</label>
                <select name="logistics_need_id" required class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm bg-white">
                    @forelse($needs as $need)
                    <option value="{{ $need->id }}">{{ $need->need_number }} · {{ $need->location }} — {{ $need->item_name }}</option>
                    @empty
                    <option value="">Tidak ada kebutuhan yang menerima alokasi</option>
                    @endforelse
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Stok Bantuan</label>
                <select name="stock_item_id" required class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm bg-white">
                    @forelse($stocks as $stock)
                    <option value="{{ $stock->id }}">{{ $stock->name }} — {{ $stock->quantity }} {{ $stock->unit }}</option>
                    @empty
                    <option value="">Tidak ada stok yang tersedia</option>
                    @endforelse
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah</label>
                <input type="number" name="quantity" min="0.01" step="0.01" required class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Catatan</label>
                <textarea name="notes" rows="2" maxlength="2000" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm"></textarea>
            </div>
            <div class="flex gap-3 pt-2">
                <button type="button" onclick="document.getElementById('modal-alokasi').classList.add('hidden')" class="flex-1 border border-gray-200 text-gray-700 text-sm font-semibold py-2.5 rounded-xl">Batal</button>
                <button type="submit" @disabled($needs->isEmpty() || $stocks->isEmpty()) class="flex-1 bg-teal-600 hover:bg-teal-700 disabled:opacity-50 text-white text-sm font-bold py-2.5 rounded-xl">Kirim Pengajuan</button>
            </div>
        </form>
    </div>
</div>
@endsection
