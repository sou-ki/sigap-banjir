@extends('layouts.koordinator')
@section('title', 'Kebutuhan Relawan')

@section('content')
<div class="p-5">
    <div class="mb-5 flex items-start justify-between gap-3">
        <div>
        <h2 class="text-xl font-extrabold text-gray-900">Kebutuhan Relawan</h2>
        <p class="text-sm text-gray-500">Kebutuhan yang bersumber dari kejadian, evakuasi, dan pengungsian.</p>
        </div>
        <button type="button" onclick="document.getElementById('modal-kebutuhan-relawan').classList.remove('hidden')" class="bg-teal-600 hover:bg-teal-700 text-white text-sm font-bold px-4 py-2.5 rounded-xl">+ Tambah Kebutuhan</button>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        @foreach(['ID','Kebutuhan','Lokasi','Keahlian','Terpenuhi','Prioritas','Aksi'] as $h)
                        <th class="text-left px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wide">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($rows as $r)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-xs font-mono text-gray-500">{{ $r[0] }}</td>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-gray-900 text-sm">{{ $r[1] }}</p>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-600 flex items-center gap-1">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 text-gray-400 flex-shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"/></svg>
                            {{ $r[2] }}
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-600">{{ $r[3] }}</td>
                        <td class="px-4 py-3">
                            @php [$filled,$total] = explode('/',$r[4]); @endphp
                            <div class="flex items-center gap-2">
                                <div class="w-16 h-1.5 bg-gray-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-teal-500 rounded-full" style="width:{{ $total>0?round(($filled/$total)*100):0 }}%"></div>
                                </div>
                                <span class="text-xs text-gray-500">{{ $r[4] }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full
                                {{ $r[6]==='red' ? 'bg-red-100 text-red-700' : ($r[6]==='orange' ? 'bg-orange-100 text-orange-700' : 'bg-yellow-100 text-yellow-700') }}">
                                {{ $r[5] }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <a href="{{ route('koordinator.alokasi-relawan', ['need_id' => $r[7]]) }}" class="text-xs font-semibold text-white bg-teal-600 hover:bg-teal-700 px-3 py-1.5 rounded-lg transition-colors">Alokasikan</a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-sm text-gray-400">Belum ada kebutuhan relawan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-2.5 text-xs text-gray-400 border-t border-gray-100">Menampilkan {{ $rows->count() }} data.</div>
    </div>
</div>

<div id="modal-kebutuhan-relawan" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg mx-4 p-6 max-h-screen overflow-y-auto">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-base font-bold text-gray-900">Tambah Kebutuhan Relawan</h3>
            <button type="button" onclick="document.getElementById('modal-kebutuhan-relawan').classList.add('hidden')" class="text-gray-400">✕</button>
        </div>
        <form method="POST" action="{{ route('backend.koordinator.volunteer-needs.store') }}" class="space-y-4">
            @csrf
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Nama Kebutuhan</label><input name="title" required maxlength="255" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Lokasi</label><input name="location" required maxlength="255" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Kebutuhan Relawan</label><input name="volunteers_required" type="number" min="1" max="10000" required class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Prioritas</label><select name="priority" required class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm bg-white"><option value="medium">Sedang</option><option value="high">Tinggi</option><option value="urgent">Mendesak</option><option value="low">Rendah</option></select></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Pengungsian</label><select name="shelter_id" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm bg-white"><option value="">Tidak terkait</option>@foreach($shelters as $shelter)<option value="{{ $shelter->id }}">{{ $shelter->name }}</option>@endforeach</select></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Kejadian</label><select name="flood_report_id" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm bg-white"><option value="">Tidak terkait</option>@foreach($reports as $report)<option value="{{ $report->id }}">{{ $report->report_number }}</option>@endforeach</select></div>
            </div>
            <div>
                <p class="block text-sm font-medium text-gray-700 mb-1">Keahlian yang dibutuhkan</p>
                <div class="grid grid-cols-2 gap-2">@foreach($skills as $skill)<label class="flex items-center gap-2 text-sm text-gray-600"><input type="checkbox" name="required_skills[]" value="{{ $skill->name }}" class="rounded border-gray-300 text-teal-600">{{ $skill->name }}</label>@endforeach</div>
            </div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label><textarea name="description" maxlength="5000" rows="3" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm"></textarea></div>
            <div class="flex gap-3 pt-2">
                <button type="button" onclick="document.getElementById('modal-kebutuhan-relawan').classList.add('hidden')" class="flex-1 border border-gray-200 text-gray-700 text-sm font-semibold py-2.5 rounded-xl">Batal</button>
                <button type="submit" class="flex-1 bg-teal-600 text-white text-sm font-bold py-2.5 rounded-xl">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection
