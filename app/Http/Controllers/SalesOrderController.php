<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Services\OrderToCashService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class SalesOrderController extends Controller
{
    public function __construct(private readonly OrderToCashService $o2cService) {}

    public function index(Request $request): View
    {
        $branchId = session('active_branch_id');
        $status = $request->query('status');

        $salesOrders = SalesOrder::with(['branch', 'customer', 'delivery', 'invoice'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->get();

        $statusCounts = SalesOrder::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('sales.index', compact('salesOrders', 'status', 'statusCounts'));
    }

    public function create(): View
    {
        $branchId = session('active_branch_id');

        $branches = Branch::orderByRaw("CASE WHEN type = 'head_office' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        $customers = Customer::with('branch')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('name')
            ->get();

        $products = Product::with('branch')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('name')
            ->get();

        return view('sales.create', compact('branches', 'customers', 'products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'customer_id' => ['required', 'exists:customers,id'],
            'order_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $salesOrder = $this->o2cService->createSalesOrder($validated);

            return redirect()
                ->route('sales.show', $salesOrder)
                ->with('success', "Quotation {$salesOrder->so_number} berhasil dibuat.");
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(SalesOrder $salesOrder): View
    {
        $salesOrder->load([
            'branch',
            'customer',
            'items.product',
            'delivery',
            'invoice.payments',
        ]);

        return view('sales.show', compact('salesOrder'));
    }

    public function confirm(SalesOrder $salesOrder): RedirectResponse
    {
        try {
            $delivery = $this->o2cService->confirmSalesOrder($salesOrder);

            return redirect()
                ->route('sales.show', $salesOrder)
                ->with('success', "Order {$salesOrder->so_number} dikonfirmasi! Delivery Order {$delivery->delivery_number} siap untuk Scan Barcode.");
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function generateInvoice(SalesOrder $salesOrder): RedirectResponse
    {
        try {
            $invoice = $this->o2cService->generateInvoice($salesOrder);

            return redirect()
                ->route('sales.show', $salesOrder)
                ->with('success', "Invoice {$invoice->invoice_number} & Jurnal Piutang (AR) otomatis dibuat!");
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
