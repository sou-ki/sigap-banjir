@extends('layouts.app')

@section('title', 'Permintaan Evakuasi — SIGAP Banjir Kota Lhokseumawe')

@push('styles')
<style>#evak-map{height:340px}</style>
@endpush

@section('content')
<div class="bg-white border-b border-gray-100 py-6">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-bold text-gray-900 mb-0.5">Permintaan Evakuasi</h1>
        <p class="text-sm text-gray-500">Ajukan bantuan penjemputan dan pantau statusnya.</p>
    </div>
</div>

<div class="py-8 bg-gray-50">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- Warning banner --}}
        <div class="bg-yellow-50 border border-yellow-200 rounded-xl px-4 py-3 mb-6 flex items-start gap-3">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-yellow-500 mt-0.5 flex-shrink-0" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
            </svg>
            <div>
                <p class="text-sm font-semibold text-yellow-800">Bukan layanan darurat resmi</p>
                <p class="text-xs text-yellow-700 mt-0.5">Permintaan ini diproses dalam lingkup prototipe. Dalam kondisi mengancam jiwa, hubungi layanan darurat setempat melalui kanal resmi.</p>
            </div>
        </div>

        @if ($errors->any())
        <div role="alert" class="bg-red-50 border border-red-200 rounded-xl p-4 mb-6 text-sm text-red-800">
            <p class="font-bold mb-1">Periksa kembali isian berikut:</p>
            <ul class="list-disc pl-5 space-y-0.5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
        @endif

        <form method="POST" action="{{ route('permintaan-evakuasi.store') }}">
            @csrf
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                {{-- ===== KIRI: Form ===== --}}
                <div class="space-y-5">

                    {{-- Nama --}}
                    <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
                        <div class="space-y-4">
                            <div>
                                <label for="requester_name" class="block text-sm font-medium text-gray-700 mb-1.5">
                                    Nama Pemohon <span class="text-red-500">*</span>
                                </label>
                                <input id="requester_name" name="requester_name" value="{{ old('requester_name') }}"
                                       required maxlength="150" autocomplete="name"
                                       class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('requester_name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="contact_phone" class="block text-sm font-medium text-gray-700 mb-1.5">
                                    Nomor Kontak <span class="text-red-500">*</span>
                                </label>
                                <input id="contact_phone" name="contact_phone" type="tel" value="{{ old('contact_phone') }}"
                                       required maxlength="30" autocomplete="tel" placeholder="08XXXXXXXXXX"
                                       class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <p class="mt-1 text-xs text-gray-400">Hanya terlihat oleh petugas berwenang.</p>
                                @error('contact_phone')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="pickup_address" class="block text-sm font-medium text-gray-700 mb-1.5">
                                    Lokasi Penjemputan (patokan)
                                </label>
                                <input id="pickup_address" name="pickup_address" value="{{ old('pickup_address') }}"
                                       required maxlength="255" placeholder="Rumah cat hijau dekat musala"
                                       class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('pickup_address')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label for="people_count" class="block text-sm font-medium text-gray-700 mb-1.5">
                                        Jumlah Warga <span class="text-red-500">*</span>
                                    </label>
                                    <input id="people_count" name="people_count" type="number" min="1" max="500"
                                           value="{{ old('people_count', 1) }}" required
                                           class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    @error('people_count')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="emergency_condition" class="block text-sm font-medium text-gray-700 mb-1.5">Kondisi Darurat</label>
                                    <input id="emergency_condition" name="emergency_condition"
                                           value="{{ old('emergency_condition') }}" maxlength="255" placeholder="Air masuk rumah"
                                           class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>
                            </div>

                            {{-- Kelompok rentan --}}
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Kelompok Rentan</label>
                                <div class="grid grid-cols-2 gap-y-2 gap-x-4">
                                    @foreach(['lansia'=>'Lansia','ibu_hamil'=>'Ibu hamil','sakit'=>'Sakit / butuh perawatan','anak'=>'Anak-anak','disabilitas'=>'Penyandang disabilitas'] as $val => $lbl)
                                    <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                                        <input type="checkbox" name="vulnerable_groups[]" value="{{ $val }}"
                                               @checked(in_array($val,(array)old('vulnerable_groups',[]),true))
                                               class="w-4 h-4 rounded border-gray-300 text-blue-600">
                                        {{ $lbl }}
                                    </label>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <label for="additional_information" class="block text-sm font-medium text-gray-700 mb-1.5">Keterangan Tambahan</label>
                                <textarea id="additional_information" name="additional_information" rows="3"
                                          maxlength="2000" placeholder="Informasi lain yang perlu diketahui petugas..."
                                          class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('additional_information') }}</textarea>
                            </div>
                        </div>
                    </div>

                    {{-- Persetujuan --}}
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" name="agreement" value="1" required @checked(old('agreement'))
                               class="w-4 h-4 mt-0.5 rounded border-gray-300 text-blue-600 flex-shrink-0">
                        <span class="text-sm text-gray-600">Saya menyatakan informasi ini benar dan menyetujui pemrosesan data untuk koordinasi evakuasi banjir.</span>
                    </label>
                    @error('agreement')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                {{-- ===== KANAN: Peta ===== --}}
                <div class="space-y-4">
                    <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
                        <p class="text-sm font-bold text-gray-900 mb-3 flex items-center gap-1.5">
                            Lokasi pada Peta <span class="text-red-500">*</span>
                        </p>

                        {{-- Search + Lokasi Saya --}}
                        <div class="flex gap-2 mb-3">
                            <div class="relative flex-1">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                <input id="village" name="village" value="{{ old('village') }}" required maxlength="100"
                                       placeholder="Cari gampong / kelurahan..."
                                       class="w-full border border-gray-200 rounded-lg pl-9 pr-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            <button type="button" id="locate-me"
                                    class="inline-flex items-center gap-1.5 border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold px-3 py-2 rounded-lg transition-colors whitespace-nowrap flex-shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 8c-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4-1.79-4-4-4zm8.94 3A8.994 8.994 0 0 0 13 3.06V1h-2v2.06A8.994 8.994 0 0 0 3.06 11H1v2h2.06A8.994 8.994 0 0 0 11 20.94V23h2v-2.06A8.994 8.994 0 0 0 20.94 13H23v-2h-2.06zM12 19c-3.87 0-7-3.13-7-7s3.13-7 7-7 7 3.13 7 7-3.13 7-7 7z"/>
                                </svg>
                                Lokasi Saya
                            </button>
                        </div>

                        @error('village')<p class="text-xs text-red-600 mb-2">{{ $message }}</p>@enderror

                        {{-- GPS banner --}}
                        <div id="gps-banner" class="hidden mb-3 rounded-lg px-3 py-2 text-xs font-medium" aria-live="polite"></div>

                        <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude') }}">
                        <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude') }}">

                        <div id="evak-map" class="rounded-xl border border-gray-200 overflow-hidden mb-2"></div>
                        <p class="text-xs text-gray-400">Klik peta untuk menempatkan penanda, lalu seret untuk menyesuaikan.</p>
                        @error('latitude')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    {{-- Tombol kirim --}}
                    <button type="submit"
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3.5 rounded-xl transition-colors shadow-sm flex items-center justify-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M13.49 5.48c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm-3.6 13.9l1-4.4 2.1 2v6h2v-7.5l-2.1-2 .6-3c1.3 1.5 3.3 2.5 5.5 2.5v-2c-1.9 0-3.5-1-4.3-2.4l-1-1.6c-.4-.6-1-1-1.7-1-.3 0-.5.1-.8.1l-5.2 2.2v4.7h2v-3.4l1.8-.7-1.6 8.1-4.9-1-.4 2 7 1.4z"/>
                        </svg>
                        Kirim Permintaan Evakuasi
                    </button>
                    <a href="{{ route('home') }}" class="block text-center text-sm text-gray-500 hover:text-gray-700">Batal</a>
                </div>

            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const map = L.map('evak-map').setView([5.1801, 97.1500], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '© OpenStreetMap' }).addTo(map);

    const latIn  = document.getElementById('latitude');
    const lngIn  = document.getElementById('longitude');
    const banner = document.getElementById('gps-banner');
    const btn    = document.getElementById('locate-me');
    let marker = null;

    function setMarker(latlng) {
        latIn.value = latlng.lat.toFixed(7);
        lngIn.value = latlng.lng.toFixed(7);
        if (marker) marker.setLatLng(latlng);
        else {
            marker = L.marker(latlng, { draggable: true }).addTo(map);
            marker.on('dragend', e => { const p = e.target.getLatLng(); latIn.value = p.lat.toFixed(7); lngIn.value = p.lng.toFixed(7); geocode(p); });
        }
    }

    function showBanner(type, msg) {
        const cls = { loading: 'bg-blue-50 border border-blue-200 text-blue-800', success: 'bg-green-50 border border-green-200 text-green-800', error: 'bg-red-50 border border-red-200 text-red-800' };
        banner.className = 'mb-3 rounded-lg px-3 py-2 text-xs font-medium ' + (cls[type] || '');
        banner.textContent = msg;
        banner.classList.remove('hidden');
    }

    function geocode(latlng) {
        fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' + latlng.lat + '&lon=' + latlng.lng + '&addressdetails=1&accept-language=id')
            .then(r => r.json()).then(data => {
                if (!data || !data.address) return;
                const a = data.address;
                const vil = a.village || a.suburb || a.neighbourhood || a.quarter || a.town || '';
                const adr = [a.road, a.house_number ? 'No. ' + a.house_number : ''].filter(Boolean).join(' ');
                const vEl = document.getElementById('village');
                const pEl = document.getElementById('pickup_address');
                if (vil && !vEl.value.trim()) { vEl.value = vil; vEl.classList.add('ring-2','ring-green-400'); setTimeout(() => vEl.classList.remove('ring-2','ring-green-400'), 2000); }
                if (adr && !pEl.value.trim()) { pEl.value = adr; pEl.classList.add('ring-2','ring-green-400'); setTimeout(() => pEl.classList.remove('ring-2','ring-green-400'), 2000); }
            }).catch(() => {});
    }

    btn.addEventListener('click', function () {
        if (!navigator.geolocation) { showBanner('error', 'GPS tidak tersedia. Klik peta untuk memilih lokasi.'); return; }
        const orig = btn.innerHTML;
        btn.disabled = true;
        btn.textContent = 'Mendeteksi…';
        showBanner('loading', 'Sedang mendeteksi lokasi…');
        navigator.geolocation.getCurrentPosition(
            pos => {
                const ll = L.latLng(pos.coords.latitude, pos.coords.longitude);
                setMarker(ll); map.setView(ll, 17);
                const acc = pos.coords.accuracy ? ' (±' + Math.round(pos.coords.accuracy) + ' m)' : '';
                showBanner('success', 'Lokasi terdeteksi' + acc);
                btn.disabled = false; btn.innerHTML = orig;
                geocode(ll);
            },
            err => {
                const m = { 1: 'Izin ditolak.', 2: 'GPS tidak dapat menentukan lokasi.', 3: 'Waktu habis.' };
                showBanner('error', (m[err.code] || 'Gagal.') + ' Klik peta untuk memilih.');
                btn.disabled = false; btn.innerHTML = orig;
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
        );
    });

    map.on('click', e => { setMarker(e.latlng); showBanner('success', 'Titik dipilih. Geser penanda untuk menyesuaikan.'); geocode(e.latlng); });

    if (latIn.value && lngIn.value) {
        const p = L.latLng(Number(latIn.value), Number(lngIn.value));
        setMarker(p); map.setView(p, 16);
    } else {
        btn.click();
    }
});
</script>
@endpush
