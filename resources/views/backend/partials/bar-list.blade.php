{{--
    Daftar batang horizontal berlabel (dipakai di dashboard).
    $items: koleksi ['label' => ..., 'total' => ..., 'warna' => ...]
    Warna mengikuti kategori (sama dengan legenda di peta); angka selalu ditulis.
--}}
@php $max = max(1, collect($items)->max('total')); @endphp
<ul class="db-bars">
    @foreach ($items as $item)
        <li title="{{ $item['label'] }}: {{ number_format($item['total'], 0, ',', '.') }}">
            <span class="db-bar-label"><i class="db-dot" style="background: {{ $item['warna'] }}"></i>{{ $item['label'] }}</span>
            <span class="db-bar-value">{{ number_format($item['total'], 0, ',', '.') }}</span>
            <span class="db-bar-track"><span style="width: {{ $item['total'] / $max * 100 }}%; background: {{ $item['warna'] }}"></span></span>
        </li>
    @endforeach
</ul>
