@extends('layouts.erp')

@section('title', 'Dashboard ERP')

@section('control_panel')
    <div class="flex items-center gap-3">
        <a href="{{ route('sales.create') }}"
           class="inline-flex items-center gap-1.5 bg-[#714B67] hover:bg-[#5C3B54] text-white text-sm font-medium px-3.5 py-1.5 rounded-md shadow-xs transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Create Sales Order
        </a>
        <div>
            <h1 class="text-base sm:text-lg font-semibold text-gray-900">Dashboard ERP — Order-to-Cash (FI &amp; SD)</h1>
            <p class="text-xs text-gray-500">
                {{ $activeBranch ? "Menampilkan data khusus {$activeBranch->name} ({$activeBranch->city})" : 'Konsolidasi Head Office & Seluruh Cabang PT Megah Abadi' }}
            </p>
        </div>
    </div>
    <div class="flex items-center gap-2 text-xs">
        <a href="{{ route('deliveries.index') }}"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 font-medium transition">
            Scan Barcode Delivery
        </a>
        <a href="{{ route('accounting.index') }}"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-[#017E84] bg-[#017E84]/10 hover:bg-[#017E84]/15 text-[#017E84] font-medium transition">
            Buka Jurnal &amp; Piutang (FI)
        </a>
    </div>
@endsection

@section('content')
    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Penjualan (SD)</span>
                <span class="text-xs font-medium px-2 py-0.5 rounded-full bg-purple-50 text-[#714B67]">O2C</span>
            </div>
            <div class="mt-2 text-2xl font-bold text-gray-900">
                Rp {{ number_format($totalSales, 0, ',', '.') }}
            </div>
            <div class="mt-1 text-xs text-gray-500">
                Total Berat Terjual: <span class="font-semibold text-amber-700">{{ number_format($totalWeightSold, 2, ',', '.') }} gr</span>
            </div>
        </div>

        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Piutang Usaha (AR)</span>
                <span class="text-xs font-medium px-2 py-0.5 rounded-full bg-amber-50 text-amber-700">1102</span>
            </div>
            <div class="mt-2 text-2xl font-bold text-amber-700">
                Rp {{ number_format($outstandingAr, 0, ',', '.') }}
            </div>
            <div class="mt-1 text-xs text-gray-500">
                Total Tagihan Invoiced: Rp {{ number_format($totalInvoiced, 0, ',', '.') }}
            </div>
        </div>

        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Kas &amp; Bank Masuk (FI)</span>
                <span class="text-xs font-medium px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700">Paid</span>
            </div>
            <div class="mt-2 text-2xl font-bold text-emerald-700">
                Rp {{ number_format($totalCashIn, 0, ',', '.') }}
            </div>
            <div class="mt-1 text-xs text-gray-500">
                Total Jurnal Tercatat: <span class="font-semibold text-gray-700">{{ $recentJournalsCount }} Dokumen JE</span>
            </div>
        </div>

        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Stok Brankas Aktif</span>
                <span class="text-xs font-medium px-2 py-0.5 rounded-full bg-teal-50 text-[#017E84]">Vault</span>
            </div>
            <div class="mt-2 text-2xl font-bold text-gray-900">
                {{ number_format($totalStockUnits) }} <span class="text-sm font-medium text-gray-500">pcs</span>
            </div>
            <div class="mt-1 text-xs text-gray-500">
                Estimasi Berat Brankas: <span class="font-semibold text-gray-700">{{ number_format($totalStockGrams, 2, ',', '.') }} gr</span>
            </div>
        </div>
    </div>

    {{-- Order-to-Cash Pipeline Strip --}}
    <div class="bg-white rounded-lg border border-gray-200 p-4 mb-6 shadow-xs">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-sm font-semibold text-gray-800">Pipeline Order-to-Cash (SD → Inventory Barcode → FI)</h2>
            <a href="{{ route('sales.index') }}" class="text-xs font-medium text-[#017E84] hover:underline">Lihat semua Sales Order →</a>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <a href="{{ route('sales.index', ['status' => 'quotation']) }}"
               class="group rounded-lg border border-gray-200 hover:border-[#714B67] p-3 bg-gray-50/70 transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-gray-600">1. Quotation</span>
                    <span class="text-lg font-bold text-gray-800 group-hover:text-[#714B67]">{{ $pipelineCounts['quotation'] }}</span>
                </div>
                <div class="text-[11px] text-gray-500 mt-1">Penawaran menunggu konfirmasi</div>
            </a>
            <a href="{{ route('sales.index', ['status' => 'sales_order']) }}"
               class="group rounded-lg border border-blue-200 hover:border-blue-400 p-3 bg-blue-50/50 transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-blue-700">2. Sales Order</span>
                    <span class="text-lg font-bold text-blue-800">{{ $pipelineCounts['sales_order'] }}</span>
                </div>
                <div class="text-[11px] text-blue-600/80 mt-1">Siap scan barcode &amp; potong stok</div>
            </a>
            <a href="{{ route('sales.index', ['status' => 'delivered']) }}"
               class="group rounded-lg border border-amber-200 hover:border-amber-400 p-3 bg-amber-50/50 transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-amber-800">3. Delivered</span>
                    <span class="text-lg font-bold text-amber-900">{{ $pipelineCounts['delivered'] }}</span>
                </div>
                <div class="text-[11px] text-amber-700/80 mt-1">Siap auto-generate Invoice &amp; AR</div>
            </a>
            <a href="{{ route('sales.index', ['status' => 'invoiced']) }}"
               class="group rounded-lg border border-emerald-200 hover:border-emerald-400 p-3 bg-emerald-50/50 transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-emerald-700">4. Invoiced</span>
                    <span class="text-lg font-bold text-emerald-800">{{ $pipelineCounts['invoiced'] }}</span>
                </div>
                <div class="text-[11px] text-emerald-700/80 mt-1">Terjurnal di FI / menunggu bayar</div>
            </a>
        </div>
    </div>

    {{-- Two-Column Operational Panels --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left 2 Cols: Recent Sales Orders & Vault Stock --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Recent Sales Orders --}}
            <div class="bg-white rounded-lg border border-gray-200 shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-gray-800">Sales Orders Terbaru</h2>
                    <a href="{{ route('sales.create') }}" class="text-xs font-medium text-[#714B67] hover:underline">+ Buat SO Baru</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-200">
                            <tr>
                                <th class="px-4 py-2.5">Nomor SO</th>
                                <th class="px-4 py-2.5">Customer &amp; Cabang</th>
                                <th class="px-4 py-2.5 text-right">Berat</th>
                                <th class="px-4 py-2.5 text-right">Total</th>
                                <th class="px-4 py-2.5 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($recentOrders as $so)
                                <tr class="hover:bg-gray-50/80">
                                    <td class="px-4 py-2.5 font-semibold">
                                        <a href="{{ route('sales.show', $so) }}" class="text-[#017E84] hover:underline">{{ $so->so_number }}</a>
                                        <div class="text-[11px] font-normal text-gray-400">{{ $so->order_date->format('d M Y') }}</div>
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <div class="font-medium text-gray-800">{{ $so->customer->name }}</div>
                                        <div class="text-xs text-gray-500">{{ $so->branch->code }} — {{ $so->branch->city }}</div>
                                    </td>
                                    <td class="px-4 py-2.5 text-right text-gray-700 whitespace-nowrap">
                                        {{ number_format($so->total_weight_gram, 2, ',', '.') }} gr
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-semibold text-gray-900 whitespace-nowrap">
                                        Rp {{ number_format($so->total_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-2.5 text-center">
                                        @php
                                            $badge = match($so->status) {
                                                'quotation' => 'bg-gray-100 text-gray-700',
                                                'sales_order' => 'bg-blue-100 text-blue-700',
                                                'delivered' => 'bg-amber-100 text-amber-800',
                                                'invoiced' => 'bg-emerald-100 text-emerald-700',
                                                default => 'bg-gray-100 text-gray-700',
                                            };
                                        @endphp
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $badge }}">
                                            {{ $so->statusLabel() }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-gray-400">Belum ada Sales Order pada cabang ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Jewelry Stock Snapshot --}}
            <div class="bg-white rounded-lg border border-gray-200 shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-gray-800">Stok Perhiasan &amp; Serial Barcode Brankas</h2>
                    <a href="{{ route('deliveries.index') }}" class="text-xs font-medium text-[#017E84] hover:underline">Lihat semua produk →</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-200">
                            <tr>
                                <th class="px-4 py-2.5">Serial Barcode</th>
                                <th class="px-4 py-2.5">Produk</th>
                                <th class="px-4 py-2.5 text-right">Berat</th>
                                <th class="px-4 py-2.5 text-right">Harga</th>
                                <th class="px-4 py-2.5 text-center">Stok</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($lowStockProducts as $product)
                                <tr class="hover:bg-gray-50/80">
                                    <td class="px-4 py-2.5 font-mono text-xs font-semibold text-[#714B67]">
                                        {{ $product->serial_barcode }}
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <div class="font-medium text-gray-800">{{ $product->name }}</div>
                                        <div class="text-xs text-gray-500">{{ $product->category }} • {{ $product->branch->code }}</div>
                                    </td>
                                    <td class="px-4 py-2.5 text-right text-gray-700 whitespace-nowrap">
                                        {{ number_format($product->weight_gram, 2, ',', '.') }} gr
                                    </td>
                                    <td class="px-4 py-2.5 text-right text-gray-800 whitespace-nowrap">
                                        Rp {{ number_format($product->price, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-2.5 text-center">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $product->stock_qty <= 5 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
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

        {{-- Right Column: Actionable Queues (Deliveries & Unpaid Invoices) --}}
        <div class="space-y-6">
            {{-- Pending Barcode Deliveries --}}
            <div class="bg-white rounded-lg border border-gray-200 shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between bg-amber-50/40">
                    <h2 class="text-sm font-semibold text-gray-800">Antrian Scan Barcode</h2>
                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">{{ $pendingDeliveries->count() }}</span>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse($pendingDeliveries as $delivery)
                        <div class="p-4 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-semibold text-sm text-gray-900">{{ $delivery->delivery_number }}</div>
                                <div class="text-xs text-gray-500 truncate">{{ $delivery->salesOrder->so_number }} • {{ $delivery->salesOrder->customer->name }}</div>
                                <div class="text-[11px] text-gray-400 mt-0.5">{{ $delivery->branch->code }}</div>
                            </div>
                            <a href="{{ route('deliveries.show', $delivery) }}"
                               class="shrink-0 px-3 py-1.5 rounded-md bg-[#714B67] hover:bg-[#5C3B54] text-white text-xs font-medium transition">
                                Scan
                            </a>
                        </div>
                    @empty
                        <div class="p-5 text-center text-xs text-gray-400">
                            Semua delivery order sudah selesai di-scan.
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Outstanding Invoices (AR) --}}
            <div class="bg-white rounded-lg border border-gray-200 shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between bg-teal-50/40">
                    <h2 class="text-sm font-semibold text-gray-800">Piutang Belum Lunas (AR)</h2>
                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-teal-100 text-[#017E84]">{{ $unpaidInvoices->count() }}</span>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse($unpaidInvoices as $invoice)
                        <div class="p-4 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-semibold text-sm text-gray-900">{{ $invoice->invoice_number }}</div>
                                <div class="text-xs text-gray-500 truncate">{{ $invoice->customer->name }}</div>
                                <div class="text-xs font-semibold text-amber-700 mt-0.5">
                                    Sisa: Rp {{ number_format($invoice->balanceDue(), 0, ',', '.') }}
                                </div>
                            </div>
                            <a href="{{ route('accounting.index', ['tab' => 'invoices']) }}"
                               class="shrink-0 px-3 py-1.5 rounded-md bg-[#017E84] hover:bg-[#01666B] text-white text-xs font-medium transition">
                                Bayar
                            </a>
                        </div>
                    @empty
                        <div class="p-5 text-center text-xs text-gray-400">
                            Tidak ada piutang tertunggak.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
