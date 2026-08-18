# GateKeep Visitor Management System

A PHP + MySQL visitor management system for reception and security teams. Register visitors, generate personal QR codes, check people in/out at the gate, manage blacklists, and review activity history.

![Dashboard](docs/screenshots/02-dashboard.png)

## Features

- **Dashboard** — Live stats: total visitors, currently inside, today's visits, pending
- **Visitors** — Create, edit, search, delete visitor profiles with personal QR codes
- **Scan QR** — Camera or manual QR check-in / check-out with 2-second cooldown
- **Entrance QR** — Display entrance identification QR at the gate
- **Blacklist** — Block unwanted guests from checking in
- **Activity Log** — Audit trail of logins, check-ins, and admin actions
- **Users** — Admin-only staff and admin account management
- **Settings** — Admin-only site, company, and entrance configuration
- **User Manual** — Built-in help page inside the app

## Tech Stack

- PHP 8+
- MySQL / MariaDB
- PDO
- HTML5 QR scanner (html5-qrcode)
- QR generation (qrcodejs)

## Quick Start (XAMPP)

1. Start **Apache** and **MySQL** in XAMPP.
2. Copy this project to `htdocs/visitor`.
3. Copy `config/database.php.example` to `config/database.php` and update credentials if needed.
4. Open `http://localhost/visitor/install.php` once to create the database.
5. Sign in at `http://localhost/visitor/login.php`

**Default login:** `admin` / `123`

> Change the default password after first login, especially before deploying to production.

## Deployment Notes

Update `config/database.php`:

```php
define('APP_BASE', ''); // use '/visitor' if hosted in a subfolder
define('APP_URL', 'https://your-domain.com'); // no trailing slash
```

Also set your cloud database host, name, user, and password. Remove or protect `install.php` after setup.

---

# User Manual

## 1. Sign In

Open the login page and enter your username and password.

![Login page](docs/screenshots/01-login.png)

- Click **Sign in** to access the system.
- Click **Logout** in the sidebar when you finish.

---

## 2. Dashboard

The dashboard shows a live summary of visitor activity.

![Dashboard](docs/screenshots/02-dashboard.png)

| Card | Meaning |
|------|---------|
| **Total Visitors** | All visitor profiles in the system |
| **Currently Inside** | Checked in and not yet checked out |
| **Today's Visits** | Check-ins recorded today |
| **Pending** | Visits waiting for action |

Use **Open scanner** for quick access to Scan QR, or **Visitor List** to open Visitors.

---

## 3. Visitors

Manage visitor records and personal QR codes.

![Visitors list](docs/screenshots/03-visitors.png)

### Add a visitor

1. Go to **Visitors** → **Add visitor**
2. Fill in name (required), email, phone, company, purpose, and host
3. Click **Create visitor**
4. A personal QR code is generated automatically

### View / edit / delete

- Click **View** to see details, QR code, and visit history
- Use **Edit** to update information
- Use **Delete** to remove a visitor (related visits are also removed)

### Manual check-in / check-out

On the visitor detail page, click **Check in** or **Check out**. You can also search by name, email, phone, company, or QR code.

---

## 4. Scan QR

Use this page at the front desk for check-in and check-out.

![Scan QR](docs/screenshots/04-scan-qr.png)

1. Set the **Entrance** name if needed (default comes from Settings)
2. Allow camera access, then scan the visitor's **personal QR code**
3. Or paste/type the QR text in **Manual entry** and click **Process code**
4. Wait about **2 seconds**, then scan the next visitor

> **Important:** Scan the visitor's personal QR (from Visitors → View), not the Entrance QR. Scanning the same visitor again while they are inside will check them out.

---

## 5. Entrance QR

Display this QR at the gate to identify the entrance.

![Entrance QR](docs/screenshots/05-entrance-qr.png)

- It identifies the gate/door (e.g. Main Entrance)
- It does **not** check a visitor in by itself
- Visitor check-in/out always uses each visitor's personal QR on **Scan QR**
- Admins can rename the default entrance in **Settings**

---

## 6. Blacklist

Block unwanted guests from entering.

![Blacklist](docs/screenshots/06-blacklist.png)

1. Open **Blacklist**
2. Enter the person's name and reason (email/phone optional)
3. Click **Add person**

If a blacklisted person tries to check in, the system blocks the action and records it in the Activity Log.

---

## 7. Activity Log

Review recent system actions: logins, check-ins, check-outs, visitor changes, blacklist updates, and settings changes.

![Activity Log](docs/screenshots/07-activity-log.png)

Use the search box to filter by action, details, or user name.

---

## 8. Users (Admin)

Admins can:

- Create staff or admin accounts
- Activate / deactivate users
- Reset passwords

You cannot deactivate your own account while logged in.

---

## 9. Settings (Admin)

Configure:

- Site name and company name
- Default entrance name
- Timezone
- Check-out preference

---

## 10. Built-in User Manual

The app includes an in-system help page at **User Manual** in the sidebar.

![User Manual](docs/screenshots/08-user-manual.png)

---

## Typical Workflow

1. **Register** the visitor under Visitors (or update an existing profile)
2. Show or send the visitor's **personal QR**
3. At the gate, open **Scan QR** and scan the code to check in
4. When leaving, scan the same personal QR again to check out
5. Review **Dashboard** and **Activity Log** as needed

## Troubleshooting

| Issue | Solution |
|-------|----------|
| Camera not working | Allow browser camera permission, or use Manual entry |
| Scanner request failed | Refresh the page (Ctrl+F5) and sign in again |
| Visitor QR not found | Use the code from Visitors → View, not the Entrance QR |
| Access denied | The person may be on the Blacklist |
| Same QR keeps scanning | Wait 2 seconds after a successful scan, then move to the next code |

## Project Structure

```
visitor/
├── api/scan.php          # QR check-in/out API
├── assets/               # CSS and JS
├── config/               # Database config
├── docs/screenshots/     # README screenshots
├── includes/             # Auth, helpers, layout
├── sql/schema.sql        # Database schema
├── dashboard.php
├── visitors.php
├── scan.php
├── entrance-qr.php
├── blacklist.php
├── activity-log.php
├── user-manual.php
├── users.php
├── settings.php
└── login.php
```

## License

MIT — free to use and modify for your organization.
