@extends('layouts.petugas')
@section('title', 'Rute Evakuasi')
{{-- Reuse dashboard rute evakuasi style --}}

@push('styles')
<style>#petugas-rute-map{height:500px}.suggest-list{position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid #e5e7eb;border-top:none;border-radius:0 0 8px 8px;z-index:50;box-shadow:0 4px 12px rgba(0,0,0,.1);max-height:200px;overflow-y:auto}.suggest-item{padding:10px 14px;font-size:12px;cursor:pointer}.suggest-item:hover,.suggest-item.active{background:#eff6ff;color:#1d4ed8}</style>
@endpush

@section('content')
<div class="p-5">
    <div class="flex items-start justify-between mb-4 flex-wrap gap-3">
        <div>
            <h2 class="text-xl font-extrabold text-gray-900">Rute Evakuasi</h2>
            <p class="text-sm text-gray-500">Rencanakan satu jalur menuju pengungsian berdasarkan kondisi jalan yang dilaporkan.</p>
        </div>
    </div>

    <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-4 flex items-start gap-3 mb-5">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-yellow-600 mt-0.5 flex-shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
        <div>
            <p class="text-sm font-semibold text-yellow-800">Rute ini merupakan informasi pendukung dan perlu dikonfirmasi oleh petugas. Kondisi jalan dapat berubah sewaktu-waktu.</p>
            <p class="text-xs text-yellow-700 mt-0.5">Hasil perhitungan di bawah adalah simulasi dan tidak menjamin keselamatan rute.</p>
        </div>
    </div>

    <div class="flex gap-4">
        <div class="w-64 flex-shrink-0 bg-white rounded-xl border border-gray-100 shadow-sm p-4 space-y-4">
            <div class="relative">
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Lokasi Awal</label>
                <select id="p-awal" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white">
                    @foreach($originOptions as $origin)
                    <option value="{{ $origin['name'] }}" data-lat="{{ $origin['lat'] }}" data-lng="{{ $origin['lng'] }}" @selected($loop->first)>{{ $origin['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="relative">
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Tujuan Pengungsian</label>
                <select id="p-tujuan" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white">
                    @forelse($shelters as $shelter)
                    <option value="{{ $shelter->id }}" data-lat="{{ $shelter->latitude }}" data-lng="{{ $shelter->longitude }}" data-name="{{ $shelter->name }}" data-address="{{ $shelter->address }}" data-sisa="{{ max(0, $shelter->capacity - $shelter->occupant_count) }}">{{ $shelter->name }} (sisa {{ max(0, $shelter->capacity - $shelter->occupant_count) }})</option>
                    @empty
                    <option value="" data-lat="5.182" data-lng="97.142" data-name="GOR Kota Lhokseumawe" data-address="Lokasi pengungsian" data-sisa="0">GOR Kota Lhokseumawe</option>
                    @endforelse
                </select>
            </div>
            <button type="button" id="pilih-titik-button" onclick="aktifkanPilihTitikP()" class="flex items-center gap-2 text-sm font-medium text-blue-600 border border-blue-200 rounded-lg px-3 py-2 w-full justify-center hover:bg-blue-50">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5S10.62 6.5 12 6.5s2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
                Pilih Titik pada Peta
            </button>
            <button onclick="cariRuteP()" class="flex items-center gap-2 text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg px-3 py-2.5 w-full justify-center">
                🔍 Cari Rute
            </button>
            <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer"><input type="checkbox" checked class="w-4 h-4 rounded"> Tampilkan Alternatif</label>
            <div id="rute-result-p" class="hidden bg-blue-50 border border-blue-100 rounded-xl p-3 text-xs">
                <p class="font-bold text-blue-800 mb-1">Rute A – Disarankan <span class="text-green-600 ml-1">Ditempuh</span></p>
                <p class="text-blue-700">≈ 2.7 km · ≈ 7 menit</p>
                <p class="text-green-600 mt-1">✓ Dapat Dilalui</p>
                <p class="text-gray-500 mt-1">Via Jl. Merdeka</p>
                <p class="text-gray-400">Tidak ada kondisi jalan yang diperlukan</p>
                <div class="border-t border-blue-100 pt-2 mt-2">
                    <p class="font-semibold text-blue-800">Tujuan: GOR Kota Lhokseumawe</p>
                    <p class="text-gray-500">Jl. Merdeka Barat, Kec. Banda Sakti · sisa kapasitas 188 orang.</p>
                </div>
            </div>
        </div>

        <div class="flex-1 rounded-xl border border-gray-200 overflow-hidden relative">
            <div class="absolute top-3 left-3 z-20 inline-flex items-center gap-1.5 bg-yellow-50 border border-yellow-200 text-yellow-700 text-xs font-medium px-3 py-1.5 rounded-lg">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M12 5.99L19.53 19H4.47L12 5.99M12 2L1 21h22L12 2zm1 14h-2v2h2v-2zm0-6h-2v4h2v-4z"/></svg>
                Peta rute Kota Lhokseumawe
            </div>
            <div id="petugas-rute-map"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let petugasRuteMap, petugasRouteLine;
let pilihTitikP = false;
let titikAwalCustom = null;
const routeRoads = @json($roads);
const shelterMarkers = @json($shelters->map(fn ($shelter) => [(float) $shelter->latitude, (float) $shelter->longitude])->values());
const originCoordinates = (function () {
    const map = {};
    document.querySelectorAll('#p-awal option').forEach(function (option) {
        const lat = Number(option.dataset.lat);
        const lng = Number(option.dataset.lng);
        if (Number.isFinite(lat) && Number.isFinite(lng)) {
            map[option.value] = [lat, lng];
        }
    });
    return map;
})();
function haversine(a,b) {
    const R=6371, dLat=(b[0]-a[0])*Math.PI/180, dLng=(b[1]-a[1])*Math.PI/180;
    const q=Math.sin(dLat/2)**2+Math.cos(a[0]*Math.PI/180)*Math.cos(b[0]*Math.PI/180)*Math.sin(dLng/2)**2;
    return R*2*Math.atan2(Math.sqrt(q),Math.sqrt(1-q));
}

function segmentIntersects(a,b,c,d) {
    const cross=(p,q,r)=>((q[0]-p[0])*(r[1]-p[1])-((q[1]-p[1])*(r[0]-p[0])));
    const abC=cross(a,b,c), abD=cross(a,b,d), cdA=cross(c,d,a), cdB=cross(c,d,b);
    return ((abC>=0&&abD<=0)||(abC<=0&&abD>=0))&&((cdA>=0&&cdB<=0)||(cdA<=0&&cdB>=0));
}

function routeAvoidsClosedRoad(route) {
    const closed=routeRoads.filter(road=>road.status==='closed');
    if(closed.length===0) return true;
    for(let i=1;i<route.length;i++) {
        for(const road of closed) {
            for(let j=1;j<road.coordinates.length;j++) {
                if(segmentIntersects(route[i-1],route[i],road.coordinates[j-1],road.coordinates[j])) return false;
            }
        }
    }
    return true;
}

async function fetchRoadRoute(points) {
    if(points.length<2) throw new Error('Minimal dua titik diperlukan.');
    const coordinates=points.map(point=>point[1]+','+point[0]).join(';');
    const response=await fetch('https://router.project-osrm.org/route/v1/driving/'+coordinates+'?alternatives=true&steps=false&geometries=geojson&overview=full');
    if(!response.ok) throw new Error('Layanan pencarian rute tidak dapat dihubungi.');
    const data=await response.json();
    if(data.code!=='Ok'||!data.routes?.length) throw new Error('Rute jalan tidak ditemukan.');
    const routes=data.routes.map(route=>route.geometry.coordinates.map(point=>[point[1],point[0]]));
    const safeRoutes=routes.filter(routeAvoidsClosedRoad);
    const route=(safeRoutes.length?safeRoutes:routes)[0];
    const distance=route.reduce((sum,point,index)=>index?sum+haversine(route[index-1],point):0,0);
    return {route, distance, duration:distance*3};
}
document.addEventListener('DOMContentLoaded', function() {
    petugasRuteMap = L.map('petugas-rute-map',{zoomControl:false,attributionControl:false}).setView([5.1801,97.1500],13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:18}).addTo(petugasRuteMap);
    L.control.zoom({position:'topright'}).addTo(petugasRuteMap);
    const awalIc=L.divIcon({html:'<div style="background:#2563eb;padding:3px 8px;border-radius:9999px;color:#fff;font-size:10px;font-weight:700;white-space:nowrap;box-shadow:0 1px 4px rgba(0,0,0,.3)">Awal</div>',className:'',iconAnchor:[24,10]});
    const firstOrigin=document.getElementById('p-awal').selectedOptions[0];
    const awalPoint=[Number(firstOrigin?.dataset.lat||5.183),Number(firstOrigin?.dataset.lng||97.148)];
    L.marker(awalPoint,{icon:awalIc}).addTo(petugasRuteMap);
    L.circleMarker(awalPoint,{radius:10,fillColor:'#2563eb',color:'#fff',weight:2,fillOpacity:1}).addTo(petugasRuteMap);
    const firstShelter = document.getElementById('p-tujuan').selectedOptions[0];
    if(firstShelter) {
        const shelterPoint=[Number(firstShelter.dataset.lat||5.182),Number(firstShelter.dataset.lng||97.142)];
        const tujuanIc=L.divIcon({html:'<div style="background:#16a34a;padding:3px 8px;border-radius:9999px;color:#fff;font-size:10px;font-weight:700;white-space:nowrap;box-shadow:0 1px 4px rgba(0,0,0,.3)">Tujuan</div>',className:'',iconAnchor:[28,10]});
        L.marker(shelterPoint,{icon:tujuanIc}).addTo(petugasRuteMap);
    }
    const roadColors={open:'#16a34a',limited:'#f97316',closed:'#dc2626',unknown:'#9ca3af'};
    routeRoads.forEach(function(road){
        if(road.coordinates.length>1) L.polyline(road.coordinates,{color:roadColors[road.status]||roadColors.unknown,weight:5,opacity:0.8}).addTo(petugasRuteMap);
    });
    const si=L.divIcon({html:'<div style="background:#16a34a;width:20px;height:20px;border-radius:50%;border:2px solid #fff;display:flex;align-items:center;justify-content:center;"><svg width="10" height="10" viewBox="0 0 24 24" fill="white"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg></div>',className:'',iconSize:[20,20],iconAnchor:[10,10]});
    shelterMarkers.forEach(s=>L.marker(s,{icon:si}).addTo(petugasRuteMap));
});
function showSugP(id){document.getElementById(id+'-sug-p').classList.remove('hidden');}
function hideSugP(id,d){setTimeout(()=>document.getElementById(id+'-sug-p').classList.add('hidden'),d);}
function aktifkanPilihTitikP(){
    pilihTitikP=true;
    const button=document.getElementById('pilih-titik-button');
    button.textContent='Klik titik awal pada peta';
    petugasRuteMap.once('click',function(event){
        titikAwalCustom=[Number(event.latlng.lat.toFixed(7)),Number(event.latlng.lng.toFixed(7))];
        L.circleMarker(event.latlng,{radius:8,fillColor:'#2563eb',color:'#fff',weight:2,fillOpacity:1}).addTo(petugasRuteMap).bindPopup('Titik awal pilihan');
        button.textContent='Titik awal dipilih';
        pilihTitikP=false;
    });
}
async function cariRuteP(){
    if(petugasRouteLine)petugasRuteMap.removeLayer(petugasRouteLine);
    const start=titikAwalCustom || originCoordinates[document.getElementById('p-awal').value] || originCoordinates['Mon Geudong'];
    const shelter=document.getElementById('p-tujuan').selectedOptions[0];
    const end=[Number(shelter?.dataset.lat||5.182),Number(shelter?.dataset.lng||97.142)];
    const result=document.getElementById('rute-result-p');
    result.classList.remove('hidden');
    result.innerHTML='<p class="text-blue-700">Mencari rute berdasarkan jalan yang tersedia...</p>';
    try {
        const found=await fetchRoadRoute([start,end]);
        petugasRouteLine=L.polyline(found.route,{color:'#2563eb',weight:5,opacity:0.9}).addTo(petugasRuteMap);
        petugasRuteMap.fitBounds(L.latLngBounds(found.route),{padding:[30,30]});
        const distance=found.distance;
        const duration=found.duration;
    const shelterName=shelter?.dataset.name||'Lokasi Pengungsian';
    const address=shelter?.dataset.address||'Kota Lhokseumawe';
    const sisa=shelter?.dataset.sisa||'0';
        result.innerHTML='<p class="font-bold text-blue-800 mb-1">Rute jalan terpilih</p>'+
            '<p class="text-blue-700">≈ '+distance.toFixed(1)+' km · ≈ '+Math.max(1,Math.round(duration))+' menit</p>'+
            '<p class="text-green-600 mt-1">✓ Mengikuti ruas jalan OpenStreetMap</p>'+
            '<div class="border-t border-blue-100 pt-2 mt-2"><p class="font-semibold text-blue-800">Tujuan: '+shelterName+'</p>'+
            '<p class="text-gray-500">'+address+' · sisa kapasitas '+sisa+' orang.</p></div>';
    } catch(error) {
        result.innerHTML='<p class="font-bold text-red-700">Rute tidak dapat dihitung</p><p class="text-red-600 mt-1">'+error.message+'</p>';
    }
}
</script>
@endpush
