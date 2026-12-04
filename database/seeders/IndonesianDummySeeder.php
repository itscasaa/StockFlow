<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Auth\Organization;
use App\Models\Customer;
use App\Models\Inventory\Product;
use App\Models\Inventory\ProductCategory;
use App\Models\Inventory\ProductComponent;
use App\Models\Inventory\ProductLocation;
use App\Models\Inventory\StockAdjustment;
use App\Models\Inventory\Supplier;
use App\Models\Inventory\WorkOrder;
use App\Models\Inventory\WorkOrderItem;
use App\Models\Order\Order;
use App\Models\Order\OrderItem;
use App\Models\Purchasing\PurchaseOrder;
use App\Models\Purchasing\PurchaseOrderItem;
use App\Models\SavedReport;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class IndonesianDummySeeder extends Seeder
{
    public function run(): void
    {
        $organization = Organization::firstOrFail();
        $orgId = $organization->id;

        $organization->update([
            'currency' => 'IDR',
            'timezone' => 'Asia/Jakarta',
            'country' => 'Indonesia',
            'city' => $organization->city ?: 'Jakarta Selatan',
        ]);

        $user = User::where('organization_id', $orgId)->orderBy('id')->firstOrFail();

        // 1. Gudang (Warehouses)
        $whJakarta = Warehouse::updateOrCreate(
            ['code' => 'WH-JKT', 'organization_id' => $orgId],
            [
                'name' => 'Gudang Pusat Jakarta Selatan',
                'description' => 'Gudang utama distribusi Jabodetabek dan pengiriman nasional.',
                'address_line_1' => 'Jl. TB Simatupang Kav. 88, Cilandak',
                'city' => 'Jakarta Selatan',
                'province' => 'DKI Jakarta',
                'postal_code' => '12430',
                'country' => 'Indonesia',
                'phone' => '+62 21 5550 1820',
                'email' => 'gudang.jkt@stockflow.id',
                'manager_name' => 'Budi Santoso',
                'timezone' => 'Asia/Jakarta',
                'currency' => 'IDR',
                'is_default' => true,
                'is_active' => true,
                'priority' => 10,
            ]
        );

        $whSurabaya = Warehouse::updateOrCreate(
            ['code' => 'WH-SBY', 'organization_id' => $orgId],
            [
                'name' => 'Gudang Distribusi Surabaya',
                'description' => 'Pusat pemenuhan pesanan area Jawa Timur dan Indonesia Timur.',
                'address_line_1' => 'Jl. Rungkut Industri Raya No. 45',
                'city' => 'Surabaya',
                'province' => 'Jawa Timur',
                'postal_code' => '60293',
                'country' => 'Indonesia',
                'phone' => '+62 31 8432 910',
                'email' => 'gudang.sby@stockflow.id',
                'manager_name' => 'Rina Kusuma',
                'timezone' => 'Asia/Jakarta',
                'currency' => 'IDR',
                'is_default' => false,
                'is_active' => true,
                'priority' => 6,
            ]
        );

        $whBandung = Warehouse::updateOrCreate(
            ['code' => 'WH-BDG', 'organization_id' => $orgId],
            [
                'name' => 'Gudang Hub Bandung',
                'description' => 'Gudang penyangga untuk wilayah Priangan dan Jawa Barat.',
                'address_line_1' => 'Jl. Soekarno Hatta No. 312, Buahbatu',
                'city' => 'Bandung',
                'province' => 'Jawa Barat',
                'postal_code' => '40286',
                'country' => 'Indonesia',
                'phone' => '+62 22 7314 550',
                'email' => 'gudang.bdg@stockflow.id',
                'manager_name' => 'Dimas Pratama',
                'timezone' => 'Asia/Jakarta',
                'currency' => 'IDR',
                'is_default' => false,
                'is_active' => true,
                'priority' => 4,
            ]
        );

        // 2. Lokasi Rak / Penyimpanan (Product Locations)
        $locationDefs = [
            ['code' => 'RAK-A1', 'name' => 'Rak A1 - Elektronik', 'description' => 'Area penyimpanan perangkat elektronik bernilai tinggi', 'warehouse_id' => $whJakarta->id],
            ['code' => 'RAK-A2', 'name' => 'Rak A2 - Aksesori IT', 'description' => 'Area kabel, hub, webcam, dan aksesori meja', 'warehouse_id' => $whJakarta->id],
            ['code' => 'RAK-B1', 'name' => 'Rak B1 - Alat Tulis & Kertas', 'description' => 'Area perlengkapan kantor dan kertas cetak', 'warehouse_id' => $whJakarta->id],
            ['code' => 'ZONA-C1', 'name' => 'Zona C1 - Furnitur & Rak', 'description' => 'Area palet barang besar dan kursi kantor', 'warehouse_id' => $whJakarta->id],
            ['code' => 'SBY-R1', 'name' => 'Surabaya - Rak Utama', 'description' => 'Rak penyimpanan stok cepat Surabaya', 'warehouse_id' => $whSurabaya->id],
            ['code' => 'BDG-R1', 'name' => 'Bandung - Rak Utama', 'description' => 'Rak penyimpanan stok cabang Bandung', 'warehouse_id' => $whBandung->id],
        ];

        $locations = [];
        foreach ($locationDefs as $loc) {
            $locations[$loc['code']] = ProductLocation::updateOrCreate(
                ['code' => $loc['code'], 'organization_id' => $orgId],
                [
                    'name' => $loc['name'],
                    'description' => $loc['description'],
                    'warehouse_id' => $loc['warehouse_id'],
                    'is_active' => true,
                ]
            );
        }

        // 3. Kategori Produk (Product Categories)
        $categoryDefs = [
            ['name' => 'Elektronik & Aksesori', 'slug' => 'elektronik-aksesori', 'description' => 'Perangkat komputer, monitor, keyboard, dan aksesori kerja.'],
            ['name' => 'Perlengkapan Kantor', 'slug' => 'perlengkapan-kantor', 'description' => 'Kertas HVS, alat tulis, papan tulis, dan kebutuhan administrasi.'],
            ['name' => 'Furnitur Kerja', 'slug' => 'furnitur-kerja', 'description' => 'Kursi ergonomis, meja kerja, dan rak penyimpanan.'],
            ['name' => 'Kemasan & Logistik', 'slug' => 'kemasan-logistik', 'description' => 'Kardus packing, bubble wrap, lakban, dan label pengiriman.'],
            ['name' => 'Paket Bundling', 'slug' => 'paket-bundling', 'description' => 'Paket hemat gabungan beberapa produk dan rakitan siap pakai.'],
        ];

        $categories = [];
        foreach ($categoryDefs as $cat) {
            $categories[$cat['slug']] = ProductCategory::updateOrCreate(
                ['slug' => $cat['slug'], 'organization_id' => $orgId],
                [
                    'name' => $cat['name'],
                    'description' => $cat['description'],
                    'is_active' => true,
                ]
            );
        }

        // 4. Pemasok (Suppliers)
        $supplierDefs = [
            [
                'code' => 'SUP-001',
                'name' => 'PT Sumber Elektronik Nusantara',
                'contact_name' => 'Hendra Wijaya',
                'email' => 'sales@sumberelektronik.co.id',
                'phone' => '+62 21 6128 4401',
                'address' => 'Komplek Ruko Mangga Dua Mall Blok B No. 14',
                'city' => 'Jakarta Pusat',
                'state' => 'DKI Jakarta',
                'zip_code' => '10730',
            ],
            [
                'code' => 'SUP-002',
                'name' => 'CV Karya Kertas Mandiri',
                'contact_name' => 'Siti Aminah',
                'email' => 'order@karyakertasmandiri.id',
                'phone' => '+62 21 5579 2210',
                'address' => 'Jl. Raya Serpong KM 7 No. 22',
                'city' => 'Tangerang Selatan',
                'state' => 'Banten',
                'zip_code' => '15310',
            ],
            [
                'code' => 'SUP-003',
                'name' => 'PT Ruang Kerja Ergonomis',
                'contact_name' => 'Arif Rahman',
                'email' => 'b2b@ruangergonomis.co.id',
                'phone' => '+62 21 8983 1109',
                'address' => 'Kawasan Industri Jababeka II Blok JJ No. 5',
                'city' => 'Bekasi',
                'state' => 'Jawa Barat',
                'zip_code' => '17530',
            ],
            [
                'code' => 'SUP-004',
                'name' => 'PT Kemas Jaya Abadi',
                'contact_name' => 'Dewi Lestari',
                'email' => 'marketing@kemasjaya.co.id',
                'phone' => '+62 31 8912 3304',
                'address' => 'Jl. Margomulyo Indah Blok C No. 18',
                'city' => 'Surabaya',
                'state' => 'Jawa Timur',
                'zip_code' => '60183',
            ],
            [
                'code' => 'SUP-005',
                'name' => 'PT Logistik Digital Prima',
                'contact_name' => 'Andi Kurniawan',
                'email' => 'supply@logistikdigital.id',
                'phone' => '+62 22 6034 7788',
                'address' => 'Jl. Industri Cimareme No. 19',
                'city' => 'Bandung Barat',
                'state' => 'Jawa Barat',
                'zip_code' => '40552',
            ],
        ];

        $suppliers = [];
        foreach ($supplierDefs as $s) {
            $suppliers[$s['code']] = Supplier::updateOrCreate(
                ['code' => $s['code'], 'organization_id' => $orgId],
                array_merge($s, [
                    'country' => 'Indonesia',
                    'is_active' => true,
                ])
            );
        }

        // 5. Produk (Products)
        $productDefs = [
            [
                'sku' => 'ELK-001',
                'name' => 'Keyboard Mekanikal Wireless Pro',
                'description' => 'Keyboard nirkabel multi-device dengan switch tactile dan baterai tahan lama.',
                'price' => 649000,
                'purchase_price' => 410000,
                'stock' => 84,
                'min_stock' => 15,
                'max_stock' => 250,
                'cat' => 'elektronik-aksesori',
                'loc' => 'RAK-A1',
            ],
            [
                'sku' => 'ELK-002',
                'name' => 'USB-C Hub Adapter 7-in-1',
                'description' => 'Adapter aluminium dengan HDMI 4K, 3x USB 3.0, SD/TF reader, dan PD 100W.',
                'price' => 325000,
                'purchase_price' => 185000,
                'stock' => 140,
                'min_stock' => 30,
                'max_stock' => 400,
                'cat' => 'elektronik-aksesori',
                'loc' => 'RAK-A2',
            ],
            [
                'sku' => 'ELK-003',
                'name' => 'Monitor IPS 27 Inch 4K UHD',
                'description' => 'Layar kerja 27 inci resolusi 4K dengan akurasi warna sRGB 99% dan port USB-C.',
                'price' => 4250000,
                'purchase_price' => 3150000,
                'stock' => 18,
                'min_stock' => 5,
                'max_stock' => 60,
                'cat' => 'elektronik-aksesori',
                'loc' => 'RAK-A1',
            ],
            [
                'sku' => 'ELK-004',
                'name' => 'Webcam Full HD 1080p Auto-Focus',
                'description' => 'Kamera rapat online dengan mikrofon noise-cancelling dan penutup privasi.',
                'price' => 485000,
                'purchase_price' => 275000,
                'stock' => 52,
                'min_stock' => 12,
                'max_stock' => 150,
                'cat' => 'elektronik-aksesori',
                'loc' => 'RAK-A2',
            ],
            [
                'sku' => 'ELK-005',
                'name' => 'Stand Laptop Aluminium Lipat',
                'description' => 'Penyangga laptop ergonomis 6 tingkat kemiringan berbahan aluminium CNC.',
                'price' => 215000,
                'purchase_price' => 110000,
                'stock' => 6, // Stok menipis (di bawah min_stock 15)
                'min_stock' => 15,
                'max_stock' => 180,
                'cat' => 'elektronik-aksesori',
                'loc' => 'RAK-A2',
            ],
            [
                'sku' => 'ELK-006',
                'name' => 'Mouse Wireless Silent Ergonomis',
                'description' => 'Mouse kantor senyap dengan DPI bertingkat dan koneksi dongle 2.4GHz + Bluetooth.',
                'price' => 195000,
                'purchase_price' => 105000,
                'stock' => 95,
                'min_stock' => 20,
                'max_stock' => 300,
                'cat' => 'elektronik-aksesori',
                'loc' => 'RAK-A2',
            ],
            [
                'sku' => 'ATK-001',
                'name' => 'Kertas HVS A4 80gsm (1 Rim / 500 Lbr)',
                'description' => 'Kertas fotokopi dan printer putih cerah ukuran A4 gramatur 80gsm.',
                'price' => 58000,
                'purchase_price' => 41000,
                'stock' => 480,
                'min_stock' => 100,
                'max_stock' => 1500,
                'cat' => 'perlengkapan-kantor',
                'loc' => 'RAK-B1',
            ],
            [
                'sku' => 'ATK-002',
                'name' => 'Pulpen Gel Hitam 0.5mm (Box 12 Pcs)',
                'description' => 'Pulpen tinta gel cepat kering untuk kebutuhan administrasi harian.',
                'price' => 42000,
                'purchase_price' => 24000,
                'stock' => 260,
                'min_stock' => 50,
                'max_stock' => 800,
                'cat' => 'perlengkapan-kantor',
                'loc' => 'RAK-B1',
            ],
            [
                'sku' => 'ATK-003',
                'name' => 'Desk Mat Kulit Sintetis 80x40cm',
                'description' => 'Alas meja kerja anti-air dengan permukaan halus untuk mouse dan keyboard.',
                'price' => 135000,
                'purchase_price' => 68000,
                'stock' => 112,
                'min_stock' => 25,
                'max_stock' => 350,
                'cat' => 'perlengkapan-kantor',
                'loc' => 'RAK-B1',
            ],
            [
                'sku' => 'ATK-004',
                'name' => 'Papan Tulis Magnetik 120x90cm',
                'description' => 'Whiteboard rangka aluminium lengkap dengan tatakan spidol dan pengait dinding.',
                'price' => 445000,
                'purchase_price' => 260000,
                'stock' => 4, // Stok menipis (di bawah min_stock 8)
                'min_stock' => 8,
                'max_stock' => 60,
                'cat' => 'perlengkapan-kantor',
                'loc' => 'SBY-R1',
            ],
            [
                'sku' => 'FRN-001',
                'name' => 'Kursi Kerja Mesh Ergonomis',
                'description' => 'Kursi kantor sandaran jaring dengan lumbar support dan armrest adjustable.',
                'price' => 1850000,
                'purchase_price' => 1180000,
                'stock' => 24,
                'min_stock' => 6,
                'max_stock' => 80,
                'cat' => 'furnitur-kerja',
                'loc' => 'ZONA-C1',
            ],
            [
                'sku' => 'FRN-002',
                'name' => 'Meja Kerja Minimalis 140x70cm',
                'description' => 'Meja kerja rangka besi powder-coating dengan top table kayu laminasi oak.',
                'price' => 1450000,
                'purchase_price' => 890000,
                'stock' => 19,
                'min_stock' => 5,
                'max_stock' => 60,
                'cat' => 'furnitur-kerja',
                'loc' => 'ZONA-C1',
            ],
            [
                'sku' => 'FRN-003',
                'name' => 'Lengan Monitor Gas Spring Single Arm',
                'description' => 'Bracket meja monitor 17-32 inci dengan pegas gas fleksibel.',
                'price' => 420000,
                'purchase_price' => 245000,
                'stock' => 0, // Habis stok (out of stock) untuk contoh alert reorder
                'min_stock' => 10,
                'max_stock' => 100,
                'cat' => 'furnitur-kerja',
                'loc' => 'ZONA-C1',
            ],
            [
                'sku' => 'KMS-001',
                'name' => 'Kardus Packing Polos 40x30x25cm',
                'description' => 'Kardus double-wall tebal standar pengiriman ekspedisi.',
                'price' => 12500,
                'purchase_price' => 7200,
                'stock' => 1450,
                'min_stock' => 300,
                'max_stock' => 5000,
                'cat' => 'kemasan-logistik',
                'loc' => 'SBY-R1',
            ],
            [
                'sku' => 'KMS-002',
                'name' => 'Bubble Wrap Roll 125cm x 50m',
                'description' => 'Plastik gelembung pelindung barang pecah belah dan elektronik.',
                'price' => 115000,
                'purchase_price' => 74000,
                'stock' => 68,
                'min_stock' => 20,
                'max_stock' => 250,
                'cat' => 'kemasan-logistik',
                'loc' => 'BDG-R1',
            ],
            [
                'sku' => 'KMS-003',
                'name' => 'Lakban Bening 48mm x 90 Yard (1 Slop / 6 Roll)',
                'description' => 'Lakban daya rekat kuat untuk penyegelan dus pengiriman.',
                'price' => 65000,
                'purchase_price' => 39000,
                'stock' => 210,
                'min_stock' => 40,
                'max_stock' => 600,
                'cat' => 'kemasan-logistik',
                'loc' => 'BDG-R1',
            ],
        ];

        $products = [];
        foreach ($productDefs as $p) {
            $products[$p['sku']] = Product::updateOrCreate(
                ['sku' => $p['sku'], 'organization_id' => $orgId],
                [
                    'name' => $p['name'],
                    'description' => $p['description'],
                    'type' => 'standard',
                    'price' => $p['price'],
                    'purchase_price' => $p['purchase_price'],
                    'currency' => 'IDR',
                    'stock' => $p['stock'],
                    'min_stock' => $p['min_stock'],
                    'max_stock' => $p['max_stock'],
                    'is_active' => true,
                    'category_id' => $categories[$p['cat']]->id,
                    'location_id' => $locations[$p['loc']]->id,
                ]
            );
        }

        // Paket Bundling (Kit) & Rakitan (Assembly)
        $kitWfh = Product::updateOrCreate(
            ['sku' => 'BND-001', 'organization_id' => $orgId],
            [
                'name' => 'Paket Kerja WFH Hemat',
                'description' => 'Bundling siap kerja: Keyboard Wireless, Mouse Silent, USB-C Hub, dan Desk Mat.',
                'type' => 'kit',
                'price' => 1190000,
                'purchase_price' => 768000,
                'currency' => 'IDR',
                'stock' => 25,
                'min_stock' => 5,
                'max_stock' => 100,
                'is_active' => true,
                'category_id' => $categories['paket-bundling']->id,
                'location_id' => $locations['RAK-A1']->id,
            ]
        );

        $this->syncComponents($kitWfh, [
            ['sku' => 'ELK-001', 'qty' => 1],
            ['sku' => 'ELK-006', 'qty' => 1],
            ['sku' => 'ELK-002', 'qty' => 1],
            ['sku' => 'ATK-003', 'qty' => 1],
        ], $products);

        $kitMeeting = Product::updateOrCreate(
            ['sku' => 'BND-002', 'organization_id' => $orgId],
            [
                'name' => 'Paket Setup Ruang Rapat',
                'description' => 'Paket perlengkapan ruang rapat: Webcam 1080p, Papan Tulis Magnetik, dan 2 Box Pulpen.',
                'type' => 'kit',
                'price' => 945000,
                'purchase_price' => 583000,
                'currency' => 'IDR',
                'stock' => 12,
                'min_stock' => 4,
                'max_stock' => 40,
                'is_active' => true,
                'category_id' => $categories['paket-bundling']->id,
                'location_id' => $locations['RAK-A2']->id,
            ]
        );

        $this->syncComponents($kitMeeting, [
            ['sku' => 'ELK-004', 'qty' => 1],
            ['sku' => 'ATK-004', 'qty' => 1],
            ['sku' => 'ATK-002', 'qty' => 2],
        ], $products);

        $assemblyWorkstation = Product::updateOrCreate(
            ['sku' => 'ASM-001', 'organization_id' => $orgId],
            [
                'name' => 'Set Workstation Eksekutif (Meja + Kursi + Monitor)',
                'description' => 'Unit rakitan lengkap meja kerja minimalis, kursi mesh ergonomis, dan monitor 4K 27 inci.',
                'type' => 'assembly',
                'price' => 7250000,
                'purchase_price' => 5220000,
                'currency' => 'IDR',
                'stock' => 6,
                'min_stock' => 2,
                'max_stock' => 25,
                'is_active' => true,
                'category_id' => $categories['paket-bundling']->id,
                'location_id' => $locations['ZONA-C1']->id,
            ]
        );

        $this->syncComponents($assemblyWorkstation, [
            ['sku' => 'FRN-002', 'qty' => 1],
            ['sku' => 'FRN-001', 'qty' => 1],
            ['sku' => 'ELK-003', 'qty' => 1],
        ], $products);

        $products['BND-001'] = $kitWfh;
        $products['BND-002'] = $kitMeeting;
        $products['ASM-001'] = $assemblyWorkstation;

        // 6. Pelanggan (Customers)
        $customerDefs = [
            ['code' => 'CUST-001', 'name' => 'PT Maju Bersama Teknologi', 'contact_name' => 'Rizky Ramadhan', 'email' => 'procurement@majubersama.tech', 'phone' => '+62 21 5088 1200', 'billing_address' => 'Menara Jamsostek Lt. 12, Jl. Gatot Subroto', 'billing_city' => 'Jakarta Selatan', 'billing_state' => 'DKI Jakarta', 'billing_zip_code' => '12710'],
            ['code' => 'CUST-002', 'name' => 'Klinik Sehat Sentosa', 'contact_name' => 'dr. Nadia Putri', 'email' => 'admin@kliniksentosa.id', 'phone' => '+62 21 7590 4412', 'billing_address' => 'Jl. Panglima Polim Raya No. 78', 'billing_city' => 'Jakarta Selatan', 'billing_state' => 'DKI Jakarta', 'billing_zip_code' => '12160'],
            ['code' => 'CUST-003', 'name' => 'Studio Kreatif Senja', 'contact_name' => 'Bagas Prakoso', 'email' => 'ops@studiosenja.co.id', 'phone' => '+62 22 4208 991', 'billing_address' => 'Jl. Riau No. 114, Citarum', 'billing_city' => 'Bandung', 'billing_state' => 'Jawa Barat', 'billing_zip_code' => '40115'],
            ['code' => 'CUST-004', 'name' => 'Koperasi Karyawan Sejahtera', 'contact_name' => 'Yulianti', 'email' => 'pengadaan@kopkarsejahtera.id', 'phone' => '+62 31 5941 220', 'billing_address' => 'Jl. Dharmahusada Indah No. 33', 'billing_city' => 'Surabaya', 'billing_state' => 'Jawa Timur', 'billing_zip_code' => '60115'],
            ['code' => 'CUST-005', 'name' => 'Yayasan Pendidikan Harapan Bangsa', 'contact_name' => 'Drs. Wahyu Hidayat', 'email' => 'tatausaha@harapanbangsa.sch.id', 'phone' => '+62 21 7883 1140', 'billing_address' => 'Jl. Raya Ragunan No. 15', 'billing_city' => 'Jakarta Selatan', 'billing_state' => 'DKI Jakarta', 'billing_zip_code' => '12540'],
            ['code' => 'CUST-006', 'name' => 'Kopi Nusantara Roastery', 'contact_name' => 'Fajar Nugroho', 'email' => 'hello@kopinusantara.id', 'phone' => '+62 274 512 889', 'billing_address' => 'Jl. Palagan Tentara Pelajar KM 8', 'billing_city' => 'Sleman', 'billing_state' => 'DI Yogyakarta', 'billing_zip_code' => '55581'],
            ['code' => 'CUST-007', 'name' => 'CV Bintang Timur Logistik', 'contact_name' => 'Antonius Halim', 'email' => 'purchasing@bintangtimur.co.id', 'phone' => '+62 31 3558 700', 'billing_address' => 'Jl. Perak Barat No. 201', 'billing_city' => 'Surabaya', 'billing_state' => 'Jawa Timur', 'billing_zip_code' => '60165'],
            ['code' => 'CUST-008', 'name' => 'Firma Hukum Pratama & Rekan', 'contact_name' => 'Sinta Maharani, S.H.', 'email' => 'office@pratamalaw.id', 'phone' => '+62 21 5794 3311', 'billing_address' => 'Sudirman Plaza Lt. 9, Jl. Jend. Sudirman', 'billing_city' => 'Jakarta Pusat', 'billing_state' => 'DKI Jakarta', 'billing_zip_code' => '10220'],
        ];

        $customers = [];
        foreach ($customerDefs as $c) {
            $customers[] = Customer::updateOrCreate(
                ['code' => $c['code'], 'organization_id' => $orgId],
                array_merge($c, [
                    'company_name' => $c['name'],
                    'billing_country' => 'Indonesia',
                    'is_active' => true,
                ])
            );
        }

        // 7. Purchase Orders (Pesanan Pembelian ke Supplier)
        $poSpecs = [
            [
                'number' => 'PO-2026-0101',
                'supplier' => 'SUP-001',
                'status' => 'received',
                'days_ago' => 22,
                'items' => [
                    ['sku' => 'ELK-001', 'qty' => 30],
                    ['sku' => 'ELK-002', 'qty' => 50],
                ],
                'notes' => 'Restok rutin produk elektronik fast-moving Jakarta.',
            ],
            [
                'number' => 'PO-2026-0102',
                'supplier' => 'SUP-002',
                'status' => 'received',
                'days_ago' => 15,
                'items' => [
                    ['sku' => 'ATK-001', 'qty' => 200],
                    ['sku' => 'ATK-002', 'qty' => 100],
                ],
                'notes' => 'Pengiriman kertas HVS dan alat tulis kantor ke Rak B1.',
            ],
            [
                'number' => 'PO-2026-0103',
                'supplier' => 'SUP-003',
                'status' => 'partial',
                'days_ago' => 8,
                'items' => [
                    ['sku' => 'FRN-001', 'qty' => 15, 'received' => 10],
                    ['sku' => 'FRN-002', 'qty' => 10, 'received' => 5],
                ],
                'notes' => 'Pengiriman bertahap dari Jababeka, sisa 1 armada menyusul.',
            ],
            [
                'number' => 'PO-2026-0104',
                'supplier' => 'SUP-004',
                'status' => 'sent',
                'days_ago' => 4,
                'items' => [
                    ['sku' => 'KMS-001', 'qty' => 500],
                    ['sku' => 'KMS-002', 'qty' => 40],
                ],
                'notes' => 'Menunggu jadwal kirim armada Surabaya.',
            ],
            [
                'number' => 'PO-2026-0105',
                'supplier' => 'SUP-001',
                'status' => 'sent',
                'days_ago' => 2,
                'items' => [
                    ['sku' => 'ELK-005', 'qty' => 40],
                    ['sku' => 'FRN-003', 'qty' => 25],
                ],
                'notes' => 'Restok segera untuk item stok menipis dan habis.',
            ],
            [
                'number' => 'PO-2026-0106',
                'supplier' => 'SUP-005',
                'status' => 'draft',
                'days_ago' => 1,
                'items' => [
                    ['sku' => 'ELK-004', 'qty' => 30],
                    ['sku' => 'ELK-006', 'qty' => 60],
                ],
                'notes' => 'Draf pengadaan stok menjelang akhir bulan.',
            ],
        ];

        foreach ($poSpecs as $spec) {
            $orderDate = now()->subDays($spec['days_ago'])->startOfDay();
            $subtotal = 0;
            foreach ($spec['items'] as $it) {
                $prod = $products[$it['sku']];
                $subtotal += (float) $prod->purchase_price * $it['qty'];
            }

            $po = PurchaseOrder::updateOrCreate(
                ['po_number' => $spec['number'], 'organization_id' => $orgId],
                [
                    'supplier_id' => $suppliers[$spec['supplier']]->id,
                    'created_by' => $user->id,
                    'status' => $spec['status'],
                    'order_date' => $orderDate,
                    'expected_date' => $orderDate->copy()->addDays(5),
                    'received_date' => $spec['status'] === 'received' ? $orderDate->copy()->addDays(4) : null,
                    'subtotal' => $subtotal,
                    'tax' => 0,
                    'shipping' => 0,
                    'total' => $subtotal,
                    'currency' => 'IDR',
                    'notes' => $spec['notes'],
                ]
            );

            foreach ($spec['items'] as $it) {
                $prod = $products[$it['sku']];
                $lineTotal = (float) $prod->purchase_price * $it['qty'];
                $qtyReceived = $it['received'] ?? ($spec['status'] === 'received' ? $it['qty'] : 0);

                PurchaseOrderItem::updateOrCreate(
                    ['purchase_order_id' => $po->id, 'product_id' => $prod->id],
                    [
                        'product_name' => $prod->name,
                        'sku' => $prod->sku,
                        'quantity_ordered' => $it['qty'],
                        'quantity_received' => $qtyReceived,
                        'unit_cost' => $prod->purchase_price,
                        'subtotal' => $lineTotal,
                        'tax' => 0,
                        'total' => $lineTotal,
                    ]
                );
            }
        }

        // 8. Pesanan Penjualan (Orders) - Bulan Lalu & Bulan Ini
        $lastMonth = now()->startOfMonth()->subMonthNoOverflow();
        $lastMonthSpan = max(1, min(now()->day, $lastMonth->daysInMonth));

        $lastMonthOrderSpecs = [
            ['cust' => 0, 'items' => [['ELK-001', 4], ['ELK-006', 4]]],
            ['cust' => 1, 'items' => [['ATK-001', 25], ['ATK-002', 10]]],
            ['cust' => 2, 'items' => [['ELK-003', 2], ['ATK-003', 3]]],
            ['cust' => 3, 'items' => [['KMS-001', 120], ['KMS-003', 12]]],
            ['cust' => 4, 'items' => [['ATK-004', 3], ['ATK-001', 20]]],
            ['cust' => 7, 'items' => [['FRN-001', 2], ['FRN-002', 2]]],
        ];

        foreach ($lastMonthOrderSpecs as $i => $spec) {
            $orderDate = $lastMonth->copy()->addDays((int) floor($i * max(1, $lastMonthSpan - 1) / 5))->startOfDay();
            $this->upsertOrder(
                $orgId,
                $user->id,
                $whJakarta->id,
                'ORD-' . $lastMonth->format('Ym') . '-' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                $customers[$spec['cust']],
                $spec['items'],
                $products,
                'delivered',
                'paid',
                $orderDate,
                'Pesanan selesai bulan lalu.'
            );
        }

        $currentMonthOrderSpecs = [
            ['cust' => 0, 'status' => 'delivered', 'pay' => 'paid', 'days_ago' => 12, 'items' => [['BND-001', 3], ['ELK-003', 2]]],
            ['cust' => 2, 'status' => 'delivered', 'pay' => 'paid', 'days_ago' => 10, 'items' => [['FRN-001', 3], ['ATK-003', 4]]],
            ['cust' => 4, 'status' => 'delivered', 'pay' => 'paid', 'days_ago' => 8, 'items' => [['ATK-001', 40], ['ATK-002', 15], ['ATK-004', 2]]],
            ['cust' => 6, 'status' => 'shipped', 'pay' => 'paid', 'days_ago' => 6, 'items' => [['KMS-001', 200], ['KMS-002', 10], ['KMS-003', 20]]],
            ['cust' => 1, 'status' => 'shipped', 'pay' => 'paid', 'days_ago' => 5, 'items' => [['ELK-004', 4], ['ELK-002', 5]]],
            ['cust' => 7, 'status' => 'delivered', 'pay' => 'paid', 'days_ago' => 4, 'items' => [['ASM-001', 1], ['BND-002', 1]]],
            ['cust' => 5, 'status' => 'processing', 'pay' => 'paid', 'days_ago' => 3, 'items' => [['KMS-001', 150], ['KMS-003', 10]]],
            ['cust' => 3, 'status' => 'processing', 'pay' => 'unpaid', 'days_ago' => 2, 'items' => [['ATK-001', 30], ['ELK-006', 8]]],
            ['cust' => 0, 'status' => 'pending', 'pay' => 'unpaid', 'days_ago' => 1, 'items' => [['ELK-001', 6], ['ELK-002', 6]]],
            ['cust' => 2, 'status' => 'pending', 'pay' => 'unpaid', 'days_ago' => 0, 'items' => [['BND-001', 2]]],
            ['cust' => 6, 'status' => 'cancelled', 'pay' => 'unpaid', 'days_ago' => 7, 'items' => [['ELK-005', 5]]],
        ];

        $monthPrefix = now()->format('Ym');
        foreach ($currentMonthOrderSpecs as $i => $spec) {
            $orderDate = now()->subDays($spec['days_ago']);
            if ($orderDate->month !== now()->month) {
                $orderDate = now()->startOfMonth()->addHours(9 + $i);
            }
            $this->upsertOrder(
                $orgId,
                $user->id,
                $whJakarta->id,
                'ORD-' . $monthPrefix . '-' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                $customers[$spec['cust']],
                $spec['items'],
                $products,
                $spec['status'],
                $spec['pay'],
                $orderDate,
                null
            );
        }

        // 9. Riwayat Pergerakan Stok 30 Hari (Stock Adjustments untuk grafik Dashboard)
        StockAdjustment::where('organization_id', $orgId)
            ->where('reason', 'Riwayat operasional dummy')
            ->delete();

        $allStandardProducts = array_values($products);
        $productCount = count($allStandardProducts);

        for ($daysAgo = 29; $daysAgo >= 1; $daysAgo--) {
            $day = now()->subDays($daysAgo);
            $isWeekend = $day->isWeekend();

            // Penerimaan barang dari supplier setiap 5 hari di hari kerja
            if (! $isWeekend && $daysAgo % 5 === 2) {
                for ($k = 0; $k < 3; $k++) {
                    $prod = $allStandardProducts[($daysAgo + $k * 3) % $productCount];
                    $qty = 10 + (($daysAgo + $prod->id) % 18);
                    $this->createLedger(
                        $orgId,
                        $user->id,
                        $prod,
                        $qty,
                        'purchase_order_receipt',
                        $day->copy()->setTime(9, 30 + $k * 10)
                    );
                }
            }

            // Penjualan / pemenuhan order harian (lebih sepi saat akhir pekan)
            $salesCount = $isWeekend ? 1 : 3 + ($daysAgo % 3);
            for ($s = 0; $s < $salesCount; $s++) {
                $prod = $allStandardProducts[($daysAgo * 3 + $s * 5) % $productCount];
                $qtyOut = -(2 + (($daysAgo * 5 + $s * 3) % 8));
                $this->createLedger(
                    $orgId,
                    $user->id,
                    $prod,
                    $qtyOut,
                    'order_fulfillment',
                    $day->copy()->setTime(11 + $s, 15)
                );
            }
        }

        // 10. Work Orders (Perintah Perakitan)
        $woCompleted = WorkOrder::updateOrCreate(
            ['work_order_number' => 'WO-2026-001', 'organization_id' => $orgId],
            [
                'product_id' => $assemblyWorkstation->id,
                'created_by' => $user->id,
                'warehouse_id' => $whJakarta->id,
                'quantity' => 4,
                'quantity_produced' => 4,
                'status' => 'completed',
                'started_at' => now()->subDays(9)->setTime(9, 0),
                'completed_at' => now()->subDays(7)->setTime(16, 30),
                'notes' => 'Perakitan batch pertama Set Workstation Eksekutif selesai QC.',
            ]
        );
        $this->syncWorkOrderItems($woCompleted, $assemblyWorkstation, true);

        $woInProgress = WorkOrder::updateOrCreate(
            ['work_order_number' => 'WO-2026-002', 'organization_id' => $orgId],
            [
                'product_id' => $assemblyWorkstation->id,
                'created_by' => $user->id,
                'warehouse_id' => $whJakarta->id,
                'quantity' => 3,
                'quantity_produced' => 1,
                'status' => 'in_progress',
                'started_at' => now()->subDays(1)->setTime(10, 0),
                'completed_at' => null,
                'notes' => 'Sedang dalam proses perakitan untuk pesanan klien korporat.',
            ]
        );
        $this->syncWorkOrderItems($woInProgress, $assemblyWorkstation, false);

        // 11. Laporan Tersimpan (Saved Reports)
        SavedReport::updateOrCreate(
            ['name' => 'Ringkasan Stok Produk', 'organization_id' => $orgId],
            [
                'created_by' => $user->id,
                'description' => 'Daftar seluruh produk beserta jumlah stok dan harga jual.',
                'data_source' => 'products',
                'columns' => ['name', 'sku', 'stock', 'price', 'category', 'is_active'],
                'filters' => null,
                'sort' => ['field' => 'name', 'direction' => 'asc'],
                'chart_type' => 'bar',
                'chart_field' => 'stock',
                'is_shared' => true,
            ]
        );

        SavedReport::updateOrCreate(
            ['name' => 'Laporan Status Pesanan', 'organization_id' => $orgId],
            [
                'created_by' => $user->id,
                'description' => 'Rekap pesanan pelanggan berdasarkan status pemenuhan.',
                'data_source' => 'orders',
                'columns' => ['order_number', 'customer_name', 'status', 'total', 'created_at'],
                'filters' => null,
                'sort' => ['field' => 'created_at', 'direction' => 'desc'],
                'chart_type' => 'pie',
                'chart_field' => 'status',
                'is_shared' => true,
            ]
        );

        SavedReport::updateOrCreate(
            ['name' => 'Peringatan Stok Menipis', 'organization_id' => $orgId],
            [
                'created_by' => $user->id,
                'description' => 'Produk dengan stok di bawah 15 unit yang perlu segera di-restok.',
                'data_source' => 'products',
                'columns' => ['name', 'sku', 'stock', 'min_stock', 'category'],
                'filters' => [
                    ['field' => 'stock', 'operator' => 'lt', 'value' => '15'],
                ],
                'sort' => ['field' => 'stock', 'direction' => 'asc'],
                'chart_type' => null,
                'chart_field' => null,
                'is_shared' => true,
            ]
        );

        $this->command?->info('IndonesianDummySeeder berhasil dijalankan untuk ' . $organization->name);
    }

    private function syncComponents(Product $parent, array $components, array $products): void
    {
        foreach ($components as $i => $comp) {
            $componentProduct = $products[$comp['sku']] ?? null;
            if (! $componentProduct) {
                continue;
            }

            ProductComponent::updateOrCreate(
                [
                    'parent_product_id' => $parent->id,
                    'component_product_id' => $componentProduct->id,
                ],
                [
                    'quantity' => $comp['qty'],
                    'sort_order' => $i + 1,
                    'notes' => null,
                ]
            );
        }
    }

    private function upsertOrder(
        int $orgId,
        int $userId,
        int $warehouseId,
        string $orderNumber,
        Customer $customer,
        array $items,
        array $products,
        string $status,
        string $paymentStatus,
        \DateTimeInterface $orderDate,
        ?string $notes
    ): void {
        $subtotal = 0;
        foreach ($items as [$sku, $qty]) {
            $prod = $products[$sku];
            $subtotal += (float) $prod->price * $qty;
        }

        $order = Order::updateOrCreate(
            ['order_number' => $orderNumber, 'organization_id' => $orgId],
            [
                'created_by' => $userId,
                'warehouse_id' => $warehouseId,
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
                'status' => $status,
                'payment_status' => $paymentStatus,
                'amount_paid' => $paymentStatus === 'paid' ? $subtotal : 0,
                'subtotal' => $subtotal,
                'tax' => 0,
                'shipping' => 0,
                'total' => $subtotal,
                'currency' => 'IDR',
                'order_date' => $orderDate,
                'notes' => $notes,
            ]
        );

        $order->forceFill([
            'created_at' => $orderDate,
            'updated_at' => $orderDate,
        ])->saveQuietly();

        foreach ($items as [$sku, $qty]) {
            $prod = $products[$sku];
            $lineTotal = (float) $prod->price * $qty;
            OrderItem::updateOrCreate(
                ['order_id' => $order->id, 'product_id' => $prod->id],
                [
                    'product_name' => $prod->name,
                    'sku' => $prod->sku,
                    'quantity' => $qty,
                    'unit_price' => $prod->price,
                    'unit_cost' => $prod->purchase_price,
                    'subtotal' => $lineTotal,
                    'tax' => 0,
                    'total' => $lineTotal,
                ]
            );
        }
    }

    private function createLedger(
        int $orgId,
        int $userId,
        Product $product,
        int $quantity,
        string $type,
        \DateTimeInterface $at
    ): void {
        $before = (int) $product->stock;
        $row = StockAdjustment::create([
            'organization_id' => $orgId,
            'product_id' => $product->id,
            'location_id' => $product->location_id,
            'user_id' => $userId,
            'type' => $type,
            'quantity_before' => $before,
            'quantity_after' => max(0, $before + $quantity),
            'adjustment_quantity' => $quantity,
            'reason' => 'Riwayat operasional dummy',
        ]);
        $row->forceFill(['created_at' => $at, 'updated_at' => $at])->saveQuietly();
    }

    private function syncWorkOrderItems(WorkOrder $workOrder, Product $assembly, bool $consumed): void
    {
        $components = ProductComponent::where('parent_product_id', $assembly->id)->get();
        foreach ($components as $comp) {
            $qtyRequired = $comp->quantity * $workOrder->quantity;
            WorkOrderItem::updateOrCreate(
                [
                    'work_order_id' => $workOrder->id,
                    'product_id' => $comp->component_product_id,
                ],
                [
                    'quantity_required' => $qtyRequired,
                    'quantity_consumed' => $consumed ? $qtyRequired : 0,
                ]
            );
        }
    }
}
