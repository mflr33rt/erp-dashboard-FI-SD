<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\Product;
use App\Services\OrderToCashService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class DeliveryController extends Controller
{
    public function __construct(private readonly OrderToCashService $o2cService) {}

    public function index(): View
    {
        $branchId = session('active_branch_id');

        $deliveries = Delivery::with(['salesOrder.customer', 'salesOrder.items.product', 'branch'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest('id')
            ->get();

        $products = Product::with('branch')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('branch_id')
            ->orderBy('name')
            ->get();

        return view('deliveries.index', compact('deliveries', 'products'));
    }

    public function show(Delivery $delivery): View
    {
        $delivery->load(['salesOrder.customer', 'salesOrder.items.product', 'salesOrder.invoice', 'branch']);

        return view('deliveries.show', compact('delivery'));
    }

    public function scan(Request $request, Delivery $delivery): RedirectResponse
    {
        $validated = $request->validate([
            'barcode' => ['required', 'string', 'max:80'],
        ]);

        try {
            $result = $this->o2cService->scanBarcodeForDelivery($delivery, $validated['barcode']);
            $product = $result['product'];

            $message = "Barcode {$product->serial_barcode} ({$product->name}) berhasil di-scan! Stok brankas terpotong (sisa {$product->stock_qty} pcs).";

            if ($result['completed']) {
                $message .= ' Seluruh item selesai dikirim — Sales Order sekarang berstatus DELIVERED dan siap dibuatkan Invoice!';
            }

            return redirect()
                ->route('deliveries.show', $delivery)
                ->with('success', $message);
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('deliveries.show', $delivery)
                ->with('error', $e->getMessage());
        }
    }
}
