@extends('layouts.erp')

@section('title', 'Financial Accounting (FI)')

@section('control_panel')
    <div>
        <h1 class="text-base sm:text-lg font-semibold text-gray-900">Financial Accounting (FI) — Invoices, Jurnal AR &amp; Payments</h1>
        <p class="text-xs text-gray-500">Otomatisasi Jurnal Piutang (1102), Pendapatan Penjualan (4101), PPN Keluaran (2102), dan Kas/Bank (1101/1103)</p>
    </div>

    <div class="flex items-center gap-1.5 text-xs">
        <a href="{{ route('accounting.index', ['tab' => 'invoices']) }}"
           class="px-3 py-1.5 rounded-md font-semibold border transition {{ $tab === 'invoices' ? 'bg-[#714B67] text-white border-[#714B67]' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
            Customer Invoices ({{ $invoices->count() }})
        </a>
        <a href="{{ route('accounting.index', ['tab' => 'journals']) }}"
           class="px-3 py-1.5 rounded-md font-semibold border transition {{ $tab === 'journals' ? 'bg-[#714B67] text-white border-[#714B67]' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
            Journal Entries ({{ $journalEntries->count() }})
        </a>
        <a href="{{ route('accounting.index', ['tab' => 'payments']) }}"
           class="px-3 py-1.5 rounded-md font-semibold border transition {{ $tab === 'payments' ? 'bg-[#714B67] text-white border-[#714B67]' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
            Payments ({{ $payments->count() }})
        </a>
    </div>
@endsection

@section('content')
    {{-- FI Summary Strip --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-xs">
            <div class="text-xs font-semibold uppercase text-gray-500">Piutang Usaha Aktif (AR)</div>
            <div class="mt-1.5 text-xl font-bold text-amber-700">Rp {{ number_format($totalReceivable, 0, ',', '.') }}</div>
            <div class="text-[11px] text-gray-400 mt-0.5">Akun 1102 — Accounts Receivable</div>
        </div>
        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-xs">
            <div class="text-xs font-semibold uppercase text-gray-500">Pendapatan Penjualan (Net)</div>
            <div class="mt-1.5 text-xl font-bold text-gray-900">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
            <div class="text-[11px] text-gray-400 mt-0.5">Akun 4101 — Sales Revenue</div>
        </div>
        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-xs">
            <div class="text-xs font-semibold uppercase text-gray-500">Kas &amp; Bank Diterima</div>
            <div class="mt-1.5 text-xl font-bold text-emerald-700">Rp {{ number_format($totalCashReceived, 0, ',', '.') }}</div>
            <div class="text-[11px] text-gray-400 mt-0.5">Akun 1101 / 1103 — Cash &amp; Bank</div>
        </div>
        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-xs">
            <div class="text-xs font-semibold uppercase text-gray-500">General Ledger Balance</div>
            <div class="mt-1.5 text-xl font-bold {{ abs($totalDebit - $totalCredit) < 0.01 ? 'text-[#017E84]' : 'text-rose-600' }}">
                {{ abs($totalDebit - $totalCredit) < 0.01 ? 'BALANCED ✓' : 'UNBALANCED' }}
            </div>
            <div class="text-[11px] text-gray-400 mt-0.5">
                D: Rp {{ number_format($totalDebit, 0, ',', '.') }} | K: Rp {{ number_format($totalCredit, 0, ',', '.') }}
            </div>
        </div>
    </div>

    {{-- TAB 1: Customer Invoices --}}
    @if($tab === 'invoices')
        <div class="bg-white rounded-lg border border-gray-200 shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-gray-800">Customer Invoices (Tagihan Penjualan)</h2>
                <span class="text-xs text-gray-500">Klik <strong>Register Payment</strong> untuk mencatat pelunasan &amp; jurnal kas</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3">Nomor Invoice</th>
                            <th class="px-4 py-3">Customer &amp; SO</th>
                            <th class="px-4 py-3">Tgl / Jatuh Tempo</th>
                            <th class="px-4 py-3 text-right">Total Tagihan</th>
                            <th class="px-4 py-3 text-right">Terbayar</th>
                            <th class="px-4 py-3 text-right">Sisa Piutang</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($invoices as $invoice)
                            @php
                                $balance = $invoice->balanceDue();
                                $badge = match($invoice->status) {
                                    'paid' => 'bg-emerald-100 text-emerald-700',
                                    'partial' => 'bg-amber-100 text-amber-800',
                                    default => 'bg-blue-100 text-blue-700',
                                };
                            @endphp
                            <tr class="hover:bg-gray-50/80">
                                <td class="px-4 py-3 font-semibold text-gray-900">
                                    {{ $invoice->invoice_number }}
                                    <div class="text-[11px] text-gray-400 font-normal">{{ $invoice->branch->code }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900">{{ $invoice->customer->name }}</div>
                                    <a href="{{ route('sales.show', $invoice->salesOrder) }}" class="text-xs text-[#017E84] hover:underline">
                                        {{ $invoice->salesOrder->so_number }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">
                                    <div>{{ $invoice->invoice_date->format('d M Y') }}</div>
                                    <div class="text-gray-400">Due: {{ $invoice->due_date->format('d M Y') }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold whitespace-nowrap">
                                    Rp {{ number_format($invoice->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right text-emerald-700 whitespace-nowrap">
                                    Rp {{ number_format($invoice->paid_amount, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right font-bold {{ $balance > 0 ? 'text-amber-700' : 'text-gray-400' }} whitespace-nowrap">
                                    Rp {{ number_format($balance, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $badge }}">
                                        {{ strtoupper($invoice->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @if($balance > 0)
                                        <button type="button"
                                                onclick="openPaymentModal({{ $invoice->id }}, '{{ $invoice->invoice_number }}', '{{ addslashes($invoice->customer->name) }}', {{ (int) $balance }})"
                                                class="px-3 py-1.5 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-2xs cursor-pointer transition">
                                            Register Payment
                                        </button>
                                    @else
                                        <span class="text-xs font-semibold text-emerald-700">✓ Lunas</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-gray-400">
                                    Belum ada Customer Invoice. Selesaikan Delivery terlebih dahulu lalu klik Generate Invoice.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 2: Journal Entries --}}
    @if($tab === 'journals')
        <div class="bg-white rounded-lg border border-gray-200 shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-gray-800">Journal Entries — Buku Besar Otomatis (Double-Entry)</h2>
                <span class="text-xs text-gray-500">Auto-posted dari Invoice (AR) &amp; Register Payment</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3">No. Jurnal</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Ref &amp; Cabang</th>
                            <th class="px-4 py-3">Akun (COA)</th>
                            <th class="px-4 py-3">Keterangan</th>
                            <th class="px-4 py-3 text-right">Debit</th>
                            <th class="px-4 py-3 text-right">Kredit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($journalEntries as $je)
                            <tr class="hover:bg-gray-50/80">
                                <td class="px-4 py-2.5 font-mono text-xs font-bold text-[#714B67] whitespace-nowrap">{{ $je->entry_number }}</td>
                                <td class="px-4 py-2.5 text-xs text-gray-600 whitespace-nowrap">{{ $je->entry_date->format('d M Y') }}</td>
                                <td class="px-4 py-2.5 text-xs">
                                    <div class="font-semibold text-gray-800">{{ $je->reference }}</div>
                                    <div class="text-gray-400">{{ $je->branch->code }}</div>
                                </td>
                                <td class="px-4 py-2.5">
                                    <span class="font-mono text-xs px-1.5 py-0.5 rounded bg-gray-100 text-gray-700 font-semibold">{{ $je->account_code }}</span>
                                    <span class="text-gray-800 font-medium ml-1">{{ $je->account_name }}</span>
                                </td>
                                <td class="px-4 py-2.5 text-xs text-gray-600">{{ $je->description }}</td>
                                <td class="px-4 py-2.5 text-right font-semibold whitespace-nowrap {{ (float) $je->debit > 0 ? 'text-gray-900' : 'text-gray-300' }}">
                                    {{ (float) $je->debit > 0 ? 'Rp ' . number_format($je->debit, 0, ',', '.') : '—' }}
                                </td>
                                <td class="px-4 py-2.5 text-right font-semibold whitespace-nowrap {{ (float) $je->credit > 0 ? 'text-[#017E84]' : 'text-gray-300' }}">
                                    {{ (float) $je->credit > 0 ? 'Rp ' . number_format($je->credit, 0, ',', '.') : '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-gray-400">Belum ada jurnal akuntansi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($journalEntries->isNotEmpty())
                        <tfoot class="bg-gray-50 border-t-2 border-gray-300 font-bold text-sm">
                            <tr>
                                <td colspan="5" class="px-4 py-3 text-right uppercase text-xs text-gray-600">Total General Ledger</td>
                                <td class="px-4 py-3 text-right text-gray-900 whitespace-nowrap">Rp {{ number_format($totalDebit, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-[#017E84] whitespace-nowrap">Rp {{ number_format($totalCredit, 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 3: Payments History --}}
    @if($tab === 'payments')
        <div class="bg-white rounded-lg border border-gray-200 shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-200">
                <h2 class="text-sm font-semibold text-gray-800">Riwayat Pembayaran Masuk (Customer Payments)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3">No. Payment</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Invoice &amp; Customer</th>
                            <th class="px-4 py-3">Metode</th>
                            <th class="px-4 py-3">Referensi</th>
                            <th class="px-4 py-3 text-right">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($payments as $payment)
                            <tr class="hover:bg-gray-50/80">
                                <td class="px-4 py-3 font-mono text-xs font-bold text-[#017E84]">{{ $payment->payment_number }}</td>
                                <td class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">{{ $payment->payment_date->format('d M Y') }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-gray-900">{{ $payment->invoice->invoice_number }}</div>
                                    <div class="text-xs text-gray-500">{{ $payment->invoice->customer->name }} • {{ $payment->branch->code }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700 text-xs font-medium">{{ $payment->methodLabel() }}</span>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600">{{ $payment->reference ?: '—' }}</td>
                                <td class="px-4 py-3 text-right font-bold text-emerald-700 whitespace-nowrap">
                                    Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-400">Belum ada pembayaran yang dicatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Reusable Register Payment Modal --}}
    <div id="paymentModal" class="hidden fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full overflow-hidden border border-gray-200">
            <div class="px-5 py-3.5 bg-[#714B67] text-white flex items-center justify-between">
                <div>
                    <h3 class="font-semibold text-sm" id="modalTitle">Register Payment</h3>
                    <p class="text-[11px] text-white/80" id="modalCustomer"></p>
                </div>
                <button type="button" onclick="closePaymentModal()" class="text-white/80 hover:text-white cursor-pointer">✕</button>
            </div>
            <form method="POST" id="paymentForm" action="" class="p-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Jumlah Pembayaran (Rp)</label>
                    <input type="number" name="amount" id="modalAmount" step="1" min="1" required
                           class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm font-semibold focus:border-[#714B67] focus:outline-none">
                    <div class="text-xs text-gray-500 mt-1" id="modalRemainingHint"></div>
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
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Nomor Referensi / Memo</label>
                    <input type="text" name="reference" placeholder="Contoh: BCA-TRF-202612"
                           class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" onclick="closePaymentModal()"
                            class="px-4 py-2 rounded-md border border-gray-300 text-sm text-gray-700 cursor-pointer">Batal</button>
                    <button type="submit"
                            class="px-4 py-2 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold cursor-pointer">
                        Confirm Payment &amp; Post Journal
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openPaymentModal(invoiceId, invoiceNumber, customerName, balance) {
        document.getElementById('modalTitle').textContent = 'Register Payment — ' + invoiceNumber;
        document.getElementById('modalCustomer').textContent = customerName;
        const amountInput = document.getElementById('modalAmount');
        amountInput.value = balance;
        amountInput.max = balance;
        document.getElementById('modalRemainingHint').textContent = 'Sisa tagihan: Rp ' + balance.toLocaleString('id-ID');
        document.getElementById('paymentForm').action = '/accounting/invoices/' + invoiceId + '/pay';
        document.getElementById('paymentModal').classList.remove('hidden');
    }

    function closePaymentModal() {
        document.getElementById('paymentModal').classList.add('hidden');
    }
</script>
@endpush
