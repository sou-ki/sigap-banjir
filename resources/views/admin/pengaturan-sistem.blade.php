@extends('layouts.admin')
@section('title', 'Pengaturan Sistem')

@section('content')
<div class="p-6 max-w-lg">
    <div class="mb-5">
        <h2 class="text-xl font-extrabold text-gray-900">Pengaturan Sistem</h2>
        <p class="text-sm text-gray-500">Konfigurasi umum prototipe.</p>
    </div>

    <form id="settings-form" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-5">
        @csrf
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1.5">Nama Sistem</label>
            <input type="text" data-setting-key="system_name" data-setting-type="string" value="{{ $settings->get('system_name', 'SIGAP BANJIR') }}"
                   class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1.5">Wilayah Layanan</label>
            <input type="text" data-setting-key="service_area" data-setting-type="string" value="{{ $settings->get('service_area', 'Kota Lhokseumawe') }}"
                   class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1.5">Batas Waktu Sesi (menit)</label>
            <input type="number" min="1" max="1440" data-setting-key="session_timeout_minutes" data-setting-type="integer" value="{{ $settings->get('session_timeout_minutes', '30') }}"
                   class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>

        <div class="border-t border-gray-100 pt-4 space-y-3">
            <label class="flex items-center gap-3 cursor-pointer">
                <input type="checkbox" data-setting-key="report_verification_required" data-setting-type="boolean" @checked($settings->get('report_verification_required', '1') === '1') class="w-4 h-4 rounded border-gray-300 text-blue-600">
                <span class="text-sm text-gray-700">Wajibkan verifikasi petugas sebelum laporan tampil di peta</span>
            </label>
            <label class="flex items-center gap-3 cursor-pointer">
                <input type="checkbox" data-setting-key="in_app_notifications" data-setting-type="boolean" @checked($settings->get('in_app_notifications', '1') === '1') class="w-4 h-4 rounded border-gray-300 text-blue-600">
                <span class="text-sm text-gray-700">Notifikasi dalam aplikasi</span>
            </label>
            <label class="flex items-center gap-3 cursor-pointer">
                <input type="checkbox" data-setting-key="email_notifications" data-setting-type="boolean" @checked($settings->get('email_notifications', '1') === '1') class="w-4 h-4 rounded border-gray-300 text-blue-600">
                <span class="text-sm text-gray-700">Notifikasi email (simulasi)</span>
            </label>
            <label class="flex items-center gap-3 cursor-pointer">
                <input type="checkbox" data-setting-key="maintenance_mode" data-setting-type="boolean" @checked($settings->get('maintenance_mode', '0') === '1') class="w-4 h-4 rounded border-gray-300 text-blue-600">
                <span class="text-sm text-gray-700">Mode pemeliharaan</span>
            </label>
        </div>

        {{-- Saved banner --}}
        <div id="saved-banner" class="hidden bg-green-50 border border-green-200 rounded-xl p-3 flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-green-600 flex-shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 14.5v-9l6 4.5-6 4.5z"/></svg>
            <p class="text-sm font-semibold text-green-800">Pengaturan berhasil disimpan.</p>
        </div>
        <div id="settings-error" class="hidden bg-red-50 border border-red-200 rounded-xl p-3 text-sm text-red-700" role="alert"></div>

        <button type="submit"
                class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold px-6 py-2.5 rounded-xl transition-colors shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
            Simpan Pengaturan
        </button>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('settings-form').addEventListener('submit', async function (event) {
    event.preventDefault();
    const form = this;
    const error = document.getElementById('settings-error');
    const saved = document.getElementById('saved-banner');
    error.classList.add('hidden');
    saved.classList.add('hidden');
    const settings = Array.from(form.querySelectorAll('[data-setting-key]')).map((input) => ({
        key: input.dataset.settingKey,
        type: input.dataset.settingType,
        value: input.type === 'checkbox' ? (input.checked ? '1' : '0') : input.value
    }));
    try {
        const response = await fetch(@json(route('backend.admin.settings.update')), {
            method: 'PUT',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value
            },
            body: JSON.stringify({ settings })
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) {
            error.textContent = result.errors ? Object.values(result.errors).flat().join(' ') : (result.message || 'Pengaturan tidak dapat disimpan.');
            error.classList.remove('hidden');
            return;
        }
        saved.querySelector('p').textContent = result.message || 'Pengaturan berhasil disimpan.';
        saved.classList.remove('hidden');
    } catch (requestError) {
        error.textContent = requestError instanceof Error ? requestError.message : 'Terjadi kesalahan jaringan saat menyimpan pengaturan.';
        error.classList.remove('hidden');
    }
});
</script>
@endpush
