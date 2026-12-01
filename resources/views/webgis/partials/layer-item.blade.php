{{--
    Satu baris layer di panel.
    Parameter: $layer, $value, $label, $color, $swatch (dot|line|area|dash),
               $count (opsional, angka tetap) atau $countKey (opsional, diisi JS)
--}}
<label class="lp-item">
    <input type="checkbox" class="lp-check" data-layer="{{ $layer }}" data-value="{{ $value }}">
    <span class="lp-swatch lp-swatch--{{ $swatch }}" style="--c: {{ $color }}"></span>
    <span class="lp-label">{{ $label }}</span>
    @isset($count)
        <span class="lp-count">{{ number_format($count, 0, ',', '.') }}</span>
    @endisset
    @isset($countKey)
        <span class="lp-count" data-count-key="{{ $countKey }}">–</span>
    @endisset
    <span class="lp-spinner" aria-hidden="true"></span>
</label>
