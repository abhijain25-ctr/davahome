# DAVAHOME PHARMACY MANAGEMENT SOFTWARE — ARCHITECTURE & PROTECTED BASELINE SPECIFICATION

This document serves as the **authoritative developer reference and protected baseline specification** for the DavaHome Pharmacy Management Software. All future code additions, bug fixes, performance optimizations, third-party integrations, and UI enhancements MUST comply with the rules and subsystem boundaries defined herein.

---

## 🛡️ 1. Mandatory Development Principles & Protected Guidelines

1. **Protected Production Baseline**: The existing codebase is an active production baseline. Never refactor, rewrite, or alter existing working features unless explicitly requested by the user.
2. **Minimal Diff Principle**: Implement the smallest safe change required to fulfill a requirement. Do not rename variables, routes, or files for subjective styling.
3. **Reuse Existing Engines**: Before building any new component or module, search the codebase. Reuse existing models, controllers, services, routes, modals, and helpers.
4. **Data & Historical Integrity**: Never hard-delete or overwrite historical sales, purchases, returns, stock movements, cash transactions, or customer logs.
5. **No-Regression Guarantee**: A feature is only successful if new functionality works AND all pre-existing workflows continue to operate without defect.

---

## 🏗️ 2. Core Subsystem Map & Technical Specification

### A. Authentication, Session & Multi-Role Isolation
- **Guards & Roles**: `admin` (Administrator), `pharmacist` (Pharmacist / Store Incharge).
- **Session Separation**: Controlled via `App\Http\Middleware\SetRoleSessionCookieMiddleware`.
  - Admin routes (`/admin*`, `/purchase*`, `/inventory*`, etc.) set session cookie `davahome_admin_session` and guard `admin`.
  - Pharmacist / POS routes set session cookie `davahome_session` and guard `web`.
- **Identity Rule**: Role identity is strictly derived from `Auth::user()`. IP addresses, hostnames, or browser local storage MUST NEVER be used to determine user identity or permissions.

### B. Multi-Outlet & Warehouse Architecture
- **Location Scope**: Central Warehouse (`outlet_id = 1`) + Outlet Network (`store_id` / `outlet_id`).
- **Data Isolation Rule**: Non-admin users are strictly restricted to their assigned `outlet_id`. Pharmacists MUST NOT view or modify another outlet's sales, inventory, cash, or returns. Admins have consolidated view access across all locations.
- **Warehouse Rule**: Central Warehouse stock is physically separate from outlet retail stock. Stock transfers between warehouse and outlets flow through `StockTransfer` and `StockTransferItem`.

### C. Product Master & Inventory Engine
- **Product Model**: `App\Models\Product` (contains SKU, barcode, brand/company, GST rate, min stock level).
- **Batch Model**: `App\Models\Batch` (contains `batch_no`, `expiry_date`, `purchase_rate`, `mrp`, `selling_price`, `stock_qty`, `is_active`, `deactivated_at`, `deactivated_by`).
- **Inventory Rule**: Batch stock (`stock_qty`) is authoritative. Physical rows are never hard-deleted; zero-stock or deactivated batches maintain historical references (`is_active = false`).
- **Stock Movement Traceability**: Every stock change must be traceable to a source operation:
  - **Purchase Order Receipt**: Increments batch `stock_qty`.
  - **Sales Invoice**: Decrements batch `stock_qty`.
  - **Sales Return**: Increments exact original batch `stock_qty`.
  - **Supplier Return / Write-Off**: Decrements batch `stock_qty`.

### D. Sales & POS Billing Engine
- **Primary Controller**: `App\Http\Controllers\SaleInvoiceController` (`/sale-invoice`, `/billing`).
- **Primary Models**: `App\Models\Bill`, `App\Models\BillItem`.
- **Flow**:
  1. Product/Batch lookup via `searchMedicines` and `getBatches`.
  2. Customer autocomplete lookup via `searchCustomers` (phone-normalized search).
  3. Tax & discount calculation (CGST, SGST, IGST, MRP, unit rates).
  4. Offer evaluation via `App\Services\OfferService`.
  5. Atomic DB transaction: Bill creation, `customer_id` linking, batch stock decrement, `OutletCashService::syncSaleBill()` execution, and optional smart refill reminder creation.

### E. Customer Master & Global Identity Architecture
- **Primary Model**: `App\Models\Customer` (`name`, `phone`, `email`, `address`, `doctor_id`).
- **Global Customer Rule**: A customer profile is global across all outlets. A single customer (e.g. `phone: 9876543210`) has one master profile in `customers`, but individual sales and returns retain their explicit `store_id` (outlet identity).
- **Phone Normalization**: Phone numbers are stored and matched using clean digit extraction (`preg_replace('/\D/', '', $phone)`). Duplicate customer master records MUST NOT be created for formatting variations (`+91 9876543210` vs `9876543210`).

### F. Itemized Sales Return Engine
- **Primary Controller**: `App\Http\Controllers\SalesReturnController` (`/sales-return`).
- **Primary Models**: `App\Models\BillReturn`, `App\Models\BillReturnItem`.
- **Flow**:
  1. Search invoice details via `fetchInvoice?bill_no=...`.
  2. Compute itemized `already_returned_qty` and `returnable_qty`.
  3. Validate requested `return_qty <= returnable_qty`.
  4. Enforce outlet authorization (`$bill->store_id == $user->outlet_id` for pharmacists).
  5. Atomic DB transaction: Create `BillReturn` & `BillReturnItem`, restore stock to exact original `batch_id`, update `Bill` status to `Partially Returned` or `Returned`.
  6. Return JSON response for AJAX calls; redirect back with flash messages for web browser forms.

### G. Cash Management Engine
- **Primary Service**: `App\Services\OutletCashService`.
- **Primary Models**: `App\Models\CashbookEntry`, `App\Models\OutletCashTransaction`, `App\Models\OutletDailyClosing`.
- **Controller**: `App\Http\Controllers\PharmacistCashController`.
- **Flow**: Tracks daily opening balance, sales cash receipts, manual cash deposits, petty cash expenses, and verified daily closing submissions.

### H. GST & Tax Engine
- **Tax Calculation**: Derived directly from line item base values and item GST percentages (`gst_rate`).
- **Tax Breakdown**: CGST (50% of GST for intra-state), SGST (50% of GST for intra-state), IGST (100% of GST for inter-state).
- **Reporting Rule**: GST reports in `ReportController` derive directly from finalized `bills` and `bill_returns` source transactions. Tax calculations MUST NOT be hardcoded or overridden in reporting queries.

---

## 📂 3. Critical Files & Subsystem Directory

| Subsystem | Entry Route | Controller File | Primary Models | Primary Views / Assets |
| :--- | :--- | :--- | :--- | :--- |
| **POS Billing** | `/sale-invoice`, `/billing` | `SaleInvoiceController.php` | `Bill`, `BillItem`, `Customer`, `Batch` | `modules/billing/sale_invoice.blade.php` |
| **Billing History** | `/billing/history` | `BillingController.php` | `Bill`, `BillItem`, `BillAudit` | `modules/billing/history.blade.php`, `show.blade.php` |
| **Sales Return** | `/sales-return` | `SalesReturnController.php` | `BillReturn`, `BillReturnItem`, `Batch` | `modules/billing/sales_return.blade.php` |
| **Central Inventory** | `/inventory` | `InventoryController.php` | `Product`, `Batch`, `StockAdjustment` | `modules/inventory/index.blade.php` |
| **Cash Management** | `/pharmacist/cash-management` | `PharmacistCashController.php` | `OutletCashTransaction`, `OutletDailyClosing` | `pharmacist/cash_management/index.blade.php` |
| **Customer Masters** | `/masters/customers` | `MasterController.php`, `SaleInvoiceController.php` | `Customer` | `modules/masters/customers.blade.php` |
| **Refill Reminders** | `/reminders` | `CustomerReminderController.php` | `CustomerReminder` | `modules/reminders/index.blade.php` |
| **Admin Reports** | `/reports/*` | `ReportController.php` | `Bill`, `BillReturn`, `Purchase`, `Batch` | `modules/reports/*` |

---

## 🔒 4. Change Impact & Safety Checklist

Before modifying any file in DavaHome, perform the following checklist:

1. **Files to Change**: List exact target files.
2. **Dependencies**: Search all controllers, models, views, services, and routes consuming the code.
3. **Outlet & Security Scope**: Verify `store_id` isolation and user role authorization (`isAdmin()` vs `isPharmacist()`).
4. **Transaction Atomicity**: Ensure all multi-table database operations use `DB::transaction()`.
5. **No-Regression Verification**: Test changed workflow + related dependencies before declaring complete.
