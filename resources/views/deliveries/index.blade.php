@extends('layouts.erp')

@section('title', 'Delivery & Barcode Scanner')

@section('control_panel')
    <div class="flex items-center gap-3">
        <div>
            <h1 class="text-base sm:text-lg font-semibold text-gray-900">Delivery Orders &amp; Barcode Vault</h1>
            <p class="text-xs text-gray-500">Scan serial barcode perhiasan untuk memotong stok brankas secara real-time &amp; menyelesaikan pengiriman</p>
        </div>
    </div>
    <a href="{{ route('sales.create') }}"
       class="inline-flex items-center gap-1.5 bg-[#714B67] hover:bg-[#5C3B54] text-white text-xs sm:text-sm font-medium px-3.5 py-1.5 rounded-md shadow-xs transition">
        + Buat Sales Order
    </a>
@endsection

@section('content')
    <div class="space-y-6">
        {{-- Delivery Orders Table --}}
        <div class="bg-white rounded-lg border border-gray-200 shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-gray-800">Daftar Delivery Orders (Pengeluaran Barang)</h2>
                <span class="text-xs text-gray-500">{{ $deliveries->count() }} Dokumen</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3">Nomor DO</th>
                            <th class="px-4 py-3">Ref. Sales Order</th>
                            <th class="px-4 py-3">Customer &amp; Cabang</th>
                            <th class="px-4 py-3 text-center">Progress Scan</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($deliveries as $delivery)
                            @php
                                $totalQty = $delivery->salesOrder->items->sum('quantity');
                                $deliveredQty = $delivery->salesOrder->items->sum('delivered_qty');
                                $badge = match($delivery->status) {
                                    'ready' => 'bg-blue-100 text-blue-700',
                                    'partial' => 'bg-amber-100 text-amber-800',
                                    'done' => 'bg-emerald-100 text-emerald-700',
                                    default => 'bg-gray-100 text-gray-700',
                                };
                            @endphp
                            <tr class="hover:bg-gray-50/80">
                                <td class="px-4 py-3 font-semibold text-gray-900">
                                    <a href="{{ route('deliveries.show', $delivery) }}" class="text-[#017E84] hover:underline">
                                        {{ $delivery->delivery_number }}
                                    </a>
                                </td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('sales.show', $delivery->salesOrder) }}" class="font-medium text-[#714B67] hover:underline">
                                        {{ $delivery->salesOrder->so_number }}
                                    </a>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-800">{{ $delivery->salesOrder->customer->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $delivery->branch->code }} — {{ $delivery->branch->city }}</div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="font-semibold text-gray-800">{{ $deliveredQty }} / {{ $totalQty }} pcs</span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $badge }}">
                                        {{ strtoupper($delivery->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('deliveries.show', $delivery) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold transition {{ $delivery->status === 'done' ? 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50' : 'bg-[#714B67] hover:bg-[#5C3B54] text-white' }}">
                                        {{ $delivery->status === 'done' ? 'Lihat Log Scan' : 'Buka Scanner Barcode →' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-400">
                                    Belum ada Delivery Order. Konfirmasi Quotation terlebih dahulu pada menu Sales.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Vault Stock & Serial Barcode Master List --}}
        <div class="bg-white rounded-lg border border-gray-200 shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-gray-800">Katalog Stok Brankas &amp; Serial Barcode Perhiasan</h2>
                <span class="text-xs text-gray-500">Realtime Inventory</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-2.5">Serial Barcode</th>
                            <th class="px-4 py-2.5">SKU &amp; Nama Produk</th>
                            <th class="px-4 py-2.5">Cabang</th>
                            <th class="px-4 py-2.5">Kadar</th>
                            <th class="px-4 py-2.5 text-right">Berat</th>
                            <th class="px-4 py-2.5 text-right">Harga</th>
                            <th class="px-4 py-2.5 text-center">Stok Brankas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($products as $product)
                            <tr class="hover:bg-gray-50/80">
                                <td class="px-4 py-2.5 font-mono text-xs font-bold text-[#714B67]">{{ $product->serial_barcode }}</td>
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-gray-900">{{ $product->name }}</div>
                                    <div class="text-xs text-gray-400">{{ $product->sku }} • {{ $product->category }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-xs text-gray-600">{{ $product->branch->code }}</td>
                                <td class="px-4 py-2.5 text-xs text-amber-700 font-medium">{{ $product->karat }}</td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">{{ number_format($product->weight_gram, 2, ',', '.') }} gr</td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                                <td class="px-4 py-2.5 text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold {{ $product->stock_qty <= 5 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                                        {{ $product->stock_qty }} pcs
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
