@php
    use App\Support\Fmt;
    $record = $getRecord();
    $error = null;
    $data = null;
    try {
        $data = $record ? app(\App\Services\CostingService::class)->recipeBreakdown($record) : null;
    } catch (\Throwable $e) {
        $error = $e->getMessage();
    }
    $unitLabel = $record?->type === 'wip' ? ($record->outputItem?->stockUnit?->code ?? 'satuan') : 'porsi';
@endphp

@if ($error)
    <div style="color: var(--danger-600, #dc2626)">{{ $error }}</div>
@elseif ($data)
    <div style="overflow-x:auto">
        <table style="width:100%; border-collapse:collapse; font-size:0.875rem">
            <thead>
                <tr style="text-align:left; border-bottom:1px solid rgba(128,128,128,.3)">
                    <th style="padding:6px 8px">Bahan</th>
                    <th style="padding:6px 8px; text-align:right">Takaran</th>
                    <th style="padding:6px 8px; text-align:right">Yield</th>
                    <th style="padding:6px 8px; text-align:right">Pakai stok</th>
                    <th style="padding:6px 8px; text-align:right">Harga</th>
                    <th style="padding:6px 8px; text-align:right">Biaya</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data['lines'] as $line)
                    <tr style="border-bottom:1px solid rgba(128,128,128,.15)">
                        <td style="padding:6px 8px">{{ $line['item']->name }}</td>
                        <td style="padding:6px 8px; text-align:right">{{ Fmt::qty($line['qty']) }} {{ $line['unit'] }}</td>
                        <td style="padding:6px 8px; text-align:right">{{ Fmt::pct($line['yield_percent'], 0) }}</td>
                        <td style="padding:6px 8px; text-align:right">{{ Fmt::qty($line['gross_qty']) }} {{ $line['unit'] }}</td>
                        <td style="padding:6px 8px; text-align:right">{{ Fmt::rp($line['unit_cost'], 2) }}/{{ $line['unit'] }}</td>
                        <td style="padding:6px 8px; text-align:right">{{ Fmt::rp($line['cost']) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="font-weight:600">
                    <td colspan="5" style="padding:6px 8px">Total biaya resep</td>
                    <td style="padding:6px 8px; text-align:right">{{ Fmt::rp($data['batch_cost']) }}</td>
                </tr>
                <tr style="font-weight:600">
                    <td colspan="5" style="padding:6px 8px">HPP per {{ $unitLabel }}</td>
                    <td style="padding:6px 8px; text-align:right">{{ Fmt::rp($data['unit_cost'], $record->type === 'wip' ? 2 : 0) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
@endif
