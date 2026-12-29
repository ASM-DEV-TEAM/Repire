# TODO.md — Repire Phased Implementation Plan

> Execution checklist following **Unix Philosophy** (small, composable, verifiable increments) and **Pragmatic Hybrid HMVC** (`app/*` Core Kernel + `app/Modules/{Inventory,Accounting,Repair,POS}`).
> Every phase MUST pass on **SQLite3** (`:memory:` in PHPUnit & `writable/database/repire_dev.sqlite` in dev) while remaining 100% compatible with **MySQL 8+ (`MySQLi`)** in production.
>
> **Git workflow:** Complete each Phase on a short-lived `dev/phase-<n>` branch created from `dev`, verify it, merge back into `dev` with `--no-ff`, and tag the milestone (`phase-<n>`). `main` stays release-ready; see `AGENTS.md` §9.

---

## Phase 0: CodeIgniter 4 Foundation, Dual-DB & Pragmatic Hybrid Bootstrap
- [x] **0.1** Initialize CodeIgniter `4.5+` project skeleton in repository root (`composer.json`, PHP `8.2+`, strict types, PHPUnit configured).
- [x] **0.2** Configure dual-driver database setup in `app/Config/Database.php` and `.env.example`:
  - `default` (Dev): `SQLite3` -> `writable/database/repire_dev.sqlite`, `foreignKeys = true`, WAL pragma bootstrap.
  - `tests`: `SQLite3` -> `:memory:`, `foreignKeys = true`.
  - Production template in `.env.example`: `MySQLi` (`utf8mb4`, `utf8mb4_unicode_ci`, `strictOn = true`).
  - Add `writable/database/*.sqlite*` to `.gitignore`.
- [x] **0.3** Configure Pragmatic Hybrid PSR-4 & module auto-discovery:
  - Map `'Modules' => APPPATH . 'Modules'` in `app/Config/Autoload.php`.
  - Auto-load `app/Modules/*/Config/Routes.php` in `app/Config/Routes.php`.
  - Auto-load `app/Modules/*/Config/Events.php` in `app/Config/Events.php`.
- [x] **0.4** Clean-install pinned offline frontend assets under `public/assets/adminlte/` (vendor-only: **AdminLTE 4.10.5**, **Bootstrap 5.3.9** JS bundle — CSS bundled in `adminlte.min.css`, **Bootstrap Icons 1.13.2**, retained source maps, MIT license texts) and separate Repire-owned assets directly under `public/assets/css/repire.css` + `public/assets/js/repire.js` — and build base layouts:
  - `app/Views/layouts/adminlte.php` (separated `partials/header.php`, `partials/navbar.php`, `partials/sidebar.php`, `partials/content.php`, `partials/page_header.php`, `partials/footer.php`, `partials/flash.php`; Navbar with Branch Switcher slot, permission-aware Sidebar, Flash toast/alert partial, CSRF meta tag).
  - `app/Views/layouts/public.php` (Clean centered card layout for Login, Tenant Signup, Staff Invite, and Public Repair Tracking).
  - `app/Views/layouts/print.php` (58mm/80mm thermal receipt & A4 print layout).
  - `tests/feature/FrontendAssetsTest.php` (version/file/font/source-map/license integrity guard; ensures the unused standalone `bootstrap.min.css` stays removed and AdminLTE 4.10.x accessibility markup has no `role="menu"` on the sidebar navigation list).
- [x] **0.5** Create core pure helpers: `app/Helpers/money_helper.php` (`to_cents()`, `format_money()`) with unit tests.

---

## Phase 1: Core SaaS Kernel Migrations & Tenant/Branch Isolation Engine
- [x] **1.1** Create portable CI4 `Forge` migrations in `app/Database/Migrations/` for Core tables:
  - `tenants`, `branches`, `branch_sequences`, `users`, `user_branches`, `staff_invites`, `customers`, `suppliers`.
- [x] **1.2** Implement `App\Services\ContextService` holding active `user`, `tenant_id`, `branch_id`, and `is_platform_scope`.
- [x] **1.3** Implement `App\Models\BaseTenantModel` and `App\Models\BaseBranchModel`:
  - Auto-scope `SELECT` / `UPDATE` / `DELETE` by `tenant_id` (and `branch_id` for `BaseBranchModel`).
  - Auto-inject `tenant_id` (and `branch_id`) on `INSERT`.
  - Throw `TenantContextException` if queried without active tenant context.
- [x] **1.4** Implement `App\Services\SequenceService` using `branch_sequences` inside DB transactions to generate collision-free document numbers (`{BRANCH}-{DOC}-{YYYYMM}-{0001}`) portably on both SQLite and MySQL.
- [x] **1.5** Write PHPUnit tests verifying cross-tenant query isolation and `SequenceService` uniqueness.

---

## Phase 2: Unified `Config\Auth`, Wildcard `(+,-)` RBAC & Onboarding Flows
- [x] **2.1** Create `app/Config/Auth.php` containing auth settings, the full 3-level `$permissions` catalog (`module.resource.action`), and `$groupRoles` presets (`super_admin`, `admin`, `owner`, `branch_manager`, `technician`, `receptionist`, `cashier`).
- [x] **2.2** Build `App\Services\PermissionMatcher` and `App\Services\PermissionCompiler`:
  - Support `*`, `module.*`, `module.action.*`, `*.view`, and `module.*.view`.
  - Compile `users.group_role` + per-branch `user_branches.permission_deltas` (`["+perm", "-perm"]`), enforcing **Minus (`-`) > Plus (`+`) & Base Role** and blocking `platform.admin.*` unless `is_root === 1`.
- [x] **2.3** Create `app/Helpers/auth_helper.php` & Route Filters (`AuthFilter`, `TenantContextFilter`, `PermissionFilter`, `PlatformFilter`):
  - Implement `can()`, `cannot()`, `can_any()`, `can_all()`, `authorize()`, `in_role()`, `auth_user()`, `tenant_id()`, `branch_id()`.
  - Support wide-case expressions in `can()` and `can:` route filter: exact slug, wildcard query (`can('inventory.*')`), OR (`|`), and AND (`&`).
- [x] **2.4** Implement CLI command `php spark system:init` to create the **singleton root `super_admin`** (`is_root = 1`, `tenant_id = NULL`), hard-blocking creation of any second root `super_admin`, plus `php spark auth:permissions` matrix inspector.
- [x] **2.5** Build **Email-Only Login / Logout** (`email` lowercase normalization, global uniqueness, rate limiting) and **Active Branch Switcher** (`POST /app/branch/switch`).
- [x] **2.6** Build **Tenant SaaS Self-Registration** (`GET/POST /register`):
  - Atomically creates `Tenant` + default `Main Branch` + default `Walk-in Customer` + default `Cash Drawer Account` + first user as `owner` (`is_tenant_owner = 1`).
- [x] **2.7** Build **Dual Employee Onboarding** (Requirements 6 & 7):
  - **Invite Flow**: Owner creates invite (pre-binding `tenant_id`, `group_role`, `branches` & `(+,-)` deltas) -> employee opens `/invite/{token}` and submits **only `email` + `password`**.
  - **Direct Create Flow**: Owner creates staff member directly with `email`, initial `password`, `group_role`, and branch assignments + `(+,-)` deltas.
- [x] **2.8** Write comprehensive PHPUnit tests covering singleton `super_admin`, `admin` restrictions, `owner` tenant scope, `module.action.*` wildcards, `(+,-)` branch deltas, and invite acceptance.

---

## Phase 3: Platform Panel, Tenant Settings, Branches & People Directory
- [x] **3.1** Build **Platform Admin Panel (`/platform/*`)**:
  - Tenant management list, status toggle (`active` / `suspended`), enabled modules config, and read/support context switcher (`platform.tenant.*`).
  - Platform `admin` user management CRUD strictly restricted to singleton root `super_admin` (`platform.admin.*`).
- [x] **3.2** Build **Tenant Organization, Branch & Staff UI (`/app/settings`, `/app/branches`, `/app/staff`)**:
  - Shop branding, tax rate, receipt footer, currency settings.
  - Multi-branch CRUD (`branches` / stock locations).
  - Staff & Invite management UI featuring visual per-branch `(+)` grant / `(-)` revoke permission delta toggles against the user's base `group_role`.
- [x] **3.3** Build **People Directory (`/app/customers`, `/app/suppliers`)**:
  - Tenant-shared customer search (by phone, name, tax ID) + quick modal creation for POS & Repair intake.
  - Supplier CRUD for spare parts & retail inventory purchasing.

---

---

## Phase 3.4: Core Auth/Tenant/Branch/Permission & UX Smoke Tests
- [x] **3.4.1** Login/logout, email normalization, throttling, session/branch context.
- [x] **3.4.2** Tenant/branch isolation and branch switching.
- [x] **3.4.3** Permission matrix: can(), (+,-) deltas, wildcards, AND/OR.
- [x] **3.4.4** UX/UI smoke: login page, dashboard render, permission-aware sidebar, platform/tenant views.
- [x] **3.4.5** Seed/demo data for manual testing (root super_admin, demo tenant).
---

## Phase 3.5: Tenant Subscription Plans & Usage Limits
- [x] **3.5.1** Create migrations for subscription_plans and 	enant_subscriptions (plan_code, dates, limits, modules).
- [x] **3.5.2** Implement SubscriptionService (expiry check, usage counts, limit enforcement, feature gating).
- [x] **3.5.3** Add platform admin UI to assign/change tenant plan and extend expiry.
- [x] **3.5.4** Add tenant owner UI for plan/usage and upgrade prompts.
- [x] **3.5.5** Enforce limits in branch/staff creation and module access.
- [x] **3.5.6** Write PHPUnit tests for expiry, limits, module gating, cross-tenant isolation.

## Phase 3.6: Subscription Strategy (Grace, Module Gate, Plan Catalog)
- [x] **3.6.1** Grace period (7 days read-only) + SubscriptionFilter.
- [x] **3.6.2** Plan catalog CRUD (platform/plans) + seeder.
- [x] **3.6.3** Demo seed subscription + plan seeder.
## Phase 3.7: Separate Auth Identity (`users`) from Tenant Staff (`employees`)
- [x] **3.7.1** Phase 1 — Create `employees` + `employee_branches` tables (new migration, keep old tables).
- [x] **3.7.2** Phase 2 — Dual-write: create employee row on staff creation (keep users row).
- [x] **3.7.3** Phase 3 — Backfill `employees` from existing `users` where tenant staff.
- [x] **3.7.4** Phase 4 — Switch read paths (list staff, permission compiler) to `employees`.
- [ ] **3.7.5** Phase 5 — Drop legacy `user_branches` (deferred: requires updating BaseBranchModel tests + production migration).

## Phase 4: Kernel Pipes (`app/Events/*` & `app/Contracts/*`)
- [ ] **4.1** Define immutable `final readonly` Event DTOs in `app/Events/`:
  - `RepairPartRequisitioned`, `RepairPartReturned`, `RepairDepositCollected`, `RepairStatusChanged`, `PosSaleCompleted`, `PosSaleReturned`, `InventoryReceivingPosted`, `LowStockReached`.
- [ ] **4.2** Define neutral Read-Lookup Interfaces in `app/Contracts/`:
  - `CatalogLookupInterface`, `PayableTicketLookupInterface`, `AccountLookupInterface`.
- [ ] **4.3** Implement `php spark events:list` CLI command to inspect all registered event pipes and module listeners.

---

## Phase 5: `Modules\Inventory` — OSPOS Catalog, Receivings & Immutable Stock Ledger
- [ ] **5.1** Create portable migrations for `item_categories`, `items` (`stock`, `service`, `kit`), `item_kit_items`, `branch_item_quantities`, `receivings`, `receiving_items`, and `stock_transactions`.
- [ ] **5.2** Implement `StockLedgerService` (append-only `stock_transactions` writer + atomic `branch_item_quantities` updater + `LowStockReached` event emitter; zero `UPDATE`/`DELETE` on ledger rows).
- [ ] **5.3** Implement `CatalogLookupService` binding `App\Contracts\CatalogLookupInterface` in `Config\Services`.
- [ ] **5.4** Build AdminLTE 4 UI for **Items & Item Kits** (SKU/barcode, cost/price in cents, reorder level, kit component builder for repair packages).
- [ ] **5.5** Build **Receivings & Branch Transfers** (`purchase`, `supplier_return`, `branch_transfer`, `stock_count`) and **Stock Ledger Audit Screen** (filterable transaction history per item/branch/reference document).
- [ ] **5.6** Register `Modules/Inventory/Config/Events.php` listeners for `RepairPartRequisitioned`, `RepairPartReturned`, `PosSaleCompleted`, and `PosSaleReturned`.
- [ ] **5.7** Write PHPUnit ledger integrity tests verifying stock deduction, insufficient-stock rollback, kit component deduction, and reversal entries.

---

## Phase 6: `Modules\Accounting` — Accounts, OSPOS Cashups & Immutable Financial Ledger
- [ ] **6.1** Create portable migrations for `accounts`, `cash_shifts`, `expenses`, and `account_transactions`.
- [ ] **6.2** Implement `AccountLedgerService` (append-only `account_transactions` writer + atomic `accounts.balance_cents` updater; contra-entry reversals only).
- [ ] **6.3** Implement `AccountLookupService` binding `App\Contracts\AccountLookupInterface` in `Config\Services`.
- [ ] **6.4** Build **Accounts / Wallets UI** (Branch Cash Drawers, Bank Accounts, PromptPay QR, Card terminals) and **Expenses UI** (petty cash / shop payouts).
- [ ] **6.5** Build **OSPOS-Inspired Cash Shift (`Cashup`) Workflow**:
  - Open Shift (opening float) -> live expected cash tracking -> Close Shift (counted cash vs expected balance variance audit).
- [ ] **6.6** Build **Account Ledger Audit Screen** (100% traceable money movement history with clickable source document links).
- [ ] **6.7** Register `Modules/Accounting/Config/Events.php` listeners for `RepairDepositCollected`, `PosSaleCompleted`, `PosSaleReturned`, and `InventoryReceivingPosted`.
- [ ] **6.8** Write PHPUnit financial ledger tests + `php spark ledger:verify` CLI command verifying both stock and accounting balances match `SUM(delta)`.

---

## Phase 7: `Modules\Repair` — Ticket Lifecycle, Workbench, Part Requisition & Portal
- [ ] **7.1** Create portable migrations for `devices`, `repair_tickets`, `repair_diagnostics`, `repair_items`, and `repair_status_logs`.
- [ ] **7.2** Build **Device Registry & Fast Repair Intake Screen**:
  - Customer lookup/quick-add, IMEI/Serial history lookup, cosmetic condition checklist, passcode note, optional **Intake Deposit** (triggers `RepairDepositCollected` inside DB transaction).
  - Printable **Intake Receipt** & **QR Tracking Sticker** (`/s/{tenant_slug}/track/{ticket_no}`).
- [ ] **7.3** Build **Technician Workbench & Ticket State Machine**:
  - Record diagnostics & quotes, assign technician, enforce valid status transitions (`received` -> `diagnosing` -> `awaiting_approval` -> `awaiting_parts` -> `in_repair` -> `testing` -> `ready_for_pickup` -> `delivered` / `cancelled`).
- [ ] **7.4** Build **Spare Part Requisition & Return on Ticket**:
  - Search branch parts/kits via `CatalogLookupInterface`.
  - Requisition part -> triggers `RepairPartRequisitioned` (atomically cuts branch stock in `Inventory`).
  - Return unused part -> triggers `RepairPartReturned` (atomically restores branch stock).
  - Block ticket cancellation until all consumed parts are returned.
- [ ] **7.5** Implement `PayableTicketLookupService` (`PayableTicketLookupInterface`) and listener on `PosSaleCompleted` to settle tickets, mark `delivered`, and compute `warranty_expires_at`, plus **Warranty Claim Ticket** spawning.
- [ ] **7.6** Build **Public Customer Tracking Portal** (`GET /s/{tenant_slug}/track/{ticket_no}` + customer quote approval action).
- [ ] **7.7** Write PHPUnit tests for ticket state machine, atomic part requisition/return rollback, cancellation guard, and cross-tenant portal isolation.

---

## Phase 8: `Modules\POS` — OSPOS Sales Register, Suspended Sales & Unified Checkout
- [ ] **8.1** Create portable migrations for `pos_sales`, `pos_sale_items`, and `pos_sale_payments`.
- [ ] **8.2** Build **AdminLTE 4 POS Register UI** (Barcode scanner & keyboard-first UX):
  - Instant barcode/SKU/name search via `CatalogLookupInterface`.
  - Line quantity, item discount (`can('pos.discount.apply')`), price override (`can('pos.price.override')`), serialized item note.
  - **Attach Payable Repair Ticket** (`PayableTicketLookupInterface`) to settle a repair balance (minus prior deposit) alongside extra retail accessories in one combined checkout!
- [ ] **8.3** Build **Suspended Sales (Hold / Resume Bill)** drawer (OSPOS classic workflow: holds cart without deducting stock or posting ledger entries until completed).
- [ ] **8.4** Build **Split Payment Checkout & Thermal Receipt**:
  - Multiple payment tenders (e.g., Cash + QR Transfer) tied to active `cash_shift`.
  - Fires `PosSaleCompleted` inside ACID DB transaction -> cuts stock (`Inventory`), posts payments (`Accounting`), settles attached repair ticket (`Repair`).
  - Auto-opens printable 58mm/80mm thermal receipt.
- [ ] **8.5** Build **POS Return / Void Workflow** firing `PosSaleReturned` to restock returned items and post contra refund entries.
- [ ] **8.6** Write PHPUnit integration tests covering retail POS sale, suspended sale, split payment, combined repair+retail checkout, and sale return reversals.

---

## Phase 9: Dashboards, Reports & Dual-DB Production Hardening
- [ ] **9.1** Build **AdminLTE 4 Branch & Owner Dashboard (`/app/dashboard`)**:
  - Active repairs by status, overdue repairs, today's POS sales & repair revenue, cash shift status, and low-stock items widget.
  - Financial & Stock reports (Daily Sales & Repair Summary, Gross Profit from ledger cost snapshots, Stock Valuation per branch).
- [ ] **9.2** Run full security & dual-database verification audit:
  - Execute full migration + seeder + PHPUnit suite on **SQLite3** AND **MySQL 8 (`MySQLi`)** to verify 100% SQL portability.
  - Run `php spark ledger:verify` after stress-test transaction scenarios.
  - Audit every route for `can:` permission filters, CSRF tokens, and cross-tenant IDOR protection.







## Phase 3.6 (cont.)
- [x] **3.6.4** SubscriptionFilter whitelist (webhook/health/api).
- [x] **3.6.5** Plan catalog UI uses checklist (modules[]).
