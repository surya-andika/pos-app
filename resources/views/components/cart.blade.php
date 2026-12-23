{{-- Panel keranjang. Memakai data dari x-data="posCart" di pos/index.blade.php. Di HP muncul sebagai panel dari bawah. --}}
<aside class="fixed inset-x-0 bottom-0 z-50 max-h-[88vh] translate-y-full transition-transform rounded-t-lg
              lg:static lg:z-auto lg:max-h-none lg:translate-y-0 lg:rounded-none lg:w-[380px] lg:h-screen
              flex flex-col shrink-0 bg-surface border-t lg:border-t-0 lg:border-l border-line"
       :class="cartOpen ? 'translate-y-0' : ''" aria-label="Keranjang">

    {{-- Antrean / keranjang aktif --}}
    <div class="flex items-center gap-2 px-4 pt-4 pb-3 border-b border-line">
        <div class="flex-1 min-w-0 flex gap-2 overflow-x-auto">
            <template x-for="(cart, index) in carts" :key="cart.id">
                <div class="shrink-0">
                    <div x-show="editingCartIndex !== index" class="flex items-center">
                        <button type="button" @click="activeCartIndex = index" @dblclick.stop="startRename(index)" title="Klik dua kali untuk mengganti nama"
                                class="pill" :class="activeCartIndex === index ? '!bg-brand !border-brand !text-on-brand' : ''" x-text="cart.name"></button>
                        <button type="button" x-show="carts.length > 1" @click.stop="closeCart(index)" class="btn btn-ghost btn-icon btn-sm" :aria-label="'Tutup ' + cart.name">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                        </button>
                    </div>
                    <input x-show="editingCartIndex === index" x-cloak type="text" x-model="editingName" x-ref="renameInput"
                           @keydown.enter="commitRename()" @keydown.escape="editingCartIndex = null" @blur="commitRename()"
                           class="input h-8 w-32 text-xs" aria-label="Nama antrean">
                </div>
            </template>
        </div>
        <button type="button" @click="newCart()" class="btn btn-secondary btn-sm shrink-0">+ Antrean</button>
        <button type="button" class="btn btn-ghost btn-icon btn-sm lg:hidden" @click="cartOpen = false" aria-label="Tutup keranjang">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>

    {{-- Pelanggan (pilih dari daftar atau ketik nama baru) --}}
    <div class="px-4 py-3 border-b border-line relative" x-data="{ open: false, suggestions: [] }">
        <div class="flex items-center justify-between mb-1.5">
            <label for="cariPelanggan" class="label">Pelanggan</label>
            <span x-show="activeCart.customerId" x-cloak class="badge badge-brand">Terdaftar</span>
            <span x-show="activeCart.customerName && !activeCart.customerId" x-cloak class="badge badge-neutral">Belum terdaftar</span>
        </div>
        <input type="text" id="cariPelanggan" x-model="activeCart.customerName"
               @input.debounce.300ms="activeCart.customerId = null; activeCart.customerPhone = ''; activeCart.customerDebt = 0;
                   searchCustomer($event.target.value, suggestions, () => open = suggestions.length > 0)"
               @focus="if (suggestions.length) open = true" @blur.debounce.200ms="open = false"
               placeholder="Ketik nama atau nomor HP" autocomplete="off" class="input">
        <div x-show="activeCart.customerDebt > 0" x-cloak class="mt-2 alert alert-danger py-2">
            <span>Masih ada piutang <b class="money">Rp<span x-text="formatRupiah(activeCart.customerDebt)"></span></b></span>
        </div>
        <div x-show="open" x-cloak class="absolute z-30 left-4 right-4 top-full -mt-2 card shadow-lg overflow-hidden">
            <template x-for="s in suggestions" :key="s.id">
                <button type="button" @click="selectCustomer(s); open = false" class="w-full text-left px-3 py-2.5 hover:bg-surface-2 flex justify-between items-center gap-2">
                    <span class="min-w-0">
                        <span class="block text-sm font-medium truncate" x-text="s.name"></span>
                        <span class="block text-xs text-subtle" x-text="s.phone ?? 'Tanpa nomor HP'"></span>
                    </span>
                    <span x-show="s.total_debt > 0" class="badge badge-danger" x-text="'Piutang Rp' + formatRupiah(s.total_debt)"></span>
                </button>
            </template>
        </div>
    </div>

    {{-- Barang di keranjang --}}
    <div class="flex-1 overflow-y-auto">
        <template x-for="item in items" :key="item.id">
            <div class="mx-4 mt-3 rounded-md bg-surface-2 px-3 py-3 flex flex-col gap-2">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-sm font-medium leading-snug" x-text="item.name"></div>
                        <div class="text-xs text-subtle">Rp<span x-text="formatRupiah(item.price)"></span> per <span x-text="item.unit"></span></div>
                    </div>
                    <button type="button" class="btn btn-ghost btn-icon btn-sm -mr-2 hover:text-danger" @click="removeItem(item.id)" :aria-label="'Hapus ' + item.name">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                    </button>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-1">
                        <button type="button" class="btn btn-secondary btn-icon btn-sm" @click="decrement(item)" :aria-label="'Kurangi ' + item.name">&minus;</button>
                        <input type="text" inputmode="decimal" :value="formatQty(item.qty).replace('.', ',')"
                               @change="updateQty(item, $event.target.value.replace(',', '.'))" @focus="$event.target.select()"
                               class="input h-8 w-16 text-center money" :aria-label="'Jumlah ' + item.name">
                        <button type="button" class="btn btn-secondary btn-icon btn-sm" @click="increment(item)" :aria-label="'Tambah ' + item.name">+</button>
                        <span class="text-xs text-subtle ml-1" x-text="item.unit"></span>
                    </div>
                    <div class="text-sm font-semibold money" x-text="'Rp' + formatRupiah(item.price * item.qty)"></div>
                </div>
            </div>
        </template>
        <template x-if="items.length === 0">
            <div class="empty px-6">
                <p class="font-medium text-ink">Keranjang masih kosong</p>
                <p class="text-sm">Klik barang di sebelah kiri, atau pindai kodenya.</p>
            </div>
        </template>
    </div>

    {{-- Ringkasan dan bayar --}}
    <div class="border-t border-line px-4 py-4 flex flex-col gap-2" style="padding-bottom: calc(1rem + env(safe-area-inset-bottom, 0px))">
        <div class="flex justify-between text-sm text-muted"><span>Subtotal</span><span class="money" x-text="'Rp' + formatRupiah(subtotal)"></span></div>
        <div class="flex justify-between text-sm text-muted"><span>PPN 11%</span><span class="money" x-text="'Rp' + formatRupiah(tax)"></span></div>
        <button type="button" @click="openCheckout()" :disabled="items.length === 0"
                class="mt-2 flex items-center justify-between gap-3 w-full h-14 px-5 rounded-lg bg-ink text-surface font-bold shadow-lg cursor-pointer hover:opacity-90 disabled:opacity-40 disabled:cursor-not-allowed disabled:shadow-none">
            <span>Bayar <span class="text-xs font-medium opacity-70 hidden lg:inline">(F2)</span></span>
            <span class="text-lg money" x-text="'Rp' + formatRupiah(total)"></span>
        </button>
    </div>
</aside>
