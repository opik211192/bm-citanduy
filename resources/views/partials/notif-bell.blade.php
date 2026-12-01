{{--
    Lonceng notifikasi di aplikasi.
    Pakai: @include('partials.notif-bell', ['tema' => 'gelap'|'terang'])
    Butuh: css/notifikasi.css + js/notifikasi.js
--}}
@auth
<div class="nb nb--{{ $tema ?? 'gelap' }}" data-notif
    data-url="{{ route('notifikasi.index') }}"
    data-read-all="{{ route('notifikasi.baca-semua') }}"
    data-csrf="{{ csrf_token() }}">
    <button type="button" class="nb-btn" aria-label="Notifikasi" aria-expanded="false">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="20" height="20">
            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" /><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
        </svg>
        <span class="nb-count" hidden>0</span>
    </button>
    <div class="nb-panel" hidden>
        <div class="nb-head">
            <strong>Notifikasi</strong>
            <button type="button" class="nb-read-all">Tandai semua dibaca</button>
        </div>
        <div class="nb-list"><div class="nb-empty">Memuat…</div></div>
    </div>
</div>
@endauth
