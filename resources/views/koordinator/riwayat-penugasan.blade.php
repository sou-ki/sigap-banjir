@extends('layouts.koordinator')
@section('title', 'Riwayat Penugasan')

@section('content')
<div class="p-5">
    <div class="flex items-start justify-between mb-5 flex-wrap gap-3">
        <div>
            <h2 class="text-xl font-extrabold text-gray-900">Riwayat Penugasan</h2>
            <p class="text-sm text-gray-500">Seluruh penugasan tim relawan yang sudah selesai atau dibatalkan.</p>
        </div>
        <form method="GET" action="{{ route('koordinator.riwayat-penugasan') }}" class="flex gap-2">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari relawan atau lokasi..."
                   class="text-sm border border-gray-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-teal-500 w-56">
            <select name="status" class="text-sm border border-gray-200 rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
                <option value="">Semua status</option>
                <option value="completed" @selected(request('status') === 'completed')>Selesai</option>
                <option value="cancelled" @selected(request('status') === 'cancelled')>Dibatalkan</option>
            </select>
            <button type="submit" class="text-sm font-semibold bg-teal-600 hover:bg-teal-700 text-white rounded-lg px-3 py-2">Cari</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        @foreach(['Nama / Tim','Lokasi Tugas','Tanggal','Status','Aksi'] as $h)
                        <th class="text-left px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wide">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($assignments as $assignment)
                    @php
                        $statusLabel = $assignment->status === 'completed' ? 'Selesai' : 'Dibatalkan';
                        $statusClass = $assignment->status === 'completed' ? 'bg-teal-100 text-teal-700' : 'bg-red-100 text-red-700';
                    @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <p class="font-semibold text-gray-900 text-sm">{{ $assignment->volunteer?->name ?? 'Relawan tidak tersedia' }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">{{ implode(', ', $assignment->need?->required_skills ?? []) ?: 'Tanpa keahlian khusus' }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="text-sm text-gray-700">{{ $assignment->need?->title ?? '-' }}</p>
                            <p class="text-xs text-gray-400 mt-0.5 flex items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"/></svg>
                                {{ $assignment->need?->location ?? '-' }}
                            </p>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-500">{{ ($assignment->completed_at ?? $assignment->assigned_at)?->format('d M Y, H:i') ?? '-' }}</td>
                        <td class="px-4 py-3">
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $statusClass }}">{{ $statusLabel }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <button type="button" onclick="openDetail(this)"
                                    data-volunteer="{{ $assignment->volunteer?->name ?? 'Relawan tidak tersedia' }}"
                                    data-task="{{ $assignment->need?->title ?? '-' }}"
                                    data-location="{{ $assignment->need?->location ?? '-' }}"
                                    data-status="{{ $statusLabel }}"
                                    data-date="{{ ($assignment->completed_at ?? $assignment->assigned_at)?->format('d M Y, H:i') ?? '-' }}"
                                    data-notes="{{ $assignment->notes ?? '-' }}"
                                    class="text-xs font-semibold text-teal-600 hover:text-teal-800 hover:underline">
                                Detail
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-gray-400">Belum ada riwayat penugasan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-2.5 text-xs text-gray-400 border-t border-gray-100 flex items-center justify-between">
            <span>Menampilkan {{ $assignments->count() }} data</span>
        </div>
    </div>
</div>

{{-- Detail Modal --}}
<div id="detail-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-gray-900" id="detail-title">Detail Penugasan</h3>
            <button onclick="document.getElementById('detail-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Progress steps --}}
        <div class="flex items-center mb-5">
            @foreach(['Ditugaskan','Menuju Lokasi','Berlangsung','Selesai'] as $i => $step)
            <div class="flex flex-col items-center flex-1">
                <div class="w-7 h-7 rounded-full bg-teal-500 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                </div>
                <p class="text-xs text-gray-500 text-center mt-1 leading-tight">{{ $step }}</p>
            </div>
            @if($loop->index < 3)
            <div class="h-0.5 bg-teal-300 flex-1 -mt-4 mx-1"></div>
            @endif
            @endforeach
        </div>

        <div class="space-y-2 text-sm">
            <div class="flex items-start gap-2 text-xs text-gray-600">
                <span class="w-2 h-2 rounded-full bg-teal-500 mt-1 flex-shrink-0"></span>
                <div>
                    <p class="font-semibold text-gray-800" id="detail-task">Tugas relawan</p>
                    <p class="text-gray-400" id="detail-location">Lokasi penugasan</p>
                </div>
            </div>
            <div class="flex items-start gap-2 text-xs text-gray-600">
                <span class="w-2 h-2 rounded-full bg-teal-500 mt-1 flex-shrink-0"></span>
                <div>
                    <p class="font-semibold text-gray-800" id="detail-status">Status penugasan</p>
                    <p class="text-gray-400" id="detail-date">Tanggal penugasan</p>
                </div>
            </div>
        </div>

        <button onclick="document.getElementById('detail-modal').classList.add('hidden')"
                class="mt-5 w-full border border-gray-200 text-gray-700 text-sm font-semibold py-2.5 rounded-xl hover:bg-gray-50">
            Tutup
        </button>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openDetail(button) {
    document.getElementById('detail-title').textContent = 'Detail — ' + button.dataset.volunteer;
    document.getElementById('detail-task').textContent = button.dataset.task;
    document.getElementById('detail-location').textContent = button.dataset.location;
    document.getElementById('detail-status').textContent = button.dataset.status;
    document.getElementById('detail-date').textContent = button.dataset.date;
    document.getElementById('detail-modal').classList.remove('hidden');
}
</script>
@endpush
