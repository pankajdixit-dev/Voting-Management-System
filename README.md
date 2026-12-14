# 🗳️ Online Voting Management System

A modern, secure, and production-ready **PHP 8.2 Voting Management System** configured for seamless deployment on **Render** (via Docker & Apache) and powered by **Cloudflare D1 (Serverless Edge SQLite Database)** with automatic Aiven/MySQL fallback support.

---

## 🚀 Live App Endpoints

| Portal | URL Route | Description |
|---|---|---|
| **Voter Portal** | `/` or `/index.php` | Main voting page for registered voters |
| **Admin Portal** | `/admin/index.php` | Administration dashboard to manage voters, candidates, and view tallies |
| **1-Click DB Installer** | `/db_setup.php` | Visual database health inspector & 1-click database initializer |

---

## 🔑 Default Login Credentials

### 👨‍💼 Administrator
- **Login URL:** `/admin/index.php`
- **Username:** `admin`
- **Password:** `admin`

### 👥 Sample Registered Voter IDs
- **Login URL:** `/index.php`
- **Voter ID:** `pSMQYCjWk5dnmaD`
- **Voter ID:** `Is92CPnGcvOy4ue`
- **Voter ID:** `gwvIniKqT5xsWJc`
- **Voter ID:** `IpqGblR7m6tQFhz`

> *Note:* New voters can be added directly from the Admin Portal (`/admin/voters.php`), which auto-generates secure Voter IDs.

---

## ☁️ Cloudflare D1 Environment Variables (Render)

Configure these environment variables in your **Render Service Dashboard** under **Environment**:

| Variable | Description |
|---|---|
| `CF_API_TOKEN` | Your Cloudflare API Token with D1 Edit permission |
| `CF_ACCOUNT_ID` | Your Cloudflare Account ID |
| `CF_D1_DATABASE_ID` | Your Cloudflare D1 Database UUID |
| `PORT` | Port dynamically assigned by Render (`10000`) |

*(Optional Legacy Fallback: If `CF_*` variables are not set, the app falls back to MySQL using `DB_SERVER`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, `DB_NAME`, `DB_SSL`.)*

---

## 🛠️ Architecture & Fixes

### 1. Cloudflare D1 REST Driver (`includes/d1_driver.php`)
- Implements a `mysqli`-compatible driver (`D1Connection` / `D1Result`) over Cloudflare D1's HTTPS REST API.
- Translates MySQLisms (`SHOW TABLES`, `CURDATE()`, `NOW()`, `INSERT IGNORE`) to SQLite seamlessly.
- Zero-friction auto-initialization (`includes/auto_init.php`) creates all 5 tables (`admin`, `voters`, `positions`, `candidates`, `votes`) and seeds initial data automatically.

### 2. PHP 8.2 Safe Handling
- Eliminated fatal errors on empty queries with safe `is_db_result()` checks across dashboard, candidate, position, voter, and ballot queries.
- SQLite-safe string escaping via `real_escape_string()`.

### 3. Render Reverse Proxy & Port 10000 Fix
- `start.sh` dynamically binds Apache to `${PORT:-10000}`.
- Apache configured with `UseCanonicalName Off`, `UseCanonicalPhysicalPort Off`, and `ServerName localhost`.
- `.htaccess` smart rewrite rules strip internal ports and enforce HTTPS trailing slashes.

---

## 📦 How to Deploy on Render

1. **Connect Repository:** `https://github.com/pankajdixit-dev/Voting-Management-System.git`
2. **Environment:** Docker (`Dockerfile` auto-detected)
3. **Add Environment Variables:** Set `CF_API_TOKEN`, `CF_ACCOUNT_ID`, `CF_D1_DATABASE_ID`, and `PORT=10000` in Render Dashboard.
4. **Deploy & Verify:** Open `/db_setup.php` to verify `CONNECTED` status and `/admin/index.php` (`admin` / `admin`) to login!
