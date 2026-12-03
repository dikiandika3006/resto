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
        .pos-menu { text-align: left; border: 1px solid rgba(128,128,128,.25); border-radius: .75rem; padding: .6rem; cursor: pointer; background: transparent; color: inherit; display: flex; flex-direction: column; gap: .45rem; transition: transform .1s, border-color .15s, box-shadow .15s; }
        .pos-menu:hover { border-color: var(--primary-500, #f97316); box-shadow: 0 4px 14px rgba(249,115,22,.15); }
        .pos-menu:active { transform: scale(.97); }
        .pos-thumb { width: 100%; height: 84px; border-radius: .55rem; display: flex; align-items: center; justify-content: center; font-size: 2.6rem; overflow: hidden; }
        .pos-thumb img { width: 100%; height: 100%; object-fit: cover; }
        .pos-t0 { background: #fff1e6; } .pos-t1 { background: #e7f6ec; } .pos-t2 { background: #e6f1fb; }
        .pos-t3 { background: #fdeef3; } .pos-t4 { background: #f2edfc; } .pos-t5 { background: #fdf6dc; }
        .dark .pos-thumb { background: rgba(255,255,255,.06); }
        .pos-chip .ic { margin-right: .3rem; }
        .pos-line-ic { font-size: 1.4rem; margin-right: .5rem; }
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

    <div wire:ignore x-data="kasir(@js($this->posData()))" class="pos">
        {{-- KIRI: daftar menu --}}
        <div class="pos-card">
            <div class="pos-row" style="justify-content: space-between">
                <div class="pos-row">
                    <template x-for="ch in data.channels" :key="ch.id">
                        <button type="button" class="pos-chip" :class="{ on: channelId === ch.id }" @click="channelId = ch.id; syncAmount()" x-text="ch.name"></button>
                    </template>
                </div>
                <div style="min-width: 220px; flex: 1; max-width: 320px">
                    <input type="search" class="pos-input" placeholder="Cari menu…" x-model="search">
                </div>
            </div>

            <div class="pos-row" style="margin-top: .75rem">
                <button type="button" class="pos-chip" :class="{ on: categoryId === null }" @click="categoryId = null">Semua</button>
                <template x-for="cat in data.categories" :key="cat.id">
                    <button type="button" class="pos-chip" :class="{ on: categoryId === cat.id }" @click="categoryId = cat.id"><span class="ic" x-text="cat.icon"></span><span x-text="cat.name"></span></button>
                </template>
            </div>

            <div class="pos-grid">
                <template x-for="m in visibleMenus" :key="m.id">
                    <button type="button" class="pos-menu" :class="{ disabled: priceOf(m) === null }" @click="add(m)">
                        <div class="pos-thumb" :class="'pos-t' + (m.category_id % 6)">
                            <template x-if="m.image"><img :src="m.image" alt=""></template>
                            <template x-if="! m.image"><span x-text="m.icon"></span></template>
                        </div>
                        <span class="name" x-text="m.name"></span>
                        <span class="price" x-text="(priceOf(m) === null ? 'Belum ada harga' : rp(priceOf(m))) + (m.modifiers.length ? ' · + add-on' : '')"></span>
                    </button>
                </template>
                <div class="pos-muted" x-show="visibleMenus.length === 0">Tidak ada menu.</div>
            </div>
        </div>

        {{-- KANAN: keranjang & bayar --}}
        <div class="pos-card" style="position: sticky; top: 1rem">
            <div class="pos-row" style="gap: .5rem; flex-wrap: nowrap">
                <div style="flex: 1">
                    <label class="pos-label">Meja</label>
                    <input class="pos-input" x-model="tableNo" placeholder="No. meja">
                </div>
                <div style="flex: 2">
                    <label class="pos-label">Nama pelanggan / no. order ojol</label>
                    <input class="pos-input" x-model="customerName" placeholder="Opsional">
                </div>
            </div>

            <div style="margin-top: .75rem; max-height: 42vh; overflow-y: auto">
                <template x-for="line in cart" :key="line.key">
                    <div class="pos-line">
                        <div class="pos-line-top">
                            <div style="display: flex; align-items: flex-start">
                                <span class="pos-line-ic" x-text="menuOf(line).icon"></span>
                                <div>
                                    <div style="font-weight: 600" x-text="line.name"></div>
                                    <div class="pos-muted" x-text="unitPrice(line) === null ? 'Belum ada harga di kanal ini' : rp(unitPrice(line))"></div>
                                </div>
                            </div>
                            <div style="text-align: right">
                                <div style="font-weight: 600" x-text="unitPrice(line) === null ? '-' : rp(unitPrice(line) * line.qty)"></div>
                                <div class="pos-qty" style="margin-top: .3rem">
                                    <button type="button" @click="dec(line)">−</button>
                                    <span style="min-width: 1.5rem; text-align: center" x-text="line.qty"></span>
                                    <button type="button" @click="line.qty++; syncAmount()">+</button>
                                    <button type="button" class="pos-x" title="Hapus" @click="remove(line)">✕</button>
                                </div>
                            </div>
                        </div>
                        <div class="pos-mods" x-show="menuOf(line).modifiers.length">
                            <template x-for="mod in menuOf(line).modifiers" :key="mod.id">
                                <button type="button" class="pos-chip" :class="{ on: line.modifier_ids.includes(mod.id) }" @click="toggleMod(line, mod)"
                                    x-text="mod.name + (mod.price > 0 ? ' +' + rp(mod.price) : '')"></button>
                            </template>
                        </div>
                    </div>
                </template>
                <div class="pos-muted" style="padding: 1.5rem 0; text-align: center" x-show="cart.length === 0">Keranjang kosong. Klik menu di kiri untuk menambah.</div>
            </div>

            <div style="margin-top: .75rem" x-show="cart.length > 0">
                <div class="pos-sum"><span>Subtotal</span><span x-text="rp(totals.subtotal)"></span></div>
                <div class="pos-sum" style="align-items: center">
                    <span>Diskon</span>
                    <input type="number" min="0" class="pos-input" style="max-width: 140px; text-align: right; padding: .25rem .5rem" x-model.number="discount" @input="syncAmount()">
                </div>
                <div class="pos-sum" x-show="data.setting.service > 0"><span x-text="'Service ' + data.setting.service + '%'"></span><span x-text="rp(totals.service)"></span></div>
                <div class="pos-sum" x-show="data.setting.tax > 0"><span x-text="'PB1 ' + data.setting.tax + '%'"></span><span x-text="rp(totals.tax)"></span></div>
                <div class="pos-sum" x-show="totals.rounding !== 0"><span>Pembulatan</span><span x-text="rp(totals.rounding)"></span></div>
                <div class="pos-total"><span>Total</span><span x-text="rp(totals.total)"></span></div>

                <label class="pos-label" style="margin-top: .5rem">Metode bayar</label>
                <div class="pos-row">
                    <template x-for="pm in data.paymentMethods" :key="pm.id">
                        <button type="button" class="pos-chip" :class="{ on: paymentMethodId === pm.id }" @click="paymentMethodId = pm.id; syncAmount()" x-text="pm.name"></button>
                    </template>
                </div>

                <label class="pos-label" style="margin-top: .75rem" x-text="method?.is_cash ? 'Uang diterima' : 'Nominal'"></label>
                <input type="number" min="0" class="pos-input" style="font-size: 1.1rem" x-model.number="amount" placeholder="0">

                <template x-if="method?.is_cash">
                    <div>
                        <div class="pos-row" style="margin-top: .4rem">
                            <template x-for="(q, i) in quickAmounts" :key="q">
                                <button type="button" class="pos-chip" @click="amount = q" x-text="i === 0 ? 'Uang pas' : rp(q)"></button>
                            </template>
                        </div>
                        <div class="pos-sum" style="margin-top: .5rem; font-weight: 600"><span>Kembalian</span><span x-text="rp(Math.max(0, (amount || 0) - totals.total))"></span></div>
                    </div>
                </template>
                <template x-if="method && ! method.is_cash">
                    <input class="pos-input" style="margin-top: .4rem" x-model="reference" placeholder="No. referensi (opsional)">
                </template>

                <div class="pos-row" style="margin-top: .9rem; flex-wrap: nowrap">
                    <button type="button" class="pos-chip" style="padding: .85rem 1rem" @click="confirm('Kosongkan keranjang?') && reset()">Batal</button>
                    <button type="button" class="pos-pay" @click="pay()" :disabled="busy || (amount || 0) < totals.total || hasMissingPrice">
                        <span x-text="busy ? 'Memproses…' : 'Bayar ' + rp(totals.total)"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    @script
    <script>
        Alpine.data('kasir', (data) => ({
            data,
            channelId: data.defaultChannelId,
            categoryId: null,
            search: '',
            tableNo: '',
            customerName: '',
            cart: [],
            discount: 0,
            paymentMethodId: data.paymentMethods[0]?.id ?? null,
            amount: null,
            reference: '',
            busy: false,
            menusById: Object.fromEntries(data.menus.map((m) => [m.id, m])),

            rp(v) {
                const n = Math.round(Number(v) || 0);
                return (n < 0 ? '-Rp ' : 'Rp ') + Math.abs(n).toLocaleString('id-ID');
            },
            get visibleMenus() {
                const q = this.search.trim().toLowerCase();
                return this.data.menus.filter((m) =>
                    (this.categoryId === null || m.category_id === this.categoryId) &&
                    (q === '' || m.name.toLowerCase().includes(q) || (m.code || '').toLowerCase().includes(q)));
            },
            get method() {
                return this.data.paymentMethods.find((p) => p.id === this.paymentMethodId);
            },
            priceOf(m) {
                const p = m.prices[this.channelId];
                return p === undefined ? null : p;
            },
            menuOf(line) {
                return this.menusById[line.menu_id];
            },
            unitPrice(line) {
                const m = this.menuOf(line);
                const p = this.priceOf(m);
                if (p === null) return null;
                return p + m.modifiers.filter((x) => line.modifier_ids.includes(x.id)).reduce((s, x) => s + x.price, 0);
            },
            get hasMissingPrice() {
                return this.cart.some((l) => this.unitPrice(l) === null);
            },
            get totals() {
                const s = this.data.setting;
                const subtotal = this.cart.reduce((sum, l) => sum + (this.unitPrice(l) ?? 0) * l.qty, 0);
                const discount = Math.min(Math.max(Number(this.discount) || 0, 0), subtotal);
                const base = subtotal - discount;
                const service = Math.round(base * s.service / 100);
                const tax = Math.round((base + (s.taxOnService ? service : 0)) * s.tax / 100);
                const gross = base + service + tax;
                const total = s.rounding > 0 ? Math.round(gross / s.rounding) * s.rounding : gross;
                return { subtotal, discount, service, tax, rounding: total - gross, total };
            },
            get quickAmounts() {
                const t = this.totals.total;
                return [...new Set([t, Math.ceil(t / 10000) * 10000, Math.ceil(t / 50000) * 50000, Math.ceil(t / 100000) * 100000])];
            },
            add(m) {
                if (this.priceOf(m) === null) {
                    new FilamentNotification().title(m.name + ' belum punya harga di kanal ini').warning().send();
                    return;
                }
                const same = this.cart.find((l) => l.menu_id === m.id && l.modifier_ids.length === 0);
                if (same) same.qty++;
                else this.cart.push({ key: crypto.randomUUID(), menu_id: m.id, name: m.name, qty: 1, modifier_ids: [], notes: '' });
                this.syncAmount();
            },
            dec(line) {
                if (line.qty > 1) line.qty--;
                else this.remove(line);
                this.syncAmount();
            },
            remove(line) {
                this.cart = this.cart.filter((l) => l.key !== line.key);
                this.syncAmount();
            },
            toggleMod(line, mod) {
                line.modifier_ids = line.modifier_ids.includes(mod.id)
                    ? line.modifier_ids.filter((id) => id !== mod.id)
                    : [...line.modifier_ids, mod.id];
                this.syncAmount();
            },
            // Non-tunai selalu nominal pas; tunai diisi kasir
            syncAmount() {
                this.$nextTick(() => {
                    if (this.method && ! this.method.is_cash) this.amount = this.totals.total;
                });
            },
            reset() {
                this.cart = [];
                this.discount = 0;
                this.tableNo = '';
                this.customerName = '';
                this.amount = null;
                this.reference = '';
            },
            async pay() {
                if (this.busy) return;
                this.busy = true;
                try {
                    const res = await $wire.pay({
                        cart: this.cart.map((l) => ({ menu_id: l.menu_id, qty: l.qty, modifier_ids: l.modifier_ids, notes: l.notes })),
                        channel_id: this.channelId,
                        payment_method_id: this.paymentMethodId,
                        amount: Number(this.amount) || 0,
                        reference: this.reference,
                        table_no: this.tableNo,
                        customer_name: this.customerName,
                        discount: Number(this.discount) || 0,
                    });
                    if (! res.ok) {
                        new FilamentNotification().title('Transaksi gagal').body(res.message).danger().send();
                        return;
                    }
                    new FilamentNotification().title(res.message)
                        .body(res.change > 0 ? 'Kembalian ' + this.rp(res.change) : null).success().send();
                    window.open(res.receipt_url, 'struk', 'width=380,height=640');
                    this.reset();
                } catch (e) {
                    new FilamentNotification().title('Gagal menghubungi server').body('Coba lagi.').danger().send();
                } finally {
                    this.busy = false;
                }
            },
        }));
    </script>
    @endscript
</x-filament-panels::page>
