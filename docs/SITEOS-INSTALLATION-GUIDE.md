# SiteOS One-Click Installation Guide

**Version:** 0.3 · **Hosting:** Namecheap cPanel / any cPanel-compatible shared hosting  
**Time required:** 5–10 minutes · **Technical knowledge required:** None

---

## Overview

SiteOS is installed using a browser-based wizard. No SSH, Artisan CLI, or Composer knowledge is required. The wizard runs directly in your browser and guides you through every step.

**What the wizard does:**
1. Checks PHP version, required extensions, and file permissions
2. Configures your database (MySQL or SQLite)
3. Sets your site name, domain, and admin email
4. Optionally installs your SiteOS license
5. Writes configuration, runs database migrations, creates your owner account
6. Locks itself after success (cannot be re-run)

---

## Before You Start

Gather the following information:

| What you need | Where to find it |
|---|---|
| Your cPanel login | Your hosting welcome email |
| Your domain name | Your domain registrar (e.g. Namecheap) |
| Your database credentials | cPanel → MySQL Databases |
| SSL certificate | cPanel → SSL/TLS (or AutoSSL) |
| SiteOS ZIP file | Your Nexvary customer download link |

> **Important:** Create an **empty** MySQL database and user in cPanel before starting, unless you plan to use SQLite (simpler — no database creation needed).

---

## Step-by-Step Instructions

### 1. Upload the ZIP file

1. Log in to **cPanel**.
2. Click **File Manager**.
3. Navigate to your **home directory** — this is the folder that *contains* `public_html`. It is usually named after your cPanel username (e.g. `/home/acmecorp/`).

   > ⚠️ **Do NOT navigate inside `public_html`**. The ZIP must be extracted in the parent folder.

4. Click **Upload** (top toolbar).
5. Upload `SiteOS-cPanel-v0.3.0.zip`.

**Screenshot placeholder: cPanel File Manager — home directory view with Upload button**

---

### 2. Extract the ZIP

1. After uploading, right-click `SiteOS-cPanel-v0.3.0.zip` in File Manager.
2. Click **Extract**.
3. Leave the extraction path as the home directory (default).
4. Click **Extract File(s)**.

The extraction creates:
```
/home/acmecorp/
├── site_app/          ← Laravel application (private)
└── public_html/       ← Your website root (existing)
    ├── installer/     ← Web installer wizard (new)
    ├── build/         ← Compiled assets (new)
    └── index.php      ← Updated entry point (new)
```

> ✓ If you see `site_app/` in your home directory, extraction was successful.

**Screenshot placeholder: cPanel File Manager after extraction — showing site_app/ alongside public_html/**

---

### 3. Run the Installer Wizard

Open your browser and navigate to:

```
https://yourdomain.com/installer/
```

You should see the **SiteOS Installer** welcome screen.

**Screenshot placeholder: Installer welcome screen**

---

### Step 2 of the Wizard — Requirements Check

The wizard checks your server automatically:

- **PHP version** — requires PHP 8.3 or newer
- **Required PHP extensions** — mbstring, openssl, pdo, sodium, etc.
- **Directory permissions** — storage/, bootstrap/cache/
- **HTTPS** — warns if SSL is not active (configure AutoSSL in cPanel first)
- **Disk space** — requires at least 64 MB free

✓ Green checkmarks mean the requirement is satisfied.  
✗ Red X marks mean action is needed — check the detail column.

> If any extension is missing: contact your hosting provider and ask them to enable it. Namecheap cPanel supports PHP 8.4 with all required extensions for all shared hosting plans.

**Screenshot placeholder: Requirements screen showing all green checkmarks**

---

### Step 3 of the Wizard — Database Configuration

**Option A: SQLite (Recommended for most installs)**

- Select **SQLite**
- Leave the default path as-is
- Click **Test Connection** → you should see "Connection successful"
- Click **Save & Continue**

**Option B: MySQL**

- Select **MySQL / MariaDB**
- Enter your database hostname (`localhost`), name, username, and password
- Click **Test Connection** first to verify
- Click **Save & Continue** only after a successful test

> Database credentials are written to `site_app/.env` only — never logged or transmitted.

**Screenshot placeholder: Database configuration screen with SQLite selected**

---

### Step 4 of the Wizard — Site Configuration

Enter your site details:

| Field | Example |
|---|---|
| **Site Name** | Acme Corp |
| **Site URL** | `https://acmecorp.com` |
| **Owner Name** | Sarah Johnson |
| **Owner Email** | `admin@acmecorp.com` |

> The Site URL is detected automatically from your domain. Verify it matches exactly (with HTTPS, no trailing slash).

**Screenshot placeholder: Site configuration screen with example values**

---

### Step 5 of the Wizard — License (Optional)

If you have received a commercial SiteOS license from Nexvary:

1. Click **Upload License Files**
2. Upload `nexvary-license.json`
3. Upload `nexvary-license.sig`
4. Click **Upload License**

If you don't have a license yet, click **Skip for now →**. You can install the license later from the owner dashboard (License section).

**Screenshot placeholder: License upload screen**

---

### Step 6 of the Wizard — Installation

Review your settings summary, then:

1. Enter a **strong owner password** (minimum 12 characters)
2. Confirm the password
3. Click **Install SiteOS Now**

> ⚠️ Save your password securely now — it cannot be recovered without database access.

The wizard runs:
- Generates a unique APP_KEY for your installation
- Creates database tables (migrations)
- Creates your owner account
- Optimizes caches
- Locks the installer against re-use

This takes 15–60 seconds depending on your hosting.

**Screenshot placeholder: Installation progress screen showing completed steps**

---

### Step 7 — Installation Complete

After the wizard finishes:

1. Click **Sign In to Dashboard →**
2. Sign in with your owner email and password
3. Update branding, logo, and page content from **Branding**
4. Configure your Privacy Policy and Terms before enabling search indexing

**Screenshot placeholder: Installation complete screen with sign-in button**

---

## After Installation: Configure Scheduled Tasks

SiteOS requires a cron job for maintenance tasks (alerts, SEO audits, analytics).

In cPanel → **Cron Jobs**, add:

```
* * * * * /usr/local/bin/php /home/YOUR_USERNAME/site_app/artisan schedule:run >> /home/YOUR_USERNAME/scheduler.log 2>&1
```

Replace `/home/YOUR_USERNAME` with your actual cPanel home path (visible in File Manager).

For Namecheap, the PHP binary is typically `/usr/local/bin/php`.

---

## Troubleshooting

### "Application directory not found"
The ZIP was extracted inside `public_html` instead of the home directory. Delete the extracted files and repeat from Step 1, ensuring you navigate *up* to the home directory before uploading.

### "proc_open is not available"
Your hosting has disabled the `proc_open` PHP function. Contact support and ask them to enable it, or use a different hosting plan. Namecheap shared hosting supports proc_open by default.

### "Database migration failed"
- For MySQL: verify your database user has full privileges (SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, INDEX, ALTER)
- For SQLite: verify the `site_app/` directory is writable (755 or 775 permissions)

### "An existing .env file was found"
SiteOS is already installed or partially configured. The installer refuses to overwrite existing installations to protect your data. If you need to reinstall:
1. Back up your database and `site_app/.env`
2. Delete `site_app/storage/app/.siteos-installed`
3. Delete `site_app/.env`
4. Navigate to `/installer/` to restart

### Installer returns 410 Gone
The installation is complete and the wizard is locked. This is expected behavior. Navigate to your domain to access the site, or sign in at `/secure-access/login`.

---

## Security Notes

- **The installer locks itself** after successful installation. The file `site_app/storage/app/.siteos-installed` acts as the lock.
- **`site_app/` is never publicly accessible** — it sits outside `public_html`.
- **Database credentials** are written to `site_app/.env` (permissions 640) and never transmitted externally.
- **Your owner password** is never stored in the installer state — it is passed directly to the account creation process and immediately cleared from memory.
- **Never upload the ZIP inside `public_html`** — that would expose your application source code.

---

## Support

- SiteOS documentation: https://nexvary.com/siteos/docs  
- Hosting compatibility: https://nexvary.com/siteos/hosting  
- Support portal: https://nexvary.com/support

---

*SiteOS v0.3 · Nexvary · https://nexvary.com*
