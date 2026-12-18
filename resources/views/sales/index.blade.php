@extends('layouts.erp')

@section('title', 'Sales Orders (SD)')

@section('control_panel')
    <div class="flex items-center gap-3">
        <a href="{{ route('sales.create') }}"
           class="inline-flex items-center gap-1.5 bg-[#714B67] hover:bg-[#5C3B54] text-white text-sm font-medium px-3.5 py-1.5 rounded-md shadow-xs transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            New Quotation
        </a>
        <div>
            <h1 class="text-base sm:text-lg font-semibold text-gray-900">Sales Orders &amp; Quotations</h1>
            <p class="text-xs text-gray-500">Alur SD: Quotation → Sales Order → Delivered (Barcode) → Invoiced (AR)</p>
        </div>
    </div>

    {{-- Status Filter Pills --}}
    <div class="flex flex-wrap items-center gap-1.5 text-xs">
        <a href="{{ route('sales.index') }}"
           class="px-2.5 py-1 rounded-md border font-medium transition {{ !$status ? 'bg-[#714B67] text-white border-[#714B67]' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
            Semua ({{ $statusCounts->sum() }})
        </a>
        @foreach(['quotation' => 'Quotation', 'sales_order' => 'Sales Order', 'delivered' => 'Delivered', 'invoiced' => 'Invoiced'] as $key => $label)
            <a href="{{ route('sales.index', ['status' => $key]) }}"
               class="px-2.5 py-1 rounded-md border font-medium transition {{ $status === $key ? 'bg-[#714B67] text-white border-[#714B67]' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
                {{ $label }} ({{ $statusCounts[$key] ?? 0 }})
            </a>
        @endforeach
    </div>
@endsection

@section('content')
    <div class="bg-white rounded-lg border border-gray-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-3">Nomor SO</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Cabang</th>
                        <th class="px-4 py-3 text-right">Total Berat</th>
                        <th class="px-4 py-3 text-right">Grand Total</th>
                        <th class="px-4 py-3 text-center">Status O2C</th>
                        <th class="px-4 py-3 text-right">Aksi Cepat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($salesOrders as $so)
                        @php
                            $badge = match($so->status) {
                                'quotation' => 'bg-gray-100 text-gray-700',
                                'sales_order' => 'bg-blue-100 text-blue-700',
                                'delivered' => 'bg-amber-100 text-amber-800',
                                'invoiced' => 'bg-emerald-100 text-emerald-700',
                                default => 'bg-gray-100 text-gray-700',
                            };
                        @endphp
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-4 py-3 font-semibold">
                                <a href="{{ route('sales.show', $so) }}" class="text-[#017E84] hover:underline">{{ $so->so_number }}</a>
                            </td>
                            <td class="px-4 py-3 text-gray-600 whitespace-nowrap">{{ $so->order_date->format('d M Y') }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-900">{{ $so->customer->name }}</div>
                                <div class="text-xs text-gray-400">{{ $so->customer->code }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600">
                                <span class="font-semibold text-gray-800">{{ $so->branch->code }}</span><br>
                                {{ $so->branch->city }}
                            </td>
                            <td class="px-4 py-3 text-right text-gray-700 whitespace-nowrap">
                                {{ number_format($so->total_weight_gram, 2, ',', '.') }} gr
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-gray-900 whitespace-nowrap">
                                Rp {{ number_format($so->total_amount, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $badge }}">
                                    {{ $so->statusLabel() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($so->status === 'quotation')
                                        <form method="POST" action="{{ route('sales.confirm', $so) }}">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded bg-[#714B67] hover:bg-[#5C3B54] text-white text-xs font-medium cursor-pointer">
                                                Confirm
                                            </button>
                                        </form>
                                    @elseif($so->status === 'sales_order' && $so->delivery)
                                        <a href="{{ route('deliveries.show', $so->delivery) }}"
                                           class="px-2.5 py-1 rounded bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium">
                                            Scan Barcode
                                        </a>
                                    @elseif($so->status === 'delivered')
                                        <form method="POST" action="{{ route('sales.invoice', $so) }}">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded bg-[#017E84] hover:bg-[#01666B] text-white text-xs font-medium cursor-pointer">
                                                Generate Invoice
                                            </button>
                                        </form>
                                    @elseif($so->status === 'invoiced' && $so->invoice)
                                        <a href="{{ route('accounting.index', ['tab' => 'invoices']) }}"
                                           class="px-2.5 py-1 rounded border border-emerald-300 bg-emerald-50 text-emerald-700 text-xs font-medium">
                                            {{ $so->invoice->invoice_number }} ({{ ucfirst($so->invoice->status) }})
                                        </a>
                                    @endif
                                    <a href="{{ route('sales.show', $so) }}"
                                       class="px-2.5 py-1 rounded border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-xs font-medium">
                                        Detail
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-gray-400">
                                Belum ada Sales Order. Klik <strong>New Quotation</strong> untuk membuat transaksi baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
