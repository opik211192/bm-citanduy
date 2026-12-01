<aside class="gis-detail" id="detail-panel" aria-label="Detail data">
    <div class="dp-header">
        <div class="dp-heading">
            <small id="detail-subtitle"></small>
            <strong id="detail-title">Detail</strong>
        </div>
        <a href="#" id="detail-open-tab" class="tb-icon-btn tb-icon-btn--light" target="_blank" rel="noopener" title="Buka di tab baru / cetak">
            <svg class="ic"><use href="#i-external" /></svg>
        </a>
        <button type="button" id="detail-close" class="tb-icon-btn tb-icon-btn--light" title="Tutup">
            <svg class="ic"><use href="#i-x" /></svg>
        </button>
    </div>
    <div class="dp-body">
        <div class="dp-loading" id="detail-loading" hidden><span class="dp-spinner"></span>Memuat detail…</div>
        <iframe id="detail-frame" title="Detail data" src="about:blank"></iframe>
    </div>
</aside>
