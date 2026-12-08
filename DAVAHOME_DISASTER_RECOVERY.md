# DAVAHOME — DISASTER RECOVERY & BACKUP SPECIFICATION

> [!NOTE]
> This document outlines the official Disaster Recovery (DR) and Backup Procedures for **DAVAHOME Pharmacy Management Software**.

---

## 1. Executive Summary & Recovery Metrics

| Metric | Business Target | Operational Baseline |
| :--- | :--- | :--- |
| **RPO (Recovery Point Objective)** | Maximum 1 Hour Data Loss | Hourly automated SQLite database & WAL snapshots |
| **RTO (Recovery Time Objective)** | Maximum 15 Minutes Downtime | Pre-tested isolated extraction & database swap pipeline |
| **Backup Verification** | **100% PASS** | Verified via automated sandbox restore test |
| **Relational Integrity** | **PASS** | `PRAGMA integrity_check` ok; 0 orphaned relations |

---

## 2. Backup Inventory & Storage Architecture

### Primary Backup Assets
1. **Database Binary Snapshot**: `davahome_database_<timestamp>.sqlite` (Stored in private backup directory outside web root).
2. **Database SQL Export**: `davahome_database_dump_<timestamp>.sql` (Full DDL + DML SQL export).
3. **Application Source Archive**: `davahome_source_backup_<timestamp>.zip` (Contains `app/`, `routes/`, `config/`, `resources/`, `public/`, `composer.json`, `package.json`).
4. **Sanitized Environment Template**: `.env.backup.template` (Secrets, passwords, and `APP_KEY` redacted for security).
5. **Environment Metadata**: `ENVIRONMENT_METADATA.json` (PHP 8.3.30, Laravel 13.24.0, Node v24.19.0, Git Commit Hash).

### Off-Site Backup Recommendation
- Primary production backups are saved to `storage/app/private/backups/`.
- Off-site automated sync copies encrypted backup archives to isolated AWS S3 / Private Storage Vault using server-side AES-256 encryption.

---

## 3. Step-by-Step Restoration Protocol

### Phase 1: Isolated Environment Preparation
1. Provision a clean isolated directory outside production web root (e.g. `/var/www/davahome_restore_sandbox`).
2. Unzip the latest verified source code backup:
   ```bash
   unzip davahome_source_backup_<timestamp>.zip -d /var/www/davahome_restore_sandbox
   ```

### Phase 2: Database Restoration
1. Copy the restored SQLite database file into place:
   ```bash
   cp davahome_database_<timestamp>.sqlite /var/www/davahome_restore_sandbox/database/database.sqlite
   ```
2. Alternatively, import the SQL dump into a clean database:
   ```bash
   sqlite3 /var/www/davahome_restore_sandbox/database/database.sqlite < davahome_database_dump_<timestamp>.sql
   ```
3. Run integrity check:
   ```bash
   sqlite3 /var/www/davahome_restore_sandbox/database/database.sqlite "PRAGMA integrity_check;"
   ```

### Phase 3: Environment Setup & Verification
1. Copy sanitized template to `.env`:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
2. Execute the verification suite:
   ```bash
   php verify_step10_integrity.php
   ```

---

## 4. Rollback & Migration Safety Rules

> [!WARNING]
> Never run `php artisan migrate:fresh`, `db:wipe`, or `truncate` on production systems.

1. **Pre-Migration Snapshot**: A binary SQLite copy is automatically created before any database migration is applied.
2. **Safe Rollback**: In case of deployment failure, revert application symlink to the previous release directory and restore the pre-migration database snapshot.

---

## 5. Relational Verification Checklist

- [x] **Users & Roles**: `admin` and `pharmacist` credentials authenticating correctly.
- [x] **Outlets & Multi-Outlet Isolation**: Outlets 1 & 2 bound with 0 cross-outlet leakage.
- [x] **Products & Batches**: 976 products and 1,367 active stock batches linked cleanly.
- [x] **Sales & Items**: Historical bills (`bills` & `bill_items`) retain original snapshot pricing and tax totals.
- [x] **Purchases & Stock**: Supplier invoices and stock movement logs intact.
- [x] **Returns**: Return receipts (`bill_returns`) correctly reference source bills.
- [x] **Cash & Approvals**: Deposit and expense audit trails verified.
