@extends('layouts.petugas')
@section('title', 'Riwayat Logistik')

@section('content')
<div class="p-5">
    <div class="mb-5">
        <h2 class="text-xl font-extrabold text-gray-900">Riwayat Logistik</h2>
        <p class="text-sm text-gray-500">Jejak penyaluran dan aktivitas logistik di lapangan.</p>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="flex gap-1 px-4 py-3 border-b border-gray-100">
            @foreach($statusLabels as $value => $label)
            <a href="{{ route('petugas.riwayat-logistik', ['status' => $value]) }}" class="text-xs font-semibold px-3 py-1.5 rounded-lg {{ $status === $value ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">{{ $label }} <span class="ml-1 {{ $status === $value ? 'bg-white/20' : 'bg-white' }} px-1.5 rounded-full">{{ $value === 'all' ? $distributionCounts->sum() : (int) ($distributionCounts[$value] ?? 0) }}</span></a>
            @endforeach
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-50 border-b border-gray-100"><tr>@foreach(['Nomor','Tanggal','Lokasi Asal','Lokasi Tujuan','Jenis Bantuan','Jumlah','Penanggung Jawab','Status','Catatan'] as $h)<th class="text-left px-3 py-2.5 font-bold text-gray-500 uppercase tracking-wide whitespace-nowrap" style="font-size:10px">{{ $h }}</th>@endforeach</tr></thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($distributions as $distribution)
                    <tr class="hover:bg-gray-50">
                        <td class="px-3 py-2.5 font-mono font-semibold text-blue-700">{{ $distribution->distribution_number }}</td>
                        <td class="px-3 py-2.5 text-gray-500">{{ $distribution->shipped_at?->format('d M Y') ?? '-' }}</td>
                        <td class="px-3 py-2.5 text-gray-700">{{ $distribution->origin }}</td>
                        <td class="px-3 py-2.5 text-gray-700">{{ $distribution->destination }}</td>
                        <td class="px-3 py-2.5 text-gray-700">{{ $distribution->allocation?->stockItem?->name ?? '-' }}</td>
                        <td class="px-3 py-2.5 text-gray-700">{{ $distribution->quantity_sent }} {{ $distribution->allocation?->stockItem?->unit }}</td>
                        <td class="px-3 py-2.5 text-gray-600">{{ $distribution->responsible_team ?: ($distribution->preparer?->name ?? '-') }}</td>
                        @php $status = ['in_transit'=>['Dalam Pengiriman','orange'],'delivered'=>['Sampai di Lokasi','blue'],'confirmed'=>['Diterima','green']][$distribution->status] ?? ['Dibatalkan','gray']; @endphp
                        <td class="px-3 py-2.5"><span class="font-semibold px-2 py-0.5 rounded-full {{ ['orange'=>'bg-orange-100 text-orange-700','blue'=>'bg-blue-100 text-blue-700','green'=>'bg-green-100 text-green-700','gray'=>'bg-gray-100 text-gray-600'][$status[1]] }}">{{ $status[0] }}</span></td>
                        <td class="px-3 py-2.5 text-gray-500">{{ $distribution->notes ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="9" class="px-3 py-6 text-center text-gray-400">Belum ada riwayat penyaluran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 text-xs text-gray-400 border-t border-gray-100 flex items-center justify-between">
            <span>Menampilkan {{ $distributions->firstItem() ?? 0 }}–{{ $distributions->lastItem() ?? 0 }} dari {{ $distributions->total() }} data.</span>
            {{ $distributions->links() }}
        </div>
    </div>
</div>
@endsection
