# Coinza Multi-Site Deployment Guide (Namecheap Domain + Stellar Plus cPanel)

Deploy two **100% independent** live instances on your Namecheap Stellar Plus hosting without affecting your existing 3 websites:
- **Version 1**: `https://www.tradecoinza.com` (`tradecoinza.com`)
- **Version 2**: `https://app.tradecoinza.com`

---

## Architecture Overview (Why Both Stay Independent)
| Component | `www.tradecoinza.com` | `app.tradecoinza.com` |
|---|---|---|
| **Document Root** | `/home/leaflorq/tradecoinza.com` | `/home/leaflorq/app.tradecoinza.com` |
| **MySQL Database** | `leaflorq_wwwdb` | `leaflorq_appdb` |
| **MySQL User** | `leaflorq_wwwuser` | `leaflorq_appuser` |
| **Session Cookie Name** | `COINZA_WWW_SESS` | `COINZA_APP_SESS` |
| **Admin Console** | `https://www.tradecoinza.com/admin/login.php` | `https://app.tradecoinza.com/admin/login.php` |
| **Uploads Folder** | `tradecoinza.com/uploads/` | `app.tradecoinza.com/uploads/` |

*(Never install inside `/home/USER/public_html` directly if your existing primary website lives there.)*

---

## Step 1: Point `tradecoinza.com` DNS to Stellar Plus
1. Log in to **Namecheap** → **Domain List** → click **Manage** next to `tradecoinza.com`.
2. Under **Nameservers**, select **Namecheap Web Hosting DNS** (`dns1.namecheaphosting.com`, `dns2.namecheaphosting.com`) and save.
   - *(If you use external DNS like Cloudflare, create `A` records for `@`, `www`, and `app` pointing to your Stellar Plus Shared IP shown in cPanel.)*

---

## Step 2: Create Separate Addon Domain & Subdomain in cPanel
1. Open **cPanel → Domains** → click **Create A New Domain**.
2. Create **Main / WWW Site**:
   - **Domain**: `tradecoinza.com`
   - **Uncheck** *"Share document root (/home/USER/public_html) with..."*
   - **Document Root**: `tradecoinza.com` (outside `public_html`, separate from your 3 existing sites)
   - Click **Submit**. *(cPanel automatically links `www.tradecoinza.com` to this same root.)*
3. Create **Subdomain Site**:
   - Click **Create A New Domain** again.
   - **Domain**: `app.tradecoinza.com`
   - **Uncheck** *"Share document root..."*
   - **Document Root**: `app.tradecoinza.com`
   - Click **Submit**.
4. Wait 5–15 minutes for DNS, then open **cPanel → SSL/TLS Status** and click **Run AutoSSL** so both sites receive free HTTPS certificates.

---

## Step 3: Create Two Independent MySQL Databases & Users
1. Open **cPanel → MySQL® Databases** (or **Manage My Databases**).
2. **Database 1 (for `www.tradecoinza.com`)**:
   - Create Database: `USER_wwwdb`
   - Create User: `USER_wwwuser` + strong password
   - **Add User to Database** (`USER_wwwuser` → `USER_wwwdb`) → check **ALL PRIVILEGES** → **Make Changes**.
3. **Database 2 (for `app.tradecoinza.com`)**:
   - Create Database: `USER_appdb`
   - Create User: `USER_appuser` + a different strong password
   - **Add User to Database** (`USER_appuser` → `USER_appdb`) → check **ALL PRIVILEGES** → **Make Changes**.

---

## Step 4: Import `database/cpanel_install.sql` into Both Databases
1. Open **cPanel → phpMyAdmin**.
2. Click `USER_wwwdb` in the left sidebar → click **Import** → choose `database/cpanel_install.sql` → click **Import** (**Go**).
3. Click `USER_appdb` in the left sidebar → click **Import** → choose `database/cpanel_install.sql` → click **Import** (**Go**).

*(Do **not** import `database/schema.sql` in phpMyAdmin; `schema.sql` contains `CREATE DATABASE tradecoinza` which cPanel shared MySQL blocks. `database/cpanel_install.sql` is clean tables + seed data with no database creation statement.)*

---

## Step 5: Upload Project Files & Configure Each `includes/config.local.php`
1. On your computer, select all files inside `c:\PROJECT\tradecoinza\` **excluding** the reference-only screenshot folders (`assets/securestockfinance.com`, `assets/funding`, `assets/Transactions`, `assets/withdrawal`, `assets/chat`) and create a ZIP archive.
   - Make sure to **include** `assets/branding/`, `assets/landing/`, `assets/css/`, `assets/js/`, `includes/`, `admin/`, `api/`, `database/`, `.htaccess`, and all root `.php` files.
2. **Deploy to `www.tradecoinza.com`**:
   - Open **cPanel → File Manager** → open `/home/USER/tradecoinza.com/`
   - Upload your ZIP and click **Extract** (verify `index.php` sits directly in `/home/USER/tradecoinza.com/index.php`).
   - Create folders if missing (`0755` permissions): `uploads/avatars`, `uploads/proofs`, `uploads/kyc`, `uploads/landing`.
   - Inside `includes/`, copy `config.local.example.php` to `config.local.php` and set:
     ```php
     define('SESSION_NAME', 'COINZA_WWW_SESS');
     define('DB_HOST', 'localhost');
     define('DB_PORT', '3306');
     define('DB_NAME', 'USER_wwwdb');
     define('DB_USER', 'USER_wwwuser');
     define('DB_PASS', 'YOUR_WWW_DB_PASSWORD');
     ```
3. **Deploy to `app.tradecoinza.com`**:
   - Open `/home/USER/app.tradecoinza.com/` in File Manager.
   - Upload and extract the same ZIP.
   - Create `uploads/avatars`, `uploads/proofs`, `uploads/kyc`, `uploads/landing` (`0755`).
   - Inside `includes/`, create `config.local.php` with **unique session name & DB 2 credentials**:
     ```php
     define('SESSION_NAME', 'COINZA_APP_SESS');
     define('DB_HOST', 'localhost');
     define('DB_PORT', '3306');
     define('DB_NAME', 'USER_appdb');
     define('DB_USER', 'USER_appuser');
     define('DB_PASS', 'YOUR_APP_DB_PASSWORD');
     ```

---

## Step 6: Verify PHP Version & Secure Both Admin Consoles
1. In **cPanel → MultiPHP Manager** (or **Select PHP Version**), confirm both `tradecoinza.com` and `app.tradecoinza.com` run **PHP 8.2 or 8.3** (with `pdo_mysql`, `fileinfo`, `mbstring`, `openssl`, `json`).
2. Visit both sites and test HTTPS + login:
   - `https://www.tradecoinza.com/admin/login.php`
   - `https://app.tradecoinza.com/admin/login.php`
   - Initial seeded admin: `cz_root_admin` / `CoinzaAdmin!2026#94`
3. Immediately open **Admin Console → Admin Security** on **each** site and set a different unique Admin username, email, and password for `www` vs `app`, then customize each site's **Landing CMS**, **Packages**, and **Deposit Wallets** independently.

---

## Step 7 (Optional): Enable Automated Hourly Cron Jobs for Daily Returns
In **cPanel → Cron Jobs**, add two separate cron jobs (e.g., `Once Per Hour` `0 * * * *`):
- `php -q /home/USER/tradecoinza.com/database/cron_accrue.php`
- `php -q /home/USER/app.tradecoinza.com/database/cron_accrue.php`
