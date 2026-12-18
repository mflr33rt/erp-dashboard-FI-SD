<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\SalesOrder;
use Database\Seeders\ErpSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderToCashFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_route_loads_erp_dashboard_with_seeded_data(): void
    {
        $this->seed(ErpSeeder::class);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('PT Megah Abadi');
        $response->assertSee('Dashboard ERP');
        $response->assertSee('Sales (SD)');
        $response->assertSee('Delivery / Barcode');
        $response->assertSee('Accounting (FI)');
    }

    public function test_complete_order_to_cash_workflow_from_quotation_to_payment(): void
    {
        $this->seed(ErpSeeder::class);

        $branch = Branch::where('code', 'HO-JKT')->firstOrFail();
        $customer = Customer::where('branch_id', $branch->id)->firstOrFail();
        $product = Product::where('serial_barcode', 'MA24K-JKT-0001')->firstOrFail();
        $initialStock = $product->stock_qty;

        // 1. Create SO (Quotation)
        $createResponse = $this->post(route('sales.store'), [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'notes' => 'Test O2C End-to-End',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ]);

        $salesOrder = SalesOrder::latest('id')->firstOrFail();
        $createResponse->assertRedirect(route('sales.show', $salesOrder));
        $this->assertEquals(SalesOrder::STATUS_QUOTATION, $salesOrder->status);

        // 2. Confirm Quotation -> Sales Order + Delivery Order
        $this->post(route('sales.confirm', $salesOrder))
            ->assertRedirect(route('sales.show', $salesOrder));

        $salesOrder->refresh();
        $this->assertEquals(SalesOrder::STATUS_SALES_ORDER, $salesOrder->status);
        $delivery = Delivery::where('sales_order_id', $salesOrder->id)->firstOrFail();
        $this->assertEquals(Delivery::STATUS_READY, $delivery->status);

        // 3. Scan Barcode twice to fulfill qty=2 and deduct stock
        $this->post(route('deliveries.scan', $delivery), [
            'barcode' => $product->serial_barcode,
        ])->assertRedirect(route('deliveries.show', $delivery));

        $this->assertEquals($initialStock - 1, $product->fresh()->stock_qty);
        $this->assertEquals(Delivery::STATUS_PARTIAL, $delivery->fresh()->status);

        $this->post(route('deliveries.scan', $delivery), [
            'barcode' => $product->serial_barcode,
        ])->assertRedirect(route('deliveries.show', $delivery));

        $this->assertEquals($initialStock - 2, $product->fresh()->stock_qty);
        $this->assertEquals(Delivery::STATUS_DONE, $delivery->fresh()->status);
        $this->assertEquals(SalesOrder::STATUS_DELIVERED, $salesOrder->fresh()->status);

        // 4. Auto-Generate Invoice & AR Journal Entries
        $this->post(route('sales.invoice', $salesOrder))
            ->assertRedirect(route('sales.show', $salesOrder));

        $salesOrder->refresh();
        $this->assertEquals(SalesOrder::STATUS_INVOICED, $salesOrder->status);

        $invoice = Invoice::where('sales_order_id', $salesOrder->id)->firstOrFail();
        $this->assertEquals(Invoice::STATUS_POSTED, $invoice->status);

        $invoiceJournals = JournalEntry::where('source_type', 'invoice')
            ->where('source_id', $invoice->id)
            ->get();

        $this->assertCount(3, $invoiceJournals); // AR Debit, Revenue Credit, VAT Credit
        $this->assertEquals(
            round((float) $invoiceJournals->sum('debit'), 2),
            round((float) $invoiceJournals->sum('credit'), 2)
        );

        // 5. Register Payment & Verify Settlement Journal
        $this->post(route('accounting.invoices.pay', $invoice), [
            'amount' => $invoice->total_amount,
            'payment_method' => 'bank_transfer',
            'payment_date' => now()->toDateString(),
            'reference' => 'TEST-BCA-001',
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertEquals(Invoice::STATUS_PAID, $invoice->status);
        $this->assertEquals(0.0, $invoice->balanceDue());

        $totalDebit = round((float) JournalEntry::sum('debit'), 2);
        $totalCredit = round((float) JournalEntry::sum('credit'), 2);
        $this->assertEquals($totalDebit, $totalCredit);
    }

    public function test_branch_switcher_filters_dashboard_and_modules(): void
    {
        $this->seed(ErpSeeder::class);

        $surabaya = Branch::where('code', 'CB-SBY')->firstOrFail();

        $this->post(route('branch.switch'), ['branch_id' => $surabaya->id])
            ->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertSee('Cabang Surabaya');

        $this->get(route('sales.index'))->assertOk();
        $this->get(route('deliveries.index'))->assertOk();
        $this->get(route('accounting.index', ['tab' => 'invoices']))->assertOk();
        $this->get(route('accounting.index', ['tab' => 'journals']))->assertOk();
        $this->get(route('accounting.index', ['tab' => 'payments']))->assertOk();
    }
}
