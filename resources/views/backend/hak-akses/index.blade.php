@extends('layouts.app')

@push('styles')
<style>
    .ha-wrap { overflow: auto; max-height: calc(100vh - 230px); }
    .ha-table { min-width: 720px; margin: 0; }
    .ha-table thead th {
        position: sticky; top: 0; z-index: 2;
        background: #f8fafc; vertical-align: bottom; white-space: nowrap;
    }
    .ha-table th.ha-role { text-align: center; min-width: 120px; font-size: 13px; }
    .ha-table th.ha-role small { display: block; font-weight: 400; color: #64748b; }
    .ha-table td.ha-perm { min-width: 220px; }
    .ha-table td.ha-perm code { font-size: 11px; color: #64748b; }
    .ha-table tr.ha-modul td {
        background: #eef2f7; font-weight: 700; font-size: 12px;
        letter-spacing: .5px; text-transform: uppercase; color: #334155;
    }
    .ha-table td.ha-cell { text-align: center; vertical-align: middle; }
    .ha-table .ha-superadmin { background: #f0f9ff; }
    .ha-check { width: 18px; height: 18px; cursor: pointer; accent-color: #0284c7; }
    .ha-check:disabled { cursor: not-allowed; }
    .ha-cell.is-saving { opacity: .4; }
    #ha-toast {
        position: fixed; right: 20px; bottom: 20px; z-index: 2000;
        padding: 10px 14px; border-radius: 8px; color: #fff; font-size: 13px;
        background: #0f172a; box-shadow: 0 6px 20px rgba(0,0,0,.2); display: none;
    }
    #ha-toast.is-error { background: #b91c1c; }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h3 class="mb-0">Hak Akses</h3>
            <small class="text-muted">
                Centang untuk mengizinkan role melakukan aksi tersebut. Perubahan langsung tersimpan.
                Role <b>Superadmin</b> selalu boleh semuanya.
            </small>
        </div>
        <a href="{{ route('roles.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-user-shield mr-1"></i> Kelola Role & Permission
        </a>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="ha-wrap">
                <table class="table table-sm table-bordered ha-table">
                    <thead>
                        <tr>
                            <th>Hak akses</th>
                            @foreach ($roles as $role)
                                <th class="ha-role {{ $role->name === \App\Models\User::SUPERADMIN ? 'ha-superadmin' : '' }}">
                                    {{ $role->name }}
                                    <small>{{ $role->users_count }} user</small>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($modul as $namaModul => $permissions)
                            <tr class="ha-modul">
                                <td colspan="{{ $roles->count() + 1 }}">{{ $namaModul }}</td>
                            </tr>
                            @foreach ($permissions as $permission => $label)
                                <tr>
                                    <td class="ha-perm">
                                        {{ $label }}<br><code>{{ $permission }}</code>
                                    </td>
                                    @foreach ($roles as $role)
                                        @php $isSuper = $role->name === \App\Models\User::SUPERADMIN; @endphp
                                        <td class="ha-cell {{ $isSuper ? 'ha-superadmin' : '' }}">
                                            <input type="checkbox" class="ha-check"
                                                data-role="{{ $role->id }}" data-permission="{{ $permission }}"
                                                title="{{ $role->name }}: {{ $label }}"
                                                @checked($isSuper || $role->permissions->contains('name', $permission))
                                                @disabled($isSuper)>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<div id="ha-toast"></div>
@endsection

@push('scripts')
<script>
    (function () {
        const toast = document.getElementById('ha-toast');
        let timer;
        function show(msg, error) {
            toast.textContent = msg;
            toast.classList.toggle('is-error', !!error);
            toast.style.display = 'block';
            clearTimeout(timer);
            timer = setTimeout(() => toast.style.display = 'none', 2500);
        }

        document.querySelectorAll('.ha-check:not(:disabled)').forEach(function (cb) {
            cb.addEventListener('change', async function () {
                const cell = cb.closest('td');
                cell.classList.add('is-saving');
                try {
                    const res = await fetch("{{ route('hak-akses.toggle') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': "{{ csrf_token() }}"
                        },
                        body: JSON.stringify({
                            role_id: cb.dataset.role,
                            permission: cb.dataset.permission,
                            granted: cb.checked
                        })
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'Gagal menyimpan');
                    show(data.message);
                } catch (e) {
                    cb.checked = !cb.checked; // kembalikan
                    show(e.message, true);
                } finally {
                    cell.classList.remove('is-saving');
                }
            });
        });
    })();
</script>
@endpush
