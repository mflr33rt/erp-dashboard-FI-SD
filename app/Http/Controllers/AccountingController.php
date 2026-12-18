<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\Payment;
use App\Services\OrderToCashService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class AccountingController extends Controller
{
    public function __construct(private readonly OrderToCashService $o2cService) {}

    public function index(Request $request): View
    {
        $branchId = session('active_branch_id');
        $tab = $request->query('tab', 'invoices');

        $invoices = Invoice::with(['customer', 'branch', 'salesOrder', 'payments'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest('id')
            ->get();

        $journalEntries = JournalEntry::with('branch')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest('id')
            ->get();

        $payments = Payment::with(['invoice.customer', 'branch'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest('id')
            ->get();

        $totalReceivable = (float) $invoices->sum(fn (Invoice $inv) => $inv->balanceDue());
        $totalRevenue = (float) $invoices->sum('subtotal');
        $totalCashReceived = (float) $payments->sum('amount');
        $totalDebit = (float) $journalEntries->sum('debit');
        $totalCredit = (float) $journalEntries->sum('credit');

        return view('accounting.index', compact(
            'tab',
            'invoices',
            'journalEntries',
            'payments',
            'totalReceivable',
            'totalRevenue',
            'totalCashReceived',
            'totalDebit',
            'totalCredit',
        ));
    }

    public function registerPayment(Request $request, Invoice $invoice): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'in:bank_transfer,cash,edc,qris'],
            'payment_date' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        try {
            $payment = $this->o2cService->registerPayment($invoice, $validated);

            return back()->with('success', "Pembayaran {$payment->payment_number} sebesar Rp " . number_format((float) $payment->amount, 0, ',', '.') . ' berhasil dicatat beserta Jurnal Pelunasan Kas/Bank.');
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
