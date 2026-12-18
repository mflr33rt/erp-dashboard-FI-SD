<?php

namespace App\Services;

use App\Models\Delivery;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderToCashService
{
    public const TAX_RATE = 0.11; // PPN 11%

    public function createSalesOrder(array $data): SalesOrder
    {
        return DB::transaction(function () use ($data) {
            $nextNumber = SalesOrder::max('id') + 1;
            $soNumber = sprintf('SO-%s-%04d', now()->format('Ym'), $nextNumber);

            $salesOrder = SalesOrder::create([
                'so_number' => $soNumber,
                'branch_id' => $data['branch_id'],
                'customer_id' => $data['customer_id'],
                'order_date' => $data['order_date'] ?? now()->toDateString(),
                'status' => SalesOrder::STATUS_QUOTATION,
                'notes' => $data['notes'] ?? null,
            ]);

            $subtotal = 0;
            $totalWeight = 0;

            foreach ($data['items'] as $itemData) {
                $product = Product::findOrFail($itemData['product_id']);
                $qty = (int) $itemData['quantity'];

                if ($qty < 1) {
                    throw new InvalidArgumentException("Quantity untuk {$product->name} minimal 1.");
                }

                $lineSubtotal = (float) $product->price * $qty;
                $lineWeight = (float) $product->weight_gram * $qty;

                SalesOrderItem::create([
                    'sales_order_id' => $salesOrder->id,
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'delivered_qty' => 0,
                    'weight_gram' => $lineWeight,
                    'unit_price' => $product->price,
                    'subtotal' => $lineSubtotal,
                ]);

                $subtotal += $lineSubtotal;
                $totalWeight += $lineWeight;
            }

            $taxAmount = round($subtotal * self::TAX_RATE, 2);
            $totalAmount = $subtotal + $taxAmount;

            $salesOrder->update([
                'total_weight_gram' => $totalWeight,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
            ]);

            return $salesOrder->fresh(['items.product', 'customer', 'branch']);
        });
    }

    public function confirmSalesOrder(SalesOrder $salesOrder): Delivery
    {
        if ($salesOrder->status !== SalesOrder::STATUS_QUOTATION) {
            throw new InvalidArgumentException('Hanya Quotation yang dapat dikonfirmasi menjadi Sales Order.');
        }

        return DB::transaction(function () use ($salesOrder) {
            $salesOrder->update(['status' => SalesOrder::STATUS_SALES_ORDER]);

            $nextDo = Delivery::max('id') + 1;
            $deliveryNumber = sprintf('DO-%s-%04d', now()->format('Ym'), $nextDo);

            return Delivery::create([
                'delivery_number' => $deliveryNumber,
                'sales_order_id' => $salesOrder->id,
                'branch_id' => $salesOrder->branch_id,
                'status' => Delivery::STATUS_READY,
                'scanned_barcodes' => [],
                'notes' => 'Siap scan barcode untuk pengeluaran perhiasan dari brankas cabang.',
            ]);
        });
    }

    public function scanBarcodeForDelivery(Delivery $delivery, string $barcode): array
    {
        $barcode = trim($barcode);

        if ($delivery->status === Delivery::STATUS_DONE) {
            throw new InvalidArgumentException('Delivery Order ini sudah selesai (Done).');
        }

        return DB::transaction(function () use ($delivery, $barcode) {
            $delivery->load(['salesOrder.items.product']);

            $matchingItem = $delivery->salesOrder->items->first(function (SalesOrderItem $item) use ($barcode) {
                return strcasecmp($item->product->serial_barcode, $barcode) === 0
                    || strcasecmp($item->product->sku, $barcode) === 0;
            });

            if (! $matchingItem) {
                throw new InvalidArgumentException("Barcode '{$barcode}' tidak ditemukan pada daftar item {$delivery->salesOrder->so_number}.");
            }

            if ($matchingItem->delivered_qty >= $matchingItem->quantity) {
                throw new InvalidArgumentException("Item '{$matchingItem->product->name}' sudah terpenuhi seluruhnya ({$matchingItem->delivered_qty}/{$matchingItem->quantity}).");
            }

            $product = Product::lockForUpdate()->findOrFail($matchingItem->product_id);

            if ($product->stock_qty < 1) {
                throw new InvalidArgumentException("Stok brankas untuk '{$product->name}' habis (0 pcs).");
            }

            // Deduct stock immediately
            $product->decrement('stock_qty', 1);

            // Increment delivered quantity
            $matchingItem->increment('delivered_qty', 1);

            // Append scan log
            $scannedLog = $delivery->scanned_barcodes ?? [];
            $scannedLog[] = [
                'barcode' => $product->serial_barcode,
                'product_name' => $product->name,
                'weight_gram' => (float) $product->weight_gram,
                'scanned_at' => now()->format('Y-m-d H:i:s'),
                'remaining_stock' => $product->stock_qty - 1,
            ];

            // Check if all items are fully delivered
            $delivery->salesOrder->load('items');
            $allDelivered = $delivery->salesOrder->items->every(
                fn (SalesOrderItem $item) => $item->delivered_qty >= $item->quantity
            );

            $delivery->update([
                'status' => $allDelivered ? Delivery::STATUS_DONE : Delivery::STATUS_PARTIAL,
                'delivered_at' => $allDelivered ? now() : null,
                'scanned_barcodes' => $scannedLog,
            ]);

            if ($allDelivered) {
                $delivery->salesOrder->update(['status' => SalesOrder::STATUS_DELIVERED]);
            }

            return [
                'product' => $product->fresh(),
                'item' => $matchingItem->fresh(),
                'delivery' => $delivery->fresh(),
                'completed' => $allDelivered,
            ];
        });
    }

    public function generateInvoice(SalesOrder $salesOrder, ?string $invoiceDate = null): Invoice
    {
        if ($salesOrder->invoice) {
            return $salesOrder->invoice;
        }

        if ($salesOrder->status !== SalesOrder::STATUS_DELIVERED) {
            throw new InvalidArgumentException('Invoice hanya dapat dibuat setelah Sales Order berstatus Delivered.');
        }

        return DB::transaction(function () use ($salesOrder, $invoiceDate) {
            $date = $invoiceDate ? now()->parse($invoiceDate) : now();
            $nextInv = Invoice::max('id') + 1;
            $invoiceNumber = sprintf('INV-%s-%04d', $date->format('Ym'), $nextInv);

            $invoice = Invoice::create([
                'invoice_number' => $invoiceNumber,
                'sales_order_id' => $salesOrder->id,
                'branch_id' => $salesOrder->branch_id,
                'customer_id' => $salesOrder->customer_id,
                'invoice_date' => $date->toDateString(),
                'due_date' => $date->copy()->addDays(14)->toDateString(),
                'status' => Invoice::STATUS_POSTED,
                'subtotal' => $salesOrder->subtotal,
                'tax_amount' => $salesOrder->tax_amount,
                'total_amount' => $salesOrder->total_amount,
                'paid_amount' => 0,
            ]);

            $salesOrder->update(['status' => SalesOrder::STATUS_INVOICED]);

            // Auto-generate Accounts Receivable (AR) Double-Entry Journal
            $entryNumber = $this->nextJournalNumber($date->format('Ym'));
            $customerName = $salesOrder->customer->name;

            // Debit: Accounts Receivable (Piutang Usaha)
            JournalEntry::create([
                'entry_number' => $entryNumber,
                'branch_id' => $salesOrder->branch_id,
                'entry_date' => $date->toDateString(),
                'reference' => $invoiceNumber,
                'description' => "Pengakuan Piutang Penjualan {$invoiceNumber} - {$customerName}",
                'account_code' => '1102',
                'account_name' => 'Piutang Usaha (Accounts Receivable)',
                'debit' => $invoice->total_amount,
                'credit' => 0,
                'source_type' => 'invoice',
                'source_id' => $invoice->id,
            ]);

            // Credit: Sales Revenue (Pendapatan Penjualan Perhiasan)
            JournalEntry::create([
                'entry_number' => $entryNumber,
                'branch_id' => $salesOrder->branch_id,
                'entry_date' => $date->toDateString(),
                'reference' => $invoiceNumber,
                'description' => "Pendapatan Penjualan Perhiasan {$salesOrder->so_number}",
                'account_code' => '4101',
                'account_name' => 'Pendapatan Penjualan Perhiasan',
                'debit' => 0,
                'credit' => $invoice->subtotal,
                'source_type' => 'invoice',
                'source_id' => $invoice->id,
            ]);

            // Credit: VAT Out (PPN Keluaran 11%)
            if ((float) $invoice->tax_amount > 0) {
                JournalEntry::create([
                    'entry_number' => $entryNumber,
                    'branch_id' => $salesOrder->branch_id,
                    'entry_date' => $date->toDateString(),
                    'reference' => $invoiceNumber,
                    'description' => "PPN Keluaran 11% atas {$invoiceNumber}",
                    'account_code' => '2102',
                    'account_name' => 'PPN Keluaran (VAT Payable)',
                    'debit' => 0,
                    'credit' => $invoice->tax_amount,
                    'source_type' => 'invoice',
                    'source_id' => $invoice->id,
                ]);
            }

            return $invoice->fresh(['customer', 'branch', 'salesOrder']);
        });
    }

    public function registerPayment(Invoice $invoice, array $data): Payment
    {
        $amount = round((float) $data['amount'], 2);
        $remaining = $invoice->balanceDue();

        if ($remaining <= 0) {
            throw new InvalidArgumentException('Invoice ini sudah lunas (Paid).');
        }

        if ($amount <= 0 || $amount > $remaining + 0.01) {
            throw new InvalidArgumentException('Jumlah pembayaran tidak valid atau melebihi sisa tagihan.');
        }

        return DB::transaction(function () use ($invoice, $data, $amount) {
            $date = isset($data['payment_date']) ? now()->parse($data['payment_date']) : now();
            $nextPay = Payment::max('id') + 1;
            $paymentNumber = sprintf('PAY-%s-%04d', $date->format('Ym'), $nextPay);

            $payment = Payment::create([
                'payment_number' => $paymentNumber,
                'invoice_id' => $invoice->id,
                'branch_id' => $invoice->branch_id,
                'payment_date' => $date->toDateString(),
                'amount' => $amount,
                'payment_method' => $data['payment_method'] ?? 'bank_transfer',
                'reference' => $data['reference'] ?? "Pelunasan {$invoice->invoice_number}",
                'notes' => $data['notes'] ?? null,
            ]);

            $newPaid = round((float) $invoice->paid_amount + $amount, 2);
            $newStatus = $newPaid >= (float) $invoice->total_amount - 0.01
                ? Invoice::STATUS_PAID
                : Invoice::STATUS_PARTIAL;

            $invoice->update([
                'paid_amount' => min($newPaid, (float) $invoice->total_amount),
                'status' => $newStatus,
            ]);

            // Auto-generate Payment Settlement Journal Entry
            $entryNumber = $this->nextJournalNumber($date->format('Ym'));
            $cashAccountCode = $payment->payment_method === 'cash' ? '1101' : '1103';
            $cashAccountName = $payment->payment_method === 'cash'
                ? 'Kas Cabang (Cash on Hand)'
                : 'Bank Operasional PT Megah Abadi';

            // Debit: Cash / Bank
            JournalEntry::create([
                'entry_number' => $entryNumber,
                'branch_id' => $invoice->branch_id,
                'entry_date' => $date->toDateString(),
                'reference' => $paymentNumber,
                'description' => "Penerimaan Pembayaran {$invoice->invoice_number} ({$payment->methodLabel()})",
                'account_code' => $cashAccountCode,
                'account_name' => $cashAccountName,
                'debit' => $amount,
                'credit' => 0,
                'source_type' => 'payment',
                'source_id' => $payment->id,
            ]);

            // Credit: Accounts Receivable (Piutang Usaha)
            JournalEntry::create([
                'entry_number' => $entryNumber,
                'branch_id' => $invoice->branch_id,
                'entry_date' => $date->toDateString(),
                'reference' => $paymentNumber,
                'description' => "Pelunasan Piutang {$invoice->invoice_number} - {$invoice->customer->name}",
                'account_code' => '1102',
                'account_name' => 'Piutang Usaha (Accounts Receivable)',
                'debit' => 0,
                'credit' => $amount,
                'source_type' => 'payment',
                'source_id' => $payment->id,
            ]);

            return $payment;
        });
    }

    private function nextJournalNumber(string $ym): string
    {
        $distinctCount = JournalEntry::distinct('entry_number')->count('entry_number');

        return sprintf('JE-%s-%04d', $ym, $distinctCount + 1);
    }
}
