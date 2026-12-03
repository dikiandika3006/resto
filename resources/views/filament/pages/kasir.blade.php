@php
    use App\Support\Fmt;
    $totals = $this->totals;
    $setting = \App\Models\Setting::current();
    $method = $this->paymentMethods->firstWhere('id', $paymentMethodId);
@endphp

<x-filament-panels::page>
    <style>
        .pos { display: grid; grid-template-columns: minmax(0, 1fr) 400px; gap: 1rem; align-items: start; }
        @media (max-width: 1024px) { .pos { grid-template-columns: 1fr; } }
        .pos-card { background: #fff; border: 1px solid rgba(0,0,0,.08); border-radius: .75rem; padding: 1rem; }
        .dark .pos-card { background: rgba(255,255,255,.04); border-color: rgba(255,255,255,.1); }
        .pos-row { display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; }
        .pos-chip { padding: .4rem .8rem; border-radius: 999px; border: 1px solid rgba(128,128,128,.35); font-size: .85rem; cursor: pointer; background: transparent; color: inherit; }
        .pos-chip.on { background: rgb(var(--primary-500, 249 115 22)); background: var(--primary-500, #f97316); border-color: transparent; color: #fff; }
        .pos-input { width: 100%; padding: .5rem .7rem; border-radius: .5rem; border: 1px solid rgba(128,128,128,.35); background: transparent; color: inherit; font-size: .9rem; }
        .pos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: .75rem; margin-top: 1rem; }
        .pos-menu { text-align: left; border: 1px solid rgba(128,128,128,.25); border-radius: .75rem; padding: .75rem; cursor: pointer; background: transparent; color: inherit; min-height: 92px; display: flex; flex-direction: column; justify-content: space-between; gap: .4rem; }
        .pos-menu:hover { border-color: var(--primary-500, #f97316); }
        .pos-menu img { width: 100%; height: 90px; object-fit: cover; border-radius: .5rem; }
        .pos-menu .name { font-weight: 600; font-size: .92rem; line-height: 1.25; }
        .pos-menu .price { font-size: .85rem; opacity: .75; }
        .pos-menu.disabled { opacity: .45; }
        .pos-line { border-bottom: 1px dashed rgba(128,128,128,.3); padding: .6rem 0; }
        .pos-line-top { display: flex; justify-content: space-between; gap: .5rem; }
        .pos-qty { display: inline-flex; align-items: center; gap: .4rem; }
        .pos-qty button { width: 28px; height: 28px; border-radius: .4rem; border: 1px solid rgba(128,128,128,.35); background: transparent; color: inherit; cursor: pointer; font-weight: 700; }
        .pos-mods { display: flex; gap: .3rem; flex-wrap: wrap; margin-top: .4rem; }
        .pos-mods .pos-chip { padding: .15rem .55rem; font-size: .75rem; }
        .pos-sum { display: flex; justify-content: space-between; font-size: .9rem; padding: .15rem 0; }
        .pos-total { display: flex; justify-content: space-between; font-size: 1.35rem; font-weight: 700; padding: .5rem 0; border-top: 1px solid rgba(128,128,128,.3); margin-top: .4rem; }
        .pos-pay { width: 100%; padding: .85rem; border-radius: .6rem; border: none; font-weight: 700; font-size: 1rem; cursor: pointer; background: var(--primary-600, #ea580c); color: #fff; }
        .pos-pay:disabled { opacity: .45; cursor: not-allowed; }
        .pos-muted { opacity: .65; font-size: .8rem; }
        .pos-label { font-size: .8rem; font-weight: 600; margin-bottom: .25rem; display: block; }
        .pos-warn { padding: .75rem 1rem; border-radius: .6rem; background: rgba(245, 158, 11, .15); margin-bottom: 1rem; }
        .pos-x { background: none; border: none; color: inherit; opacity: .55; cursor: pointer; }
    </style>

    @if (! $this->shift)
        <div class="pos-warn">Shift kasir belum dibuka. Klik <b>Buka shift</b> di kanan atas dan isi modal awal di laci sebelum mulai transaksi.</div>
    @endif

    <div class="pos">
        {{-- KIRI: daftar menu --}}
        <div class="pos-card">
            <div class="pos-row" style="justify-content: space-between">
                <div class="pos-row">
                    @foreach ($this->channels as $ch)
                        <button type="button" class="pos-chip {{ $channelId === $ch->id ? 'on' : '' }}" wire:click="$set('channelId', {{ $ch->id }})">{{ $ch->name }}</button>
                    @endforeach
                </div>
                <div style="min-width: 220px; flex: 1; max-width: 320px">
                    <input type="search" class="pos-input" placeholder="Cari menu…" wire:model.live.debounce.300ms="search">
                </div>
            </div>

            <div class="pos-row" style="margin-top: .75rem">
                <button type="button" class="pos-chip {{ $categoryId === null ? 'on' : '' }}" wire:click="$set('categoryId', null)">Semua</button>
                @foreach ($this->categories as $cat)
                    <button type="button" class="pos-chip {{ $categoryId === $cat->id ? 'on' : '' }}" wire:click="$set('categoryId', {{ $cat->id }})">{{ $cat->name }}</button>
                @endforeach
            </div>

            <div class="pos-grid">
                @forelse ($this->menus as $m)
                    <button type="button" class="pos-menu {{ $m['price'] === null ? 'disabled' : '' }}" wire:click="addMenu({{ $m['id'] }})" wire:key="menu-{{ $m['id'] }}">
                        @if ($m['image'])
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($m['image']) }}" alt="">
                        @endif
                        <span class="name">{{ $m['name'] }}</span>
                        <span class="price">{{ $m['price'] === null ? 'Belum ada harga' : Fmt::rp($m['price']) }}@if ($m['has_modifiers']) · + add-on @endif</span>
                    </button>
                @empty
                    <div class="pos-muted">Tidak ada menu.</div>
                @endforelse
            </div>
        </div>

        {{-- KANAN: keranjang & bayar --}}
        <div class="pos-card" style="position: sticky; top: 1rem">
            <div class="pos-row" style="gap: .5rem; flex-wrap: nowrap">
                <div style="flex: 1">
                    <label class="pos-label">Meja</label>
                    <input class="pos-input" wire:model.blur="tableNo" placeholder="No. meja">
                </div>
                <div style="flex: 2">
                    <label class="pos-label">Nama pelanggan / no. order ojol</label>
                    <input class="pos-input" wire:model.blur="customerName" placeholder="Opsional">
                </div>
            </div>

            <div style="margin-top: .75rem; max-height: 42vh; overflow-y: auto">
                @forelse ($this->lines as $line)
                    <div class="pos-line" wire:key="line-{{ $line['key'] }}">
                        <div class="pos-line-top">
                            <div>
                                <div style="font-weight: 600">{{ $line['name'] }}</div>
                                <div class="pos-muted">{{ $line['unit'] === null ? 'Belum ada harga di kanal ini' : Fmt::rp($line['unit']) }}</div>
                            </div>
                            <div style="text-align: right">
                                <div style="font-weight: 600">{{ $line['total'] === null ? '-' : Fmt::rp($line['total']) }}</div>
                                <div class="pos-qty" style="margin-top: .3rem">
                                    <button type="button" wire:click="decrement('{{ $line['key'] }}')">−</button>
                                    <span style="min-width: 1.5rem; text-align: center">{{ $line['qty'] }}</span>
                                    <button type="button" wire:click="increment('{{ $line['key'] }}')">+</button>
                                    <button type="button" class="pos-x" title="Hapus" wire:click="removeLine('{{ $line['key'] }}')">✕</button>
                                </div>
                            </div>
                        </div>
                        @if ($line['available_modifiers']->isNotEmpty())
                            <div class="pos-mods">
                                @foreach ($line['available_modifiers'] as $mod)
                                    <button type="button" class="pos-chip {{ in_array($mod->id, $line['modifier_ids']) ? 'on' : '' }}" wire:click="toggleModifier('{{ $line['key'] }}', {{ $mod->id }})">
                                        {{ $mod->name }}@if ((float) $mod->price > 0) +{{ Fmt::rp($mod->price) }}@endif
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="pos-muted" style="padding: 1.5rem 0; text-align: center">Keranjang kosong. Klik menu di kiri untuk menambah.</div>
                @endforelse
            </div>

            @if ($cart !== [])
                <div style="margin-top: .75rem">
                    <div class="pos-sum"><span>Subtotal</span><span>{{ Fmt::rp($totals['subtotal']) }}</span></div>
                    <div class="pos-sum" style="align-items: center">
                        <span>Diskon</span>
                        <input type="number" min="0" class="pos-input" style="max-width: 140px; text-align: right; padding: .25rem .5rem" wire:model.live.debounce.400ms="orderDiscount">
                    </div>
                    @if ($setting->serviceEnabled())
                        <div class="pos-sum"><span>Service {{ Fmt::qty($totals['service_percent']) }}%</span><span>{{ Fmt::rp($totals['service']) }}</span></div>
                    @endif
                    @if ($setting->taxEnabled())
                        <div class="pos-sum"><span>PB1 {{ Fmt::qty($totals['tax_percent']) }}%</span><span>{{ Fmt::rp($totals['tax']) }}</span></div>
                    @endif
                    @if ((float) $totals['rounding'] != 0)
                        <div class="pos-sum"><span>Pembulatan</span><span>{{ Fmt::rp($totals['rounding']) }}</span></div>
                    @endif
                    <div class="pos-total"><span>Total</span><span>{{ Fmt::rp($totals['total']) }}</span></div>

                    <label class="pos-label" style="margin-top: .5rem">Metode bayar</label>
                    <div class="pos-row">
                        @foreach ($this->paymentMethods as $pm)
                            <button type="button" class="pos-chip {{ $paymentMethodId === $pm->id ? 'on' : '' }}" wire:click="selectPaymentMethod({{ $pm->id }})">{{ $pm->name }}</button>
                        @endforeach
                    </div>

                    <label class="pos-label" style="margin-top: .75rem">{{ $method?->is_cash ? 'Uang diterima' : 'Nominal' }}</label>
                    <input type="number" min="0" class="pos-input" style="font-size: 1.1rem" wire:model.live.debounce.300ms="paymentAmount" placeholder="0">

                    @if ($method?->is_cash)
                        @php
                            $t = (float) $totals['total'];
                            $quick = collect([$t, ceil($t / 10000) * 10000, ceil($t / 50000) * 50000, ceil($t / 100000) * 100000])->unique()->values();
                        @endphp
                        <div class="pos-row" style="margin-top: .4rem">
                            @foreach ($quick as $q)
                                <button type="button" class="pos-chip" wire:click="setAmount({{ $q }})">{{ $loop->first ? 'Uang pas' : Fmt::rp($q) }}</button>
                            @endforeach
                        </div>
                        <div class="pos-sum" style="margin-top: .5rem; font-weight: 600"><span>Kembalian</span><span>{{ Fmt::rp($this->change) }}</span></div>
                    @else
                        <input class="pos-input" style="margin-top: .4rem" wire:model.blur="paymentReference" placeholder="No. referensi (opsional)">
                    @endif

                    <div class="pos-row" style="margin-top: .9rem; flex-wrap: nowrap">
                        <button type="button" class="pos-chip" style="padding: .85rem 1rem" wire:click="clearCart" wire:confirm="Kosongkan keranjang?">Batal</button>
                        <button type="button" class="pos-pay" wire:click="pay" wire:loading.attr="disabled"
                            @disabled(! $this->shift || (float) ($paymentAmount ?: 0) < (float) $totals['total'])>
                            <span wire:loading.remove wire:target="pay">Bayar {{ Fmt::rp($totals['total']) }}</span>
                            <span wire:loading wire:target="pay">Memproses…</span>
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @script
    <script>
        $wire.on('open-receipt', ({ url }) => {
            window.open(url, 'struk', 'width=380,height=640');
        });
    </script>
    @endscript
</x-filament-panels::page>
