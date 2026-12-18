<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SalesOrder;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $branchId = session('active_branch_id');

        $soQuery = SalesOrder::query()->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
        $deliveryQuery = Delivery::query()->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
        $invoiceQuery = Invoice::query()->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
        $paymentQuery = Payment::query()->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
        $productQuery = Product::query()->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
        $journalQuery = JournalEntry::query()->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        $totalSales = (float) (clone $soQuery)->sum('total_amount');
        $totalWeightSold = (float) (clone $soQuery)->sum('total_weight_gram');
        $totalInvoiced = (float) (clone $invoiceQuery)->sum('total_amount');
        $totalPaid = (float) (clone $invoiceQuery)->sum('paid_amount');
        $outstandingAr = max(0, $totalInvoiced - $totalPaid);
        $totalCashIn = (float) (clone $paymentQuery)->sum('amount');
        $totalStockUnits = (int) (clone $productQuery)->sum('stock_qty');
        $totalStockGrams = (float) (clone $productQuery)->get()->sum(fn ($p) => $p->stock_qty * (float) $p->weight_gram);

        $pipelineCounts = [
            'quotation' => (clone $soQuery)->where('status', SalesOrder::STATUS_QUOTATION)->count(),
            'sales_order' => (clone $soQuery)->where('status', SalesOrder::STATUS_SALES_ORDER)->count(),
            'delivered' => (clone $soQuery)->where('status', SalesOrder::STATUS_DELIVERED)->count(),
            'invoiced' => (clone $soQuery)->where('status', SalesOrder::STATUS_INVOICED)->count(),
        ];

        $recentOrders = (clone $soQuery)
            ->with(['customer', 'branch', 'delivery', 'invoice'])
            ->latest('id')
            ->limit(6)
            ->get();

        $pendingDeliveries = (clone $deliveryQuery)
            ->with(['salesOrder.customer', 'salesOrder.items.product', 'branch'])
            ->whereIn('status', [Delivery::STATUS_READY, Delivery::STATUS_PARTIAL])
            ->latest('id')
            ->limit(5)
            ->get();

        $unpaidInvoices = (clone $invoiceQuery)
            ->with(['customer', 'branch'])
            ->whereIn('status', [Invoice::STATUS_POSTED, Invoice::STATUS_PARTIAL])
            ->latest('id')
            ->limit(5)
            ->get();

        $lowStockProducts = (clone $productQuery)
            ->with('branch')
            ->orderBy('stock_qty')
            ->limit(6)
            ->get();

        $recentJournalsCount = (clone $journalQuery)->distinct('entry_number')->count('entry_number');

        return view('dashboard.index', compact(
            'totalSales',
            'totalWeightSold',
            'totalInvoiced',
            'totalPaid',
            'outstandingAr',
            'totalCashIn',
            'totalStockUnits',
            'totalStockGrams',
            'pipelineCounts',
            'recentOrders',
            'pendingDeliveries',
            'unpaidInvoices',
            'lowStockProducts',
            'recentJournalsCount',
        ));
    }
}
