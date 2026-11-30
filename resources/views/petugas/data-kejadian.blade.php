@extends('layouts.petugas')
@section('title', 'Data Kejadian Banjir')

@section('content')
<div class="p-5">
    <div class="mb-5">
        <h2 class="text-xl font-extrabold text-gray-900">Data Kejadian Banjir</h2>
        <p class="text-sm text-gray-500">Kejadian terverifikasi dan status penanganannya.</p>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-100 flex items-center gap-3">
            <form method="GET" action="{{ route('petugas.data-kejadian') }}" class="relative flex-1 max-w-xs">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-gray-400 absolute left-2.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="search" name="q" value="{{ $search }}" placeholder="Cari kejadian..." class="text-xs border border-gray-200 rounded-lg pl-8 pr-3 py-2 w-full focus:outline-none focus:ring-1 focus:ring-blue-500">
            </form>
        </div>

        <div class="grid gap-2 px-4 py-2.5 bg-gray-50 border-b border-gray-100 text-xs font-bold text-gray-500 uppercase tracking-wide" style="grid-template-columns:50px 2fr 1fr 1fr 1.2fr 1.2fr 100px">
            <div>No.</div><div>Kejadian</div><div>Bahaya</div><div>Estimasi</div><div>Penanganan</div><div>Perbarui</div><div>Aksi</div>
        </div>

        @php
        $lc = ['red'=>'bg-red-100 text-red-700','orange'=>'bg-orange-100 text-orange-700','yellow'=>'bg-yellow-100 text-yellow-700'];
        $sc = ['Dalam Penanganan'=>'bg-blue-100 text-blue-700','Belum Ditangani'=>'bg-gray-100 text-gray-600','Selesai'=>'bg-green-100 text-green-700'];
        @endphp

        <div class="divide-y divide-gray-50" id="kejadian-tbody">
            @forelse($kejadian as $i => $k)
            <div class="grid gap-2 px-4 py-3 text-sm items-center" style="grid-template-columns:50px 2fr 1fr 1fr 1.2fr 1.2fr 100px">
                <span class="text-xs font-mono text-gray-500">{{ $kejadian->firstItem() + $loop->index }}</span>
                <div>
                    <p class="text-xs font-semibold text-gray-900">{{ $k['title'] }}</p>
                    <p class="text-xs text-gray-400">{{ $k['loc'] }}</p>
                </div>
                <span class="text-xs font-semibold px-2 py-0.5 rounded-full w-fit {{ $lc[$k['level']] }}">{{ ['red'=>'Bahaya Tinggi','orange'=>'Bahaya Sedang','yellow'=>'Bahaya Rendah'][$k['level']] }}</span>
                <span class="text-xs text-gray-600">{{ $k['est'] }}</span>
                <span class="text-xs font-medium px-2 py-0.5 rounded-full w-fit {{ $sc[$k['status']] }}">{{ $k['status'] }}</span>
                {{-- Inline dropdown --}}
                <div class="relative">
                    @if(in_array($k['status_code'], ['pending', 'needs_clarification'], true))
                    <form method="POST" action="{{ route('petugas.verifikasi-laporan.update', $k['id']) }}">
                        @csrf
                        <select name="status" onchange="this.form.submit()" class="text-xs border border-gray-200 rounded-lg px-2 py-1.5 bg-white w-full focus:outline-none focus:ring-1 focus:ring-blue-500">
                            <option value="" selected disabled>Perbarui</option>
                            <option value="verified">Verifikasi</option>
                        </select>
                    </form>
                    @elseif($k['status_code'] === 'verified')
                    <form method="POST" action="{{ route('backend.petugas.reports.status', $k['id']) }}">
                        @csrf
                        @method('PATCH')
                        <select name="status" onchange="this.form.submit()" class="text-xs border border-gray-200 rounded-lg px-2 py-1.5 bg-white w-full focus:outline-none focus:ring-1 focus:ring-blue-500">
                            <option value="" selected disabled>Perbarui</option>
                            <option value="in_progress">Tangani</option>
                        </select>
                    </form>
                    @elseif($k['status_code'] === 'in_progress')
                    <form method="POST" action="{{ route('backend.petugas.reports.status', $k['id']) }}">
                        @csrf
                        @method('PATCH')
                        <select name="status" onchange="this.form.submit()" class="text-xs border border-gray-200 rounded-lg px-2 py-1.5 bg-white w-full focus:outline-none focus:ring-1 focus:ring-blue-500">
                            <option value="" selected disabled>Perbarui</option>
                            <option value="resolved">Selesaikan</option>
                        </select>
                    </form>
                    @else
                    <span class="text-xs text-gray-400">—</span>
                    @endif
                </div>
                <span class="text-xs text-gray-400">{{ $k['no'] }}</span>
            </div>
            @empty
            <p class="px-4 py-6 text-center text-sm text-gray-500">Belum ada data kejadian.</p>
            @endforelse
        </div>
        <div class="px-4 py-3 text-xs text-gray-400 border-t border-gray-100 flex items-center justify-between">
            <span>Menampilkan {{ $kejadian->firstItem() ?? 0 }}–{{ $kejadian->lastItem() ?? 0 }} dari {{ $kejadian->total() }} data.</span>
            {{ $kejadian->links() }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
</script>
@endpush
