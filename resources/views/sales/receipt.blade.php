@php
    use App\Support\Fmt;
    $nf = fn ($v) => number_format((float) $v, 0, ',', '.');
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $sale->number }}</title>
    <style>
        @page { size: 58mm auto; margin: 0; }
        * { box-sizing: border-box; }
        body { font-family: ui-monospace, "Courier New", monospace; font-size: 12px; color: #000; background: #fff; margin: 0; padding: 8px; width: 58mm; }
        .c { text-align: center; }
        .r { text-align: right; }
        .b { font-weight: 700; }
        .line { border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 1px 0; }
        .void { border: 2px solid #000; padding: 4px; margin: 6px 0; font-size: 16px; }
        .actions { margin-top: 12px; display: flex; gap: 6px; }
        .actions button { flex: 1; padding: 8px; font-size: 13px; }
        @media print { .actions { display: none; } }
    </style>
</head>
<body>
    <div class="c b" style="font-size: 14px">{{ $sale->outlet->name }}</div>
    @if ($sale->outlet->address)<div class="c">{{ $sale->outlet->address }}</div>@endif
    @if ($sale->outlet->phone)<div class="c">{{ $sale->outlet->phone }}</div>@endif
    <div class="line"></div>
    <table>
        <tr><td>No</td><td class="r">{{ $sale->number }}</td></tr>
        <tr><td>Waktu</td><td class="r">{{ $sale->datetime->format('d/m/Y H:i') }}</td></tr>
        <tr><td>Kasir</td><td class="r">{{ $sale->cashier->name }}</td></tr>
        <tr><td>Kanal</td><td class="r">{{ $sale->channel->name }}</td></tr>
        @if ($sale->table_no)<tr><td>Meja</td><td class="r">{{ $sale->table_no }}</td></tr>@endif
        @if ($sale->customer_name)<tr><td>Nama</td><td class="r">{{ $sale->customer_name }}</td></tr>@endif
    </table>
    @if ($sale->isVoid())
        <div class="void c b">DIBATALKAN</div>
    @endif
    <div class="line"></div>
    <table>
        @foreach ($sale->items as $item)
            <tr><td colspan="2">{{ $item->menu_name }}</td></tr>
            @foreach ($item->modifiers as $mod)
                <tr><td colspan="2">&nbsp;+ {{ $mod->name }}</td></tr>
            @endforeach
            <tr>
                <td>&nbsp;{{ Fmt::qty($item->qty) }} x {{ $nf($item->price + $item->modifiers_price) }}</td>
                <td class="r">{{ $nf($item->line_total) }}</td>
            </tr>
            @if ($item->notes)<tr><td colspan="2">&nbsp;* {{ $item->notes }}</td></tr>@endif
        @endforeach
    </table>
    <div class="line"></div>
    <table>
        <tr><td>Subtotal</td><td class="r">{{ $nf($sale->subtotal) }}</td></tr>
        @if ((float) $sale->discount > 0)<tr><td>Diskon</td><td class="r">-{{ $nf($sale->discount) }}</td></tr>@endif
        @if ((float) $sale->service_percent > 0)<tr><td>Service {{ Fmt::qty($sale->service_percent) }}%</td><td class="r">{{ $nf($sale->service) }}</td></tr>@endif
        @if ((float) $sale->tax_percent > 0)<tr><td>PB1 {{ Fmt::qty($sale->tax_percent) }}%</td><td class="r">{{ $nf($sale->tax) }}</td></tr>@endif
        @if ((float) $sale->rounding != 0)<tr><td>Pembulatan</td><td class="r">{{ $nf($sale->rounding) }}</td></tr>@endif
        <tr class="b" style="font-size: 14px"><td>TOTAL</td><td class="r">{{ $nf($sale->total) }}</td></tr>
        @foreach ($sale->payments as $p)
            <tr><td>{{ $p->method->name }}</td><td class="r">{{ $nf($p->amount) }}</td></tr>
        @endforeach
        @if ((float) $sale->change > 0)<tr><td>Kembali</td><td class="r">{{ $nf($sale->change) }}</td></tr>@endif
    </table>
    <div class="line"></div>
    @if ($setting->receipt_footer)<div class="c">{{ $setting->receipt_footer }}</div>@endif

    <div class="actions">
        <button onclick="window.print()">Cetak</button>
        <button onclick="window.close()">Tutup</button>
    </div>
    @if ($autoPrint)
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
    @endif
</body>
</html>
