<x-admin.layout title="Manajemen Varian & Stok">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Manajemen Varian & Stok</h1>
        <a href="{{ route('admin.variants.create') }}"
           class="btn btn-primary">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah Varian
        </a>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 mb-6">
        <form method="GET" class="flex flex-wrap gap-4">
            <div class="flex-1 min-w-[250px]">
                <label class="block text-sm font-medium text-gray-700 mb-1">Cari Varian</label>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="SKU atau nama produk..."
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Produk</label>
                <select name="product_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Semua Produk</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" {{ request('product_id') == $product->id ? 'selected' : '' }}>
                            {{ $product->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center space-x-2">
                <label class="flex items-center">
                    <input type="checkbox" name="low_stock" value="1"
                           {{ request('low_stock') ? 'checked' : '' }}
                           class="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                    <span class="ml-2 text-sm text-gray-700">Stok Rendah</span>
                </label>
                <label class="flex items-center">
                    <input type="checkbox" name="out_of_stock" value="1"
                           {{ request('out_of_stock') ? 'checked' : '' }}
                           class="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                    <span class="ml-2 text-sm text-gray-700">Stok Habis</span>
                </label>
            </div>
            <div class="flex items-end">
                <button type="submit" class="btn btn-secondary mr-2">Filter</button>
                <a href="{{ route('admin.variants.index') }}" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </div>

    <!-- Variants Table -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        @if ($variants->isEmpty())
            <div class="p-12 text-center text-gray-500">
                <svg class="w-16 h-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                <p class="text-lg font-medium">Belum ada varian</p>
                <p class="text-sm">Mulai dengan menambahkan varian pertama Anda</p>
                <a href="{{ route('admin.variants.create') }}" class="mt-4 inline-block btn btn-primary">Tambah Varian</a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">SKU</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Produk</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Ukuran</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Warna</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Harga</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Stok</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider pr-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($variants as $variant)
                            <tr class="hover:bg-gray-50 {{ $variant->is_low_stock ? 'bg-red-50' : '' }} {{ $variant->available_stock <= 0 ? 'bg-red-100' : '' }}">
                                <td class="px-4 py-4">
                                    <span class="font-mono text-sm text-gray-700">{{ $variant->sku }}</span>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="text-sm text-gray-700">{{ $variant->product->name }}</span>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="text-sm text-gray-700">{{ $variant->size->name }}</span>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex items-center">
                                        @if ($variant->color->hex_code)
                                            <div class="w-6 h-6 rounded-full mr-2 border border-gray-200"
                                                 style="background-color: {{ $variant->color->hex_code }}"></div>
                                        @endif
                                        <span class="text-sm text-gray-700">{{ $variant->color->name }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="text-sm text-gray-700">Rp {{ number_format($variant->price, 0, ',', '.') }}</span>
                                </td>
                                <td class="px-4 py-4">
                                    <div>
                                        <span class="{{ $variant->is_low_stock ? 'text-red-600 font-medium' : 'text-gray-700' }} font-mono">
                                            {{ $variant->available_stock }} / {{ $variant->stock_on_hand }}
                                        </span>
                                        @if ($variant->stock_reserved > 0)
                                            <span class="text-gray-400 text-xs ml-1">({{ $variant->stock_reserved }} reserved)</span>
                                        @endif
                                        @if ($variant->is_low_stock)
                                            <span class="ml-2 inline-flex px-1.5 py-0.5 text-xs font-medium rounded-full bg-red-100 text-red-800">Stok Rendah</span>
                                        @endif
                                        @if ($variant->available_stock <= 0)
                                            <span class="ml-2 inline-flex px-1.5 py-0.5 text-xs font-medium rounded-full bg-red-200 text-red-900">Habis</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full
                                        {{ $variant->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                                        {{ $variant->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-right pr-4">
                                    <div class="flex items-center justify-end space-x-2">
                                        <a href="{{ route('admin.variants.show', $variant) }}"
                                           class="btn btn-sm btn-outline">Detail</a>
                                        <a href="{{ route('admin.variants.edit', $variant) }}"
                                           class="btn btn-sm btn-primary">Edit</a>
                                        <button type="button"
                                                class="btn btn-sm btn-outline"
                                                @click="openStockModal({{ $variant->id }}, {{ $variant->stock_on_hand }}, {{ $variant->stock_reserved }})">
                                            Ubah Stok
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="p-4 border-t border-gray-200">
                {{ $variants->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Ubah Stok Cepat -->
    <div x-data="{
        variantId: null,
        mode: 'delta',
        currentStock: 0,
        reserved: 0,
        available: 0,
        delta: '',
        targetStock: '',
        reason: '',
        open(id, onHand, reserved) {
            this.variantId = id;
            this.currentStock = onHand;
            this.reserved = reserved;
            this.available = onHand - reserved;
            this.mode = 'delta';
            this.delta = '';
            this.targetStock = '';
            this.reason = '';
        },
        close() { this.variantId = null; },
    }" x-cloak style="display: none;">
        <div x-show="variantId !== null"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 md:p-6">
            <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" x-on:click="close()"></div>

            <div class="relative w-full max-w-md bg-white rounded-lg shadow-xl p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">Ubah Stok Varian</h3>
                    <button type="button" @click="close()" class="text-gray-400 hover:text-gray-600">&times;</button>
                </div>

                <p class="text-sm text-gray-500 mb-4">
                    Stok saat ini: <span class="font-medium text-gray-900" x-text="currentStock"></span> |
                    Direservasi: <span class="font-medium text-gray-900" x-text="reserved"></span> |
                    Tersedia: <span class="font-medium text-gray-900" x-text="available"></span>
                </p>

                <form method="POST" action="#"
                      x-bind:action="`{{ route('admin.variants.adjustStock', '__ID__') }}`.replace('__ID__', variantId)">
                    @csrf
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Mode</label>
                        <div class="flex gap-3">
                            <label class="flex items-center gap-2 text-sm cursor-pointer">
                                <input type="radio" name="mode" value="delta" x-model="mode" class="form-radio h-4 w-4">
                                Delta (Tambah/Kurang)
                            </label>
                            <label class="flex items-center gap-2 text-sm cursor-pointer">
                                <input type="radio" name="mode" value="set" x-model="mode" class="form-radio h-4 w-4">
                                Set jumlah akhir
                            </label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1"
                             x-text="mode === 'delta' ? 'Perubahan stok (delta)' : 'Jumlah stok target (akhir)'"></label>
                        <input type="number"
                               x-bind:name="mode === 'delta' ? 'delta' : 'target_stock'"
                               x-model="mode === 'delta' ? delta : targetStock"
                               placeholder="Masukkan angka"
                               step="1"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <p class="mt-1 text-xs text-gray-500" x-text="mode === 'delta' ? 'Contoh: 10 (tambah) atau -5 (kurang)' : 'Contoh: 25 (stok akhir)'"></p>
                    </div>

                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Alasan <span class="text-red-500">*</span></label>
                        <input type="text" name="reason" x-model="reason" required
                               placeholder="Contoh: Koreksi stok fisik, retur, rusak"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div class="flex justify-end gap-2 pt-4 border-t border-gray-200">
                        <button type="button" @click="close()" class="btn btn-outline">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-admin.layout>