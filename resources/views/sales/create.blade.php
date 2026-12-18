@extends('layouts.erp')

@section('title', 'Buat Sales Order Baru')

@section('control_panel')
    <div class="flex items-center gap-3">
        <a href="{{ route('sales.index') }}" class="text-sm text-gray-500 hover:text-gray-800">← Kembali ke Sales</a>
        <span class="text-gray-300">/</span>
        <h1 class="text-base sm:text-lg font-semibold text-gray-900">New Quotation / Sales Order</h1>
    </div>
    <div class="text-xs text-gray-500">
        Tahap awal O2C: <span class="font-semibold text-[#714B67]">Quotation</span> (PPN otomatis 11%)
    </div>
@endsection

@section('content')
    <form method="POST" action="{{ route('sales.store') }}" id="soForm" class="bg-white rounded-lg border border-gray-200 shadow-xs overflow-hidden">
        @csrf

        {{-- Odoo Form Sheet Header --}}
        <div class="p-6 border-b border-gray-200 bg-gray-50/50">
            <div class="text-xs font-semibold uppercase tracking-wider text-[#714B67] mb-1">Sales Quotation</div>
            <div class="text-2xl font-bold text-gray-900 mb-5">Draft Nomor Otomatis (SO-{{ now()->format('Ym') }}-XXXX)</div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label for="branch_id" class="block text-xs font-semibold uppercase text-gray-600 mb-1.5">Cabang / Unit Penjualan *</label>
                    <select name="branch_id" id="branch_id" required
                            class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#714B67] focus:outline-none focus:ring-1 focus:ring-[#714B67]">
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ (int) old('branch_id', $activeBranchId) === $branch->id ? 'selected' : '' }}>
                                [{{ $branch->code }}] {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="customer_id" class="block text-xs font-semibold uppercase text-gray-600 mb-1.5">Customer *</label>
                    <select name="customer_id" id="customer_id" required
                            class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#714B67] focus:outline-none focus:ring-1 focus:ring-[#714B67]">
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" {{ (int) old('customer_id') === $customer->id ? 'selected' : '' }}>
                                {{ $customer->name }} ({{ $customer->branch->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="order_date" class="block text-xs font-semibold uppercase text-gray-600 mb-1.5">Tanggal Order *</label>
                    <input type="date" name="order_date" id="order_date" value="{{ old('order_date', now()->toDateString()) }}" required
                           class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#714B67] focus:outline-none focus:ring-1 focus:ring-[#714B67]">
                </div>
            </div>
        </div>

        {{-- Order Lines --}}
        <div class="p-6">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-semibold text-gray-800 uppercase tracking-wider">Order Lines — Perhiasan Emas &amp; Perak</h2>
                <button type="button" id="addRowBtn"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md border border-[#017E84] text-[#017E84] hover:bg-[#017E84]/10 text-xs font-semibold cursor-pointer transition">
                    + Tambah Baris Produk
                </button>
            </div>

            <div class="overflow-x-auto border border-gray-200 rounded-lg">
                <table class="w-full text-sm text-left" id="itemsTable">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="px-3 py-2.5 w-2/5">Produk Perhiasan (Serial Barcode &amp; Stok)</th>
                            <th class="px-3 py-2.5 w-24 text-center">Qty</th>
                            <th class="px-3 py-2.5 text-right">Berat (gr)</th>
                            <th class="px-3 py-2.5 text-right">Harga Satuan</th>
                            <th class="px-3 py-2.5 text-right">Subtotal</th>
                            <th class="px-3 py-2.5 w-12 text-center"></th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody" class="divide-y divide-gray-100">
                        {{-- Populated via JS --}}
                    </tbody>
                </table>
            </div>

            <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
                <div>
                    <label for="notes" class="block text-xs font-semibold uppercase text-gray-600 mb-1.5">Catatan Transaksi</label>
                    <textarea name="notes" id="notes" rows="3" placeholder="Contoh: Sertifikat keaslian emas 24K, pengiriman asuransi..."
                              class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-[#714B67] focus:outline-none focus:ring-1 focus:ring-[#714B67]">{{ old('notes') }}</textarea>
                </div>

                {{-- Totals Box --}}
                <div class="bg-gray-50 rounded-lg border border-gray-200 p-4 space-y-2 text-sm">
                    <div class="flex justify-between text-gray-600">
                        <span>Total Berat Perhiasan:</span>
                        <span class="font-semibold text-amber-700" id="totalWeightDisplay">0,00 gr</span>
                    </div>
                    <div class="flex justify-between text-gray-600">
                        <span>Untaxed Amount (Subtotal):</span>
                        <span class="font-medium text-gray-900" id="subtotalDisplay">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-gray-600">
                        <span>PPN (11%):</span>
                        <span class="font-medium text-gray-900" id="taxDisplay">Rp 0</span>
                    </div>
                    <div class="pt-2 border-t border-gray-300 flex justify-between text-base font-bold text-gray-900">
                        <span>Grand Total:</span>
                        <span class="text-[#714B67]" id="grandTotalDisplay">Rp 0</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Form Actions --}}
        <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex items-center justify-end gap-3">
            <a href="{{ route('sales.index') }}" class="px-4 py-2 rounded-md border border-gray-300 bg-white hover:bg-gray-50 text-sm font-medium text-gray-700">
                Batal
            </a>
            <button type="submit" class="px-5 py-2 rounded-md bg-[#714B67] hover:bg-[#5C3B54] text-white text-sm font-semibold shadow-xs cursor-pointer transition">
                Simpan Quotation
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    const products = @json($products->map(fn($p) => [
        'id' => $p->id,
        'name' => $p->name,
        'barcode' => $p->serial_barcode,
        'branch_code' => $p->branch->code,
        'weight' => (float) $p->weight_gram,
        'price' => (float) $p->price,
        'stock' => (int) $p->stock_qty,
    ])->values());

    let rowIndex = 0;

    function formatRp(num) {
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    function addRow() {
        const tbody = document.getElementById('itemsBody');
        const idx = rowIndex++;
        const tr = document.createElement('tr');
        tr.className = 'item-row';

        const optionsHtml = products.map(p =>
            `<option value="${p.id}" data-price="${p.price}" data-weight="${p.weight}">
                [${p.barcode}] ${p.name} — ${p.branch_code} (Stok: ${p.stock} pcs)
            </option>`
        ).join('');

        tr.innerHTML = `
            <td class="px-3 py-2.5">
                <select name="items[${idx}][product_id]" class="product-select w-full rounded border border-gray-300 px-2.5 py-1.5 text-sm bg-white focus:border-[#714B67] focus:outline-none">
                    ${optionsHtml}
                </select>
            </td>
            <td class="px-3 py-2.5 text-center">
                <input type="number" name="items[${idx}][quantity]" value="1" min="1" required
                       class="qty-input w-20 text-center rounded border border-gray-300 px-2 py-1.5 text-sm focus:border-[#714B67] focus:outline-none">
            </td>
            <td class="px-3 py-2.5 text-right text-gray-700 row-weight whitespace-nowrap">0,00 gr</td>
            <td class="px-3 py-2.5 text-right text-gray-700 row-price whitespace-nowrap">Rp 0</td>
            <td class="px-3 py-2.5 text-right font-semibold text-gray-900 row-subtotal whitespace-nowrap">Rp 0</td>
            <td class="px-3 py-2.5 text-center">
                <button type="button" class="remove-row text-rose-500 hover:text-rose-700 text-xs font-bold px-2 py-1 cursor-pointer" title="Hapus baris">✕</button>
            </td>
        `;

        tbody.appendChild(tr);
        tr.querySelector('.product-select').addEventListener('change', recalc);
        tr.querySelector('.qty-input').addEventListener('input', recalc);
        tr.querySelector('.remove-row').addEventListener('click', () => {
            if (document.querySelectorAll('.item-row').length > 1) {
                tr.remove();
                recalc();
            }
        });

        recalc();
    }

    function recalc() {
        let subtotal = 0;
        let totalWeight = 0;

        document.querySelectorAll('.item-row').forEach(row => {
            const select = row.querySelector('.product-select');
            const selected = select.options[select.selectedIndex];
            const price = parseFloat(selected?.dataset.price || 0);
            const weight = parseFloat(selected?.dataset.weight || 0);
            const qty = Math.max(1, parseInt(row.querySelector('.qty-input').value || 1, 10));

            const lineSubtotal = price * qty;
            const lineWeight = weight * qty;

            row.querySelector('.row-weight').textContent = lineWeight.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' gr';
            row.querySelector('.row-price').textContent = formatRp(price);
            row.querySelector('.row-subtotal').textContent = formatRp(lineSubtotal);

            subtotal += lineSubtotal;
            totalWeight += lineWeight;
        });

        const tax = Math.round(subtotal * 0.11);
        const grand = subtotal + tax;

        document.getElementById('totalWeightDisplay').textContent = totalWeight.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' gr';
        document.getElementById('subtotalDisplay').textContent = formatRp(subtotal);
        document.getElementById('taxDisplay').textContent = formatRp(tax);
        document.getElementById('grandTotalDisplay').textContent = formatRp(grand);
    }

    document.getElementById('addRowBtn').addEventListener('click', addRow);
    addRow();
</script>
@endpush
