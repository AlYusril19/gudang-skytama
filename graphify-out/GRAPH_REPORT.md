# Graph Report - gudang-by-claude  (2026-12-13)

## Corpus Check
- 166 files · ~495,504 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 139 file(s) not represented in the graph (top: .scss 94, (none) 19, .css 17)
- WARNING: 139 of 446 files seen (31%) have no supported extractor and are missing from this graph entirely. It may look complete while representing only part of the codebase.

## Summary
- 724 nodes · 1016 edges · 119 communities (11 shown, 108 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS · INFERRED: 2 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Models & Route Wiring
- Composer Dependencies
- Auth Controllers (Laravel UI)
- Registration & Seeders
- Frontend Build (Vite)
- Schema Alter Migrations
- Barang (Item) CRUD
- Auth & Role Middleware
- User Management & User API
- Penjualan (Outbound) Flow
- Helpers, Pricing & Telegram Settings
- Pembelian (Inbound) Flow
- Service Providers
- Core Auth Tables
- Inventory Core Tables
- Web Login & Stok API Wiring
- API Token Auth (Sanctum)
- Test Bootstrap
- Customer Management
- Operator Dashboard
- Admin Dashboard
- Event Provider
- Telegram Messaging
- Console Scheduler
- Exception Handler
- Migration: edit_penjualan_table
- Migration: edit_pembelian_table
- Migration: add_kategori_id_to_barang_table
- Migration: update_foreign_key_to_barang_table
- Migration: add_arsip_to_barang_table
- Migration: update_kegiatan_dan_customer_to_penjualan_table
- Migration: add_kegiatan_to_pembelian_table
- Migration: add_user_id_to_pembelian_table
- Migration: update_supplier_id_to_pembelian_table
- Migration: add_laporan_id_to_pembelian_table
- Migration: add_stok_minimal_to_barang_table
- Migration: add_satuan_to_kategori_table
- Migration: add_id_chat_in_table_users
- Migration: add_status_in_table_users
- Migration: add_harga_lama_in_table_barang
- Migration: add_populer_in_table_barang
- Migration: add_retur_in_table_barang
- Migration: add_photo_in_table_users
- Migration: add_ttl_dan_alamat_in_table_users
- Migration: add_timestamp_in_table_users
- Config/Infra: Authenticate
- Config/Infra: TrustHosts
- Config/Infra: AuthServiceProvider
- Migration: create_failed_jobs_table
- Migration: create_personal_access_tokens_table
- Migration: create_customers_table
- Migration: create_penjualan_table
- Migration: create_penjualan_barang_table
- Migration: create_supplier_table
- Migration: create_pembelian_barang_table
- Migration: create_kategori_table
- Migration: create_galeri_table
- Migration: create_absensi_table
- Config/Infra: ExampleTest
- View: users-index
- Config/Infra: Kernel
- Config/Infra: EncryptCookies
- Config/Infra: PreventRequestsDuringMaintenance
- Config/Infra: TrimStrings
- Config/Infra: TrustProxies
- Config/Infra: ValidateSignature
- Config/Infra: VerifyCsrfToken
- View: index_barang
- View: index_barang_masuk
- View: index_pembelian
- View: beranda
- View: beranda
- View: customer_create
- View: customer_edit
- View: customer_index
- View: setting_bot_telegram
- View: supplier_create
- View: supplier_index
- View: user-create
- View: user-edit
- View: confirm
- View: email
- View: reset
- View: register
- View: verify
- View: create_barang
- View: create_kategori_barang
- View: edit_barang
- View: edit_kategori_barang
- View: index_kategori_barang
- View: show_barang
- View: home
- View: create_pembelian
- View: edit_pembelian
- View: create_penjualan
- View: index_barang_keluar
- View: index_penjualan

## God Nodes (most connected - your core abstractions)
1. `Controller` - 30 edges
2. `PenjualanController` - 19 edges
3. `UserController` - 19 edges
4. `BarangController` - 17 edges
5. `PembelianController` - 16 edges
6. `CustomerController` - 12 edges
7. `Barang` - 12 edges
8. `AdminBerandaController` - 10 edges
9. `KategoriController` - 10 edges
10. `OperatorBerandaController` - 10 edges

## Surprising Connections (you probably didn't know these)
- `AdminBerandaController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AdminBerandaController.php → app/Http/Controllers/Controller.php
- `LoginApiController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/LoginApiController.php → app/Http/Controllers/Controller.php
- `LoginController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/LoginController.php → app/Http/Controllers/Controller.php
- `RegisterController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/RegisterController.php → app/Http/Controllers/Controller.php
- `BarangController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/BarangController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (119 total, 108 thin omitted)

### Community 0 - "Models & Route Wiring"
Cohesion: 0.05
Nodes (11): Absensi, AbsensiLog, Barang, Customer, Galeri, Kategori, Pembelian, PembelianBarang (+3 more)

### Community 1 - "Composer Dependencies"
Cohesion: 0.04
Nodes (47): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, files, psr-4, config (+39 more)

### Community 2 - "Auth Controllers (Laravel UI)"
Cohesion: 0.07
Nodes (8): ConfirmPasswordController, ForgotPasswordController, ResetPasswordController, VerificationController, Controller, HomeController, KategoriController, SupplierController

### Community 3 - "Registration & Seeders"
Cohesion: 0.07
Nodes (6): RegisterController, User, UserFactory, BarangSeeder, DatabaseSeeder, UserAdminSeeder

### Community 4 - "Frontend Build (Vite)"
Cohesion: 0.13
Nodes (18): devDependencies, axios@^1.6.4, bootstrap@^5.2.3, laravel-vite-plugin@^1.0.0, @popperjs/core@^2.11.6, sass@^1.56.1, vite@^5.0.0, private (+10 more)

### Community 5 - "Schema Alter Migrations"
Cohesion: 0.13
Nodes (8): {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}()

### Community 7 - "Auth & Role Middleware"
Cohesion: 0.16
Nodes (4): RedirectIfAuthenticated, RoleMiddleware, {closure#1}(), RouteServiceProvider

### Community 10 - "Helpers, Pricing & Telegram Settings"
Cohesion: 0.14
Nodes (3): formatRupiah(), sendTelegramMessage(), SettingController

### Community 13 - "Core Auth Tables"
Cohesion: 0.15
Nodes (3): {closure#1}(), {closure#1}(), {closure#1}()

### Community 14 - "Inventory Core Tables"
Cohesion: 0.15
Nodes (3): {closure#1}(), {closure#1}(), {closure#1}()

### Community 17 - "Test Bootstrap"
Cohesion: 0.24
Nodes (3): CreatesApplication, ExampleTest, TestCase

## Knowledge Gaps
- **35 isolated node(s):** `layouts.app_sneat`, `layouts.app_sneat`, `layouts.app_sneat`, `layouts.app_sneat`, `layouts.app_sneat` (+30 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 346 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **108 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Auth Controllers (Laravel UI)` to `Registration & Seeders`, `Barang (Item) CRUD`, `User Management & User API`, `Penjualan (Outbound) Flow`, `Helpers, Pricing & Telegram Settings`, `Pembelian (Inbound) Flow`, `Web Login & Stok API Wiring`, `API Token Auth (Sanctum)`, `Customer Management`, `Operator Dashboard`, `Admin Dashboard`, `Telegram Messaging`?**
  _High betweenness centrality (0.043) - this node is a cross-community bridge._
- **What connects `layouts.app_sneat`, `layouts.app_sneat`, `layouts.app_sneat` to the rest of the system?**
  _35 weakly-connected nodes found - possible missing edges._
- **Should `Models & Route Wiring` be split into smaller, more focused modules?**
  _Cohesion score 0.05048076923076923 - nodes in this community are weakly interconnected._
- **Why does `Barang` connect `Models & Route Wiring` to `Registration & Seeders`?**
  _High betweenness centrality (0.014) - this node is a cross-community bridge._
- **Should `Composer Dependencies` be split into smaller, more focused modules?**
  _Cohesion score 0.041666666666666664 - nodes in this community are weakly interconnected._
- **Why does `User` connect `Registration & Seeders` to `Models & Route Wiring`?**
  _High betweenness centrality (0.014) - this node is a cross-community bridge._
- **Should `Auth Controllers (Laravel UI)` be split into smaller, more focused modules?**
  _Cohesion score 0.06612685560053981 - nodes in this community are weakly interconnected._