# SPEC.md — Repire Technical & Domain Specification

## 1. System Overview

**Repire** is a SaaS Multi-Tenant, Multi-Branch Repair Shop & Point-of-Sale (POS) Management System inspired by **OpenSourcePOS (OSPOS)** and built with **CodeIgniter 4**, **AdminLTE 4.10.5 (Bootstrap 5.3.9 + Bootstrap Icons 1.13.2)**, **SQLite3 (Dev/Test)**, and **MySQL 8+ (Production)**.

### Architectural Topology (Hub-and-Spoke via Kernel Pipes)

```text
  [ Modules\Repair ]                               [ Modules\POS ]
  • Device Intake & Diagnostics                    • Barcode / SKU Sales Register
  • Part Requisition / Return                      • Suspended Sales (Hold Bills)
  • Ticket Status & Warranty                       • Retail Returns & Split Payments
  • Public Customer Tracking                       • Unified Repair + Retail Checkout
           │                                                │
           ▼         (ZERO Direct Cross-Module Imports)     ▼
  ═════════════════════════════════════════════════════════════════════
   Core SaaS Kernel (app/*)
   • Auth, Invites, Tenant, Branch, Staff, People (Customer/Supplier)
   • Platform Admin & Singleton Root super_admin
   • Write Pipe: app/Events/* (Typed readonly DTOs + ACID Transactions)
   • Read Pipe:  app/Contracts/* (Neutral Lookup Interfaces)
  ═════════════════════════════════════════════════════════════════════
           │                                                │
           ▼                                                ▼
  [ Modules\Inventory ] (Stock Hub)                [ Modules\Accounting ] (Finance Hub)
  • Unified Items (stock / service / kit)          • Accounts (Cash Drawer, Bank, QR, Card)
  • Branch Quantities (Stock Locations)            • Cash Shifts (OSPOS Cashups)
  • Receivings & Branch Transfers                  • Shop Expenses & Payouts
  • stock_transactions (Immutable Ledger)          • account_transactions (Immutable Ledger)
```

---

## 2. Identity, Tenancy & Access Control Specification

### 2.1 Actor Scopes & Onboarding Rules

| Actor | `users.tenant_id` | `users.group_role` | Special Flags | Capabilities & Constraints |
| :--- | :--- | :--- | :--- | :--- |
| **Root SuperAdmin** | `NULL` | `super_admin` | `is_root = 1` | **Singleton** (only 1 first user in entire system). Manages all tenants AND manages platform `admin` accounts (`platform.*`). Immutable root status. |
| **Platform Admin** | `NULL` | `admin` | `is_root = 0` | Manages/supports all tenants (`platform.tenant.*`). **Forbidden** from creating, editing, or deleting `super_admin` or other `admin` accounts. |
| **Tenant Owner** | `<tenant_id>` | `owner` | `is_tenant_owner = 1` | First user registered for a tenant. Automatic `['*']` across all current and future branches of that `tenant_id` only. |
| **Tenant Staff** | `<tenant_id>` | `manager`, `technician`, `receptionist`, `cashier` | `is_tenant_owner = 0` | Access restricted to assigned rows in `user_branches` / `employee_branches` for their `tenant_id`, modified by per-branch `(+,-)` `permission_deltas`. |

### 2.2 Staff Onboarding Flows (Requirements 5, 6, 7)

1. **Email-Only Identity**:
   - All users log in strictly via `email` + `password`. `users.email` is stored lowercase and has a global `UNIQUE` index across the entire database.
2. **Flow A — Invite Link (`/invite/{token}`)**:
   - Tenant Owner (or user with `staff.member.invite`) creates an invite in `staff_invites`:
     - Pre-configures `tenant_id`, `group_role`, `branch_assignments_json` (array of `{branch_id, permission_deltas}`), optional locked `email`, and `expires_at` (default 72 hours).
     - System generates a 32-byte cryptographically random URL token, stores `token_hash = hash('sha256', $token)`, and gives the shareable URL `/invite/{token}` to the owner.
   - Employee visits `/invite/{token}`:
     - Sees tenant shop name and invited role.
     - Submits **only `email` and `password`** (if `staff_invites.email` was pre-specified, the email field is pre-filled/locked; otherwise employee enters their email, validated against global `users.email` uniqueness).
     - Inside one DB transaction: creates `users` row, creates `user_branches` rows with configured `(+,-)` deltas, stamps `staff_invites.accepted_at`, and starts an authenticated session.
3. **Flow B — Direct Employee Creation**:
   - Tenant Owner (or `staff.member.create`) submits `name` (optional; defaults to email local-part if omitted), `email`, initial `password`, `group_role`, `must_change_password` flag, and branch checkboxes + optional `(+,-)` permission deltas.
   - User is active immediately; owner shares `email` + `password` directly with the employee.

---

## 3. Unified `app/Config/Auth.php` & Wildcard RBAC Engine

> Terminology: **Business HMVC module** = `app/Modules/<Name>` code/route unit. **Permission domain/prefix** = first segment in permission codes (`inventory.*`, `accounting.*`). **Subscription feature toggle** = plan key checked by `SubscriptionService`. Names may overlap but are different concepts (e.g. `accounting` is a core permission domain/toggle, not an HMVC module).

### 3.1 Master Permission Catalog (Core + Module-Owned, composed by `Config\Auth`)

Core permissions are declared in `app/Config/Permissions.php` (same structure as module fragments, includes `accounting.*` as core); business-module permissions are declared in `app/Modules/<Module>/Config/Permissions.php` and scanned at runtime into the effective catalog. Permission slugs use lowercase dot notation (`module.action` or `module.resource.action`).

- **Platform (`platform.*` — restricted to `tenant_id IS NULL` users)**:
  - `platform.tenant.view`, `platform.tenant.create`, `platform.tenant.suspend`, `platform.tenant.support`
  - `platform.admin.view`, `platform.admin.create`, `platform.admin.update`, `platform.admin.suspend` *(Root `super_admin` ONLY)*
- **Tenant & Branch (`tenant.*`, `branch.*`, `staff.*`, `people.*`)**:
  - `tenant.setting.view`, `tenant.setting.update`
  - `branch.shop.view`, `branch.shop.create`, `branch.shop.update`
  - `staff.member.view`, `staff.member.create`, `staff.member.invite`, `staff.member.update`, `staff.member.suspend`
  - `people.customer.view`, `people.customer.create`, `people.customer.update`
  - `people.supplier.view`, `people.supplier.create`, `people.supplier.update`
- **Inventory Hub (`inventory.*`)**:
  - `inventory.item.view`, `inventory.item.create`, `inventory.item.update`, `inventory.item.cost_view`
  - `inventory.kit.manage`
  - `inventory.stock.view`, `inventory.stock.consume`, `inventory.stock.adjust`
  - `inventory.receiving.create`, `inventory.transfer.create`, `inventory.transfer.receive`
  - `inventory.ledger.view`
- **Accounting Hub (`accounting.*`)**:
  - `accounting.account.view`, `accounting.account.manage`
  - `accounting.shift.open`, `accounting.shift.close`, `accounting.shift.audit`
  - `accounting.payment.collect`, `accounting.payment.refund`
  - `accounting.expense.create`, `accounting.expense.approve`
  - `accounting.ledger.view`, `accounting.report.profit`
- **Repair Module (`repair.*`)**:
  - `repair.device.view`, `repair.device.manage`
  - `repair.ticket.view`, `repair.ticket.create`, `repair.ticket.update`, `repair.ticket.assign`, `repair.ticket.delete`
  - `repair.diagnostic.view`, `repair.diagnostic.record`
  - `repair.part.requisition`, `repair.part.return`
  - `repair.status.transition`, `repair.status.cancel`
  - `repair.price.override`, `repair.warranty.claim`
- **POS Module (`pos.*`)**:
  - `pos.sale.view`, `pos.sale.create`, `pos.sale.suspend`, `pos.sale.return`, `pos.sale.void`
  - `pos.discount.apply`, `pos.price.override`

### 3.2 Infra `groupRoles` Presets (`Config\Auth::$groupRoles`)

```php
public array $groupRoles = [
    // Platform Scope (tenant_id IS NULL)
    'super_admin' => [
        'scope'       => 'platform',
        'label'       => 'Root Super Admin',
        'permissions' => ['platform.*'],
    ],
    'admin' => [
        'scope'       => 'platform',
        'label'       => 'Platform Admin',
        'permissions' => ['platform.tenant.*'],
    ],

    // Tenant Scope (tenant_id IS NOT NULL)
    'owner' => [
        'scope'       => 'tenant',
        'label'       => 'Organization Owner',
        'permissions' => ['*'], // Expands to all non-platform permissions
    ],
    'manager' => [
        'scope'       => 'tenant',
        'label'       => 'Branch Manager',
        'permissions' => [
            'people.*', 'inventory.*', 'repair.*', 'pos.*',
            'accounting.account.view', 'accounting.shift.*',
            'accounting.payment.*', 'accounting.expense.*', 'accounting.ledger.view',
            'staff.member.view', 'staff.member.invite',
        ],
    ],
    'technician' => [
        'scope'       => 'tenant',
        'label'       => 'Repair Technician',
        'permissions' => [
            'people.customer.view',
            'repair.device.*', 'repair.ticket.view', 'repair.ticket.update',
            'repair.diagnostic.*', 'repair.part.*', 'repair.status.transition',
            'inventory.item.view', 'inventory.stock.view', 'inventory.stock.consume',
        ],
    ],
    'receptionist' => [
        'scope'       => 'tenant',
        'label'       => 'Front Desk / Receptionist',
        'permissions' => [
            'people.customer.*',
            'repair.device.*', 'repair.ticket.view', 'repair.ticket.create',
            'repair.ticket.update', 'repair.status.transition', 'repair.warranty.claim',
            'pos.sale.view', 'pos.sale.create', 'pos.sale.suspend',
            'accounting.shift.open', 'accounting.shift.close', 'accounting.payment.collect',
            'inventory.item.view', 'inventory.stock.view',
        ],
    ],
    'cashier' => [
        'scope'       => 'tenant',
        'label'       => 'POS Cashier',
        'permissions' => [
            'people.customer.*',
            'pos.sale.view', 'pos.sale.create', 'pos.sale.suspend', 'pos.discount.apply',
            'repair.ticket.view',
            'accounting.shift.open', 'accounting.shift.close', 'accounting.payment.collect',
            'inventory.item.view', 'inventory.stock.view',
        ],
    ],
];
```

### 3.3 `PermissionMatcher`, `PermissionCompiler` & `can()` Algorithm

1. **Pattern Matching (`PermissionMatcher::matches(string $pattern, string $ability): bool`)**:
   - `$pattern === '*'` or `$pattern === $ability` -> `true`.
   - Escape regex metacharacters except `*`, then transform dot-segment wildcards:
     - Trailing `.*` -> `\.(.+)` (matches 1 or more sub-segments: `repair.*` matches `repair.ticket.view`; `repair.ticket.*` matches `repair.ticket.view`).
     - Leading `*.` -> `(.+)\.` (matches suffix across modules: `*.view` matches `repair.ticket.view`).
     - Middle `.*.` -> `\.([^.]+)\.` (matches any middle segment: `repair.*.view` matches `repair.ticket.view`).
2. **Branch Compilation (`PermissionCompiler::compileForBranch(User $user, ?int $branchId): array`)**:
   - Fetch valid leaf catalog for the user's scope (`platform.*` if `tenant_id === null`, else all tenant permissions).
   - Start with `basePatterns = Config\Auth::$groupRoles[$user->group_role]['permissions']`.
   - If tenant user is not `owner`, fetch `user_branches` row for `($user->id, $branchId)`:
     - Parse `permission_deltas` (e.g., `["+pos.sale.return", "-repair.part.return"]`):
       - Entries starting with `+` append to `plusPatterns`.
       - Entries starting with `-` append to `minusPatterns`.
   - Expand `granted = expand(basePatterns U plusPatterns, catalog)`.
   - Expand `denied  = expand(minusPatterns, catalog)`.
   - Return hash map `array_fill_keys(granted \ denied, true)` cached in session under active `(tenant_id, branch_id)`.
   - **Hard Invariant**: If `!$user->is_root`, strip `platform.admin.*` unconditionally.
3. **Helper Evaluation (`can(string $expression, ?int $branchId = null): bool`)**:
   - Supports OR (`|`) at top level: `a|b` -> `can(a) || can(b)`.
   - Supports AND (`&`): `a&b` -> `can(a) && can(b)`.
   - For an atomic token:
     - If token contains no `*`: O(1) `isset($effectiveMap[$token])`.
     - If token contains `*` (wide-case check, e.g., `can('inventory.*')` or `can('repair.ticket.*')`): returns `true` if `PermissionMatcher::matches($token, $grantedKey)` is `true` for at least one key in `$effectiveMap`.

---

## 4. Kernel Pipes Specification (`app/Events/*` & `app/Contracts/*`)

### 4.1 Domain Events (`app/Events/*` — `final readonly` DTOs)

All ledger-mutating events MUST be triggered inside an active `$db->transException(true)->transStart()` transaction.

| Event Class (`App\Events\*`) | Event Constant `NAME` | Publisher | Subscriber(s) & Action |
| :--- | :--- | :--- | :--- |
| `RepairPartRequisitioned` | `repair.part.requisitioned` | `Modules\Repair` | `Modules\Inventory`: Deducts branch stock (`repair_requisition`) & records `stock_transactions`. |
| `RepairPartReturned` | `repair.part.returned` | `Modules\Repair` | `Modules\Inventory`: Restores branch stock (`repair_return`) & records `stock_transactions`. |
| `RepairDepositCollected` | `repair.deposit.collected` | `Modules\Repair` | `Modules\Accounting`: Posts `+amount_cents` (`repair_deposit`) to `account_transactions`. |
| `RepairStatusChanged` | `repair.status.changed` | `Modules\Repair` | `Modules\Repair` audit logger; extensible for notifications / customer alerts. |
| `PosSaleCompleted` | `pos.sale.completed` | `Modules\POS` | 1. `Modules\Inventory`: Deducts stock items & kit components (`pos_sale`).<br>2. `Modules\Accounting`: Posts each split payment (`pos_sale` / `repair_payment`) to `account_transactions`.<br>3. `Modules\Repair`: If `repair_ticket_id` attached, marks ticket settled/delivered & activates warranty. |
| `PosSaleReturned` | `pos.sale.returned` | `Modules\POS` | 1. `Modules\Inventory`: Restocks returned items (`pos_return`).<br>2. `Modules\Accounting`: Posts contra refund entry (`pos_refund`) to `account_transactions`. |
| `InventoryReceivingPosted` | `inventory.receiving.posted` | `Modules\Inventory` | `Modules\Accounting`: If `paid_amount_cents > 0`, posts `receiving_payout` (`-amount_cents`) to `account_transactions`. |
| `LowStockReached` | `inventory.stock.low` | `Modules\Inventory` | Core dashboard alert widget (extensible). |

### 4.2 Neutral Read Contracts (`app/Contracts/*`)

Wired in `app/Config/Services.php` so `Repair` and `POS` can read catalog/payable data without importing `Modules\*`:

- `App\Contracts\CatalogLookupInterface` (implemented by `Modules\Inventory\Services\CatalogLookupService`):
  - `searchItemsForBranch(int $tenantId, int $branchId, string $query, ?string $type = null): array`
  - `getItemWithBranchStock(int $tenantId, int $branchId, int $itemId): ?array`
  - `expandKitComponents(int $tenantId, int $kitItemId): array`
- `App\Contracts\PayableTicketLookupInterface` (implemented by `Modules\Repair\Services\PayableTicketLookupService`):
  - `findPayableTicket(int $tenantId, int $branchId, string $ticketNoOrId): ?array` *(returns ticket summary, total charges, deposits already paid, and net balance due in cents for POS checkout)*
- `App\Contracts\AccountLookupInterface` (implemented by `Modules\Accounting\Services\AccountLookupService`):
  - `listActivePaymentAccounts(int $tenantId, int $branchId): array`
  - `getOpenShiftForUser(int $tenantId, int $branchId, int $userId): ?array`

---

## 5. Portable Database Schema Specification (SQLite3 & MySQL 8+)

All tables use `BIGINT` / `INT` primary keys (`auto_increment => true`), `DATETIME` timestamps, `BIGINT` `_cents` for money, and `VARCHAR(32)` for status/type codes. Every tenant table has composite indexes starting with `tenant_id`.

### 5.1 Core SaaS Kernel Tables

1. **`tenants`**
   - `id` (PK), `name` VARCHAR(150), `slug` VARCHAR(80) `UNIQUE`, `status` VARCHAR(32) (`active`, `suspended`), `currency_code` VARCHAR(3) (`THB`), `tax_rate_bps` INT (basis points, e.g., `700` = `7.00%`), `enabled_modules` TEXT (JSON, default `["inventory","accounting","repair","pos"]`), `settings_json` TEXT, `created_at`, `updated_at`
2. **`branches`** (OSPOS `stock_locations`)
   - `id` (PK), `tenant_id` (FK `tenants.id`), `code` VARCHAR(16) (e.g., `HQ`, `BKK01`), `name` VARCHAR(150), `phone` VARCHAR(32), `address` TEXT, `is_main` TINYINT(1), `is_active` TINYINT(1), `created_at`, `updated_at`
   - Unique: `(tenant_id, code)`
3. **`branch_sequences`** (Portable atomic document numbering)
   - `id` (PK), `tenant_id`, `branch_id`, `doc_type` VARCHAR(32) (`repair`, `pos`, `rcv`, `exp`), `period_key` VARCHAR(16) (`202612`), `last_seq` INT
   - Unique: `(tenant_id, branch_id, doc_type, period_key)`
4. **`users`**
   - `id` (PK), `tenant_id` (`NULL` for platform users, FK `tenants.id` for tenant users), `email` VARCHAR(190) **`UNIQUE`**, `password_hash` VARCHAR(255), `full_name` VARCHAR(150), `phone` VARCHAR(32) NULL, `group_role` VARCHAR(32), `is_root` TINYINT(1) DEFAULT 0, `is_tenant_owner` TINYINT(1) DEFAULT 0, `must_change_password` TINYINT(1) DEFAULT 0, `status` VARCHAR(32) (`active`, `suspended`), `permissions_version` INT DEFAULT 1, `last_login_at` DATETIME NULL, `created_at`, `updated_at`
5. **`user_branches`**
   - `id` (PK), `tenant_id`, `user_id` (FK `users.id`), `branch_id` (FK `branches.id`), `permission_deltas` TEXT NULL *(JSON array of signed strings `["+perm", "-perm"]`)*, `created_at`, `updated_at`
   - Unique: `(user_id, branch_id)`
6. **`staff_invites`**
   - `id` (PK), `tenant_id`, `invited_by_user_id`, `email` VARCHAR(190) NULL, `group_role` VARCHAR(32), `branch_assignments_json` TEXT *(JSON: `[{"branch_id":1,"deltas":["+pos.sale.create"]}]`)*, `token_hash` VARCHAR(64) `UNIQUE`, `expires_at` DATETIME, `accepted_user_id` INT NULL, `accepted_at` DATETIME NULL, `revoked_at` DATETIME NULL, `created_at`
7. **`customers`** & **`suppliers`** (OSPOS `people` split cleanly)
   - `customers`: `id` (PK), `tenant_id`, `code` VARCHAR(32) NULL, `full_name` VARCHAR(150), `phone` VARCHAR(32), `email` VARCHAR(190) NULL, `tax_id` VARCHAR(32) NULL, `address` TEXT NULL, `notes` TEXT NULL, `is_walk_in` TINYINT(1) DEFAULT 0, `created_at`, `updated_at` — Index `(tenant_id, phone)`, `(tenant_id, full_name)`
   - `suppliers`: `id` (PK), `tenant_id`, `company_name` VARCHAR(150), `contact_name` VARCHAR(150) NULL, `phone` VARCHAR(32) NULL, `email` VARCHAR(190) NULL, `tax_id` VARCHAR(32) NULL, `address` TEXT NULL, `is_active` TINYINT(1) DEFAULT 1, `created_at`, `updated_at`

### 5.2 Inventory Hub Tables (`Modules\Inventory`)

8. **`item_categories`**
   - `id` (PK), `tenant_id`, `name` VARCHAR(100), `parent_id` INT NULL, `created_at`, `updated_at`
9. **`items`** (Unified OSPOS Catalog: Retail goods, Spare parts, Repair labor, Bundles)
   - `id` (PK), `tenant_id`, `category_id` NULL, `supplier_id` NULL, `item_type` VARCHAR(32) (`stock`, `service`, `kit`), `sku` VARCHAR(64), `barcode` VARCHAR(64) NULL, `name` VARCHAR(190), `unit` VARCHAR(24) (`pcs`, `set`, `job`), `cost_cents` BIGINT DEFAULT 0, `price_cents` BIGINT DEFAULT 0, `reorder_level` INT DEFAULT 0, `is_serialized` TINYINT(1) DEFAULT 0, `is_active` TINYINT(1) DEFAULT 1, `created_at`, `updated_at`
   - Unique: `(tenant_id, sku)` — Index: `(tenant_id, barcode)`
10. **`item_kit_items`** (OSPOS `item_kit_items`)
    - `id` (PK), `tenant_id`, `kit_item_id` (FK `items.id`), `component_item_id` (FK `items.id`), `quantity` INT
11. **`branch_item_quantities`** (OSPOS `item_quantities` — mutated ONLY via `StockLedgerService`)
    - `id` (PK), `tenant_id`, `branch_id`, `item_id`, `qty_on_hand` INT DEFAULT 0, `updated_at`
    - Unique: `(tenant_id, branch_id, item_id)`
12. **`receivings`** & **`receiving_items`** (OSPOS `receivings`)
    - `receivings`: `id` (PK), `tenant_id`, `branch_id`, `target_branch_id` INT NULL *(for `branch_transfer`)*, `supplier_id` INT NULL, `doc_no` VARCHAR(40), `mode` VARCHAR(32) (`purchase`, `supplier_return`, `branch_transfer`, `stock_count`), `status` VARCHAR(32) (`completed`, `in_transit`, `cancelled`), `total_cost_cents` BIGINT DEFAULT 0, `paid_amount_cents` BIGINT DEFAULT 0, `account_id` INT NULL, `reference_no` VARCHAR(64) NULL, `note` TEXT NULL, `created_by`, `created_at`, `updated_at`
    - `receiving_items`: `id` (PK), `tenant_id`, `receiving_id`, `item_id`, `quantity` INT, `unit_cost_cents` BIGINT, `line_total_cents` BIGINT
13. **`stock_transactions`** (**IMMUTABLE APPEND-ONLY STOCK LEDGER**)
    - `id` (PK), `tenant_id`, `branch_id`, `item_id`, `trans_type` VARCHAR(32) (`receiving`, `supplier_return`, `pos_sale`, `pos_return`, `repair_requisition`, `repair_return`, `transfer_out`, `transfer_in`, `adjustment`), `qty_before` INT, `qty_delta` INT *(signed `+` or `-`)*, `qty_after` INT, `unit_cost_cents` BIGINT, `ref_type` VARCHAR(32) (`receiving`, `pos_sale`, `repair_ticket`, `manual`), `ref_id` BIGINT, `actor_user_id` INT, `note` VARCHAR(255) NULL, `created_at` DATETIME
    - Indexes: `(tenant_id, branch_id, item_id, created_at)`, `(tenant_id, ref_type, ref_id)`

### 5.3 Accounting Hub Tables (`Modules\Accounting`)

14. **`accounts`** (Financial wallets / drawers; core ledger service)
    - `id` (PK), `tenant_id`, `branch_id` INT NULL *(`NULL` = tenant-shared bank account; set = branch cash drawer)*, `code` VARCHAR(32), `name` VARCHAR(120), `account_type` VARCHAR(32) (`cash`, `bank`, `qr`, `card`, `other`), `balance_cents` BIGINT DEFAULT 0 *(mutated ONLY via `AccountLedgerService`)*, `is_active` TINYINT(1) DEFAULT 1, `created_at`, `updated_at`
15. **`cash_shifts`** (OSPOS `cash_ups`)
    - `id` (PK), `tenant_id`, `branch_id`, `account_id` *(cash drawer)*, `opened_by`, `closed_by` INT NULL, `opened_at` DATETIME, `closed_at` DATETIME NULL, `opening_float_cents` BIGINT, `expected_closing_cents` BIGINT NULL, `counted_closing_cents` BIGINT NULL, `variance_cents` BIGINT NULL, `status` VARCHAR(32) (`open`, `closed`), `note` TEXT NULL
16. **`expenses`**
    - `id` (PK), `tenant_id`, `branch_id`, `account_id`, `shift_id` INT NULL, `doc_no` VARCHAR(40), `category` VARCHAR(64), `amount_cents` BIGINT, `payee_name` VARCHAR(150) NULL, `note` TEXT NULL, `created_by`, `created_at`
17. **`account_transactions`** (**IMMUTABLE APPEND-ONLY FINANCIAL LEDGER**)
    - `id` (PK), `tenant_id`, `branch_id`, `account_id`, `shift_id` INT NULL, `trans_type` VARCHAR(32) (`pos_sale`, `pos_refund`, `repair_deposit`, `repair_payment`, `repair_refund`, `receiving_payout`, `expense`, `shift_open`, `shift_drop`, `transfer_in`, `transfer_out`, `adjustment`), `balance_before_cents` BIGINT, `amount_delta_cents` BIGINT *(signed `+` inflow / `-` outflow)*, `balance_after_cents` BIGINT, `payment_method` VARCHAR(32) (`cash`, `transfer`, `qr`, `card`), `ref_type` VARCHAR(32) (`pos_sale`, `repair_ticket`, `receiving`, `expense`, `cash_shift`), `ref_id` BIGINT, `actor_user_id` INT, `note` VARCHAR(255) NULL, `created_at` DATETIME
    - Indexes: `(tenant_id, branch_id, account_id, created_at)`, `(tenant_id, ref_type, ref_id)`

### 5.4 Repair Module Tables (`Modules\Repair`)

18. **`devices`**
    - `id` (PK), `tenant_id`, `customer_id` (FK `customers.id`), `device_type` VARCHAR(40) (`smartphone`, `tablet`, `laptop`, `pc`, `console`, `other`), `brand` VARCHAR(64), `model` VARCHAR(100), `serial_or_imei` VARCHAR(80) NULL, `color` VARCHAR(32) NULL, `passcode_note` VARCHAR(120) NULL, `notes` TEXT NULL, `created_at`, `updated_at`
    - Index: `(tenant_id, serial_or_imei)`, `(tenant_id, customer_id)`
19. **`repair_tickets`**
    - `id` (PK), `tenant_id`, `branch_id`, `ticket_no` VARCHAR(40), `tracking_token` VARCHAR(32) `UNIQUE`, `customer_id`, `device_id`, `parent_warranty_ticket_id` BIGINT NULL, `assigned_tech_id` INT NULL, `received_by` INT, `status` VARCHAR(32), `priority` VARCHAR(16) (`normal`, `urgent`), `problem_reported` TEXT, `intake_condition_json` TEXT NULL *(scratches, accessories left, power state)*, `estimated_cost_cents` BIGINT DEFAULT 0, `subtotal_cents` BIGINT DEFAULT 0, `discount_cents` BIGINT DEFAULT 0, `tax_cents` BIGINT DEFAULT 0, `total_cents` BIGINT DEFAULT 0, `deposit_paid_cents` BIGINT DEFAULT 0, `total_paid_cents` BIGINT DEFAULT 0, `payment_status` VARCHAR(32) (`unpaid`, `partial`, `paid`, `refunded`), `promised_at` DATETIME NULL, `completed_at` DATETIME NULL, `delivered_at` DATETIME NULL, `warranty_days` INT DEFAULT 0, `warranty_expires_at` DATETIME NULL, `created_at`, `updated_at`
    - Unique: `(tenant_id, ticket_no)` — Index: `(tenant_id, branch_id, status)`
20. **`repair_diagnostics`**
    - `id` (PK), `tenant_id`, `ticket_id`, `technician_id`, `finding_notes` TEXT, `recommended_action` TEXT NULL, `quoted_cents` BIGINT DEFAULT 0, `customer_approval_status` VARCHAR(32) (`pending`, `approved`, `rejected`), `approved_at` DATETIME NULL, `created_at`
21. **`repair_items`** (Parts requisitioned + Labor services attached to a ticket)
    - `id` (PK), `tenant_id`, `branch_id`, `ticket_id`, `item_id` (FK `items.id`), `item_type` VARCHAR(32) (`stock`, `service`), `item_name_snapshot` VARCHAR(190), `quantity` INT, `unit_cost_cents` BIGINT, `unit_price_cents` BIGINT, `discount_cents` BIGINT DEFAULT 0, `line_total_cents` BIGINT, `stock_status` VARCHAR(32) (`consumed`, `returned`, `non_stock`), `requisition_stock_tx_id` BIGINT NULL, `return_stock_tx_id` BIGINT NULL, `actor_user_id` INT, `created_at`, `updated_at`
22. **`repair_status_logs`**
    - `id` (PK), `tenant_id`, `ticket_id`, `from_status` VARCHAR(32) NULL, `to_status` VARCHAR(32), `actor_user_id` INT NULL, `note` TEXT NULL, `is_public` TINYINT(1) DEFAULT 1, `created_at` DATETIME

### 5.5 POS Module Tables (`Modules\POS`)

23. **`pos_sales`** (OSPOS `sales` — covers Retail Sales, Suspended Bills, Returns & Combined Repair Checkout)
    - `id` (PK), `tenant_id`, `branch_id`, `shift_id` INT NULL, `sale_no` VARCHAR(40), `sale_type` VARCHAR(32) (`sale`, `return`), `status` VARCHAR(32) (`completed`, `suspended`, `voided`), `customer_id` INT, `repair_ticket_id` BIGINT NULL *(optional linked repair checkout)*, `parent_sale_id` BIGINT NULL *(for returns)*, `subtotal_cents` BIGINT, `discount_cents` BIGINT DEFAULT 0, `tax_cents` BIGINT DEFAULT 0, `total_cents` BIGINT, `paid_cents` BIGINT DEFAULT 0, `change_due_cents` BIGINT DEFAULT 0, `note` TEXT NULL, `cashier_user_id` INT, `created_at`, `updated_at`
    - Unique: `(tenant_id, sale_no)`
24. **`pos_sale_items`**
    - `id` (PK), `tenant_id`, `sale_id`, `item_id` INT NULL, `line_kind` VARCHAR(32) (`item`, `kit`, `repair_settlement`), `item_name_snapshot` VARCHAR(190), `serial_number` VARCHAR(80) NULL, `quantity` INT, `unit_cost_cents` BIGINT, `unit_price_cents` BIGINT, `discount_cents` BIGINT DEFAULT 0, `line_total_cents` BIGINT
25. **`pos_sale_payments`** (Split payments support)
    - `id` (PK), `tenant_id`, `sale_id`, `account_id`, `payment_method` VARCHAR(32) (`cash`, `transfer`, `qr`, `card`), `amount_cents` BIGINT, `reference_no` VARCHAR(64) NULL, `account_tx_id` BIGINT NULL, `created_at`

---

## 6. Core Business Workflows & State Machines

### 6.1 Repair Ticket State Machine

```text
  [received] ──► [diagnosing] ──► [awaiting_approval] ──► [awaiting_parts]
      │               │                    │                     │
      │               ▼                    ▼                     ▼
      │          [in_repair] ◄─────────────┴─────────────────────┘
      │               │
      │               ▼
      │          [testing] ──► [ready_for_pickup] ──► [delivered]
      │                                                    │
      ▼                                                    ▼
 [cancelled]                                  (Spawns child ticket with
 (Requires returning any                       parent_warranty_ticket_id
  consumed parts first!)                       if within warranty_expires_at)
```

- **Cancellation Rule**: A ticket CANNOT transition to `cancelled` while any `repair_items` row has `stock_status = 'consumed'`. All requisitioned spare parts must first be returned to branch stock (`RepairPartReturned` event -> `+qty` in `stock_transactions`).

### 6.2 Repair Part Requisition & Stock Deduction Flow
1. Technician selects spare part (or kit) via `CatalogLookupInterface` on the Repair Workbench.
2. `RequisitionRepairPart` service starts `$db->transException(true)->transStart()`:
   - Inserts `repair_items` (`stock_status = 'consumed'`) and recalculates ticket totals.
   - Triggers `Events::trigger(RepairPartRequisitioned::NAME, $dto)`.
   - `Inventory` listener calls `StockLedgerService::record()` -> checks `qty_on_hand >= qty` (throws `InsufficientStockException` if short), decrements `branch_item_quantities`, appends `stock_transactions` (`trans_type = 'repair_requisition'`, `ref_type = 'repair_ticket'`, `ref_id = $ticketId`).
3. `$db->transComplete()` commits both ticket line and stock ledger atomically.

### 6.3 POS Unified Checkout (Retail + Repair Settlement + Split Payments)
1. Cashier scans retail items (e.g., tempered glass + charger) and/or attaches a `ready_for_pickup` Repair Ticket via `PayableTicketLookupInterface`.
   - If customer just wants to pause, Cashier clicks **Suspend Sale** (`status = 'suspended'` — no stock or accounting ledger entries posted yet, matching OSPOS Suspended Sales!).
2. On **Complete Sale**, Cashier selects one or more payments (e.g., `500.00` Cash + `1,200.00` PromptPay QR).
3. Inside `$db->transException(true)->transStart()`:
   - Saves `pos_sales` (`status = 'completed'`), `pos_sale_items`, `pos_sale_payments`.
   - Triggers `Events::trigger(PosSaleCompleted::NAME, $dto)`:
     - `Inventory` deducts stock for retail items *(skipping `repair_settlement` lines because repair parts were already deducted at requisition)*.
     - `Accounting` posts net inflow for each payment line into `account_transactions` linked to the active `cash_shift`.
     - `Repair` updates `repair_tickets` (`total_paid_cents`, `payment_status = 'paid'`, `status = 'delivered'`, stamps `delivered_at` & `warranty_expires_at`).
4. Renders printable 58mm/80mm thermal or A4 receipt.

---

## 7. URL & Screen Architecture (AdminLTE 4)

### 7.1 Bundled Frontend Assets (Offline Vendored, Pinned)

All runtime UI vendor assets are vendored offline under `public/assets/adminlte/`, while Repire-owned overrides live directly under `public/assets/css/` and `public/assets/js/` — no CDN and no production Node.js dependency.

| Package | Pinned Version | Runtime Files (`public/assets/adminlte/`) |
| :--- | :--- | :--- |
| **AdminLTE** | `4.10.5` | `css/adminlte.min.css` (+ `.map`), `js/adminlte.min.js` (+ `.map`) |
| **Bootstrap** | `5.3.9` | `js/bootstrap.bundle.min.js` (+ `.map`) |
| **Bootstrap Icons** | `1.13.2` | `icons/bootstrap-icons.min.css`, `icons/fonts/bootstrap-icons.woff{,2}` |

- `adminlte.min.css` already contains the compiled Bootstrap 5.3.9 CSS; a separate `bootstrap.min.css` is intentionally **not** shipped.
- `js/bootstrap.bundle.min.js` is loaded separately because AdminLTE JS does not bundle Bootstrap JS.
- Bootstrap Icons fonts resolve relative to `icons/bootstrap-icons.min.css` (`icons/fonts/*`).
- `public/assets/adminlte/` is **vendor-only**; Repire-owned CSS and JS live directly in `public/assets/css/repire.css` and `public/assets/js/repire.js` (loaded as `assets/css/repire.css` and `assets/js/repire.js`). Vendor files are never edited in place, and a clean vendor replacement cannot remove Repire-owned code.
- Source maps and upstream MIT license texts are preserved (`css/*.map`, `js/*.map`, `licenses/`).
- Updating a vendor package is a clean replacement of the vendor tree, followed by updating `tests/feature/FrontendAssetsTest.php` version/file guards and re-verifying HTTP asset responses.
- Sidebar navigation uses AdminLTE 4.10.x markup (`data-lte-toggle="treeview"` on the menu list, no `role="menu"` on the `<ul>`).
- **Screen implementation rule (native AdminLTE 4 first)**: build every screen with native AdminLTE 4 components/layouts and use the **closest official AdminLTE 4 example page** (matching the vendored `4.10.5` stack) as the markup baseline, then adapt Repire labels/data/routes and permission guards.
- **Dependency rule**: use only frontend dependencies/plugins **used or recommended by AdminLTE 4** for the chosen component/example (Bootstrap 5 bundle, Bootstrap Icons, optional example plugins such as OverlayScrollbars/Chart.js/DataTables when required). Any added dependency MUST be vendored offline under `public/assets/adminlte/` with upstream license and source-map files, with `tests/feature/FrontendAssetsTest.php` guards synchronized; CDN loading is forbidden.

- **Public Routes**:
  - `GET/POST /login`, `POST /logout`
  - `GET/POST /register` *(Tenant SaaS self-registration -> creates Tenant + Main Branch + Default Cash Account + Owner User)*
  - `GET/POST /invite/{token}` *(Minimal employee onboarding: email + password only)*
  - `GET /s/{tenant_slug}/track/{ticket_no}` *(Public customer live repair tracker & quote approval)*
- **Platform Admin Routes (clean root URLs, `PlatformFilter` via global filters)**:
  - `/dashboard` — SaaS metrics (active tenants, branches, total volume)
  - `/tenants` — List, inspect, suspend/activate, support tenants
  - `/plans` — Subscription plans
  - `/admins` — Manage platform `admin` users *(Guarded by `can:platform.admin.*`, accessible ONLY to singleton `super_admin`)*
- **Tenant Backoffice & Module Routes (clean root URLs, global `AuthFilter` + `TenantContextFilter` + `BranchContextFilter` + `SubscriptionFilter` + `ModuleGateFilter`)**:
  - `/dashboard` — Branch KPI cards, repair status queue, today's POS & cashup summary, low-stock alerts
  - `/pos` — Fast keyboard/barcode POS Register + Suspended Sales drawer (`Modules\POS`)
  - `/repairs` — Ticket Intake Wizard, Technician Workbench, Printable Intake Receipt & Device QR Sticker (`Modules\Repair`)
  - `/inventory` — Items & Kits, Branch Stock, Receivings, Branch Transfers, Stock Ledger Audit View (`Modules\Inventory`)
  - `/accounting` — Accounts/Wallets, Open/Close Cash Shift (Cashup), Expenses, Account Ledger Audit View (`Modules\Accounting`)
  - `/customers` & `/suppliers` — Shared People directory
  - `/branches`, `/employee`, `/employee/invites`, `/settings`, `/subscription` — Organization & per-branch `(+,-)` permission delta administration

---

## 8. Unix-Style Spark CLI Commands

- `php spark system:init` — Interactive/flag setup creating the **singleton root `super_admin`** (aborts if a root `super_admin` already exists).
- `php spark auth:permissions` — Prints the complete composed permission catalog (core + module fragments) & `groupRoles` matrix in terminal.
- `php spark events:list` — Lists all registered `App\Events\*` pipes and module subscribers.
- `php spark ledger:verify` — Audits `stock_transactions` vs `branch_item_quantities` and `account_transactions` vs `accounts.balance_cents` across all tenants, reporting zero-drift health.

## Subscription Filter Whitelist
- External routes (webhook/*, health, api/*) are skipped by SubscriptionFilter.
