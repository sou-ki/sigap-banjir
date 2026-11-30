@extends('layouts.petugas')
@section('title', 'Stok Bantuan')

@section('content')
<div class="p-5">
    <div class="flex items-start justify-between mb-5 flex-wrap gap-3">
        <div>
            <h2 class="text-xl font-extrabold text-gray-900">Stok Bantuan Logistik</h2>
            <p class="text-sm text-gray-500">Inventaris bersama petugas dan koordinator relawan. Setiap perubahan tercatat pada riwayat per-item stok.</p>
        </div>
        <button onclick="document.getElementById('tambah-stok-modal').classList.remove('hidden')" class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-4 py-2 rounded-lg">+ Tambah Bantuan</button>
    </div>

    {{-- Stat cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
        @foreach([['Stok Tercatat',$stockStats['total'],'item dari '.$stockStats['types'].' jenis','blue'],['Stok Dialokasikan',$stockStats['allocated'],'dialokasikan - belum dikirim','orange'],['Stok Tersedia',$stockStats['available'],'stok fisik yang tercatat','green'],['Stok Tersalurkan',$stockStats['distributed'],'sudah dikirim ke penerima','teal']] as $s)
        @php $c=['blue'=>['bg-blue-50','text-blue-600'],'orange'=>['bg-orange-50','text-orange-500'],'green'=>['bg-green-50','text-green-600'],'teal'=>['bg-teal-50','text-teal-600']]; @endphp
        <div class="bg-white rounded-xl border border-gray-100 p-4 shadow-sm">
            <p class="text-xs text-gray-500 mb-1">{{ $s[0] }}</p>
            <p class="text-2xl font-extrabold text-gray-900">{{ $s[1] }}</p>
            <p class="text-xs text-gray-400 mt-0.5">{{ $s[2] }}</p>
        </div>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-4 py-3 border-b border-gray-100 flex-wrap">
            <div class="relative flex-1 min-w-48">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-gray-400 absolute left-2.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input id="stock-search" type="search" placeholder="Cari kode atau nama barang..." class="text-xs border border-gray-200 rounded-lg pl-8 pr-3 py-2 w-full focus:outline-none focus:ring-1 focus:ring-blue-500">
            </div>
            @php
                $stockCategories = collect($stocks)->map(fn ($stock) => $stock[3])->filter()->unique()->sort();
                $stockLocations = collect($stocks)->map(fn ($stock) => $stock[7])->filter(fn ($location) => $location !== '-')->unique()->sort();
            @endphp
            <select id="stock-category-filter" class="text-xs border border-gray-200 rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring-1 focus:ring-blue-500">
                <option value="">Semua kategori</option>
                @foreach($stockCategories as $category)<option value="{{ mb_strtolower($category) }}">{{ $category }}</option>@endforeach
            </select>
            <select id="stock-location-filter" class="text-xs border border-gray-200 rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring-1 focus:ring-blue-500">
                <option value="">Semua lokasi</option>
                @foreach($stockLocations as $location)<option value="{{ mb_strtolower($location) }}">{{ $location }}</option>@endforeach
            </select>
            <select id="stock-status-filter" class="text-xs border border-gray-200 rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring-1 focus:ring-blue-500">
                <option value="">Semua status</option><option value="tersedia">Tersedia</option><option value="dialokasikan">Dialokasikan</option><option value="habis">Habis</option>
            </select>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>@foreach(['Kode Bantuan','Nama Barang','Kategori','Jumlah Stok','Satuan','Sumber Bantuan','Lokasi Penyimpanan','Stok Tersedia','Status','Aksi'] as $h)
                    <th class="text-left px-3 py-2.5 font-bold text-gray-500 uppercase tracking-wide whitespace-nowrap" style="font-size:10px">{{ $h }}</th>@endforeach</tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($stocks as $s)
                    <tr class="stock-row hover:bg-gray-50" data-search="{{ mb_strtolower($s[0].' '.$s[2]) }}" data-category="{{ mb_strtolower($s[3]) }}" data-location="{{ mb_strtolower($s[7]) }}" data-status="{{ mb_strtolower($s[9]) }}">
                        <td class="px-3 py-2.5 font-mono font-semibold text-gray-700">{{ $s[0] }}</td>
                        <td class="px-3 py-2.5 font-medium text-gray-900">{{ $s[1] }} {{ $s[2] }}</td>
                        <td class="px-3 py-2.5 text-gray-600">{{ $s[3] }}</td>
                        <td class="px-3 py-2.5 font-semibold text-gray-900">{{ $s[4] }}</td>
                        <td class="px-3 py-2.5 text-gray-600">{{ $s[5] }}</td>
                        <td class="px-3 py-2.5 text-gray-500 max-w-32 truncate">{{ $s[6] }}</td>
                        <td class="px-3 py-2.5 text-gray-600 max-w-40 truncate">{{ $s[7] }}</td>
                        <td class="px-3 py-2.5 font-bold text-green-700">{{ $s[8] }}</td>
                        @php $stockStatusClass = ['Tersedia' => 'bg-green-100 text-green-700', 'Dialokasikan' => 'bg-orange-100 text-orange-700', 'Habis' => 'bg-gray-100 text-gray-600'][$s[9]]; @endphp
                        <td class="px-3 py-2.5"><span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $stockStatusClass }}">{{ $s[9] }}</span></td>
                        <td class="px-3 py-2.5">
                            <div class="flex gap-2">
                                <button type="button" class="stock-detail-button text-blue-600 font-semibold hover:underline"
                                    data-item-code="{{ $s[0] }}" data-name="{{ $s[2] }}" data-category="{{ $s[3] }}"
                                    data-total="{{ $s[4] }} {{ $s[5] }}" data-source="{{ $s[6] }}" data-location="{{ $s[7] }}"
                                    data-available="{{ $s[8] }} {{ $s[5] }}" data-status="{{ $s[9] }}">Detail</button>
                                <button type="button" class="stock-in-button text-gray-500 font-medium hover:text-gray-800" data-stock-id="{{ $s[10] }}">Stok Masuk</button>
                                <a href="{{ route('petugas.riwayat-logistik') }}" class="text-gray-400 font-medium hover:text-gray-600">Riwayat</a>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 text-xs text-gray-400 border-t border-gray-100 flex items-center justify-between">
            <span id="stock-count">Menampilkan {{ $stocks->count() }} data.</span>
        </div>
    </div>
</div>

{{-- Tambah Modal --}}
<div id="tambah-stok-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg mx-4 p-6 max-h-screen overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-gray-900">Tambah Bantuan Logistik</h3>
            <button onclick="document.getElementById('tambah-stok-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <form method="POST" action="{{ route('backend.logistics.stocks.store') }}">
        @csrf
        <div class="bg-blue-50 border border-blue-100 rounded-xl p-3 mb-4 text-xs text-blue-700">
            <p class="font-semibold mb-1">Periksa inventaris sebelum menambah barang baru.</p>
            <p>Jika barang sudah tercatat, tutup formulir ini lalu gunakan tombol <strong>Stok Masuk</strong> pada barang tersebut agar tidak membuat item duplikat.</p>
        </div>
        <p class="text-sm font-semibold text-gray-700 mb-3">Langkah 2 - Buat catatan bantuan baru</p>
        <div class="space-y-4">
            <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Nama Barang <span class="text-red-500">*</span></label><input name="name" type="text" required maxlength="255" placeholder="Mis. Selimut Dewasa" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></div>
            <div class="grid grid-cols-3 gap-3">
                <div class="col-span-2"><label class="block text-sm font-medium text-gray-700 mb-1.5">Kategori Bantuan</label><select name="category" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"><option>Bahan Makanan</option><option>Air Minum</option><option>Obat-obatan</option><option>Pakaian</option><option>Selimut</option><option>Perlengkapan Bayi</option></select></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Jumlah <span class="text-red-500">*</span></label><input name="quantity" type="number" min="0.01" step="0.01" required class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Sumber Bantuan</label><input name="source" type="text" maxlength="255" value="Pemerintah Daerah" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Lokasi Penyimpanan</label><input name="storage_location" type="text" maxlength="255" value="Gudang Logistik BPBD Kota" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></div>
            </div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Satuan <span class="text-red-500">*</span></label><input name="unit" type="text" required maxlength="40" value="Paket" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Tanggal Penerimaan</label><input name="received_at" type="date" value="{{ now()->toDateString() }}" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Keterangan</label><textarea name="condition" rows="2" maxlength="100" placeholder="Kondisi barang, masa kedaluwarsa, dll." class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"></textarea></div>
        </div>
        <div class="flex gap-3 mt-5">
            <button type="button" onclick="document.getElementById('tambah-stok-modal').classList.add('hidden')" class="flex-1 border border-gray-200 text-gray-700 text-sm font-semibold py-2.5 rounded-xl hover:bg-gray-50">Batal</button>
            <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 rounded-xl">+ Simpan Bantuan Baru</button>
        </div>
        </form>
    </div>
</div>

<div id="detail-stok-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
    <div role="dialog" aria-modal="true" aria-labelledby="detail-stok-title" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        <div class="mb-4 flex items-center justify-between">
            <h3 id="detail-stok-title" class="text-base font-bold text-gray-900">Detail Barang Bantuan</h3>
            <button type="button" onclick="document.getElementById('detail-stok-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-700" aria-label="Tutup detail">✕</button>
        </div>
        <dl class="grid grid-cols-2 gap-3 text-sm">
            <dt class="text-gray-500">Kode</dt><dd id="detail-stok-kode" class="font-mono text-gray-900"></dd>
            <dt class="text-gray-500">Nama</dt><dd id="detail-stok-nama" class="font-semibold text-gray-900"></dd>
            <dt class="text-gray-500">Kategori</dt><dd id="detail-stok-kategori" class="text-gray-900"></dd>
            <dt class="text-gray-500">Stok tercatat</dt><dd id="detail-stok-total" class="text-gray-900"></dd>
            <dt class="text-gray-500">Stok tersedia</dt><dd id="detail-stok-tersedia" class="text-gray-900"></dd>
            <dt class="text-gray-500">Sumber</dt><dd id="detail-stok-sumber" class="text-gray-900"></dd>
            <dt class="text-gray-500">Penyimpanan</dt><dd id="detail-stok-lokasi" class="text-gray-900"></dd>
            <dt class="text-gray-500">Status</dt><dd id="detail-stok-status" class="text-gray-900"></dd>
        </dl>
        <button type="button" onclick="document.getElementById('detail-stok-modal').classList.add('hidden')" class="mt-5 w-full rounded-xl border border-gray-200 py-2.5 text-sm font-semibold text-gray-700">Tutup</button>
    </div>
</div>

<div id="stok-masuk-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 p-6">
        <h3 class="text-base font-bold text-gray-900 mb-4">Catat Stok Masuk</h3>
        <form id="stok-masuk-form" method="POST">
            @csrf
            <input type="hidden" name="movement_type" value="received">
            <div class="space-y-4">
                <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Jumlah</label><input name="quantity" type="number" min="0.01" step="0.01" required class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1.5">Catatan</label><textarea name="notes" required maxlength="2000" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm"></textarea></div>
            </div>
            <div class="flex gap-3 mt-5">
                <button type="button" onclick="document.getElementById('stok-masuk-modal').classList.add('hidden')" class="flex-1 border border-gray-200 text-gray-700 text-sm font-semibold py-2.5 rounded-xl">Batal</button>
                <button type="submit" class="flex-1 bg-blue-600 text-white text-sm font-bold py-2.5 rounded-xl">Simpan</button>
            </div>
        </form>
    </div>
</div>
@push('scripts')
<script>
document.querySelectorAll('.stock-in-button').forEach(function (button) {
    button.addEventListener('click', function () {
        document.getElementById('stok-masuk-form').action = @json(url('/backend/logistics/stocks')) + '/' + button.dataset.stockId + '/movements';
        document.getElementById('stok-masuk-modal').classList.remove('hidden');
    });
});
document.querySelectorAll('.stock-detail-button').forEach(function (button) {
    button.addEventListener('click', function () {
        const fields = {
            'detail-stok-kode': 'itemCode', 'detail-stok-nama': 'name', 'detail-stok-kategori': 'category',
            'detail-stok-total': 'total', 'detail-stok-tersedia': 'available', 'detail-stok-sumber': 'source',
            'detail-stok-lokasi': 'location', 'detail-stok-status': 'status'
        };
        Object.entries(fields).forEach(([id, key]) => {
            document.getElementById(id).textContent = button.dataset[key] || '-';
        });
        document.getElementById('detail-stok-modal').classList.remove('hidden');
    });
});
const stockFilterInputs = ['stock-search', 'stock-category-filter', 'stock-location-filter', 'stock-status-filter']
    .map((id) => document.getElementById(id));
function filterStockRows() {
    const [searchInput, categoryInput, locationInput, statusInput] = stockFilterInputs;
    const search = searchInput.value.trim().toLocaleLowerCase('id-ID');
    let visible = 0;
    document.querySelectorAll('.stock-row').forEach((row) => {
        const matches = row.dataset.search.includes(search)
            && (!categoryInput.value || row.dataset.category === categoryInput.value)
            && (!locationInput.value || row.dataset.location === locationInput.value)
            && (!statusInput.value || row.dataset.status === statusInput.value);
        row.classList.toggle('hidden', !matches);
        if (matches) visible++;
    });
    document.getElementById('stock-count').textContent = `Menampilkan ${visible} dari {{ $stocks->count() }} data.`;
}
stockFilterInputs.forEach((input) => input.addEventListener(input.tagName === 'INPUT' ? 'input' : 'change', filterStockRows));
</script>
@endpush
@endsection
