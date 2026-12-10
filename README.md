# FoodFlow — Sistem ERP Manajemen Katering & Dapur Produksi

**Live Application:** [https://foodflow-app.duckdns.org](https://foodflow-app.duckdns.org)  
**Portal Staf (Login):** [https://foodflow-app.duckdns.org/login](https://foodflow-app.duckdns.org/login)

**FoodFlow** adalah sistem ERP berbasis web untuk operasional bisnis katering modern dan dapur produksi (diterapkan untuk mitra katering **Dapur Tiara — Kota Kediri**). FoodFlow menyatukan alur pesanan katering, manajemen resep dan nilai gizi, perencanaan jadwal masak, permintaan bahan ke gudang, pengadaan (Purchase Order), penerimaan fisik, kartu stok *realtime*, realisasi produksi, hingga laporan eksekutif cetak PDF dengan tanda tangan digital.

## Fitur Utama

- **Autentikasi Multi-Role & Google SSO**: Pemisahan hak akses berbasis peran (`Admin`, `Gudang`, `Produksi`, `Owner`), login Google SSO dengan pre-provisioning Admin, pengajuan akun staf internal (`/account-request`), pemulihan kata sandi, dan *per-tab session guard*.
- **Master Data Terpadu**: Pengelolaan Supplier, Pelanggan, Bahan Baku (dengan batas stok minimum & estimasi harga satuan), serta Menu & Nilai Gizi lengkap dengan *Recipe Builder* per porsi.
- **Alur Operasional End-to-End**:
  1. **Pesanan Catering** → pencatatan dan konfirmasi pesanan pelanggan.
  2. **Rencana Produksi & Kalender Dapur** → terhubung langsung ke pesanan terkonfirmasi dengan kalkulator kebutuhan bahan otomatis.
  3. **Permintaan & Verifikasi Bahan** → pengajuan dari dapur dan verifikasi pengeluaran stok (`OUT`) oleh Gudang.
  4. **Purchase Order & Penerimaan Bahan** → pemesanan ke supplier, pemeriksaan kondisi fisik bahan (hanya kondisi *Baik* yang menambah stok `IN`), serta kartu stok & opname penyesuaian (`Adjustment`).
  5. **Realisasi Masak & Pemakaian Bahan Aktual** → pencatatan porsi matang aktual dan pemakaian bahan untuk melacak efisiensi serta varians biaya masak.
- **Monitoring & Laporan Eksekutif (Owner & Admin)**: Dashboard monitoring produksi, evaluasi kepatuhan gizi menu, dan pusat cetak laporan resmi (Produksi, Persediaan, Supplier) dengan tanda tangan digital.
- **REST API v1**: Endpoint terintegrasi berbasis Laravel Sanctum (`docs/openapi.yaml`) dengan dukungan `Idempotency-Key`.

## Teknologi

- **Backend**: Laravel (PHP 8.4), PostgreSQL / Supabase
- **Frontend**: Blade, Tailwind CSS, Alpine.js, Vite
- **Testing & QA**: PHPUnit (Feature & Unit Tests), Laravel Pint

## Tautan Terkait

- Halaman Publik FoodFlow: [https://foodflow-app.duckdns.org](https://foodflow-app.duckdns.org)
- Login Sistem ERP: [https://foodflow-app.duckdns.org/login](https://foodflow-app.duckdns.org/login)
- Sitemap XML: [https://foodflow-app.duckdns.org/sitemap.xml](https://foodflow-app.duckdns.org/sitemap.xml)
