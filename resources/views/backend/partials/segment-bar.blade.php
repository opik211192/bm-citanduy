{{--
    Batang bersegmen (komposisi status/kondisi) + legenda berlabel dan persentase.
    $items: koleksi ['label' => ..., 'total' => ..., 'warna' => ...]
--}}
@php $total = max(1, collect($items)->sum('total')); @endphp
@if (collect($items)->isEmpty())
    <div class="db-empty db-empty--sm">Belum ada data.</div>
@else
    <div class="db-segments" role="img" aria-label="{{ collect($items)->map(fn ($i) => $i['label'] . ' ' . $i['total'])->implode(', ') }}">
        @foreach ($items as $item)
            <span style="flex: {{ $item['total'] }}; background: {{ $item['warna'] }}"
                title="{{ $item['label'] }}: {{ $item['total'] }} ({{ round($item['total'] / $total * 100) }}%)"></span>
        @endforeach
    </div>
    <ul class="db-seg-legend">
        @foreach ($items as $item)
            <li>
                <i class="db-dot" style="background: {{ $item['warna'] }}"></i>
                <span>{{ $item['label'] }}</span>
                <b>{{ number_format($item['total'], 0, ',', '.') }}</b>
                <small>{{ round($item['total'] / $total * 100) }}%</small>
            </li>
        @endforeach
    </ul>
@endif
