<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Services\OrderToCashService;
use Illuminate\Database\Seeder;

class ErpSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(OrderToCashService::class);

        // 1. Branches (Head Office + 3 Cabang PT Megah Abadi)
        $ho = Branch::create([
            'code' => 'HO-JKT',
            'name' => 'Head Office Jakarta (Flagship)',
            'type' => 'head_office',
            'city' => 'Jakarta Pusat',
            'address' => 'Jl. MH Thamrin No. 88, Plaza Megah Lt. 3',
            'phone' => '021-5550-8800',
        ]);

        $sby = Branch::create([
            'code' => 'CB-SBY',
            'name' => 'Cabang Surabaya (Tunjungan)',
            'type' => 'branch',
            'city' => 'Surabaya',
            'address' => 'Jl. Basuki Rahmat No. 12, Tunjungan',
            'phone' => '031-5340-2211',
        ]);

        $bdg = Branch::create([
            'code' => 'CB-BDG',
            'name' => 'Cabang Bandung (Dago)',
            'type' => 'branch',
            'city' => 'Bandung',
            'address' => 'Jl. Ir. H. Juanda No. 45, Dago',
            'phone' => '022-4210-7788',
        ]);

        $mdn = Branch::create([
            'code' => 'CB-MDN',
            'name' => 'Cabang Medan (Sun Plaza)',
            'type' => 'branch',
            'city' => 'Medan',
            'address' => 'Jl. KH Zainul Arifin No. 7, Medan',
            'phone' => '061-4501-9900',
        ]);

        // 2. Customers
        $customers = [
            'jkt_butik' => Customer::create([
                'branch_id' => $ho->id,
                'code' => 'CUST-JKT-001',
                'name' => 'Butik Permata Nusantara',
                'segment' => 'boutique',
                'email' => 'procurement@permatanusantara.co.id',
                'phone' => '0811-8899-1001',
                'address' => 'Kebayoran Baru, Jakarta Selatan',
            ]),
            'jkt_retail' => Customer::create([
                'branch_id' => $ho->id,
                'code' => 'CUST-JKT-002',
                'name' => 'Ibu Ratna Dewi Kusuma',
                'segment' => 'retail',
                'email' => 'ratna.kusuma@mail.id',
                'phone' => '0812-1020-3344',
                'address' => 'Menteng, Jakarta Pusat',
            ]),
            'sby_grosir' => Customer::create([
                'branch_id' => $sby->id,
                'code' => 'CUST-SBY-001',
                'name' => 'Toko Emas Sinar Jaya Abadi',
                'segment' => 'wholesale',
                'email' => 'order@sinarjayaemas.com',
                'phone' => '0813-3030-5566',
                'address' => 'Pasar Atom Tahap II, Surabaya',
            ]),
            'sby_retail' => Customer::create([
                'branch_id' => $sby->id,
                'code' => 'CUST-SBY-002',
                'name' => 'Bpk. Hendra Wijaya',
                'segment' => 'retail',
                'email' => 'hendra.w@mail.id',
                'phone' => '0812-3456-7788',
                'address' => 'Pakuwon Indah, Surabaya',
            ]),
            'bdg_butik' => Customer::create([
                'branch_id' => $bdg->id,
                'code' => 'CUST-BDG-001',
                'name' => 'Galeri Perak Parahyangan',
                'segment' => 'boutique',
                'email' => 'hello@parahyanganjewelry.id',
                'phone' => '0815-6060-9911',
                'address' => 'Ciumbuleuit, Bandung',
            ]),
            'mdn_grosir' => Customer::create([
                'branch_id' => $mdn->id,
                'code' => 'CUST-MDN-001',
                'name' => 'CV Deli Mulia Jewelry',
                'segment' => 'wholesale',
                'email' => 'finance@delimulia.co.id',
                'phone' => '0811-6161-4422',
                'address' => 'Kesawan, Medan',
            ]),
        ];

        // 3. Products (Perhiasan Emas & Perak dengan Serial Barcode, Weight Gram, Stock Qty, Price)
        $products = [
            // HO Jakarta
            'jkt_kalung24' => Product::create([
                'branch_id' => $ho->id,
                'sku' => 'MA-GLD24-001',
                'serial_barcode' => 'MA24K-JKT-0001',
                'name' => 'Kalung Rantai Emas 24K Royal Classic',
                'category' => 'Emas 24K',
                'karat' => '24K (99.9%)',
                'weight_gram' => 15.50,
                'stock_qty' => 12,
                'price' => 24800000,
            ]),
            'jkt_cincin18' => Product::create([
                'branch_id' => $ho->id,
                'sku' => 'MA-GLD18-002',
                'serial_barcode' => 'MA18K-JKT-0002',
                'name' => 'Cincin Solitaire Berlian Emas Putih 18K',
                'category' => 'Emas 18K',
                'karat' => '18K (75%)',
                'weight_gram' => 4.25,
                'stock_qty' => 18,
                'price' => 14500000,
            ]),
            'jkt_gelang925' => Product::create([
                'branch_id' => $ho->id,
                'sku' => 'MA-SLV925-003',
                'serial_barcode' => 'MA925-JKT-0003',
                'name' => 'Gelang Bangle Perak 925 Ukiran Bali',
                'category' => 'Perak 925',
                'karat' => 'Sterling 925',
                'weight_gram' => 28.00,
                'stock_qty' => 30,
                'price' => 1850000,
            ]),
            // Cabang Surabaya
            'sby_lm24' => Product::create([
                'branch_id' => $sby->id,
                'sku' => 'MA-GLD24-101',
                'serial_barcode' => 'MA24K-SBY-0101',
                'name' => 'Gelang Kerucut Emas 24K Heritage',
                'category' => 'Emas 24K',
                'karat' => '24K (99.9%)',
                'weight_gram' => 20.00,
                'stock_qty' => 10,
                'price' => 31500000,
            ]),
            'sby_anting18' => Product::create([
                'branch_id' => $sby->id,
                'sku' => 'MA-GLD18-102',
                'serial_barcode' => 'MA18K-SBY-0102',
                'name' => 'Anting Giwang Rose Gold 18K Lotus',
                'category' => 'Emas 18K',
                'karat' => '18K (75%)',
                'weight_gram' => 3.80,
                'stock_qty' => 22,
                'price' => 6250000,
            ]),
            // Cabang Bandung
            'bdg_liontin925' => Product::create([
                'branch_id' => $bdg->id,
                'sku' => 'MA-SLV925-201',
                'serial_barcode' => 'MA925-BDG-0201',
                'name' => 'Set Kalung & Liontin Perak 925 Safir',
                'category' => 'Perak 925',
                'karat' => 'Sterling 925',
                'weight_gram' => 18.40,
                'stock_qty' => 25,
                'price' => 2450000,
            ]),
            'bdg_cincin22' => Product::create([
                'branch_id' => $bdg->id,
                'sku' => 'MA-GLD22-202',
                'serial_barcode' => 'MA22K-BDG-0202',
                'name' => 'Cincin Kawin Sepasang Emas 22K',
                'category' => 'Emas 22K',
                'karat' => '22K (91.6%)',
                'weight_gram' => 8.50,
                'stock_qty' => 14,
                'price' => 12900000,
            ]),
            // Cabang Medan
            'mdn_kalung24' => Product::create([
                'branch_id' => $mdn->id,
                'sku' => 'MA-GLD24-301',
                'serial_barcode' => 'MA24K-MDN-0301',
                'name' => 'Kalung Choker Emas 24K Sultan',
                'category' => 'Emas 24K',
                'karat' => '24K (99.9%)',
                'weight_gram' => 25.00,
                'stock_qty' => 9,
                'price' => 39500000,
            ]),
            'mdn_cincin925' => Product::create([
                'branch_id' => $mdn->id,
                'sku' => 'MA-SLV925-302',
                'serial_barcode' => 'MA925-MDN-0302',
                'name' => 'Cincin Signet Perak 925 Klasik',
                'category' => 'Perak 925',
                'karat' => 'Sterling 925',
                'weight_gram' => 11.20,
                'stock_qty' => 35,
                'price' => 950000,
            ]),
        ];

        // 4. Sample O2C Transactions across all lifecycle stages

        // Case A (HO Jakarta): Full Cycle -> Invoiced & Paid (shows complete O2C + Paid Invoice + AR & Cash Journals)
        $so1 = $service->createSalesOrder([
            'branch_id' => $ho->id,
            'customer_id' => $customers['jkt_butik']->id,
            'order_date' => now()->subDays(5)->toDateString(),
            'notes' => 'Pesanan koleksi pameran akhir tahun Butik Permata.',
            'items' => [
                ['product_id' => $products['jkt_kalung24']->id, 'quantity' => 2],
                ['product_id' => $products['jkt_cincin18']->id, 'quantity' => 1],
            ],
        ]);
        $do1 = $service->confirmSalesOrder($so1);
        $service->scanBarcodeForDelivery($do1, 'MA24K-JKT-0001');
        $service->scanBarcodeForDelivery($do1, 'MA24K-JKT-0001');
        $service->scanBarcodeForDelivery($do1, 'MA18K-JKT-0002');
        $inv1 = $service->generateInvoice($so1->fresh(), now()->subDays(4)->toDateString());
        $service->registerPayment($inv1, [
            'amount' => $inv1->total_amount,
            'payment_method' => 'bank_transfer',
            'payment_date' => now()->subDays(3)->toDateString(),
            'reference' => 'BCA-TRF-882910',
            'notes' => 'Pelunasan penuh via BCA Corporate.',
        ]);

        // Case B (Cabang Surabaya): Invoiced & Unpaid (Posted AR waiting for Register Payment!)
        $so2 = $service->createSalesOrder([
            'branch_id' => $sby->id,
            'customer_id' => $customers['sby_grosir']->id,
            'order_date' => now()->subDays(3)->toDateString(),
            'notes' => 'Pengiriman grosir termin 14 hari.',
            'items' => [
                ['product_id' => $products['sby_lm24']->id, 'quantity' => 1],
                ['product_id' => $products['sby_anting18']->id, 'quantity' => 2],
            ],
        ]);
        $do2 = $service->confirmSalesOrder($so2);
        $service->scanBarcodeForDelivery($do2, 'MA24K-SBY-0101');
        $service->scanBarcodeForDelivery($do2, 'MA18K-SBY-0102');
        $service->scanBarcodeForDelivery($do2, 'MA18K-SBY-0102');
        $service->generateInvoice($so2->fresh(), now()->subDays(2)->toDateString());

        // Case C (Cabang Bandung): Delivered (ready for Auto-Generate Invoice & AR Journal!)
        $so3 = $service->createSalesOrder([
            'branch_id' => $bdg->id,
            'customer_id' => $customers['bdg_butik']->id,
            'order_date' => now()->subDays(2)->toDateString(),
            'notes' => 'Sudah diserahterimakan dengan berita acara, menunggu penagihan.',
            'items' => [
                ['product_id' => $products['bdg_cincin22']->id, 'quantity' => 1],
                ['product_id' => $products['bdg_liontin925']->id, 'quantity' => 2],
            ],
        ]);
        $do3 = $service->confirmSalesOrder($so3);
        $service->scanBarcodeForDelivery($do3, 'MA22K-BDG-0202');
        $service->scanBarcodeForDelivery($do3, 'MA925-BDG-0201');
        $service->scanBarcodeForDelivery($do3, 'MA925-BDG-0201');

        // Case D (HO Jakarta): Sales Order Confirmed (Ready for Barcode Scanning!)
        $so4 = $service->createSalesOrder([
            'branch_id' => $ho->id,
            'customer_id' => $customers['jkt_retail']->id,
            'order_date' => now()->subDay()->toDateString(),
            'notes' => 'Siap di-scan di konter flagship Thamrin.',
            'items' => [
                ['product_id' => $products['jkt_cincin18']->id, 'quantity' => 1],
                ['product_id' => $products['jkt_gelang925']->id, 'quantity' => 2],
            ],
        ]);
        $service->confirmSalesOrder($so4);

        // Case E (Cabang Medan): Quotation (Ready to Confirm Order!)
        $service->createSalesOrder([
            'branch_id' => $mdn->id,
            'customer_id' => $customers['mdn_grosir']->id,
            'order_date' => now()->toDateString(),
            'notes' => 'Penawaran harga khusus mitra Medan.',
            'items' => [
                ['product_id' => $products['mdn_kalung24']->id, 'quantity' => 1],
                ['product_id' => $products['mdn_cincin925']->id, 'quantity' => 3],
            ],
        ]);
    }
}
