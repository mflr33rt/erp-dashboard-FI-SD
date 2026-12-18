@extends('layouts.erp')

@section('title', 'Scan Barcode ' . $delivery->delivery_number)

@section('control_panel')
    <div class="flex items-center gap-3">
        <a href="{{ route('deliveries.index') }}" class="text-sm text-gray-500 hover:text-gray-800">← Delivery Orders</a>
        <span class="text-gray-300">/</span>
        <h1 class="text-base sm:text-lg font-bold text-gray-900">{{ $delivery->delivery_number }}</h1>
        <span class="text-xs px-2.5 py-0.5 rounded-full font-semibold {{ $delivery->status === 'done' ? 'bg-emerald-100 text-emerald-700' : ($delivery->status === 'partial' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-700') }}">
            {{ strtoupper($delivery->status) }}
        </span>
    </div>
    <a href="{{ route('sales.show', $delivery->salesOrder) }}" class="text-xs font-semibold text-[#017E84] hover:underline">
        Lihat Sales Order ({{ $delivery->salesOrder->so_number }}) →
    </a>
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left 2 Columns: Barcode Scanner & Items --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Barcode Scanner Panel --}}
            @if($delivery->status !== 'done')
                <div class="bg-white rounded-lg border-2 border-[#714B67]/30 p-6 shadow-xs">
                    <div class="flex items-center gap-2.5 mb-2">
                        <div class="w-9 h-9 rounded-lg bg-[#714B67] text-white flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7h2v10H3V7zm4 0h1v10H7V7zm3 0h2v10h-2V7zm4 0h1v10h-1V7zm3 0h2v10h-2V7zm3 0h1v10h-1V7z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-gray-900">Odoo Barcode Scanner — Potong Stok Brankas</h2>
                            <p class="text-xs text-gray-500">Arahkan scanner fisik ke barcode sertifikat perhiasan atau klik tombol <strong>Simulasi Scan</strong> di bawah.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('deliveries.scan', $delivery) }}" class="mt-4 flex flex-col sm:flex-row gap-3">
                        @csrf
                        <input type="text"
                               name="barcode"
                               id="barcodeInput"
                               autofocus
                               required
                               placeholder="Scan / ketik Serial Barcode (contoh: MA18K-JKT-0002)..."
                               class="flex-1 rounded-md border border-gray-300 px-4 py-2.5 text-sm font-mono focus:border-[#714B67] focus:outline-none focus:ring-2 focus:ring-[#714B67]/30">
                        <button type="submit"
                                class="px-5 py-2.5 rounded-md bg-[#714B67] hover:bg-[#5C3B54] text-white text-sm font-semibold shadow-xs cursor-pointer transition whitespace-nowrap">
                            Scan &amp; Potong Stok
                        </button>
                    </form>
                </div>
            @else
                <div class="bg-emerald-50 rounded-lg border border-emerald-200 p-5 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div class="text-emerald-800 font-bold text-base">✓ Seluruh Perhiasan Selesai Di-Scan &amp; Stok Terpotong!</div>
                        <div class="text-xs text-emerald-700 mt-0.5">
                            Delivery selesai pada {{ $delivery->delivered_at?->format('d M Y H:i') }}. Status Sales Order kini <strong>{{ $delivery->salesOrder->statusLabel() }}</strong>.
                        </div>
                    </div>
                    @if(!$delivery->salesOrder->invoice)
                        <form method="POST" action="{{ route('sales.invoice', $delivery->salesOrder) }}">
                            @csrf
                            <button type="submit"
                                    class="px-4 py-2 rounded-md bg-[#017E84] hover:bg-[#01666B] text-white text-sm font-semibold shadow-xs cursor-pointer transition">
                                Auto-Generate Invoice &amp; Jurnal AR →
                            </button>
                        </form>
                    @else
                        <a href="{{ route('accounting.index', ['tab' => 'invoices']) }}"
                           class="px-4 py-2 rounded-md bg-[#017E84] hover:bg-[#01666B] text-white text-sm font-semibold shadow-xs transition">
                            Buka Invoice {{ $delivery->salesOrder->invoice->invoice_number }} →
                        </a>
                    @endif
                </div>
            @endif

            {{-- Items Checklist --}}
            <div class="bg-white rounded-lg border border-gray-200 shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-800">Daftar Perhiasan yang Harus Di-Scan ({{ $delivery->salesOrder->so_number }})</h3>
                    <span class="text-xs text-gray-500">Customer: <strong>{{ $delivery->salesOrder->customer->name }}</strong></span>
                </div>
                <div class="divide-y divide-gray-100">
                    @foreach($delivery->salesOrder->items as $item)
                        @php
                            $done = $item->delivered_qty >= $item->quantity;
                            $pct = $item->quantity > 0 ? round(($item->delivered_qty / $item->quantity) * 100) : 0;
                        @endphp
                        <div class="p-4 flex flex-wrap items-center justify-between gap-4 {{ $done ? 'bg-emerald-50/40' : '' }}">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-purple-50 text-[#714B67] border border-purple-200">
                                        {{ $item->product->serial_barcode }}
                                    </span>
                                    <span class="text-xs text-gray-500">{{ $item->product->weight_gram }} gr/pcs</span>
                                </div>
                                <div class="font-semibold text-gray-900 mt-1">{{ $item->product->name }}</div>
                                <div class="text-xs text-gray-500 mt-0.5">
                                    Stok Brankas Tersisa: <strong class="{{ $item->product->stock_qty <= 3 ? 'text-rose-600' : 'text-gray-800' }}">{{ $item->product->stock_qty }} pcs</strong>
                                </div>
                                <div class="mt-2 w-full max-w-xs bg-gray-200 rounded-full h-2 overflow-hidden">
                                    <div class="h-2 rounded-full transition-all {{ $done ? 'bg-emerald-500' : 'bg-[#714B67]' }}" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
                                <div class="text-right">
                                    <div class="text-lg font-bold {{ $done ? 'text-emerald-700' : 'text-gray-900' }}">
                                        {{ $item->delivered_qty }} / {{ $item->quantity }}
                                    </div>
                                    <div class="text-[11px] text-gray-400">Scanned</div>
                                </div>

                                @if(!$done && $delivery->status !== 'done')
                                    <form method="POST" action="{{ route('deliveries.scan', $delivery) }}">
                                        @csrf
                                        <input type="hidden" name="barcode" value="{{ $item->product->serial_barcode }}">
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-md bg-[#017E84] hover:bg-[#01666B] text-white text-xs font-semibold cursor-pointer transition whitespace-nowrap">
                                            Simulasi Scan (+1)
                                        </button>
                                    </form>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold">✓ Selesai</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Right Column: Scan Audit Log --}}
        <div class="bg-white rounded-lg border border-gray-200 shadow-xs overflow-hidden h-fit">
            <div class="px-4 py-3 border-b border-gray-200 bg-gray-50">
                <h3 class="text-sm font-semibold text-gray-800">Log Scan Barcode Real-Time</h3>
                <p class="text-[11px] text-gray-500">Cabang: {{ $delivery->branch->name }}</p>
            </div>
            <div class="divide-y divide-gray-100 max-h-[480px] overflow-y-auto">
                @forelse(array_reverse($delivery->scanned_barcodes ?? []) as $log)
                    <div class="p-3.5 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-bold text-[#714B67]">{{ $log['barcode'] }}</span>
                            <span class="text-gray-400">{{ $log['scanned_at'] }}</span>
                        </div>
                        <div class="font-medium text-gray-800 mt-0.5">{{ $log['product_name'] }}</div>
                        <div class="text-gray-500 mt-0.5">
                            Berat: {{ number_format($log['weight_gram'], 2, ',', '.') }} gr • Sisa stok: <strong>{{ $log['remaining_stock'] }} pcs</strong>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-gray-400">
                        Belum ada barcode yang di-scan untuk Delivery Order ini.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
