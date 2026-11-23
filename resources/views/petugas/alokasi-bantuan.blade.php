@extends('layouts.petugas')
@section('title', 'Alokasi Bantuan')

@section('content')
<div class="p-5">
    <div class="mb-5">
        <h2 class="text-xl font-extrabold text-gray-900">Alokasi Bantuan</h2>
        <p class="text-sm text-gray-500">Tetapkan kebutuhan terhadap stok tersedia. Alokasi mencadangkan stok tanpa memprosesnya dua kali.</p>
    </div>

    {{-- Stepper --}}
    <div class="flex items-center gap-0 mb-6 overflow-x-auto">
        @foreach(['Pilih Kebutuhan','Lihat Stok','Pilih Bantuan','Isi Kuantiti','Tinjau','Konfirmasi','Catat Penyaluran'] as $i => $s)
        <div class="flex items-center flex-shrink-0">
            <div class="flex items-center gap-1.5">
                <div class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold {{ $i===0?'bg-blue-600 text-white':'bg-gray-200 text-gray-500' }}">{{ $i+1 }}</div>
                <span class="text-xs {{ $i===0?'font-semibold text-blue-700':'text-gray-400' }} whitespace-nowrap">{{ $s }}</span>
            </div>
            @if(!$loop->last)<div class="w-8 h-px bg-gray-200 mx-1"></div>@endif
        </div>
        @endforeach
    </div>

    {{-- Pengajuan koordinator --}}
    <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 mb-5">
        <div class="flex items-start gap-3">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-blue-500 mt-0.5 flex-shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
            <div>
                <p class="text-sm font-semibold text-blue-800">Pengajuan Alokasi Menunggu Persetujuan ({{ $allocations->where('status', 'requested')->count() }})</p>
                <p class="text-xs text-blue-600">Persetujuan mengisi kebutuhan/prioritas. Stok fisik baru berkurang setelah pengiriman dicatat.</p>
            </div>
        </div>
        <div class="mt-3 space-y-2">
            @forelse($allocations->where('status', 'requested') as $allocation)
            <div class="bg-white border border-blue-200 rounded-xl p-3 text-xs flex flex-wrap items-center justify-between gap-3">
                <span class="text-blue-700">{{ $allocation->quantity }} {{ $allocation->stockItem?->unit }} {{ $allocation->stockItem?->name }} → {{ $allocation->shelter?->name ?? $allocation->logisticsNeed?->location }}<br><span class="text-gray-400">{{ $allocation->allocation_number }} · {{ $allocation->allocator?->name ?? 'Petugas' }}</span></span>
                <div class="flex gap-2">
                    @foreach(['approved'=>'Setujui','rejected'=>'Tolak'] as $status => $label)
                    <form method="POST" action="{{ route('backend.logistics.allocations.status', $allocation) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ $status }}">
                        <button class="{{ $status==='approved'?'bg-blue-600 text-white':'border border-red-200 text-red-600' }} text-xs font-bold px-3 py-1.5 rounded-lg">{{ $label }}</button>
                    </form>
                    @endforeach
                </div>
            </div>
            @empty
            <p class="text-xs text-blue-700 mt-2">Tidak ada pengajuan yang menunggu persetujuan.</p>
            @endforelse
        </div>
    </div>

    <div class="flex gap-4">
        {{-- Kebutuhan list --}}
        <div class="w-80 flex-shrink-0 bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-100"><p class="text-sm font-bold text-gray-900">Kebutuhan</p>            <p class="text-xs text-gray-400">Pilih kebutuhan aktif untuk alokasi</p></div>
            <div class="overflow-y-auto" style="max-height:400px">
            @forelse($needs as $k)
                <div class="px-4 py-3 border-b border-gray-50 hover:bg-blue-50 cursor-pointer flex items-start gap-2">
                <span class="w-2 h-2 rounded-full mt-1.5 flex-shrink-0 {{ in_array($k->urgency,['urgent','high'],true)?'bg-red-500':($k->urgency==='medium'?'bg-orange-400':'bg-yellow-400') }}"></span>
                <div><p class="text-xs font-semibold text-gray-900">{{ $k->location }}</p><p class="text-xs text-gray-400">{{ $k->need_number }}</p><p class="text-xs text-gray-600 mt-0.5">{{ $k->item_name }} — sisa {{ max(0, $k->quantity_required - $k->quantity_allocated) }} {{ $k->unit }}</p></div>
                </div>
            @empty
            <p class="px-4 py-6 text-xs text-gray-500">Belum ada kebutuhan yang terbuka.</p>
            @endforelse
            </div>
        </div>

        {{-- Center: Bantuan tersedia --}}
        <div class="flex-1 bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-100"><p class="text-sm font-bold text-gray-900">Bantuan Tersedia</p><p class="text-xs text-gray-400">Pilih kebutuhan terlebih dahulu.</p></div>
            <form method="POST" action="{{ route('backend.logistics.allocations.store') }}" class="p-4 space-y-4">
                @csrf
                <div><label class="block text-xs font-semibold text-gray-700 mb-1">Kebutuhan</label><select name="logistics_need_id" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white">@foreach($needs as $need)<option value="{{ $need->id }}">{{ $need->need_number }} · {{ $need->item_name }} · {{ $need->location }}</option>@endforeach</select></div>
                <div><label class="block text-xs font-semibold text-gray-700 mb-1">Stok bantuan</label><select name="stock_item_id" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white">@foreach($stocks as $stock)<option value="{{ $stock->id }}">{{ $stock->item_code }} · {{ $stock->name }} (tersedia {{ max(0, $stock->quantity - ($stock->reserved_quantity ?? 0)) }} {{ $stock->unit }})</option>@endforeach</select></div>
                <div><label class="block text-xs font-semibold text-gray-700 mb-1">Jumlah</label><input name="quantity" type="number" min="0.01" step="0.01" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"></div>
                <div><label class="block text-xs font-semibold text-gray-700 mb-1">Catatan</label><textarea name="notes" maxlength="2000" rows="2" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"></textarea></div>
                <button type="submit" {{ $needs->isEmpty() || $stocks->isEmpty() ? 'disabled' : '' }} class="w-full bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-bold py-2.5 rounded-lg">Ajukan Alokasi</button>
            </form>
        </div>

        {{-- Right: Ringkasan --}}
        <div class="w-64 flex-shrink-0 bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-100"><p class="text-sm font-bold text-gray-900">Ringkasan Alokasi</p></div>
            <div class="p-4">
                <p class="text-xs text-gray-400 mb-4">Ringkasan akan muncul, setelah kebutuhan dipilih.</p>
                <div class="border-t border-gray-100 pt-3">
                    <p class="text-xs font-bold text-gray-700 mb-2">Riwayat Alokasi</p>
                    <table class="w-full text-xs">
                        <thead><tr>@foreach(['Kode','Tujuan','Barang','Diajukan','Tim','Status'] as $h)<th class="text-left text-gray-400 pb-1" style="font-size:10px">{{ $h }}</th>@endforeach</tr></thead>
                        <tbody class="divide-y divide-gray-50">
                            @forelse($allocations as $a)
                            @php
                                $statusLabel = ['requested'=>'Menunggu','approved'=>'Disetujui','rejected'=>'Ditolak','dispatched'=>'Dikirim','received'=>'Diterima','cancelled'=>'Dibatalkan'][$a->status] ?? $a->status;
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="py-1.5 font-mono text-blue-700">{{ $a->allocation_number }}</td>
                                <td class="py-1.5 text-gray-700 max-w-12 truncate">{{ $a->shelter?->name ?? $a->logisticsNeed?->location ?? '-' }}</td>
                                <td class="py-1.5 text-gray-600 max-w-16 truncate">{{ $a->quantity }} {{ $a->stockItem?->unit }} {{ $a->stockItem?->name }}</td>
                                <td class="py-1.5 text-gray-400 max-w-12 truncate">{{ $a->allocator?->name ?? '-' }}</td>
                                <td class="py-1.5 text-gray-400 max-w-12 truncate">—</td>
                                <td class="py-1.5"><span class="font-medium px-1 py-0.5 rounded {{ $a->status==='received'?'text-green-700':'text-orange-700' }}">{{ $statusLabel }}</span></td>
                            </tr>
                            @if($a->status === 'approved')
                            <tr><td colspan="6" class="pb-2"><form method="POST" action="{{ route('backend.logistics.allocations.dispatch', $a) }}" class="flex gap-2">@csrf<input name="responsible_team" placeholder="Tim penyalur" class="border rounded px-2 py-1 text-xs"><input name="notes" placeholder="Catatan" class="border rounded px-2 py-1 text-xs"><button class="text-xs font-bold text-blue-700">Catat Pengiriman</button></form></td></tr>
                            @endif
                            @empty
                            <tr><td colspan="6" class="py-4 text-center text-xs text-gray-500">Belum ada alokasi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
