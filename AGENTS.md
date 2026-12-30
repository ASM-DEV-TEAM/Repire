# AGENTS.md — Repire Engineering Rules & Architecture Guardrails

> **Repire** is a Multi-Tenant, Multi-Branch **Repair Shop & Point-of-Sale (POS) SaaS Management System** inspired by **OpenSourcePOS (OSPOS)**, built on **CodeIgniter 4** and **AdminLTE 4**, strictly following **Pragmatic Hybrid HMVC** and the **Unix Philosophy**.

Every AI coding agent and human developer working in this repository MUST read and obey all rules in this document before writing, refactoring, or reviewing code.

---

## 1. Core Engineering Philosophy (Unix Philosophy)

1. **Do One Thing and Do It Well**:
   - Each class, helper, action/service, and module has one clear responsibility.
   - **Controllers** are thin HTTP adapters (`<= 150` lines): validate HTTP input, check authorization (`authorize(...)`), delegate to a focused Service/Action, and return a View/JSON/Redirect.
   - **Services / Actions** execute one business use-case (e.g., `CreateRepairTicket`, `RequisitionRepairPart`, `CompletePosSale`, `RecordStockTransaction`).
   - **Models** handle persistence and tenant/branch query scoping only—never read `$_POST`, `session()`, or render HTML inside Models.
2. **Write Programs to Work Together via Clean Pipes (Loose Coupling)**:
   - Business modules NEVER import or call each other directly. They communicate exclusively through **Core Kernel Pipes** (`app/Events/*` and `app/Contracts/*`).
3. **Plain Text, Explicit Config, Zero Magic Bloat**:
   - Strict typing everywhere: every PHP file MUST begin with `declare(strict_types=1);`.
   - No heavy frontend SPA frameworks (React/Vue/Angular). Use **native server-rendered AdminLTE 4 (Bootstrap 5)** components/examples as the UI baseline + clean, progressive vanilla ES6 JavaScript modules where interactive speed matters (e.g., POS barcode cart, part autocomplete).
   - No bloated third-party RBAC/HMVC packages when 50 lines of clean native CodeIgniter 4 code solves the problem transparently.

---

## 2. Technology Stack & Dual-Database Portability Rules

- **Runtime**: PHP `8.2+` (`declare(strict_types=1);`, typed properties, `readonly` DTOs, backed `enum`s)
- **Framework**: CodeIgniter `4.5+`
- **UI Theme**: AdminLTE `4.x` (Bootstrap `5.3+`, Bootstrap Icons)
- **Database Strategy**:
  - **Development**: `SQLite3` (`writable/database/repire_dev.sqlite`, `foreignKeys = true`, WAL mode)
  - **Testing (PHPUnit)**: `SQLite3` (`:memory:`, `foreignKeys = true`)
  - **Production**: `MySQLi` (MySQL `8.0+` / MariaDB `10.6+`, `utf8mb4_unicode_ci`, `strictOn = true`)

### Mandatory SQLite <-> MySQL Portability Rules
1. **100% CI4 `Forge` Migrations**:
   - All schema migrations reside in `app/Database/Migrations/` and MUST use `$this->forge` (`addField`, `addKey`, `addUniqueKey`, `addForeignKey`, `createTable`).
   - **FORBIDDEN in Migrations**: Raw dialect DDL (`ENUM(...)`, `AFTER col`, `ON UPDATE CURRENT_TIMESTAMP`, `AUTO_INCREMENT` raw SQL, `UNSIGNED` raw SQL strings, MySQL-only `JSON` column functions).
2. **Data Types Standard**:
   - **Statuses / Types**: Use `VARCHAR(32)` backed by PHP 8.2 `enum` classes and validation rules (NEVER SQL `ENUM`).
   - **Money / Currency**: Store ALL monetary values as **64-bit integer minor units** (`BIGINT`, e.g., `price_cents`, `cost_cents`, `amount_delta_cents`, `balance_after_cents`). NEVER use `FLOAT`/`DOUBLE` or perform SQL floating-point math. Format currency in PHP helpers (`format_money(int $cents)`).
   - **JSON / Arrays** (e.g., `permission_deltas`, `intake_checklist`): Store in `TEXT` (`null => true`) and cast via CI4 Model `$casts = ['permission_deltas' => '?json-array']`. NEVER use `JSON_EXTRACT` or `JSON_CONTAINS` in `WHERE` clauses.
   - **Booleans**: Use `TINYINT` (`constraint => 1`, `default => 0`) with CI4 Model boolean casts.
   - **Timestamps**: Use `DATETIME` (`null => true`) managed by PHP / CI4 `$useTimestamps = true` (`dateFormat = 'datetime'`).
3. **Dialect-Free Queries**:
   - Use CI4 `QueryBuilder` / `Model` methods (`where`, `whereIn`, `like`, `join`).
   - **FORBIDDEN SQL Functions**: `NOW()`, `CURDATE()`, `DATE_FORMAT()`, `CONCAT_WS()`, `IF()`, `UNIX_TIMESTAMP()`, `SELECT ... FOR UPDATE`.
   - Always compute timestamps in PHP (`Time::now()->toDateTimeString()`) and pass bound parameters (`->where('created_at >=', $start)`). Use standard `COALESCE()` when needed.

---

## 3. Pragmatic Hybrid HMVC Directory Layout

Core SaaS infrastructure lives natively in `app/*`. Only the business HMVC modules live in `app/Modules/*` via native CI4 PSR-4 (`'Modules' => APPPATH . 'Modules'`).

### Terminology (avoid "module" confusion)
- **Business HMVC module**: code/route unit under `app/Modules/<Name>` (e.g. `Inventory`, `Repair`, `POS`).
- **Permission domain/prefix**: first segment of a permission code used by `can()`/`authorize()` (e.g. `inventory.*`, `accounting.*`, `settings.*`, `platform.*`). This is not always an HMVC module.
- **Subscription feature toggle**: plan key checked by `SubscriptionService::featureEnabled()` (e.g. `inventory`, `repair`, `pos`, `accounting`). It may share the same name as an HMVC module or permission domain, but it is a separate concept.

```text
app/
├── Config/
│   ├── Auth.php             # SINGLE SOURCE OF TRUTH: auth settings, $permissions, $groupRoles
│   ├── Autoload.php         # Maps 'Modules' => APPPATH . 'Modules'
│   ├── Database.php         # SQLite3 (dev/test) & MySQLi (prod)
│   ├── Events.php           # Loads module Config/Events.php files
│   ├── Filters.php          # Registers auth, tenant, branch, can, platform filters
│   └── Routes.php           # Core routes + auto-loads app/Modules/*/Config/Routes.php
├── Contracts/               # Neutral Read-Lookup Interfaces shared across modules
├── Events/                  # Neutral readonly Event DTOs (Kernel Pipes)
├── Database/
│   ├── Migrations/          # ALL migrations centralized here for deterministic FK order
│   └── Seeds/               # Initial root super_admin & demo tenant seeders
├── Enums/                   # Shared PHP 8.2 backed enums
├── Exceptions/              # Domain, Authorization, TenantContext, Ledger exceptions
├── Filters/                 # AuthFilter, TenantContextFilter, PermissionFilter, PlatformFilter
├── Helpers/                 # auth_helper.php (can, cannot, authorize, tenant_id, branch_id), money_helper.php
├── Controllers/             # Core SaaS controllers grouped by scope (URLs remain clean root paths)
│   ├── BaseController.php
│   ├── DashboardController.php  # Shared authenticated scope (platform or tenant)
│   ├── Guest/               # Unauthenticated public controllers (Home)
│   ├── Auth/                # Unauthenticated auth/onboarding (Auth, Registration, Invite)
│   ├── Tenant/              # Tenant backoffice (Branches, Staff, Settings, People, Subscription)
│   └── Platform/            # Platform console (Tenants, Plans)
├── Models/                  # BaseTenantModel, BaseBranchModel, UserModel, PersonModel, TenantModel, BranchModel, EmployeeModel, CustomerModel, SupplierModel
├── Services/                # ContextService, AuthService, PermissionMatcher, PermissionCompiler, InviteService, SequenceService
├── Views/                   # layouts/adminlte.php, layouts/public.php, partials/*, auth/*, platform/*, tenant/*, people/*
│
└── Modules/                 # Business HMVC modules
    ├── Inventory/           # [HUB] Items (stock/service/kit), Receivings, Transfers, StockLedgerService
    ├── Repair/              # [SPOKE] Devices, Tickets, Workbench, Part Requisition, Warranties, Public Portal
    └── POS/                 # [SPOKE] Sales Register, Suspended Sales, Returns, Split Payments, Unified Repair Checkout
```

Each module under `app/Modules/<Module>/` follows this internal layout:
```text
app/Modules/<Module>/
├── Config/
│   ├── Routes.php
│   └── Events.php
├── Controllers/
│   └── Guest/               # Optional: module endpoints accessible without auth (e.g., Repair tracking portal)
├── Services/
├── Models/
└── Views/
```

---

## 4. Strict Module Decoupling Rules (Kernel Pipes & Events)

1. **ZERO Cross-Module Imports (Hard Rule)**:
   - Code inside `app/Modules/<ModuleA>/` MUST NEVER contain `use Modules\<ModuleB>\...`.
   - `Repair` must not import `Inventory`, `Accounting`, or `POS`. `POS` must not import `Repair`, `Inventory`, or `Accounting`.
2. **Write / Cross-Module Side Effects -> Typed CI4 `Events` (`app/Events/*`)**:
   - Define every cross-module event as a `final readonly class` DTO in `app/Events/` with a public `NAME` constant (e.g., `App\Events\RepairPartRequisitioned::NAME = 'repair.part.requisitioned'`).
   - **No Magic String Payloads**: Always pass the typed DTO object to `Events::trigger(EventClass::NAME, $dto)`.
   - **ACID Transactional Execution**: Any operation that triggers `Inventory` stock changes or `Accounting` financial postings MUST wrap the primary write AND `Events::trigger(...)` inside `$db->transException(true)->transStart()` ... `$db->transComplete()`. Listeners MUST NOT catch-and-swallow domain/ledger exceptions so failures roll back atomically.
   - **No Circular Event Loops**: Event listeners must never trigger an upstream event that creates a cycle.
3. **Read / Cross-Module Data Lookups -> Neutral Contracts (`app/Contracts/*`)**:
   - Never abuse `Events::trigger()` to fake return values for read queries (such as searching parts or fetching a payable repair ticket total in POS).
   - Define a narrow read-only interface in `app/Contracts/` (e.g., `CatalogLookupInterface`, `PayableTicketLookupInterface`) and resolve it via `Config\Services` (`service('catalogLookup')`).

---

## 5. Multi-Tenancy, Platform Hierarchy & Data Isolation Rules

### Platform vs Tenant Hierarchy
1. **Singleton Root `super_admin`** (`users.tenant_id IS NULL`, `users.group_role = 'super_admin'`, `users.is_root = 1`):
   - Exactly **ONE** root `super_admin` exists in the entire system (created first via `php spark system:init`).
   - Cannot be deleted, deactivated, demoted, or created via normal signup.
   - Has full platform access AND is the **ONLY** account permitted to create, edit, suspend, or delete other platform `admin` accounts (`platform.admin.*`).
2. **Platform `admin`** (`users.tenant_id IS NULL`, `users.group_role = 'admin'`, `users.is_root = 0`):
   - Can inspect, support, onboard, activate, or suspend **all tenants** (`platform.tenant.*`), **EXCEPT** cannot manage `super_admin` or any other platform `admin` user.
3. **Tenant `owner`** (`users.tenant_id = <id>`, `users.group_role = 'owner'`):
   - Automatically assigned to the **first user who registers a new tenant**.
   - Created as a tenant person + login user + employee record (`people` + `users` + `employees`) in one transaction.
   - Holds `['*']` across **all current and future branches within their `tenant_id` scope only**. Never has `platform.*` permissions.
   - Treated as a protected owner employee (cannot be suspended/deleted/demoted through normal staff management flows).
4. **Tenant Staff** (`manager`, `technician`, `receptionist`, `cashier`, etc.):
   - Scoped to `users.tenant_id` and represented as `people` + `users` (login) + `employees` (position/membership).
   - Assigned to specific branches in `employee_branches` (DB/UI assignment) with optional `(+,-)` permission deltas.

### Mandatory Tenant & Branch Query Guardrails
1. **Use Base Scoped Models**:
   - All tenant-owned tables (`branches`, `customers`, `suppliers`, `items`, `accounts`, etc.) MUST use models extending `App\Models\BaseTenantModel` (auto-injects and filters `WHERE tenant_id = ?`).
   - All branch-operational tables (`repair_tickets`, `pos_sales`, `receivings`, `cash_shifts`, `expenses`, etc.) MUST use models extending `App\Models\BaseBranchModel` (auto-filters `tenant_id` AND active `branch_id`, with explicit `forPermittedBranches()` method for owner/multi-branch reports).
2. **No Unscoped Raw Queries**:
   - Never call `$db->table(...)` on a tenant table without explicitly binding `->where('tenant_id', tenant_id())`.
3. **Cross-Tenant IDOR Prevention**:
   - Every foreign ID submitted from HTTP input (`customer_id`, `branch_id`, `item_id`, `account_id`, `ticket_id`) MUST be fetched through a `BaseTenantModel` / `BaseBranchModel` before linking. Never trust client-supplied IDs blindly.

---

## 6. Authentication, `Config\Auth` & Permission Rules

1. **Email-Only Authentication**:
   - Login uses **`email` + `password` only** (no `username` login).
   - Always normalize emails with `strtolower(trim($email))` before querying or saving. `users.email` is globally `UNIQUE`.
2. **Permission Catalog (Core + Module-Owned) & Core Role Defaults**:
   - **Core permissions** are declared in `app/Config/Permissions.php` (same structure as module fragments) and include platform/core infra permissions (`platform.*`, `settings.*`, `branches.*`, `employee.*`, `customers.*`, `suppliers.*`, `accounting.*`).
   - **Business-module permissions are module-owned**: each business module declares its permission list in `app/Modules/<Module>/Config/Permissions.php` (return `list<string>`). `Config\Auth` scans core + module fragments at runtime and composes the single effective catalog (`$permissions`).
   - **Module ownership rule**: a module fragment may declare only permissions with its own lowercase prefix (e.g. `app/Modules/Inventory/Config/Permissions.php` -> `inventory.*`). No duplicate permission codes across core/modules.
   - **`groupRoles[]` defaults remain core-owned** in `app/Config/Auth.php` (`$groupRoles`, dev-defined cross-module role policy). Role permission patterns must resolve against the composed catalog.
   - **Never store permission catalogs or role definitions in database tables.**
   - Permission code convention: **lowercase dot notation** (`module.action` or `module.resource.action`, e.g., `settings.view`, `repair.ticket.create`, `inventory.stock.consume`, `pos.sale.suspend`, `accounting.ledger.view`).
3. **Single `group_role` + Per-Branch `(+,-)` Permission Deltas**:
   - `users.group_role` holds the user's primary role slug (e.g., `'technician'` / `'owner'`).
   - `employee_branches.permission_deltas` (`TEXT` JSON, `NULL` when unmodified) stores only per-branch exceptions using Unix `chmod`-style signed strings:
     `["+pos.sale.create", "+accounting.payment.collect", "-repair.ticket.delete"]`
   - Precedence rule: **Minus (`-`) ALWAYS overrides Plus (`+`) and Base `group_role`**.
   - Owner is identified by `group_role = 'owner'` (tenant scope) and receives implicit `*` permissions across all active branches; normal staff use explicit `employee_branches` assignments.
4. **Wildcard & Wide-Case Logic (`can()` & Filters)**:
   - Supported patterns in `Config\Auth::$groupRoles`, `(+,-)` deltas, and `can()` queries:
     - `*` (all permissions in current scope)
     - `module.*` (all permissions under module, any depth)
     - `module.action.*` (all permissions under sub-group)
     - `*.view` / `module.*.view` (segment/suffix wildcards)
   - Supported wide-case boolean expressions in `can(...)`, `authorize(...)`, and route filter `can:...`:
     - Exact: `can('repair.ticket.create')`
     - Wildcard group check (for UI menus/tabs): `can('inventory.*')`, `can('repair.ticket.*')`
     - OR logic (`|`): `can('repair.ticket.create|repair.ticket.update')`
     - AND logic (`&`): `can('repair.ticket.update&repair.price.override')`
   - **ห้ามเขียน `['filter' => ...]` ใน `Config/Routes.php` หรือ `app/Modules/*/Config/Routes.php`**; ทุก filter ทำงานผ่าน `$globals['before']` ใน `app/Config/Filters.php` และตัดสินใจตัวเองตาม Namespace ของ Controller ปลายทาง (`App\Filters\ControllerScope`). การตรวจสิทธิ์ (permission) ทำใน controller ผ่าน `authorize('<expr>')` (หรือ parent controller convention). State-changing methods ต้องเรียก `authorize()` เสมอ.
   - Infra convention: permission code = `{controller permissionPrefix}.{verb}` (เช่น `staff.member.create`); controller ประกาศ prefix ครั้งเดียวใน `BaseController::$permissionPrefix` หรือใช้ default จากชื่อ class. Logic ที่ต้องเช็ค permission ให้ dev เรียก `can()`/`authorize()` เอง.
5. **Clean Root URLs + Folder-Driven Global Filters (Hard Rule)**:
   - **URL ต้องสะอาดเสมอ**: `/dashboard`, `/settings`, `/branches`, `/employee`, `/customers`, `/suppliers`, `/subscription`, `/tenants`, `/plans` **ห้ามมี prefix** `/app/*`, `/tenant/*`, `/platform/*` ทั้งใน Route และลิงก์/Redirect
   - โฟลเดอร์ Controller ใช้กำหนด **Scope ของ Global Filter** เท่านั้น (ไม่สะท้อนใน URL):
     - `app/Controllers/Guest/` (`namespace App\Controllers\Guest;`) และ `app/Modules/<Module>/Controllers/Guest/` (`namespace Modules\<Module>\Controllers\Guest;`) -> ไม่บังคับ Login
     - `app/Controllers/Auth/` (`namespace App\Controllers\Auth;`) -> ไม่บังคับ Login (Login, Register, Invite)
     - `app/Controllers/` (เช่น `DashboardController`) -> บังคับ Login
     - `app/Controllers/Platform/` -> บังคับ Login + `PlatformFilter`
     - `app/Controllers/Tenant/` -> บังคับ Login + `TenantContextFilter` + `SubscriptionFilter`
     - `app/Modules/<Module>/Controllers/` (ยกเว้น `Guest/`) -> บังคับ Login + `TenantContextFilter` + `BranchContextFilter` + `SubscriptionFilter` + `ModuleGateFilter` (ตรวจ subscription feature toggle `SubscriptionService::featureEnabled()` + permission domain `can('<slug>.*')` สำหรับ business HMVC module)
   - ทุก Controller และ Closure Route ที่อยู่นอก `Guest/` และ `Auth/` ถูกบล็อกแบบ Fail-Closed โดย `AuthFilter`, ในขณะที่ `AuthFilter` ยัง hydrate `ContextService` แบบ Passive เมื่อมี Session ถูกต้องบนหน้า `Guest/` และ `Auth/`

---

## 7. Immutable Stock & Accounting Ledger Rules (OSPOS Discipline)

1. **`stock_transactions` and `account_transactions` are APPEND-ONLY**:
   - **FORBIDDEN**: `UPDATE` or `DELETE` on `stock_transactions` or `account_transactions`.
   - Corrections, cancellations, refunds, or returned parts MUST insert a new **reversing / contra transaction row** referencing the original document (`ref_type`, `ref_id`).
2. **Cached Balances Mutate Exclusively Through Ledger Services**:
   - Controllers and external modules MUST NEVER directly update `branch_item_quantities.qty_on_hand` or `accounts.balance_cents`.
   - Only `StockLedgerService` (in `Modules\Inventory`) may mutate `branch_item_quantities`, and every mutation MUST atomically insert a matching `stock_transactions` row with `qty_before`, `qty_delta`, and `qty_after`.
   - Only `App\Services\AccountLedgerService` (core) may mutate `accounts.balance_cents`, and every mutation MUST atomically insert a matching `account_transactions` row with `balance_before_cents`, `amount_delta_cents`, and `balance_after_cents`. Cross-module writes MUST go through `App\Events\AccountTransactionPosted` or `AccountLedgerInterface`.

---

## 8. AdminLTE 4 UI, Security & Verification Standards

1. **Admin Master Shell (`app/Views/layouts/admin.php`)**:
   - Offline vendored frontend stack under `public/assets/adminlte/` is vendor-only and pinned to **AdminLTE 4.10.5**, **Bootstrap 5.3.9** (JS bundle; Bootstrap CSS is already compiled into `adminlte.min.css`, so no standalone `bootstrap.min.css`), and **Bootstrap Icons 1.13.2**. Do not load CDN assets; keep version/file guards in `tests/feature/FrontendAssetsTest.php` synchronized when updating.
   - Repire-owned CSS and JS MUST stay outside the vendor tree under `public/assets/css/theme.css` (custom theme/color tokens), `public/assets/css/repire.css` (small UI overrides), and `public/assets/js/repire.js` (referenced as `assets/css/theme.css`, `assets/css/repire.css`, `assets/js/repire.js`), so clean vendor replacements never touch application assets.
   - Top navbar MUST display the **Active Branch Switcher** (for users with >1 branch), Quick Action shortcuts (`+ Repair Ticket`, `POS Register`), and User Profile.
   - Sidebar navigation items MUST be wrapped in `<?php if (can('...')): ?>` checks so unauthorized modules/actions never clutter the screen.
2. **Native AdminLTE 4 First + Example Pages + Recommended Dependencies (Hard Rule)**:
   - Screens MUST use **native AdminLTE 4 components/layouts** (cards, forms, tables, modals, alerts, badges, small-box/info-box, navbar/sidebar) rather than custom or third-party UI frameworks.
   - For every new screen, start from the **closest official AdminLTE 4 example page** (matching the vendored `4.10.5` stack) and keep its markup structure as the baseline; then adapt labels/data/routes and wrap actions with `can(...)` / `authorize(...)`.
   - Frontend dependencies/plugins MUST be limited to those **used/recommended by AdminLTE 4 for the chosen component/example** (Bootstrap 5 bundle, Bootstrap Icons, and optional official example plugins such as OverlayScrollbars/Chart.js/DataTables only when required). Any added dependency MUST be vendored offline under `public/assets/adminlte/` with upstream license/map files and synchronized guards in `tests/feature/FrontendAssetsTest.php`; CDN loading is forbidden.
   - **Tabulator (approved project exception):** Tabulator `6.3.1` is vendored under `public/assets/adminlte/plugins/tabulator/` for project list/index DataTables (progressive enhancement over server-rendered tables). Keep it offline, pinned, and guarded by `FrontendAssetsTest`.
   - Repire-specific theme tokens/overrides MUST remain in `public/assets/css/theme.css` and `public/assets/css/repire.css`; Repire JS MUST remain in `public/assets/js/repire.js` — never edit vendor files.
3. **Security Defaults**:
   - Escape all dynamic output in Views using `esc($value)`.
   - Keep CI4 CSRF protection enabled on all `POST`/`PUT`/`PATCH`/`DELETE` forms and AJAX headers (`X-CSRF-TOKEN`).
   - Hash passwords with `password_hash($plain, PASSWORD_DEFAULT)` and verify with `password_verify()`. Hash invite tokens (`hash('sha256', $rawToken)`) before storing in DB.
4. **Testing & CLI Verification**:
   - Every new feature or bug fix MUST include PHPUnit tests running against SQLite `:memory:`:
     - Cross-tenant isolation tests (Tenant A cannot read/mutate Tenant B records).
     - Permission matrix & `(+,-)` branch delta tests.
     - Ledger invariant tests (`SUM(qty_delta) === qty_on_hand` and `SUM(amount_delta_cents) === balance_cents`).
   - Run before completing tasks:
     ```bash
     php spark migrate --all
     composer test
     ```

---

## 9. Git Branching & Phase Delivery Workflow

1. **Long-Lived Branches**:
   - `main` is **release-ready / stable** only. Never develop directly on `main`.
   - `dev` is the **integration branch**. Every completed Phase merges into `dev` after verification passes.
2. **Phase Branches**:
   - Start each Phase from the latest `dev` using `dev/phase-<n>` (for example `dev/phase-1`, `dev/phase-2`). Optionally append a short slug (`dev/phase-1-core-kernel`), but keep one consistent naming style.
   - Keep phase branches short-lived; delete them after merging.
3. **Commit & Merge Discipline**:
   - Commit small, coherent increments using conventional prefixes (`feat`, `fix`, `test`, `docs`, `chore`, `refactor`).
   - Before merging a phase branch, run `php spark migrate --all` and `composer test` (plus any phase-specific CLI verification).
   - Merge phase branches into `dev` with `--no-ff` (or a reviewed PR) to preserve phase boundaries.
   - Tag completed phase milestones on `dev` (`phase-0`, `phase-1`, ...).
   - Promote `dev` to `main` only at release milestones.
4. **Hotfixes**:
   - Branch from `main` as `hotfix/<topic>`, then merge back into both `main` and `dev`.

## Subscription Filter Whitelist
- External routes (webhook/*, health, api/*) are skipped by SubscriptionFilter.
