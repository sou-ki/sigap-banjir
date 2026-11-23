@extends('layouts.koordinator')
@section('title', 'Kebutuhan Logistik Lapangan')

@section('content')
<div class="p-5">
    <div class="flex items-center justify-between mb-5">
        <div>
            <h2 class="text-xl font-extrabold text-gray-900">Kebutuhan Logistik Lapangan</h2>
            <p class="text-sm text-gray-500">Laporkan kebutuhan lapanganmu · Petugas akan memverifikasi sebelum kebutuhan dialokasikan.</p>
        </div>
        <button onclick="document.getElementById('modal-laporkan').classList.remove('hidden')"
                class="inline-flex items-center gap-2 bg-teal-600 hover:bg-teal-700 text-white text-sm font-bold px-4 py-2.5 rounded-xl shadow-sm">
            + Laporkan Kebutuhan
        </button>
    </div>

    {{-- Alert --}}
    <div class="bg-teal-50 border border-teal-200 rounded-xl px-4 py-3 mb-5 flex items-start gap-2 text-xs text-teal-700">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-teal-500 mt-0.5 flex-shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
        Selaku koordinator logistik, kamu menerima data dari petugas sekaligus bertanggung jawab mengoordinasi dan menyalurkan bantuan kepada penerima.
    </div>

    {{-- Tabs --}}
    <div class="flex gap-1 mb-4 bg-gray-100 rounded-xl p-1 w-fit">
        <a href="{{ route('koordinator.kebutuhan-lapangan') }}" class="text-xs font-medium px-3 py-1.5 rounded-lg {{ request('status') ? 'text-gray-500 hover:text-gray-700' : 'bg-white text-gray-900 shadow-sm' }}">Semua ({{ $needs->count() }})</a>
        <a href="{{ route('koordinator.kebutuhan-lapangan', ['status' => 'open']) }}" class="text-xs font-medium px-3 py-1.5 rounded-lg {{ request('status') === 'open' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700' }}">Menunggu</a>
        <a href="{{ route('koordinator.kebutuhan-lapangan', ['urgency' => 'high']) }}" class="text-xs font-medium px-3 py-1.5 rounded-lg {{ request('urgency') === 'high' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700' }}">Prioritas Tinggi</a>
        <a href="{{ route('koordinator.kebutuhan-lapangan', ['status' => 'partially_fulfilled']) }}" class="text-xs font-medium px-3 py-1.5 rounded-lg {{ request('status') === 'partially_fulfilled' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700' }}">Sebagian Terpenuhi</a>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <form method="GET" action="{{ route('koordinator.kebutuhan-lapangan') }}" class="px-4 py-2.5 border-b border-gray-100 flex gap-2">
            @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
            @if(request('urgency'))<input type="hidden" name="urgency" value="{{ request('urgency') }}">@endif
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari lokasi, barang, atau kode..." class="text-sm border border-gray-200 rounded-lg px-3 py-2 w-72 focus:outline-none focus:ring-2 focus:ring-teal-500">
            <button type="submit" class="text-sm font-semibold bg-teal-600 hover:bg-teal-700 text-white rounded-lg px-4 py-2">Cari</button>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        @foreach(['Kode','Lokasi','Barang','Urgensi','Verifikasi','Pemenuhan','Pembaruan Terakhir','Aksi'] as $h)
                        <th class="text-left px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wide">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($needs as $need)
                    @php
                        $urgBg=['Mendesak'=>'bg-red-100 text-red-700','Tinggi'=>'bg-orange-100 text-orange-700','Sedang'=>'bg-yellow-100 text-yellow-700','Rendah'=>'bg-gray-100 text-gray-500'];
                        $urgencyLabel = ['urgent'=>'Mendesak','high'=>'Tinggi','medium'=>'Sedang','low'=>'Rendah'][$need->urgency] ?? $need->urgency;
                        $fulfillmentLabel = ['fulfilled'=>'Terpenuhi','partially_fulfilled'=>'Sebagian Terpenuhi','cancelled'=>'Dibatalkan'][$need->status] ?? 'Belum Terpenuhi';
                        $pemBg=['Terpenuhi'=>'bg-teal-100 text-teal-700','Sebagian Terpenuhi'=>'bg-yellow-100 text-yellow-700','Belum Terpenuhi'=>'bg-gray-100 text-gray-500','Dibatalkan'=>'bg-red-100 text-red-700'];
                    @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-xs font-mono text-gray-500">{{ $need->need_number }}</td>
                        <td class="px-4 py-3 text-xs font-semibold text-gray-900">{{ $need->location }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600">{{ $need->item_name }} · {{ $need->quantity_required }} {{ $need->unit }}</td>
                        <td class="px-4 py-3"><span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $urgBg[$urgencyLabel] ?? 'bg-gray-100 text-gray-500' }}">{{ $urgencyLabel }}</span></td>
                        <td class="px-4 py-3"><span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $need->status === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-teal-100 text-teal-700' }}">{{ $need->status === 'cancelled' ? 'Dibatalkan' : 'Aktif' }}</span></td>
                        <td class="px-4 py-3"><span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $pemBg[$fulfillmentLabel] }}">{{ $fulfillmentLabel }} ({{ $need->quantity_allocated }}/{{ $need->quantity_required }} {{ $need->unit }})</span></td>
                        <td class="px-4 py-3 text-xs text-gray-400">{{ $need->reported_at?->format('d M Y, H:i') ?? '-' }}</td>
                        <td class="px-4 py-3">
                            <span class="text-xs text-gray-500">{{ $need->reporter?->name ?? 'Petugas' }}</span>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-sm text-gray-400">Belum ada data kebutuhan logistik.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-2.5 text-xs text-gray-400 border-t border-gray-100 flex items-center justify-between">
            <span>Menampilkan {{ $needs->count() }} kebutuhan</span>
        </div>
    </div>
</div>

{{-- Modal Laporkan Kebutuhan --}}
<div id="modal-laporkan" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg mx-4 p-6 max-h-screen overflow-y-auto">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-base font-bold text-gray-900">Laporkan Kebutuhan Lapangan</h3>
            <button onclick="document.getElementById('modal-laporkan').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form method="POST" action="{{ route('backend.logistics.needs.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Lokasi Kejadian</label>
                <input type="text" name="location" required maxlength="255" value="{{ old('location') }}" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Jenis Kebutuhan</label>
                    <input type="text" name="category" maxlength="100" value="{{ old('category') }}" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Nama Barang <span class="text-red-500">*</span></label>
                    <input type="text" name="item_name" required maxlength="255" value="{{ old('item_name') }}" placeholder="mis. Selimut Dewasa" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Jumlah Dibutuhkan <span class="text-red-500">*</span></label>
                    <input type="number" name="quantity_required" required min="0.01" step="0.01" value="{{ old('quantity_required') }}" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Satuan</label>
                    <input type="text" name="unit" required maxlength="40" value="{{ old('unit') }}" placeholder="Paket, dus, unit..." class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Tingkat Urgensi</label>
                    <select name="urgency" required class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
                        <option value="medium">Sedang</option><option value="low">Rendah</option><option value="high">Tinggi</option><option value="urgent">Mendesak</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Jumlah Jiwa Terdampak</label>
                    <input type="number" name="people_affected" min="0" value="{{ old('people_affected') }}" placeholder="Masukkan angka approximate" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Kondisi Lapangan</label>
                <textarea name="description" rows="2" maxlength="5000" placeholder="Kondisi sumber, akses, kelompok rentan, dsb." class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 resize-none">{{ old('description') }}</textarea>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Tanggal Laporan</label>
                    <input type="text" name="information_source" maxlength="255" placeholder="Sumber informasi (opsional)" value="{{ old('information_source') }}" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>
            </div>
        </div>
        <div class="flex gap-3 mt-6">
            <button type="button" onclick="document.getElementById('modal-laporkan').classList.add('hidden')" class="flex-1 border border-gray-200 text-gray-700 text-sm font-semibold py-2.5 rounded-xl hover:bg-gray-50">Batal</button>
            <button type="submit" class="flex-1 bg-teal-600 hover:bg-teal-700 text-white text-sm font-bold py-2.5 rounded-xl">Kirim Laporan Kebutuhan</button>
        </div>
        </form>
    </div>
</div>
@endsection
