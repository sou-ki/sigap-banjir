@extends('layouts.koordinator')
@section('title', 'Data Relawan')

@section('content')
<div class="p-5">
    <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
        <div>
            <h2 class="text-xl font-extrabold text-gray-900">Data Relawan</h2>
            <p class="text-sm text-gray-500">Daftar relawan beserta kontak dan domisili.</p>
        </div>
        <button onclick="document.getElementById('modal-tambah-relawan').classList.remove('hidden')"
                class="inline-flex items-center gap-2 bg-teal-600 hover:bg-teal-700 text-white text-sm font-bold px-4 py-2.5 rounded-xl transition-colors shadow-sm">
            + Tambah Relawan
        </button>
    </div>

    {{-- Search --}}
    <form method="GET" action="{{ route('koordinator.data-relawan') }}" class="flex items-center gap-3 mb-4 flex-wrap">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama relawan..."
               class="text-sm border border-gray-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-teal-500 flex-1 min-w-48">
        <select name="status" class="text-sm border border-gray-200 rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
            <option value="">Semua status</option>
            <option value="available" @selected(request('status') === 'available')>Tersedia</option>
            <option value="assigned" @selected(request('status') === 'assigned')>Bertugas</option>
            <option value="unavailable" @selected(request('status') === 'unavailable')>Tidak Tersedia</option>
        </select>
        <button class="text-sm font-semibold text-white bg-teal-600 px-4 py-2 rounded-lg">Cari</button>
    </form>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        @foreach(['No','Nama','No. HP','Domisili','Status','Aksi'] as $h)
                        <th class="text-left px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wide">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @php
                    $sc = ['Tersedia' => 'bg-teal-100 text-teal-700', 'Bertugas' => 'bg-blue-100 text-blue-700', 'Tidak Tersedia' => 'bg-gray-100 text-gray-500'];
                    @endphp
                    @forelse($relawan as $i => $r)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-xs text-gray-400">{{ $i + 1 }}</td>
                        <td class="px-4 py-3 font-semibold text-gray-900">{{ $r[0] }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 font-mono">{{ $r[1] }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600">{{ $r[2] }}</td>
                        <td class="px-4 py-3">
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $sc[$r[3]] }}">{{ $r[3] }}</span>
                        </td>
                        <td class="px-4 py-3">
                            @if($r[5] !== 'assigned')
                            <form method="POST" action="{{ route('backend.koordinator.volunteers.status', $r[4]) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $r[5] === 'available' ? 'unavailable' : 'available' }}">
                                <button type="submit" class="text-xs font-medium text-gray-500 hover:text-teal-700">{{ $r[5] === 'available' ? 'Tandai Tidak Tersedia' : 'Aktifkan' }}</button>
                            </form>
                            @else
                            <span class="text-xs text-gray-400">Sedang bertugas</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-sm text-gray-400">Belum ada data relawan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-2.5 text-xs text-gray-400 border-t border-gray-100 flex items-center justify-between">
            <span>Menampilkan {{ $relawan->count() }} data.</span>
        </div>
    </div>
</div>

{{-- Modal Tambah Relawan --}}
<div id="modal-tambah-relawan" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4 p-6">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-base font-bold text-gray-900">Tambah Relawan</h3>
            <button onclick="document.getElementById('modal-tambah-relawan').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form method="POST" action="{{ route('backend.koordinator.volunteers.store') }}">
        @csrf
        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Nama Lengkap <span class="text-red-500">*</span></label>
                <input type="text" name="name" required maxlength="255" placeholder="Nama lengkap relawan" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Nomor HP <span class="text-red-500">*</span></label>
                <input type="tel" name="phone" required maxlength="30" placeholder="08xx-xxxx-xxxx" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Domisili</label>
                <input type="text" name="domicile" maxlength="255" placeholder="Kelurahan / Gampong" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
            </div>
            <div class="space-y-2">
                <p class="block text-sm font-medium text-gray-700">Keahlian</p>
                @forelse($skills as $skill)
                <label class="flex items-center gap-2 text-sm text-gray-600"><input type="checkbox" name="skills[]" value="{{ $skill->name }}" class="rounded border-gray-300 text-teal-600"> {{ $skill->name }}</label>
                @empty
                <p class="text-xs text-gray-400">Belum ada data keahlian. Relawan tetap dapat ditambahkan tanpa keahlian.</p>
                @endforelse
            </div>
        </div>
        <div class="flex gap-3 mt-6">
            <button onclick="document.getElementById('modal-tambah-relawan').classList.add('hidden')"
                    class="flex-1 border border-gray-200 text-gray-700 text-sm font-semibold py-2.5 rounded-xl hover:bg-gray-50">Batal</button>
            <button type="submit"
                    class="flex-1 bg-teal-600 hover:bg-teal-700 text-white text-sm font-bold py-2.5 rounded-xl">Simpan</button>
        </div>
        </form>
    </div>
</div>
@endsection
