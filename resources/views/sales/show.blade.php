@extends('layouts.erp')

@section('title', $salesOrder->so_number)

@section('control_panel')
    <div class="flex items-center gap-3">
        <a href="{{ route('sales.index') }}" class="text-sm text-gray-500 hover:text-gray-800">← Sales Orders</a>
        <span class="text-gray-300">/</span>
        <h1 class="text-base sm:text-lg font-bold text-gray-900">{{ $salesOrder->so_number }}</h1>
    </div>

    {{-- Odoo Smart Buttons --}}
    <div class="flex items-center gap-2">
        @if($salesOrder->delivery)
            <a href="{{ route('deliveries.show', $salesOrder->delivery) }}"
               class="inline-flex items-center gap-2 px-3 py-1.5 rounded-md border border-gray-300 bg-white hover:bg-gray-50 text-xs font-semibold text-gray-700 shadow-2xs transition">
                <span class="w-2 h-2 rounded-full {{ $salesOrder->delivery->status === 'done' ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                Delivery: {{ $salesOrder->delivery->delivery_number }}
            </a>
        @endif
        @if($salesOrder->invoice)
            <a href="{{ route('accounting.index', ['tab' => 'invoices']) }}"
               class="inline-flex items-center gap-2 px-3 py-1.5 rounded-md border border-[#017E84]/40 bg-teal-50 hover:bg-teal-100/70 text-xs font-semibold text-[#017E84] shadow-2xs transition">
                Invoice: {{ $salesOrder->invoice->invoice_number }} ({{ strtoupper($salesOrder->invoice->status) }})
            </a>
        @endif
    </div>
@endsection

@section('content')
    <div class="bg-white rounded-lg border border-gray-200 shadow-xs overflow-hidden">
        {{-- Odoo Action Bar + Statusbar Pipeline --}}
        <div class="px-6 py-3.5 bg-gray-50 border-b border-gray-200 flex flex-wrap items-center justify-between gap-4">
            {{-- Left Contextual Action Buttons --}}
            <div class="flex flex-wrap items-center gap-2">
                @if($salesOrder->status === 'quotation')
                    <form method="POST" action="{{ route('sales.confirm', $salesOrder) }}">
                        @csrf
                        <button type="submit"
                                class="px-4 py-1.5 rounded-md bg-[#714B67] hover:bg-[#5C3B54] text-white text-sm font-semibold shadow-xs cursor-pointer transition">
                            Confirm Order (→ Sales Order)
                        </button>
                    </form>
                @elseif($salesOrder->status === 'sales_order' && $salesOrder->delivery)
                    <a href="{{ route('deliveries.show', $salesOrder->delivery) }}"
                       class="px-4 py-1.5 rounded-md bg-[#714B67] hover:bg-[#5C3B54] text-white text-sm font-semibold shadow-xs transition">
                        Buka Scan Barcode Delivery ({{ $salesOrder->delivery->delivery_number }}) →
                    </a>
                @elseif($salesOrder->status === 'delivered')
                    <form method="POST" action="{{ route('sales.invoice', $salesOrder) }}">
                        @csrf
                        <button type="submit"
                                class="px-4 py-1.5 rounded-md bg-[#017E84] hover:bg-[#01666B] text-white text-sm font-semibold shadow-xs cursor-pointer transition">
                            Auto-Generate Invoice &amp; Jurnal AR
                        </button>
                    </form>
                @elseif($salesOrder->status === 'invoiced' && $salesOrder->invoice)
                    @if($salesOrder->invoice->balanceDue() > 0)
                        <button type="button" onclick="document.getElementById('soPaymentModal').classList.remove('hidden')"
                                class="px-4 py-1.5 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-xs cursor-pointer transition">
                            Register Payment (Sisa Rp {{ number_format($salesOrder->invoice->balanceDue(), 0, ',', '.') }})
                        </button>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-emerald-100 text-emerald-800 text-xs font-bold">
                            ✓ Lunas (Paid in Full)
                        </span>
                    @endif
                    <a href="{{ route('accounting.index', ['tab' => 'journals']) }}"
                       class="px-3.5 py-1.5 rounded-md border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-sm font-medium transition">
                        Lihat Jurnal AR
                    </a>
                @endif
            </div>

            {{-- Right: Odoo Chevron Statusbar --}}
            @php
                $steps = [
                    'quotation' => 'Quotation',
                    'sales_order' => 'Sales Order',
                    'delivered' => 'Delivered',
                    'invoiced' => 'Invoiced',
                ];
                $orderMap = ['quotation' => 1, 'sales_order' => 2, 'delivered' => 3, 'invoiced' => 4];
                $currentStep = $orderMap[$salesOrder->status] ?? 1;
            @endphp
            <div class="flex items-center border border-gray-300 rounded-md overflow-hidden text-xs font-semibold bg-white">
                @foreach($steps as $key => $label)
                    @php $stepNum = $orderMap[$key]; @endphp
                    <div class="px-3 py-1.5 flex items-center gap-1.5 {{ $loop->last ? '' : 'border-r border-gray-200' }}
                        {{ $stepNum === $currentStep ? 'bg-[#714B67] text-white' : ($stepNum < $currentStep ? 'bg-purple-50 text-[#714B67]' : 'text-gray-400') }}">
                        @if($stepNum < $currentStep)
                            <span>✓</span>
                        @endif
                        <span>{{ $label }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Sheet Body --}}
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pb-6 border-b border-gray-200">
                <div>
                    <div class="text-xs font-semibold uppercase text-gray-400">Customer</div>
                    <div class="text-lg font-bold text-gray-900 mt-0.5">{{ $salesOrder->customer->name }}</div>
                    <div class="text-sm text-gray-600">{{ $salesOrder->customer->address }}</div>
                    <div class="text-xs text-gray-500 mt-1">
                        {{ $salesOrder->customer->email }} • {{ $salesOrder->customer->phone }}
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <div class="text-xs font-semibold uppercase text-gray-400">Cabang / Unit</div>
                        <div class="font-semibold text-gray-900 mt-0.5">{{ $salesOrder->branch->name }}</div>
                        <div class="text-xs text-gray-500">{{ $salesOrder->branch->code }} • {{ $salesOrder->branch->city }}</div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold uppercase text-gray-400">Tanggal Order</div>
                        <div class="font-semibold text-gray-900 mt-0.5">{{ $salesOrder->order_date->format('d F Y') }}</div>
                        <div class="text-xs text-gray-500">Total Berat: {{ number_format($salesOrder->total_weight_gram, 2, ',', '.') }} gr</div>
                    </div>
                </div>
            </div>

            {{-- Order Lines Table --}}
            <div class="mt-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-3">Rincian Item Perhiasan</h2>
                <div class="overflow-x-auto border border-gray-200 rounded-lg">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-200">
                            <tr>
                                <th class="px-4 py-2.5">Produk &amp; Serial Barcode</th>
                                <th class="px-4 py-2.5 text-center">Qty Order</th>
                                <th class="px-4 py-2.5 text-center">Terkirim (Scan)</th>
                                <th class="px-4 py-2.5 text-right">Berat Total</th>
                                <th class="px-4 py-2.5 text-right">Harga Satuan</th>
                                <th class="px-4 py-2.5 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($salesOrder->items as $item)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-gray-900">{{ $item->product->name }}</div>
                                        <div class="text-xs text-gray-500 font-mono">
                                            Barcode: <span class="text-[#714B67] font-semibold">{{ $item->product->serial_barcode }}</span>
                                            • {{ $item->product->karat }} • Stok Brankas: {{ $item->product->stock_qty }} pcs
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-center font-semibold">{{ $item->quantity }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $item->delivered_qty >= $item->quantity ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $item->delivered_qty }} / {{ $item->quantity }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">{{ number_format($item->weight_gram, 2, ',', '.') }} gr</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right font-semibold whitespace-nowrap">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Footer Summary --}}
            <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="text-sm text-gray-600">
                    <div class="text-xs font-semibold uppercase text-gray-400 mb-1">Catatan</div>
                    <p class="bg-gray-50 rounded-md p-3 border border-gray-200">{{ $salesOrder->notes ?: 'Tidak ada catatan tambahan.' }}</p>
                </div>

                <div class="bg-gray-50 rounded-lg border border-gray-200 p-4 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Untaxed Amount (Subtotal):</span>
                        <span class="font-medium">Rp {{ number_format($salesOrder->subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">PPN Keluaran (11%):</span>
                        <span class="font-medium">Rp {{ number_format($salesOrder->tax_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="pt-2 border-t border-gray-300 flex justify-between text-base font-bold">
                        <span>Total:</span>
                        <span class="text-[#714B67]">Rp {{ number_format($salesOrder->total_amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Register Payment Modal (when Invoiced & Unpaid) --}}
    @if($salesOrder->invoice && $salesOrder->invoice->balanceDue() > 0)
        <div id="soPaymentModal" class="hidden fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full overflow-hidden border border-gray-200">
                <div class="px-5 py-3.5 bg-[#714B67] text-white flex items-center justify-between">
                    <h3 class="font-semibold text-sm">Register Payment — {{ $salesOrder->invoice->invoice_number }}</h3>
                    <button type="button" onclick="document.getElementById('soPaymentModal').classList.add('hidden')" class="text-white/80 hover:text-white cursor-pointer">✕</button>
                </div>
                <form method="POST" action="{{ route('accounting.invoices.pay', $salesOrder->invoice) }}" class="p-5 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Nominal Pembayaran (Rp)</label>
                        <input type="number" name="amount" step="1" max="{{ $salesOrder->invoice->balanceDue() }}" value="{{ (int) $salesOrder->invoice->balanceDue() }}" required
                               class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm font-semibold focus:border-[#714B67] focus:outline-none">
                        <div class="text-xs text-gray-500 mt-1">Sisa Tagihan: Rp {{ number_format($salesOrder->invoice->balanceDue(), 0, ',', '.') }}</div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Metode Bayar</label>
                            <select name="payment_method" class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm bg-white">
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="cash">Tunai (Cash)</option>
                                <option value="edc">EDC / Kartu</option>
                                <option value="qris">QRIS</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Tanggal Bayar</label>
                            <input type="date" name="payment_date" value="{{ now()->toDateString() }}" required
                                   class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Referensi / Bukti Transfer</label>
                        <input type="text" name="reference" placeholder="Contoh: TRF-BCA-202612"
                               class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('soPaymentModal').classList.add('hidden')"
                                class="px-4 py-2 rounded-md border border-gray-300 text-sm text-gray-700 cursor-pointer">Batal</button>
                        <button type="submit"
                                class="px-4 py-2 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold cursor-pointer">
                            Create Payment &amp; Post Journal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
