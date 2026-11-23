@extends('layouts.petugas')
@section('title', 'Kondisi Jalan')

@push('styles')
<style>#jalan-map{height:320px}</style>
@endpush

@section('content')
@php
    $initialRoadStatus = match ($selectedRoad?->access_status) {
        'open' => 'Dapat Dilalui',
        'limited' => 'Terbatas',
        'closed' => 'Tidak Dapat Dilalui',
        'unknown' => 'Belum Diketahui',
        default => 'Pilih ruas jalan',
    };
    $initialRoadColor = match ($selectedRoad?->access_status) {
        'open' => 'green',
        'limited' => 'yellow',
        'closed' => 'red',
        default => 'gray',
    };
    $initialRoadBadge = ['green'=>'bg-green-100 text-green-700','yellow'=>'bg-yellow-100 text-yellow-700','red'=>'bg-red-100 text-red-700','gray'=>'bg-gray-100 text-gray-600'];
@endphp
<div class="p-5">
    <div class="mb-4">
        <h2 class="text-xl font-extrabold text-gray-900">Kondisi Jalan</h2>
        <p class="text-sm text-gray-500">Perbarui status kesejalanan. Perubahan langsung mempengaruhi peta dan perhitungan rute evakuasi.</p>
        <button type="button" onclick="openTambahJalan()" class="mt-3 inline-flex items-center gap-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-4 py-2 rounded-lg">+ Tambah Jalur Jalan</button>
    </div>

    <div class="flex gap-4">
        {{-- Map --}}
        <div class="flex-1 bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="absolute top-3 left-3 z-20 inline-flex items-center gap-1 bg-yellow-50 border border-yellow-200 text-yellow-700 text-xs font-medium px-2.5 py-1 rounded-lg relative">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" viewBox="0 0 24 24" fill="currentColor"><path d="M12 5.99L19.53 19H4.47L12 5.99M12 2L1 21h22L12 2zm1 14h-2v2h2v-2zm0-6h-2v4h2v-4z"/></svg>
                Peta jalan Kota Lhokseumawe
            </div>
            <div id="jalan-map"></div>

            {{-- Table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-gray-50 border-t border-gray-100">
                        <tr>
                            <th class="text-left px-4 py-2.5 font-bold text-gray-500 uppercase tracking-wide">Ruas Jalan</th>
                            <th class="text-left px-4 py-2.5 font-bold text-gray-500 uppercase tracking-wide">Status</th>
                            <th class="text-left px-4 py-2.5 font-bold text-gray-500 uppercase tracking-wide">Catatan</th>
                            <th class="text-left px-4 py-2.5 font-bold text-gray-500 uppercase tracking-wide">Diperbarui</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @php $jc = ['green'=>'bg-green-100 text-green-700','yellow'=>'bg-yellow-100 text-yellow-700','red'=>'bg-red-100 text-red-700','gray'=>'bg-gray-100 text-gray-600']; @endphp
                        @foreach($jalan as $j)
                        <tr class="road-row hover:bg-gray-50 cursor-pointer"
                            data-road-id="{{ $j[5] }}" data-name="{{ $j[0] }}" data-status="{{ $j[1] }}"
                            data-status-code="{{ $j[6] }}" data-time="{{ $j[4] }}" data-color="{{ $j[2] }}"
                            data-notes="{{ $j[3] }}">
                            <td class="px-4 py-2.5 font-semibold text-blue-700">{{ $j[0] }}</td>
                            <td class="px-4 py-2.5"><span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $jc[$j[2]] }}">{{ $j[1] }}</span></td>
                            <td class="px-4 py-2.5 text-gray-500 max-w-xs truncate">{{ $j[3] }}</td>
                            <td class="px-4 py-2.5 text-gray-400">{{ $j[4] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="px-4 py-3 text-xs text-gray-400 border-t border-gray-100">Menampilkan {{ $jalan->count() }} data.</div>
            </div>
        </div>

        {{-- Edit panel --}}
        <div id="jalan-panel" class="w-72 flex-shrink-0 bg-white rounded-xl border border-gray-100 shadow-sm p-5 space-y-4">
            <form id="jalan-update-form" method="POST" action="{{ route('backend.petugas.roads.update', ['roadCondition' => $selectedRoad?->id ?? 0]) }}" class="space-y-4">
                @csrf
                @method('PATCH')
            <div>
                <p class="text-sm font-bold text-gray-900" id="jalan-name">{{ $selectedRoad?->road_name ?? 'Pilih ruas jalan' }}</p>
                <span id="jalan-badge" class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $initialRoadBadge[$initialRoadColor] }} mt-1 inline-block">{{ $initialRoadStatus }}</span>
            </div>
            <div>
                <p class="text-xs font-bold text-gray-700 mb-2">Ubah Status Akses</p>
                <div class="space-y-2" id="status-radios">
                    @foreach([['Dapat Dilalui','open'],['Terbatas','limited'],['Tidak Dapat Dilalui','closed'],['Belum Diketahui','unknown']] as $opt)
                    <label class="flex items-center gap-2.5 cursor-pointer px-3 py-2.5 rounded-lg border border-gray-200 hover:border-blue-300 hover:bg-blue-50 transition-colors {{ $selectedRoad?->access_status === $opt[1] ? 'border-blue-400 bg-blue-50' : '' }}">
                        <input type="radio" name="access_status" value="{{ $opt[1] }}" {{ $selectedRoad?->access_status === $opt[1] ? 'checked' : '' }} {{ $selectedRoad ? 'required' : 'disabled' }} class="text-blue-600">
                        <span class="text-sm text-gray-700">{{ $opt[0] }}</span>
                    </label>
                    @endforeach
                </div>
            </div>
            <div>
                <p class="text-xs font-bold text-gray-700 mb-1.5">Catatan Pendukung</p>
                <textarea rows="3" id="jalan-catatan" name="notes" maxlength="5000" placeholder="Contoh: tinggi genangan, area kendaraan yang dapat melintas..." class="w-full text-xs border border-gray-200 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ $selectedRoad?->notes }}</textarea>
            </div>
            <button type="submit" {{ $selectedRoad ? '' : 'disabled' }} class="w-full bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-bold py-2.5 rounded-xl transition-colors">Simpan Perubahan</button>
            </form>
        </div>
    </div>
</div>

{{-- Tambah Jalur Jalan --}}
<div id="tambah-jalan-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl mx-4 p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-base font-bold text-gray-900">Tambah Jalur Jalan</h3>
                <p class="text-xs text-gray-500 mt-1">Klik titik pada peta untuk membentuk jalur. Klik terakhir pada titik yang sama dapat menjadi titik akhir.</p>
            </div>
            <button type="button" onclick="closeTambahJalan()" class="text-gray-400 hover:text-gray-600">✕</button>
        </div>
        <form method="POST" action="{{ route('backend.petugas.roads.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Nama Ruas Jalan</label>
                    <input name="road_name" type="text" required maxlength="255" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Status Akses</label>
                    <select name="access_status" required class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm bg-white">
                        <option value="open">Dapat Dilalui</option>
                        <option value="limited">Terbatas</option>
                        <option value="closed">Tidak Dapat Dilalui</option>
                        <option value="unknown">Belum Diketahui</option>
                    </select>
                </div>
            </div>
            <div>
                <div id="tambah-jalan-map" class="h-72 rounded-xl border border-gray-200"></div>
                <input type="hidden" id="tambah-jalan-coordinates">
                <p id="jalan-point-count" class="text-xs text-gray-400 mt-2">Belum ada titik jalur.</p>
                <button type="button" onclick="resetTambahJalan()" class="mt-2 text-xs font-semibold text-blue-600 hover:underline">Ulang pilih titik</button>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Catatan</label>
                <textarea name="notes" rows="2" maxlength="5000" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm"></textarea>
            </div>
            <div class="flex gap-3">
                <button type="button" onclick="closeTambahJalan()" class="flex-1 border border-gray-200 text-gray-700 text-sm font-semibold py-2.5 rounded-xl">Batal</button>
                <button type="submit" id="simpan-jalan-button" disabled class="flex-1 bg-blue-600 disabled:opacity-50 hover:bg-blue-700 text-white text-sm font-bold py-2.5 rounded-xl">Simpan Jalur</button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
let tambahJalanMap = null;
let tambahJalanPoints = [];
let tambahJalanPolyline = null;
let tambahJalanRoutePoints = [];
let tambahJalanMarkers = [];

function openTambahJalan() {
    document.getElementById('tambah-jalan-modal').classList.remove('hidden');
    setTimeout(function () {
        if (!tambahJalanMap) {
            tambahJalanMap = L.map('tambah-jalan-map',{zoomControl:true,attributionControl:false}).setView([5.1801,97.1500],13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:18}).addTo(tambahJalanMap);
            const existingRoads = @json($roadMapData);
            const roadColors = {open:'#16a34a', limited:'#f97316', closed:'#dc2626', unknown:'#9ca3af'};
            existingRoads.forEach(function (road) {
                if (road.coordinates.length > 1) {
                    L.polyline(road.coordinates,{color:roadColors[road.status] || roadColors.unknown,weight:4,opacity:0.7}).addTo(tambahJalanMap);
                }
            });
            tambahJalanMap.on('click', function (event) {
                tambahJalanPoints.push([Number(event.latlng.lat.toFixed(7)), Number(event.latlng.lng.toFixed(7))]);
                if (tambahJalanPolyline) tambahJalanMap.removeLayer(tambahJalanPolyline);
                tambahJalanMarkers.push(L.circleMarker(event.latlng,{radius:5,fillColor:'#2563eb',color:'#fff',weight:1,fillOpacity:1}).addTo(tambahJalanMap));
                if (tambahJalanPoints.length >= 2) {
                    const coordinates=tambahJalanPoints.map(point=>point[1]+','+point[0]).join(';');
                    document.getElementById('jalan-point-count').textContent='Mengikuti ruas jalan pada peta...';
                    document.getElementById('simpan-jalan-button').disabled=true;
                    fetch('https://router.project-osrm.org/route/v1/driving/'+coordinates+'?alternatives=false&steps=false&geometries=geojson&overview=full')
                        .then(function(response){ if(!response.ok) throw new Error('Layanan peta tidak tersedia'); return response.json(); })
                        .then(function(data){
                            if(data.code!=='Ok'||!data.routes?.length) throw new Error('Jalur jalan tidak ditemukan');
                            tambahJalanRoutePoints=data.routes[0].geometry.coordinates.map(point=>[point[1],point[0]]);
                            tambahJalanPolyline=L.polyline(tambahJalanRoutePoints,{color:'#2563eb',weight:5}).addTo(tambahJalanMap);
                            document.getElementById('jalan-point-count').textContent=tambahJalanRoutePoints.length+' titik mengikuti jalan dipilih.';
                            document.getElementById('simpan-jalan-button').disabled=false;
                        })
                        .catch(function(error){
                            tambahJalanRoutePoints=[];
                            document.getElementById('jalan-point-count').textContent=error.message;
                            document.getElementById('simpan-jalan-button').disabled=true;
                        });
                } else {
                    document.getElementById('jalan-point-count').textContent='Pilih titik kedua untuk membentuk jalur jalan.';
                }
            });
        } else {
            tambahJalanMap.invalidateSize();
        }
    }, 200);
}

function closeTambahJalan() {
    document.getElementById('tambah-jalan-modal').classList.add('hidden');
}

function resetTambahJalan() {
    tambahJalanPoints=[];
    tambahJalanRoutePoints=[];
    if(tambahJalanPolyline) tambahJalanMap.removeLayer(tambahJalanPolyline);
    tambahJalanPolyline=null;
    tambahJalanMarkers.forEach(marker=>tambahJalanMap.removeLayer(marker));
    tambahJalanMarkers=[];
    document.getElementById('jalan-point-count').textContent='Belum ada titik jalur.';
    document.getElementById('simpan-jalan-button').disabled=true;
}

const tambahJalanForm = document.querySelector('#tambah-jalan-modal form');
tambahJalanForm.addEventListener('submit', function (event) {
    if (tambahJalanRoutePoints.length < 2) {
        event.preventDefault();
        return;
    }
    tambahJalanForm.querySelectorAll('[name^="coordinates["]').forEach(function (input) { input.remove(); });
    tambahJalanRoutePoints.forEach(function (point, index) {
        [['0', point[0]], ['1', point[1]]].forEach(function ([axis, value]) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'coordinates[' + index + '][' + axis + ']';
            input.value = value;
            tambahJalanForm.appendChild(input);
        });
    });
});

document.addEventListener('DOMContentLoaded', function() {
    const map = L.map('jalan-map',{zoomControl:false,attributionControl:false}).setView([5.1801,97.1500],13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:18}).addTo(map);
    L.control.zoom({position:'topright'}).addTo(map);
    const roads = @json($roadMapData);
    const roadColors = {open:'#16a34a', limited:'#f97316', closed:'#dc2626', unknown:'#9ca3af'};
    roads.forEach(function(road) {
        const points = road.coordinates;
        if (points.length > 1) {
            L.polyline(points, {color:roadColors[road.status] || roadColors.unknown, weight:4}).addTo(map);
        } else if (points.length === 1) {
            L.circleMarker(points[0], {radius:8, fillColor:roadColors[road.status] || roadColors.unknown, color:'#fff', weight:2, fillOpacity:1}).addTo(map);
        }
    });
    const si=L.divIcon({html:'<div style="background:#16a34a;width:18px;height:18px;border-radius:50%;border:2px solid #fff;display:flex;align-items:center;justify-content:center;"><svg width="9" height="9" viewBox="0 0 24 24" fill="white"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg></div>',className:'',iconSize:[18,18],iconAnchor:[9,9]});
    [[5.182,97.142],[5.170,97.150],[5.195,97.165]].forEach(s=>L.marker(s,{icon:si}).addTo(map));
});
document.querySelectorAll('.road-row').forEach(function (row) {
    row.addEventListener('click', function () {
        selectJalan(row.dataset.roadId, row.dataset.name, row.dataset.status, row.dataset.statusCode, row.dataset.time, row.dataset.color, row.dataset.notes);
    });
});
function selectJalan(id, name, status, statusCode, time, color, notes) {
    document.getElementById('jalan-name').textContent = name;
    const colors = {'green':'bg-green-100 text-green-700','yellow':'bg-yellow-100 text-yellow-700','red':'bg-red-100 text-red-700','gray':'bg-gray-100 text-gray-600'};
    const badge = document.getElementById('jalan-badge');
    badge.className = 'text-xs font-semibold px-2 py-0.5 rounded-full mt-1 inline-block ' + colors[color];
    badge.textContent = status;
    document.querySelectorAll('#status-radios label').forEach(l => {
        l.classList.toggle('border-blue-400', l.querySelector('input').value === statusCode);
        l.classList.toggle('bg-blue-50', l.querySelector('input').value === statusCode);
        l.querySelector('input').checked = l.querySelector('input').value === statusCode;
    });
    document.getElementById('jalan-catatan').value = notes === '-' ? '' : notes;
    document.getElementById('jalan-update-form').action = document.getElementById('jalan-update-form').action.replace(/\/\d+$/, '/' + id);
}
</script>
@endpush
