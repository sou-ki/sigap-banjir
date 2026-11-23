@extends('layouts.admin')
@section('title', 'Peran & Hak Akses')

@section('content')
<div class="p-6">
    <div class="mb-5">
        <h2 class="text-xl font-extrabold text-gray-900">Peran & Hak Akses</h2>
        <p class="text-sm text-gray-500">Matriks izin setiap peran pada sistem.</p>
    </div>

    {{-- Matriks izin --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden mb-6">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="text-left px-5 py-3 text-xs font-bold text-gray-500 uppercase tracking-wide w-56">Izin</th>
                        @foreach(['admin_sistem'=>'Admin Sistem','petugas_bpbd'=>'Petugas Penanggulangan Bencana','koordinator_relawan'=>'Koordinator Relawan','masyarakat'=>'Masyarakat'] as $r)
                        <th class="text-center px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wide">{{ $r }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($permissions as $permission)
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3 font-medium text-gray-800">{{ $permission->label }}</td>
                        @foreach(['admin_sistem','petugas_bpbd','koordinator_relawan','masyarakat'] as $role)
                        @php $access = $permission->rolePermissions->firstWhere('role', $role); @endphp
                        <td class="px-4 py-3 text-center">
                            @if($access && ($access->can_view || $access->can_create || $access->can_update || $access->can_approve || $access->can_confirm))
                            <span class="inline-flex items-center gap-1 text-green-700 font-semibold text-sm">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg>
                                Ya
                            </span>
                            @else
                            <span class="inline-flex items-center gap-1 text-gray-400 text-sm">
                                — Tidak
                            </span>
                            @endif
                        </td>
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Hak Akses Modul Logistik --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100">
            <h3 class="text-sm font-bold text-gray-900">Hak Akses Modul Logistik</h3>
            <p class="text-xs text-gray-500 mt-0.5">Atur peran internal yang boleh melihat, menambahkan, mengubah, menyetujui, atau mengkonfirmasi data logistik. Setiap perubahan dicatat pada log aktivitas.</p>
        </div>
        <form id="permission-form">
        @csrf
        <div id="permission-error" class="hidden mx-5 mt-4 bg-red-50 border border-red-200 rounded-xl p-3 text-xs text-red-700" role="alert"></div>
        <div id="permission-success" class="hidden mx-5 mt-4 bg-green-50 border border-green-200 rounded-xl p-3 text-xs text-green-700" role="status"></div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="text-left px-5 py-3 text-xs font-bold text-gray-500 uppercase tracking-wide">Modul</th>
                        <th class="text-left px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wide">Peran</th>
                        @foreach(['Melihat','Menambah','Mengubah','Menyetujui','Mengkonfirmasi'] as $h)
                        <th class="text-center px-3 py-3 text-xs font-bold text-gray-500 uppercase tracking-wide">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($permissions as $permission)
                    @foreach(['petugas_bpbd'=>'Petugas Penanggulangan Bencana','koordinator_relawan'=>'Koordinator Relawan'] as $role => $roleLabel)
                    @php $access = $permission->rolePermissions->firstWhere('role', $role); @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3 font-semibold text-gray-800">{{ $permission->label }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $roleLabel }}</td>
                        @foreach(['can_view','can_create','can_update','can_approve','can_confirm'] as $capability)
                        <td class="px-3 py-3 text-center">
                            <input type="checkbox" data-permission-id="{{ $permission->id }}" data-role="{{ $role }}" data-capability="{{ $capability }}"
                                   @checked($access?->$capability ?? false)
                                   class="permission-value w-4 h-4 rounded border-gray-300 text-blue-600 cursor-pointer">
                        </td>
                        @endforeach
                    </tr>
                    @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4 border-t border-gray-100 space-y-2">
            <p class="text-xs text-gray-400">Masyarakat tidak memiliki akses ke modul logistik internal dan tidak dapat diubah. Pengaturan ini berlaku langsung pada halaman Petugas dan Koordinator.</p>
            <div class="bg-blue-50 border border-blue-100 rounded-xl p-3 flex items-start gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-blue-500 mt-0.5 flex-shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
                <div>
                    <p class="text-xs font-semibold text-blue-800">Prinsip akses</p>
                    <p class="text-xs text-blue-700 mt-0.5">Pendaftaran publik hanya membuat akun Masyarakat. Akun Petugas, Koordinator Relawan, dan Administrator dibuat oleh Administrator Sistem.</p>
                </div>
            </div>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold px-5 py-2.5 rounded-xl">Simpan Hak Akses</button>
        </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('permission-form').addEventListener('submit', async function (event) {
    event.preventDefault();
    const grouped = new Map();
    this.querySelectorAll('.permission-value').forEach((input) => {
        const key = `${input.dataset.permissionId}:${input.dataset.role}`;
        if (!grouped.has(key)) {
            grouped.set(key, {
                permission_id: Number(input.dataset.permissionId),
                role: input.dataset.role,
                can_view: false,
                can_create: false,
                can_update: false,
                can_approve: false,
                can_confirm: false
            });
        }
        grouped.get(key)[input.dataset.capability] = input.checked;
    });
    const error = document.getElementById('permission-error');
    const success = document.getElementById('permission-success');
    error.classList.add('hidden');
    success.classList.add('hidden');
    try {
        const response = await fetch(@json(route('backend.admin.permissions.update')), {
            method: 'PUT',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': this.querySelector('input[name="_token"]').value
            },
            body: JSON.stringify({ permissions: Array.from(grouped.values()) })
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) {
            error.textContent = result.errors ? Object.values(result.errors).flat().join(' ') : (result.message || 'Hak akses tidak dapat disimpan.');
            error.classList.remove('hidden');
            return;
        }
        success.textContent = result.message || 'Hak akses berhasil disimpan.';
        success.classList.remove('hidden');
    } catch (requestError) {
        error.textContent = requestError instanceof Error ? requestError.message : 'Terjadi kesalahan jaringan saat menyimpan hak akses.';
        error.classList.remove('hidden');
    }
});
</script>
@endpush
