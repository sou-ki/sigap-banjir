@extends('layouts.petugas')
@section('title', 'Penyaluran Bantuan')

@section('content')
<div class="p-5">
    <div class="mb-5">
        <h2 class="text-xl font-extrabold text-gray-900">Penyaluran Bantuan</h2>
        <p class="text-sm text-gray-500">Pantau pengiriman dan konfirmasi penerimaan untuk memperbarui status alokasi.</p>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        @foreach(['Nomor','Tanggal','Lokasi Asal','Lokasi Tujuan','Jenis Bantuan','Jumlah','Penanggung Jawab','Status','Aksi'] as $heading)
                        <th class="text-left px-3 py-2.5 font-bold text-gray-500 uppercase tracking-wide whitespace-nowrap" style="font-size:10px">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($distributions as $distribution)
                    @php
                        $statusLabels = ['prepared'=>'Disiapkan','in_transit'=>'Dalam Pengiriman','delivered'=>'Sampai di Lokasi','confirmed'=>'Diterima','cancelled'=>'Dibatalkan'];
                        $statusClasses = ['prepared'=>'bg-blue-100 text-blue-700','in_transit'=>'bg-orange-100 text-orange-700','delivered'=>'bg-yellow-100 text-yellow-700','confirmed'=>'bg-green-100 text-green-700','cancelled'=>'bg-gray-100 text-gray-600'];
                        $item = $distribution->allocation?->stockItem;
                    @endphp
                    <tr class="hover:bg-gray-50 align-top">
                        <td class="px-3 py-3 font-mono font-semibold text-blue-700">{{ $distribution->distribution_number }}</td>
                        <td class="px-3 py-3 text-gray-500">{{ $distribution->shipped_at?->format('d M Y, H:i') ?? $distribution->created_at?->format('d M Y, H:i') }}</td>
                        <td class="px-3 py-3 text-gray-700">{{ $distribution->origin }}</td>
                        <td class="px-3 py-3 text-gray-700">{{ $distribution->destination }}</td>
                        <td class="px-3 py-3 text-gray-700">{{ $item?->name ?? 'Barang tidak tersedia' }}</td>
                        <td class="px-3 py-3 text-gray-700">{{ $distribution->quantity_sent }} {{ $item?->unit }}</td>
                        <td class="px-3 py-3 text-gray-600">{{ $distribution->responsible_team ?: ($distribution->preparer?->name ?? '-') }}</td>
                        <td class="px-3 py-3"><span class="font-semibold px-2 py-0.5 rounded-full {{ $statusClasses[$distribution->status] ?? 'bg-gray-100 text-gray-600' }}">{{ $statusLabels[$distribution->status] ?? $distribution->status }}</span></td>
                        <td class="px-3 py-3 min-w-48">
                            @if($distribution->status === 'in_transit')
                            <form method="POST" action="{{ route('backend.logistics.distributions.update', $distribution) }}" class="space-y-2">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="delivered">
                                <button class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-3 py-2 rounded-lg">Tandai Sampai</button>
                            </form>
                            @elseif($distribution->status === 'delivered')
                            <form method="POST" action="{{ route('backend.logistics.distributions.update', $distribution) }}" class="space-y-2">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="confirmed">
                                <label class="block text-gray-500">Jumlah diterima</label>
                                <input name="quantity_received" type="number" min="0" max="{{ $distribution->quantity_sent }}" step="0.01" value="{{ $distribution->quantity_sent }}" required class="w-full border border-gray-200 rounded-lg px-2 py-1.5">
                                <textarea name="notes" maxlength="2000" placeholder="Catatan penerimaan (opsional)" class="w-full border border-gray-200 rounded-lg px-2 py-1.5"></textarea>
                                <button class="bg-green-600 hover:bg-green-700 text-white text-xs font-bold px-3 py-2 rounded-lg">Konfirmasi Penerimaan</button>
                            </form>
                            @else
                            <span class="text-gray-400">Tidak ada tindakan</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="9" class="px-4 py-10 text-center text-sm text-gray-500">Belum ada penyaluran bantuan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 text-xs text-gray-400 border-t border-gray-100">Menampilkan {{ $distributions->count() }} data.</div>
    </div>
</div>
@endsection
