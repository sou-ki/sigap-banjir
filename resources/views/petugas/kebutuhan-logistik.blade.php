@extends('layouts.petugas')
@section('title', 'Kebutuhan Logistik')

@section('content')
<div class="p-5">
    <div class="flex items-start justify-between mb-5 flex-wrap gap-3">
        <div>
            <h2 class="text-xl font-extrabold text-gray-900">Kebutuhan Logistik</h2>
            <p class="text-sm text-gray-500">Kebutuhan masyarakat terdampak dan pengungsian, termasuk laporan koordinator relawan.</p>
        </div>
        <button onclick="document.getElementById('modal-kebutuhan').classList.remove('hidden')" class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-4 py-2 rounded-lg">+ Daftarkan Kebutuhan</button>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        @php
            $needStatusCounts = [
                'all' => $needRecords->count(),
                'unfulfilled' => $needRecords->whereIn('status', ['open', 'partially_fulfilled'])->count(),
                'fulfilled' => $needRecords->where('status', 'fulfilled')->count(),
                'cancelled' => $needRecords->where('status', 'cancelled')->count(),
            ];
        @endphp
        <div class="flex gap-1 px-4 py-3 border-b border-gray-100 overflow-x-auto">
            @foreach(['all' => 'Semua', 'unfulfilled' => 'Belum Terpenuhi', 'fulfilled' => 'Terpenuhi', 'cancelled' => 'Dibatalkan'] as $filter => $label)
            <button type="button" data-need-status="{{ $filter }}" aria-pressed="{{ $filter === 'all' ? 'true' : 'false' }}" class="need-status-filter text-xs {{ $filter === 'all' ? 'font-semibold bg-gray-900 text-white' : 'font-medium bg-gray-100 text-gray-600 hover:bg-gray-200' }} px-3 py-1.5 rounded-lg whitespace-nowrap">{{ $label }} {{ $needStatusCounts[$filter] }}</button>
            @endforeach
        </div>
        <div class="flex items-center gap-3 px-4 py-3 border-b border-gray-100 flex-wrap">
            <div class="relative flex-1 min-w-36">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-gray-400 absolute left-2.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input id="need-search" type="search" placeholder="Cari kode, lokasi, atau barang..." class="text-xs border border-gray-200 rounded-lg pl-8 pr-3 py-2 w-full focus:outline-none focus:ring-1 focus:ring-blue-500">
            </div>
            <select id="need-location-filter" aria-label="Filter lokasi" class="text-xs border border-gray-200 rounded-lg px-3 py-2 bg-white"><option value="">Semua lokasi</option>@foreach($needRecords->pluck('location')->filter()->unique()->sort() as $location)<option value="{{ $location }}">{{ $location }}</option>@endforeach</select>
            <select id="need-category-filter" aria-label="Filter kategori" class="text-xs border border-gray-200 rounded-lg px-3 py-2 bg-white"><option value="">Semua kategori</option>@foreach($needRecords->pluck('category')->filter()->unique()->sort() as $category)<option value="{{ $category }}">{{ $category }}</option>@endforeach</select>
            <select id="need-urgency-filter" aria-label="Filter prioritas" class="text-xs border border-gray-200 rounded-lg px-3 py-2 bg-white"><option value="">Semua prioritas</option><option value="urgent">Mendesak</option><option value="high">Tinggi</option><option value="medium">Sedang</option><option value="low">Rendah</option></select>
            <select id="need-state-filter" aria-label="Filter status" class="text-xs border border-gray-200 rounded-lg px-3 py-2 bg-white"><option value="">Semua status</option><option value="open">Belum terpenuhi</option><option value="partially_fulfilled">Sebagian terpenuhi</option><option value="fulfilled">Terpenuhi</option><option value="cancelled">Dibatalkan</option></select>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>@foreach(['Kode','Lokasi','Referensi Banjir','Jenis Bantuan','Dibutuhkan','Terpenuhi','Sisa','Prioritas','Status','Aksi'] as $h)
                    <th class="text-left px-3 py-2.5 font-bold text-gray-500 uppercase tracking-wide whitespace-nowrap" style="font-size:10px">{{ $h }}</th>@endforeach</tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @php
                    $pc=['red'=>'bg-red-100 text-red-700','orange'=>'bg-orange-100 text-orange-700','yellow'=>'bg-yellow-100 text-yellow-700','gray'=>'bg-gray-100 text-gray-600'];
                    @endphp
                    @foreach($kebutuhan as $k)
                    <tr class="hover:bg-gray-50" data-need-row data-search="{{ implode(' ', array_slice($k, 0, 4)) }}" data-location="{{ $k[1] }}" data-category="{{ $k[11] }}" data-urgency="{{ $k[12] }}" data-status="{{ $k[13] }}">
                        <td class="px-3 py-2.5 font-mono font-semibold text-blue-700">{{ $k[0] }}</td>
                        <td class="px-3 py-2.5 text-gray-900 font-medium">{{ $k[1] }}</td>
                        <td class="px-3 py-2.5 text-gray-500 font-mono">{{ $k[2] }}</td>
                        <td class="px-3 py-2.5 text-gray-700">{{ $k[3] }}</td>
                        <td class="px-3 py-2.5 font-semibold text-gray-900">{{ $k[4] }}</td>
                        <td class="px-3 py-2.5 text-gray-700">{{ $k[5] }}</td>
                        <td class="px-3 py-2.5 {{ intval($k[6])>0?'font-bold text-orange-600':'text-gray-400' }}">{{ $k[6] }}</td>
                        <td class="px-3 py-2.5"><span class="font-semibold px-2 py-0.5 rounded-full {{ $pc[$k[8]] }}">{{ ['red'=>'Mendesak','orange'=>'Tinggi','yellow'=>'Sedang','gray'=>'Rendah'][$k[8]] }}</span></td>
                        <td class="px-3 py-2.5"><span class="font-medium px-2 py-0.5 rounded-full {{ $k[9]==='Terpenuhi'?'bg-green-100 text-green-700':($k[9]==='Dibatalkan'?'bg-gray-100 text-gray-600':'bg-orange-100 text-orange-700') }}">{{ $k[9] }}</span></td>
                        <td class="px-3 py-2.5">
                            <div class="flex gap-2">
                                <button type="button" class="detail-kebutuhan text-blue-600 font-semibold hover:underline" data-need-id="{{ $k[10] }}">Detail</button>
                                <button type="button" class="ubah-kebutuhan text-gray-500 hover:text-gray-800" data-need-id="{{ $k[10] }}">Ubah</button>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 text-xs text-gray-400 border-t border-gray-100 flex items-center justify-between">
            <span>Menampilkan <span id="visible-need-count">{{ $kebutuhan->count() }}</span> dari {{ $kebutuhan->count() }} data.</span>
            <span id="empty-need-filter" class="hidden">Tidak ada kebutuhan yang cocok dengan filter.</span>
        </div>
    </div>
</div>

{{-- Modal --}}
<div id="modal-kebutuhan" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg mx-4 p-6 max-h-screen overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-gray-900">Daftarkan Kebutuhan Logistik</h3>
            <button onclick="document.getElementById('modal-kebutuhan').classList.add('hidden')" class="text-gray-400 hover:text-gray-600"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <form method="POST" action="{{ route('backend.logistics.needs.store') }}">
        @csrf
        <div class="space-y-4">
            <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Lokasi Terdampak / Pengungsian</label><input name="location" type="text" required maxlength="255" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Pengungsian</label><select name="shelter_id" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm bg-white"><option value="">Tidak terkait</option>@foreach($availableShelters as $shelter)<option value="{{ $shelter->id }}">{{ $shelter->name }}</option>@endforeach</select></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Referensi Kejadian Banjir</label><select name="flood_report_id" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm bg-white"><option value="">Tanpa referensi</option>@foreach($availableReports as $report)<option value="{{ $report->id }}">{{ $report->report_number }}</option>@endforeach</select></div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Kategori Bantuan</label><select name="category" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm bg-white"><option value="Bahan Makanan">Bahan Makanan</option><option value="Air Minum">Air Minum</option><option value="Obat-obatan">Obat-obatan</option><option value="Pakaian">Pakaian</option><option value="Perlengkapan Bayi">Perlengkapan Bayi</option></select></div>
                <div class="col-span-2"><label class="block text-sm font-medium text-gray-700 mb-1.5">Nama Barang <span class="text-red-500">*</span></label><input name="item_name" type="text" required maxlength="255" placeholder="Mis. Selimut Dewasa" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Jumlah Dibutuhkan <span class="text-red-500">*</span></label><input name="quantity_required" type="number" min="0.01" step="0.01" required class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Satuan</label><input name="unit" type="text" value="Paket" required maxlength="40" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Tingkat Urgensi</label><select name="urgency" required class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm bg-white"><option value="medium">Sedang</option><option value="high">Tinggi</option><option value="urgent">Mendesak</option><option value="low">Rendah</option></select></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Jumlah Jiwa Terdampak</label><input name="people_affected" type="number" min="0" max="1000000" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></div>
            </div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Deskripsi Kebutuhan</label><textarea name="description" rows="2" maxlength="5000" placeholder="Uraian lengkap kebutuhan..." class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"></textarea></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Sumber Informasi</label><input name="information_source" type="text" maxlength="255" value="Survei Petugas" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></div>
        </div>
        <div class="flex gap-3 mt-5">
            <button type="button" onclick="document.getElementById('modal-kebutuhan').classList.add('hidden')" class="flex-1 border border-gray-200 text-gray-700 text-sm font-semibold py-2.5 rounded-xl">Batal</button>
            <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 rounded-xl">Simpan Kebutuhan</button>
        </div>
        </form>
    </div>
</div>

<div id="detail-kebutuhan-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg mx-4 p-6 max-h-screen overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-gray-900">Detail Kebutuhan Logistik</h3>
            <button type="button" onclick="document.getElementById('detail-kebutuhan-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">✕</button>
        </div>
        <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-3 text-sm">
            <div><dt class="text-xs text-gray-400">Kode</dt><dd id="detail-kode" class="font-mono font-semibold text-blue-700"></dd></div>
            <div><dt class="text-xs text-gray-400">Status</dt><dd id="detail-status" class="font-semibold text-gray-800"></dd></div>
            <div><dt class="text-xs text-gray-400">Lokasi</dt><dd id="detail-lokasi" class="text-gray-800"></dd></div>
            <div><dt class="text-xs text-gray-400">Bantuan</dt><dd id="detail-bantuan" class="text-gray-800"></dd></div>
            <div><dt class="text-xs text-gray-400">Dibutuhkan</dt><dd id="detail-dibutuhkan" class="font-semibold text-gray-800"></dd></div>
            <div><dt class="text-xs text-gray-400">Terpenuhi</dt><dd id="detail-terpenuhi" class="font-semibold text-green-700"></dd></div>
            <div><dt class="text-xs text-gray-400">Urgensi</dt><dd id="detail-urgensi" class="text-gray-800"></dd></div>
            <div><dt class="text-xs text-gray-400">Jiwa terdampak</dt><dd id="detail-jiwa" class="text-gray-800"></dd></div>
            <div class="md:col-span-2"><dt class="text-xs text-gray-400">Deskripsi</dt><dd id="detail-deskripsi" class="text-gray-700 whitespace-pre-wrap"></dd></div>
            <div class="md:col-span-2"><dt class="text-xs text-gray-400">Sumber informasi</dt><dd id="detail-sumber" class="text-gray-700"></dd></div>
        </dl>
        <button type="button" onclick="document.getElementById('detail-kebutuhan-modal').classList.add('hidden')" class="mt-5 w-full border border-gray-200 text-gray-700 text-sm font-semibold py-2.5 rounded-xl">Tutup</button>
    </div>
</div>

<div id="ubah-kebutuhan-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg mx-4 p-6 max-h-screen overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-gray-900">Ubah Kebutuhan Logistik</h3>
            <button type="button" onclick="document.getElementById('ubah-kebutuhan-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">✕</button>
        </div>
        <form id="ubah-kebutuhan-form" method="POST">
            @csrf
            @method('PATCH')
            <div class="space-y-4">
                <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Lokasi</label><input name="location" required maxlength="255" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Pengungsian</label><select name="shelter_id" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm bg-white"><option value="">Tidak terkait</option>@foreach($availableShelters as $shelter)<option value="{{ $shelter->id }}">{{ $shelter->name }}</option>@endforeach</select></div>
                    <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Referensi Banjir</label><select name="flood_report_id" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm bg-white"><option value="">Tanpa referensi</option>@foreach($availableReports as $report)<option value="{{ $report->id }}">{{ $report->report_number }}</option>@endforeach</select></div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Kategori</label><input name="category" maxlength="100" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm"></div>
                    <div class="col-span-2"><label class="block text-sm font-medium text-gray-700 mb-1.5">Nama Barang</label><input name="item_name" required maxlength="255" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm"></div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Jumlah Dibutuhkan</label><input name="quantity_required" type="number" min="0.01" step="0.01" required class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm"></div>
                    <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Satuan</label><input name="unit" required maxlength="40" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm"></div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Urgensi</label><select name="urgency" required class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm bg-white"><option value="low">Rendah</option><option value="medium">Sedang</option><option value="high">Tinggi</option><option value="urgent">Mendesak</option></select></div>
                    <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Jiwa terdampak</label><input name="people_affected" type="number" min="0" max="1000000" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm"></div>
                </div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Deskripsi</label><textarea name="description" rows="2" maxlength="5000" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm"></textarea></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Sumber informasi</label><input name="information_source" maxlength="255" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm"></div>
            </div>
            <div class="flex gap-3 mt-5">
                <button type="button" onclick="document.getElementById('ubah-kebutuhan-modal').classList.add('hidden')" class="flex-1 border border-gray-200 text-gray-700 text-sm font-semibold py-2.5 rounded-xl">Batal</button>
                <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 rounded-xl">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
const kebutuhanRecords = @json($needRecordsJson);

let activeNeedStatus = 'all';
function filterLogisticsNeeds() {
    const search = document.getElementById('need-search').value.trim().toLocaleLowerCase('id-ID');
    const location = document.getElementById('need-location-filter').value;
    const category = document.getElementById('need-category-filter').value;
    const urgency = document.getElementById('need-urgency-filter').value;
    const status = document.getElementById('need-state-filter').value;
    let visible = 0;

    document.querySelectorAll('[data-need-row]').forEach((row) => {
        const rawStatus = row.dataset.status;
        const matchesTab = activeNeedStatus === 'all'
            || (activeNeedStatus === 'unfulfilled' && ['open', 'partially_fulfilled'].includes(rawStatus))
            || rawStatus === activeNeedStatus;
        const matches = matchesTab
            && (!search || row.dataset.search.toLocaleLowerCase('id-ID').includes(search))
            && (!location || row.dataset.location === location)
            && (!category || row.dataset.category === category)
            && (!urgency || row.dataset.urgency === urgency)
            && (!status || rawStatus === status);
        row.classList.toggle('hidden', !matches);
        if (matches) visible++;
    });

    document.getElementById('visible-need-count').textContent = visible;
    document.getElementById('empty-need-filter').classList.toggle('hidden', visible > 0);
}

document.querySelectorAll('.need-status-filter').forEach((button) => button.addEventListener('click', () => {
    activeNeedStatus = button.dataset.needStatus;
    document.querySelectorAll('.need-status-filter').forEach((tab) => {
        const selected = tab === button;
        tab.setAttribute('aria-pressed', selected ? 'true' : 'false');
        tab.classList.toggle('bg-gray-900', selected);
        tab.classList.toggle('text-white', selected);
        tab.classList.toggle('font-semibold', selected);
        tab.classList.toggle('bg-gray-100', !selected);
        tab.classList.toggle('text-gray-600', !selected);
        tab.classList.toggle('font-medium', !selected);
    });
    filterLogisticsNeeds();
}));
['need-search', 'need-location-filter', 'need-category-filter', 'need-urgency-filter', 'need-state-filter'].forEach((id) => {
    document.getElementById(id).addEventListener(id === 'need-search' ? 'input' : 'change', filterLogisticsNeeds);
});
filterLogisticsNeeds();

function getNeed(id) {
    return kebutuhanRecords[String(id)];
}

document.querySelectorAll('.detail-kebutuhan').forEach(function (button) {
    button.addEventListener('click', function () {
        const need = getNeed(button.dataset.needId);
        if (!need) return;
        const urgency = {urgent:'Mendesak',high:'Tinggi',medium:'Sedang',low:'Rendah'}[need.urgency] || need.urgency;
        const status = {fulfilled:'Terpenuhi',partially_fulfilled:'Sebagian Terpenuhi',cancelled:'Dibatalkan',open:'Belum Terpenuhi'}[need.status] || need.status;
        document.getElementById('detail-kode').textContent = need.number;
        document.getElementById('detail-status').textContent = status;
        document.getElementById('detail-lokasi').textContent = need.location;
        document.getElementById('detail-bantuan').textContent = need.item + (need.category ? ' · ' + need.category : '');
        document.getElementById('detail-dibutuhkan').textContent = need.required + ' ' + need.unit;
        document.getElementById('detail-terpenuhi').textContent = need.allocated + ' ' + need.unit;
        document.getElementById('detail-urgensi').textContent = urgency;
        document.getElementById('detail-jiwa').textContent = need.people ? need.people + ' jiwa' : 'Tidak dicatat';
        document.getElementById('detail-deskripsi').textContent = need.description || '-';
        document.getElementById('detail-sumber').textContent = need.information_source || '-';
        document.getElementById('detail-kebutuhan-modal').classList.remove('hidden');
    });
});

document.querySelectorAll('.ubah-kebutuhan').forEach(function (button) {
    button.addEventListener('click', function () {
        const need = getNeed(button.dataset.needId);
        if (!need) return;
        const form = document.getElementById('ubah-kebutuhan-form');
        form.action = @json(url('/backend/logistics/needs')) + '/' + need.id;
        form.elements.location.value = need.location || '';
        form.elements.shelter_id.value = need.shelter_id || '';
        form.elements.flood_report_id.value = need.flood_report_id || '';
        form.elements.category.value = need.category || '';
        form.elements.item_name.value = need.item || '';
        form.elements.quantity_required.value = need.required;
        form.elements.unit.value = need.unit || '';
        form.elements.urgency.value = need.urgency || 'medium';
        form.elements.people_affected.value = need.people || '';
        form.elements.description.value = need.description || '';
        form.elements.information_source.value = need.information_source || '';
        document.getElementById('ubah-kebutuhan-modal').classList.remove('hidden');
    });
});
</script>
@endpush
@endsection
