<?php

namespace Database\Seeders;

use App\Enums\MaterialCondition;
use App\Enums\MaterialReceiptStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\UserRole;
use App\Models\CateringOrder;
use App\Models\CateringOrderDetail;
use App\Models\Customer;
use App\Models\Ingredient;
use App\Models\IngredientStockTransaction;
use App\Models\MaterialReceipt;
use App\Models\MaterialReceiptDetail;
use App\Models\Product;
use App\Models\ProductIngredient;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderDetail;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoOperationalDataSeeder extends Seeder
{
    /**
     * Seed master data, pembelian awal (PO + Penerimaan + Kartu Stok), dan transaksi pesanan katering.
     */
    public function run(): void
    {
        $admin = User::where('role', UserRole::Admin->value)->first()
            ?? User::firstOrFail();
        $gudang = User::where('role', UserRole::Gudang->value)->first()
            ?? $admin;

        $today = now();
        $todayDate = $today->toDateString();
        $deliveryDate = $today->copy()->addDay()->toDateString();

        // 1. Daftar Supplier (6 mitra)
        $supplierRows = [
            ['name' => 'UD Berkah Tani', 'phone' => '0812-3456-7001', 'address' => 'Jl. Raya Pasar Induk No. 12, Kediri', 'notes' => 'Produk disediakan: Beras, bawang merah, bawang putih, cabai'],
            ['name' => 'CV Mitra Unggas', 'phone' => '0812-3456-7002', 'address' => 'Jl. Peternakan No. 8, Kediri', 'notes' => 'Produk disediakan: Daging ayam'],
            ['name' => 'CV Laut Segar', 'phone' => '0812-3456-7003', 'address' => 'Jl. Pelabuhan Perikanan No. 4, Kediri', 'notes' => 'Produk disediakan: Ikan fillet'],
            ['name' => 'UD Sumber Protein', 'phone' => '0812-3456-7004', 'address' => 'Jl. Raya Blitar-Kediri Km 5, Kediri', 'notes' => 'Produk disediakan: Telur'],
            ['name' => 'PT Pangan Jaya', 'phone' => '0812-3456-7005', 'address' => 'Kawasan Industri Pangan Blok B2, Kediri', 'notes' => 'Produk disediakan: Kecap manis, tepung terigu, minyak goreng'],
            ['name' => 'UD Sayur Makmur', 'phone' => '0812-3456-7006', 'address' => 'Jl. Agribisnis No. 21, Kediri', 'notes' => 'Produk disediakan: Sayuran'],
        ];

        /** @var array<string, Supplier> $suppliers */
        $suppliers = [];
        foreach ($supplierRows as $row) {
            $suppliers[$row['name']] = Supplier::updateOrCreate(
                ['name' => $row['name']],
                [
                    'phone' => $row['phone'],
                    'address' => $row['address'],
                    'notes' => $row['notes'],
                    'is_active' => true,
                ]
            );
        }

        // 2. Daftar Pelanggan (5 pelanggan)
        $customerRows = [
            ['name' => 'SDN Merdeka 01', 'phone' => '0852-1100-0001', 'address' => 'Jl. Merdeka No. 1, Kota Kediri', 'notes' => 'Jenis Pelanggan: Sekolah'],
            ['name' => 'SMP Nusantara', 'phone' => '0852-1100-0002', 'address' => 'Jl. Nusantara No. 14, Kota Kediri', 'notes' => 'Jenis Pelanggan: Sekolah'],
            ['name' => 'SMA Harapan Bangsa', 'phone' => '0852-1100-0003', 'address' => 'Jl. Harapan Bangsa No. 25, Kota Kediri', 'notes' => 'Jenis Pelanggan: Sekolah'],
            ['name' => 'Kantor Sejahtera', 'phone' => '0852-1100-0004', 'address' => 'Jl. Dhoho No. 88, Kota Kediri', 'notes' => 'Jenis Pelanggan: Perusahaan'],
            ['name' => 'Klinik Sehat Sentosa', 'phone' => '0852-1100-0005', 'address' => 'Jl. Kesehatan No. 9, Kota Kediri', 'notes' => 'Jenis Pelanggan: Instansi'],
        ];

        /** @var array<string, Customer> $customers */
        $customers = [];
        foreach ($customerRows as $row) {
            $customers[$row['name']] = Customer::updateOrCreate(
                ['name' => $row['name']],
                [
                    'phone' => $row['phone'],
                    'address' => $row['address'],
                    'notes' => $row['notes'],
                    'is_active' => true,
                ]
            );
        }

        // 3. Daftar Bahan Baku (11 bahan) + rincian pembelian awal per supplier
        $ingredientRows = [
            ['name' => 'Beras', 'category' => 'Karbohidrat', 'unit' => 'kg', 'minimum_stock' => 10, 'price' => 15000, 'qty' => 50, 'supplier' => 'UD Berkah Tani'],
            ['name' => 'Daging ayam', 'category' => 'Protein Hewani', 'unit' => 'kg', 'minimum_stock' => 5, 'price' => 38000, 'qty' => 30, 'supplier' => 'CV Mitra Unggas'],
            ['name' => 'Ikan fillet', 'category' => 'Protein Hewani', 'unit' => 'kg', 'minimum_stock' => 3, 'price' => 45000, 'qty' => 15, 'supplier' => 'CV Laut Segar'],
            ['name' => 'Telur', 'category' => 'Protein Hewani', 'unit' => 'kg', 'minimum_stock' => 2, 'price' => 29000, 'qty' => 10, 'supplier' => 'UD Sumber Protein', 'notes' => '1 kg ≈ 16 butir (takaran resep 1 butir = 60 g)'],
            ['name' => 'Bawang merah', 'category' => 'Bumbu & Rempah', 'unit' => 'kg', 'minimum_stock' => 1, 'price' => 35000, 'qty' => 5, 'supplier' => 'UD Berkah Tani'],
            ['name' => 'Bawang putih', 'category' => 'Bumbu & Rempah', 'unit' => 'kg', 'minimum_stock' => 1, 'price' => 40000, 'qty' => 3, 'supplier' => 'UD Berkah Tani'],
            ['name' => 'Cabai', 'category' => 'Bumbu & Rempah', 'unit' => 'kg', 'minimum_stock' => 1, 'price' => 45000, 'qty' => 5, 'supplier' => 'UD Berkah Tani'],
            ['name' => 'Kecap manis', 'category' => 'Bumbu & Saus', 'unit' => 'liter', 'minimum_stock' => 2, 'price' => 25000, 'qty' => 10, 'supplier' => 'PT Pangan Jaya'],
            ['name' => 'Tepung terigu', 'category' => 'Bahan Kering', 'unit' => 'kg', 'minimum_stock' => 2, 'price' => 13000, 'qty' => 10, 'supplier' => 'PT Pangan Jaya'],
            ['name' => 'Minyak goreng', 'category' => 'Minyak & Lemak', 'unit' => 'liter', 'minimum_stock' => 4, 'price' => 18000, 'qty' => 20, 'supplier' => 'PT Pangan Jaya'],
            ['name' => 'Sayuran', 'category' => 'Sayuran Segar', 'unit' => 'kg', 'minimum_stock' => 3, 'price' => 12000, 'qty' => 15, 'supplier' => 'UD Sayur Makmur'],
        ];

        /** @var array<string, Ingredient> $ingredients */
        $ingredients = [];
        /** @var array<string, list<array<string, mixed>>> $purchasesBySupplier */
        $purchasesBySupplier = [];

        foreach ($ingredientRows as $row) {
            $ingredient = Ingredient::firstOrCreate(
                ['name' => $row['name']],
                [
                    'category' => $row['category'],
                    'unit' => $row['unit'],
                    'minimum_stock' => $row['minimum_stock'],
                    'current_stock' => 0,
                    'standard_price' => $row['price'],
                    'notes' => $row['notes'] ?? null,
                    'is_active' => true,
                ]
            );

            $ingredients[$row['name']] = $ingredient;
            $purchasesBySupplier[$row['supplier']][] = $row;
        }

        // 4. Pembelian Bahan Baku (PO + Penerimaan Bahan Terkonfirmasi + Kartu Stok) per supplier
        $poIndex = 1;
        foreach ($purchasesBySupplier as $supplierName => $items) {
            $supplier = $suppliers[$supplierName];
            $poNumber = sprintf('PO-%s-%04d', $today->format('Ymd'), $poIndex);
            $rcNumber = sprintf('RC-%s-%04d', $today->format('Ymd'), $poIndex);
            $poIndex++;

            $po = PurchaseOrder::firstOrCreate(
                ['order_number' => $poNumber],
                [
                    'vendor_id' => $supplier->id,
                    'created_by' => $gudang->id,
                    'order_date' => $todayDate,
                    'expected_date' => $todayDate,
                    'status' => PurchaseOrderStatus::Received,
                    'notes' => "Pengadaan stok awal dari {$supplierName}",
                ]
            );

            foreach ($items as $item) {
                $ingredient = $ingredients[$item['name']];
                PurchaseOrderDetail::firstOrCreate(
                    [
                        'purchase_order_id' => $po->id,
                        'ingredient_id' => $ingredient->id,
                    ],
                    [
                        'quantity' => $item['qty'],
                        'unit' => $item['unit'],
                        'price' => $item['price'],
                        'subtotal' => $item['qty'] * $item['price'],
                    ]
                );
            }

            $receiptExists = MaterialReceipt::where('receipt_number', $rcNumber)->exists();
            if (! $receiptExists) {
                DB::transaction(function () use ($po, $supplier, $admin, $gudang, $today, $todayDate, $rcNumber, $items, $ingredients): void {
                    $receipt = MaterialReceipt::create([
                        'purchase_order_id' => $po->id,
                        'supplier_id' => $supplier->id,
                        'supplier_name_snapshot' => $supplier->name,
                        'po_number_snapshot' => $po->order_number,
                        'received_by' => $admin->id,
                        'created_by' => $admin->id,
                        'confirmed_by' => $gudang->id,
                        'confirmed_at' => $today,
                        'confirmation_notes' => 'Stok awal terverifikasi dalam kondisi baik.',
                        'receipt_number' => $rcNumber,
                        'receipt_date' => $todayDate,
                        'status' => MaterialReceiptStatus::Confirmed,
                        'notes' => "Penerimaan stok awal ({$po->order_number}) dari {$supplier->name}",
                    ]);

                    foreach ($items as $item) {
                        $ingredient = $ingredients[$item['name']];

                        MaterialReceiptDetail::create([
                            'material_receipt_id' => $receipt->id,
                            'ingredient_id' => $ingredient->id,
                            'ingredient_name_snapshot' => $ingredient->name,
                            'quantity' => $item['qty'],
                            'unit' => $item['unit'],
                            'unit_price' => $item['price'],
                            'condition' => MaterialCondition::Baik,
                            'notes' => 'Kondisi baik',
                        ]);

                        IngredientStockTransaction::create([
                            'ingredient_id' => $ingredient->id,
                            'transaction_type' => 'in',
                            'quantity' => $item['qty'],
                            'transaction_date' => $todayDate,
                            'reference_type' => 'material_receipt',
                            'reference_id' => $receipt->id,
                            'notes' => "Penerimaan bahan masuk ({$receipt->receipt_number}) · PO {$po->order_number} · Supplier: {$supplier->name}",
                            'created_by' => $gudang->id,
                        ]);

                        $ingredient->increment('current_stock', $item['qty']);
                    }
                });
            }
        }

        // 5. Daftar Menu Makanan (5 menu) + Kandungan Gizi per Porsi
        $productRows = [
            [
                'name' => 'Nasi Ayam Teriyaki',
                'description' => 'Makanan utama — Nasi putih dengan ayam saus teriyaki dan sayuran segar (Estimasi HPP Rp9.000/porsi)',
                'selling_price' => 18000,
                'calories' => 450,
                'protein' => 27,
                'carbohydrates' => 60,
                'fat' => 12,
                'recipe' => [
                    ['Beras', 100, 'g'],
                    ['Daging ayam', 100, 'g'],
                    ['Bawang merah', 10, 'g'],
                    ['Bawang putih', 5, 'g'],
                    ['Cabai', 5, 'g'],
                    ['Kecap manis', 15, 'ml'],
                    ['Minyak goreng', 10, 'ml'],
                    ['Sayuran', 30, 'g'],
                ],
            ],
            [
                'name' => 'Nasi Ayam Goreng',
                'description' => 'Makanan utama — Nasi putih dengan ayam goreng renyah dan sayuran segar (Estimasi HPP Rp8.500/porsi)',
                'selling_price' => 17000,
                'calories' => 490,
                'protein' => 30,
                'carbohydrates' => 58,
                'fat' => 16,
                'recipe' => [
                    ['Beras', 100, 'g'],
                    ['Daging ayam', 120, 'g'],
                    ['Bawang merah', 10, 'g'],
                    ['Bawang putih', 5, 'g'],
                    ['Cabai', 5, 'g'],
                    ['Tepung terigu', 15, 'g'],
                    ['Minyak goreng', 15, 'ml'],
                    ['Sayuran', 30, 'g'],
                ],
            ],
            [
                'name' => 'Nasi Ikan Fillet',
                'description' => 'Makanan utama — Nasi putih dengan ikan fillet krispi dan sayuran segar (Estimasi HPP Rp10.000/porsi)',
                'selling_price' => 19000,
                'calories' => 430,
                'protein' => 25,
                'carbohydrates' => 59,
                'fat' => 11,
                'recipe' => [
                    ['Beras', 100, 'g'],
                    ['Ikan fillet', 120, 'g'],
                    ['Bawang merah', 10, 'g'],
                    ['Bawang putih', 5, 'g'],
                    ['Cabai', 5, 'g'],
                    ['Tepung terigu', 20, 'g'],
                    ['Minyak goreng', 15, 'ml'],
                    ['Sayuran', 30, 'g'],
                ],
            ],
            [
                'name' => 'Nasi Telur Balado',
                'description' => 'Makanan utama — Nasi putih dengan telur balado (1 butir ≈ 60 g) dan sayuran segar (Estimasi HPP Rp6.500/porsi)',
                'selling_price' => 14000,
                'calories' => 390,
                'protein' => 14,
                'carbohydrates' => 58,
                'fat' => 12,
                'recipe' => [
                    ['Beras', 100, 'g'],
                    ['Telur', 60, 'g'],
                    ['Bawang merah', 15, 'g'],
                    ['Bawang putih', 5, 'g'],
                    ['Cabai', 15, 'g'],
                    ['Minyak goreng', 10, 'ml'],
                    ['Sayuran', 30, 'g'],
                ],
            ],
            [
                'name' => 'Nasi Ayam Geprek',
                'description' => 'Makanan utama — Nasi putih dengan ayam geprek sambal cabai dan sayuran segar (Estimasi HPP Rp8.500/porsi)',
                'selling_price' => 17000,
                'calories' => 510,
                'protein' => 29,
                'carbohydrates' => 57,
                'fat' => 18,
                'recipe' => [
                    ['Beras', 100, 'g'],
                    ['Daging ayam', 120, 'g'],
                    ['Bawang merah', 10, 'g'],
                    ['Bawang putih', 5, 'g'],
                    ['Cabai', 15, 'g'],
                    ['Tepung terigu', 15, 'g'],
                    ['Minyak goreng', 15, 'ml'],
                    ['Sayuran', 30, 'g'],
                ],
            ],
        ];

        /** @var array<string, Product> $products */
        $products = [];
        foreach ($productRows as $row) {
            $product = Product::updateOrCreate(
                ['name' => $row['name']],
                [
                    'description' => $row['description'],
                    'unit' => 'porsi',
                    'selling_price' => $row['selling_price'],
                    'calories' => $row['calories'],
                    'protein' => $row['protein'],
                    'carbohydrates' => $row['carbohydrates'],
                    'fat' => $row['fat'],
                    'is_active' => true,
                ]
            );

            $products[$row['name']] = $product;

            foreach ($row['recipe'] as [$ingredientName, $qtyPerUnit, $unit]) {
                ProductIngredient::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'ingredient_id' => $ingredients[$ingredientName]->id,
                    ],
                    [
                        'quantity_per_unit' => $qtyPerUnit,
                        'unit' => $unit,
                    ]
                );
            }
        }

        // 6. Transaksi Penjualan / Pesanan Katering (5 pesanan terkonfirmasi, total 390 porsi)
        $orderRows = [
            ['customer' => 'SDN Merdeka 01', 'product' => 'Nasi Ayam Teriyaki', 'qty' => 100, 'price' => 18000],
            ['customer' => 'SMP Nusantara', 'product' => 'Nasi Ayam Goreng', 'qty' => 80, 'price' => 17000],
            ['customer' => 'SMA Harapan Bangsa', 'product' => 'Nasi Ikan Fillet', 'qty' => 100, 'price' => 19000],
            ['customer' => 'Kantor Sejahtera', 'product' => 'Nasi Telur Balado', 'qty' => 50, 'price' => 14000],
            ['customer' => 'Klinik Sehat Sentosa', 'product' => 'Nasi Ayam Geprek', 'qty' => 60, 'price' => 17000],
        ];

        $orderIndex = 1;
        foreach ($orderRows as $row) {
            $customer = $customers[$row['customer']];
            $product = $products[$row['product']];
            $subtotal = $row['qty'] * $row['price'];
            $orderNumber = sprintf('ORD-%s-%04d', $today->format('Ymd'), $orderIndex);
            $orderIndex++;

            $order = CateringOrder::firstOrCreate(
                ['order_number' => $orderNumber],
                [
                    'customer_id' => $customer->id,
                    'created_by' => $admin->id,
                    'order_date' => $todayDate,
                    'delivery_date' => $deliveryDate,
                    'status' => 'confirmed',
                    'total_amount' => $subtotal,
                    'notes' => "Pesanan {$row['product']} ({$row['qty']} porsi) untuk {$customer->name}",
                ]
            );

            CateringOrderDetail::firstOrCreate(
                [
                    'catering_order_id' => $order->id,
                    'product_id' => $product->id,
                ],
                [
                    'quantity' => $row['qty'],
                    'unit_price' => $row['price'],
                    'subtotal' => $subtotal,
                    'notes' => null,
                ]
            );
        }
    }
}
