<p align="center">
  <a href="https://github.com/itscasaa/StockFlow"><img src="public/images/brand/stockflow_icon_transparent_512.png" alt="StockFlow" width="88" height="88"></a>
</p>

<h1 align="center">StockFlow</h1>

<p align="center">
  Sistem manajemen inventaris dan gudang berbasis web yang dapat di-host sendiri.<br>
  Kelola stok, gudang, pesanan pelanggan, pembelian supplier, dan pengiriman dalam satu platform terpadu.
</p>

<p align="center">
  <a href="docs/feature-overview.md"><b>Fitur</b></a> ·
  <a href="docs/development.md"><b>Instalasi</b></a> ·
  <a href="docs/api/README.md"><b>Dokumentasi API</b></a> ·
  <a href="CHANGELOG.md"><b>Changelog</b></a>
</p>

<br>

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="screenshots/readme/dashboard-dark.png">
  <img src="screenshots/readme/dashboard-light.png" alt="Dashboard StockFlow menampilkan nilai stok, peringatan stok menipis, pesanan terbaru, dan purchase order" width="100%">
</picture>

## Gambaran Umum

<table>
  <tr>
    <td width="40%">
      <h3>Restock Sebelum Stok Habis</h3>
      Batas stok minimum menandai produk yang menipis langsung di dashboard. Buat purchase order, terima barang ke rak/bin yang tepat, dan peringatan otomatis terselesaikan.
    </td>
    <td width="60%">
      <picture>
        <source media="(prefers-color-scheme: dark)" srcset="screenshots/readme/purchase-orders-dark.png">
        <img src="screenshots/readme/purchase-orders-light.png" alt="Daftar pesanan pembelian (Purchase Order) untuk restock barang ke gudang">
      </picture>
    </td>
  </tr>
  <tr>
    <td width="60%">
      <picture>
        <source media="(prefers-color-scheme: dark)" srcset="screenshots/readme/orders-dark.png">
        <img src="screenshots/readme/orders-light.png" alt="Daftar pesanan pelanggan beserta status pemenuhan dan pengiriman">
      </picture>
    </td>
    <td width="40%">
      <h3>Dari Pesanan Hingga Pengiriman</h3>
      Catat pesanan pelanggan, proses pembayaran, kelola paket &amp; label pengiriman, serta tandai terkirim. Pelanggan dapat memantau status pesanan melalui portal khusus.
    </td>
  </tr>
  <tr>
    <td width="40%">
      <h3>Manajemen Gudang Hingga Level Bin</h3>
      Dukung multi-gudang lengkap dengan lorong (aisle), rak (shelf), dan bin, transfer antar gudang, serta pembatasan akses staf sesuai gudang masing-masing.
    </td>
    <td width="60%">
      <picture>
        <source media="(prefers-color-scheme: dark)" srcset="screenshots/readme/products-dark.png">
        <img src="screenshots/readme/products-light.png" alt="Daftar inventaris dengan rincian stok per produk">
      </picture>
    </td>
  </tr>
  <tr>
    <td width="60%">
      <picture>
        <source media="(prefers-color-scheme: dark)" srcset="screenshots/readme/reports-dark.png">
        <img src="screenshots/readme/reports-light.png" alt="Halaman laporan valuasi, pergerakan stok, dan penjualan">
      </picture>
    </td>
    <td width="40%">
      <h3>Laporan Lengkap &amp; Siap Pakai</h3>
      Pantau valuasi stok, pergerakan barang, dead stock, perputaran stok, margin, hingga analisis ABC. Dapat diperluas dengan plugin, REST &amp; GraphQL API, serta webhook.
    </td>
  </tr>
</table>

## Fitur Utama

<table>
<tr>
<td width="33%" valign="top">

**Inventaris &amp; Produk**
- SKU, harga, kategori, dan barcode
- Varian produk (ukuran, warna, material)
- Paket/bundling &amp; kit dari komponen
- Assembly dan work order
- Pelacakan batch, lot, kedaluwarsa, dan serial
- Label Code 128, EAN, UPC, Code 39, QR
- Pemindaian barcode via kamera &amp; scanner
- Pola SKU otomatis (auto-generation)
- Impor dan ekspor CSV
- Cycle count dan audit stok

</td>
<td width="33%" valign="top">

**Gudang (Warehouse)**
- Multi-gudang dengan informasi kontak
- Pembatasan akses staf per gudang
- Pemindah gudang (warehouse switcher)
- Transfer stok antar gudang dengan status transit
- Gudang default per organisasi
- Reorder point dan kapasitas per gudang
- Struktur lokasi: Gudang, Lorong, Rak, Bin

</td>
<td width="33%" valign="top">

**Pesanan &amp; Pembelian**
- Siklus pesanan dengan update stok otomatis
- Persetujuan pesanan: pending, approved, rejected
- Diskon, pembayaran, refund, dan piutang (AR aging)
- Invoice PDF otomatis ke email pelanggan
- Retur dan penukaran barang (RMA)
- Purchase order via email ke supplier
- Penerimaan barang langsung ke bin tujuan
- Riwayat harga dan rating supplier
- Draft purchase order otomatis dari reorder point

</td>
</tr>
<tr>
<td width="33%" valign="top">

**Pengiriman &amp; Fulfillment**
- Pick list dan packing slip tanpa harga
- Pengiriman parsial dan manual
- Integrasi tarif, label, dan pelacakan pengiriman
- Webhook tracking dengan fallback polling
- Notifikasi email pengiriman opsional

</td>
<td width="33%" valign="top">

**Portal Pelanggan**
- Portal B2B per organisasi
- Riwayat pesanan, pengiriman, pembayaran, dan saldo
- Unduh invoice PDF dan pengajuan retur

</td>
<td width="33%" valign="top">

**Alur Persetujuan (Approvals)**
- Persetujuan purchase order, penyesuaian, dan transfer
- Batas nominal (threshold) per alur kerja
- Halaman antrean persetujuan dengan penghitung
- Dapat diaktifkan sesuai kebutuhan

</td>
</tr>
<tr>
<td width="33%" valign="top">

**Laporan &amp; Analitik**
- Valuasi, pergerakan stok, penjualan, dan margin
- Stok menipis, dead stock, turnover, dan analisis ABC
- Custom report builder dari 6 sumber data
- Ekspor ke CSV, Excel, atau PDF
- Pengiriman laporan terjadwal via email

</td>
<td width="33%" valign="top">

**Pengguna &amp; Hak Akses**
- 30+ izin akses (permissions) granular
- Role dan permission set kustom
- Autentikasi dua faktor (TOTP)
- Manajemen API token

</td>
<td width="33%" valign="top">

**API &amp; Integrasi**
- REST API v1
- GraphQL dengan pembatasan kedalaman &amp; kompleksitas
- MCP server untuk integrasi AI client
- Spesifikasi OpenAPI di `/docs/api`
- Token Sanctum dengan scoped abilities

</td>
</tr>
<tr>
<td width="33%" valign="top">

**Plugin**
- Sistem hook dan filter
- Halaman, widget, menu, dan tab plugin
- Verifikasi tanda tangan digital plugin
- Contoh plugin beserta dokumentasi

</td>
<td width="33%" valign="top">

**Notifikasi &amp; Webhook**
- Email via SMTP, Mailgun, atau SendGrid
- Template email dan preferensi per pengguna
- Webhook bertanda tangan dengan retry &amp; log

</td>
<td width="33%" valign="top">

**Platform**
- Multi-tenant organization
- Wizard instalasi dan pengelola pembaruan
- Backup otomatis sebelum update
- Log aktivitas dengan fitur ekspor
- Mode gelap (Dark Mode) &amp; Command Palette (`Ctrl+K`)
- Dukungan multibahasa (termasuk Bahasa Indonesia)

</td>
</tr>
</table>

<p align="center"><sub><a href="docs/feature-overview.md">Lihat rincian seluruh fitur</a></sub></p>

## Teknologi yang Digunakan

<p align="center">
  <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel_13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13"></a>
  <a href="https://www.php.net"><img src="https://img.shields.io/badge/PHP_8.4-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.4"></a>
  <a href="https://vuejs.org"><img src="https://img.shields.io/badge/Vue_3-4FC08D?style=for-the-badge&logo=vuedotjs&logoColor=white" alt="Vue 3"></a>
  <a href="https://inertiajs.com"><img src="https://img.shields.io/badge/Inertia_v3-9553E9?style=for-the-badge&logo=inertia&logoColor=white" alt="Inertia v3"></a>
  <a href="https://tailwindcss.com"><img src="https://img.shields.io/badge/Tailwind_CSS-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS"></a>
  <a href="https://www.postgresql.org"><img src="https://img.shields.io/badge/PostgreSQL_or_MySQL-4169E1?style=for-the-badge&logo=postgresql&logoColor=white" alt="PostgreSQL atau MySQL"></a>
</p>

## Instalasi Cepat

### Menggunakan Docker Compose

```bash
git clone https://github.com/itscasaa/StockFlow.git
cd StockFlow
cp .env.example .env
docker compose up -d
```

### Instalasi Manual (Development / Server PHP 8.4 &amp; Node.js 22)

```bash
git clone https://github.com/itscasaa/StockFlow.git
cd StockFlow
composer install --no-dev
npm ci && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate
```

Setelah berjalan, buka `/install` di browser untuk menyelesaikan wizard pengaturan awal.

## Dokumentasi Lanjutan

- [Ringkasan Fitur](docs/feature-overview.md) · [Daftar Tangkapan Layar](docs/screenshots.md)
- [Panduan Pengembangan &amp; Konfigurasi](docs/development.md) · [Deployment cPanel](CPANEL.md)
- [Panduan API](docs/api/README.md) · [Daftar Endpoint](docs/api-endpoints.md) · [MCP Server](docs/mcp/README.md)
- [Pengembangan Plugin](docs/PLUGIN_DEVELOPMENT.md) · [Penyimpanan Eksternal](docs/external-storage.md)
- [Panduan Upgrade](UPGRADE.md) · [Kebijakan Keamanan](SECURITY.md)

## Lisensi

StockFlow merupakan perangkat lunak sumber terbuka di bawah lisensi [GNU Affero General Public License v3.0](LICENSE) (`AGPL-3.0-only`).
