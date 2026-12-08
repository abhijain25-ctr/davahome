# DAVAHOME — INCIDENT RESPONSE PLAN & SECURITY MONITORING SOP

> [!IMPORTANT]
> This document defines the standard operational procedures for incident response, security alert triage, and emergency containment for **DAVAHOME Pharmacy Management Software**.

---

## 1. Incident Classification & Severity Levels

| Severity | Definition | Response Window | Action Required |
| :--- | :--- | :---: | :--- |
| **CRITICAL** | System-wide outage, DB corruption, suspected account compromise, private data leak, or backup pipeline failure. | **< 15 Minutes** | Immediate containment, session revocation, credential rotation, and failover trigger. |
| **HIGH** | 5xx error spike (>5%), repeated authorization brute-force attacks, or disk storage capacity > 85%. | **< 1 Hour** | Rate-limit enforcement, log extraction, disk cleanup, and service inspection. |
| **MEDIUM** | Single user authorization denial, slow query warnings (>500ms), or transient network timeouts. | **< 4 Hours** | Query optimization, index verification, and user access audit. |
| **LOW** | Minor non-blocking UI exceptions or single failed login attempts. | **Daily Triage** | Normal log rotation and scheduled maintenance. |

---

## 2. Standard Operating Procedure (SOP)

```mermaid
flowchart TD
    A["1. DETECT (Health Check / Activity Logs / Alert)"] --> B["2. ASSESS (Classify Severity Level)"]
    B --> C["3. CONTAIN (Revoke Sessions / Apply Firewall Rule)"]
    C --> D["4. PRESERVE LOGS (Copy /storage/logs to Storage)"]
    D --> E["5. REMEDIATE (Rotate Secrets / Restore Sandbox Backup)"]
    E --> F["6. VERIFY (Run Health Check / Relational Audit)"]
    F --> G["7. POST-MORTEM (Update Incident Log)"]
```

---

## 3. Account & Server Compromise Response Protocols

### Account Compromise Procedure
1. **Revoke Active Sessions**: Flush session tokens from database:
   ```bash
   php artisan session:clear
   ```
2. **Deactivate Compromised User**: Update user status via Admin panel or Artisan:
   ```php
   \App\Models\User::where('id', $userId)->update(['is_active' => false]);
   ```
3. **Password Reset**: Generate strong random password hash and notify user via secure channel.
4. **Audit Trail Review**: Inspect `activity_logs` table for suspicious operations performed by the user ID during the breach window.

### Server Compromise Procedure
1. **Network Isolation**: Restrict incoming traffic to admin IP addresses via firewall rules (`ufw`).
2. **Preserve Log Evidence**: Copy `/storage/logs/laravel.log` and Nginx error logs to off-site storage before restarting processes.
3. **Secret Rotation**: Instantly rotate `APP_KEY`, DB passwords, and third-party API tokens in production `.env`.
4. **Clean Restore**: Restore the last verified backup (`davahome_database_<timestamp>.sqlite` & source ZIP) into an isolated clean instance.
5. **Verify Data Integrity**: Execute `php verify_step10_integrity.php` to ensure 0 relational corruption.

---

## 4. Operational Health Check Monitoring

- **Public Monitoring Endpoint**: `/health` (Returns JSON `status: ok` without revealing system secrets or environment parameters).
- **Log Sanitization Policy**: Passwords, tokens, database credentials, and credit details are strictly excluded from Laravel loggers.
