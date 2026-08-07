# 📦 Inbound Counting — Product Inbound Counting Records System

A warehouse-friendly **inbound & counting** web app built with **PHP, MySQL, HTML, CSS, and JavaScript**. Admins create inbound product records; counters scan barcodes (or search) to start timing, pause/resume, and submit counted quantities — with bilingual UI, photos, stock requests, and feature toggles.

---

## ✨ Features

### 📥 Admin inbound records
Create and manage inbound entries (entry date, product name, order no., total qty, box qty). Optional product photos and auto-assigned barcodes with enlarge/print support.

### 🔢 Scan or search to count
Users start a count by scanning a barcode (camera) or searching by barcode / product name. Each inbound item is counted once; progress shows pending vs completed.

### ⏱ Auto timer with pause / resume
When auto timer is on, counting starts immediately with server-synced timing. Counters can pause ("leave temporarily"), save qty so far, then resume — time segments are stored for accurate duration.

### 📡 Count monitor & history
Admins watch all count details (search, today / 7 days / date filters). Both roles have archive pages for past inbound and count records.

### 📋 Stock requests
Users submit stock / inbound requests; admins review pending items and import or ignore them into inbound records.

### ⚙️ Feature toggles
Admin settings can enable/disable **photos**, **barcodes**, **auto timer**, and **remarks** without deleting existing data.

### 👥 Accounts & security
Login, optional public registration, admin user management, CSRF-protected forms, and email password-reset codes (SMTP via `config/mail.php`).

### 🌐 Bilingual + theme
Switch **简体中文 / English**, light/dark theme, and fullscreen layout from the header — preferences are remembered locally.

---

## 🏗️ Tech Stack

| Category | Technology |
|---|---|
| 🖥️ Frontend | HTML5, CSS3, JavaScript (Html5-QRCode, JsBarcode) |
| 🔙 Backend | PHP |
| 🗄️ Database | MySQL (required) |
| 🏠 Local Server | XAMPP (Apache + MySQL) |
| ☁️ Hosting | Shared hosting friendly (e.g. iFastNet / cPanel) |

---

## 📁 Project Structure

```
inbound_counting/
├── index.php
├── login.php
├── register.php
├── install.php
├── admin/
│   ├── index.php
│   ├── monitor.php
│   ├── users.php
│   ├── history.php
│   ├── requests.php
│   └── settings.php
├── user/
│   ├── index.php
│   ├── request.php
│   └── history.php
├── api/
│   ├── barcode-lookup.php
│   └── inbound-search.php
├── assets/
│   ├── css/
│   ├── js/
│   └── screenshots/
├── config/
│   ├── database.php
│   └── mail.example.php
├── includes/
├── lang/
│   ├── en.php
│   └── zh-CN.php
├── sql/
│   └── schema.sql
├── uploads/
└── README.md
```

---

## ⬇️ Download & Run on Localhost

1. Download this project from GitHub:  
   **[Code → Download ZIP](https://github.com/dljk0927prog/inbound_counting)**  
   or clone:
```bash
git clone https://github.com/dljk0927prog/inbound_counting.git
```
2. Extract the ZIP (if downloaded), then rename the folder to `inbound_counting`.
3. Put the folder into XAMPP:
```
C:\xampp\htdocs\inbound_counting\
```
4. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
5. Open your browser and run the installer once:
```
http://localhost/inbound_counting/install.php
```
6. Delete `install.php` after a successful install, then open:
```
http://localhost/inbound_counting/
```

Default admin login: **`admin`** / **`admin123`** (change after first login).

> **Manual DB option:** in phpMyAdmin, import `sql/schema.sql`, then set `DB_*` (and `APP_BASE_PATH` if needed) in `config/database.php`.  
> **Shared hosting (e.g. iFastNet):** create the database in cPanel first, select it in phpMyAdmin, import the tables from `sql/schema.sql`, then update `config/database.php`. Do not rely on `CREATE DATABASE` privileges on shared hosts.  
> **Password reset email (optional):** copy `config/mail.example.php` to `config/mail.php`, fill in SMTP settings, and set `enabled` to `true`.

---

## 🚀 How to Use the System

### 1) Admin — create inbound stock
1. Log in as admin and open **Inbound**.
2. Add a record: entry date, product name, order number, total quantity, optional box qty and photo.
3. If barcodes are enabled, open the barcode to enlarge or print for the warehouse floor.

### 2) User — count an item
1. Log in as a normal user and open **My Counts**.
2. Scan the inbound barcode with the camera, or type barcode / product name and look it up.
3. Start counting — the timer runs automatically when that feature is on.
4. Enter counted quantity; use **Leave temporarily** to pause, or finish to complete the count (one count per inbound item).

### 3) Stock requests
1. Users open **Stock request**, add one or more items, and submit.
2. Admins open **User requests**, then import into inbound or ignore.

### 4) Monitor, history & settings
- **Count Monitor** — search and filter all count activity.  
- **All records** — archive of inbound and count history.  
- **Settings** — toggle photos, barcodes, auto timer, and remarks.  
- Header — language, theme, and fullscreen.

---

## 🖼️ Project Screenshots

| Login | Admin · Inbound |
|---|---|
| ![Login](assets/screenshots/login.png) | ![Admin inbound](assets/screenshots/admin-inbound.png) |

| Count Monitor | User · My Counts |
|---|---|
| ![Count monitor](assets/screenshots/admin-monitor.png) | ![User count](assets/screenshots/user-count.png) |

| System settings |
|---|
| ![Settings](assets/screenshots/admin-settings.png) |

---

## 🎬 Demo Video

👉 **[Watch Demo Video](https://drive.google.com/file/d/1Ho4ta2tdQskK5Sn7qkNM_CAqW7P-wnGd/view?usp=sharing)**

---

## 📺 Demo / Links

| Resource | Link |
|---|---|
| 🎬 Demo Video | [Watch](https://drive.google.com/file/d/1Ho4ta2tdQskK5Sn7qkNM_CAqW7P-wnGd/view?usp=sharing) |
| 💻 Local (XAMPP) | `http://localhost/inbound_counting/` |
| 📦 GitHub Repository | [dljk0927prog/inbound_counting](https://github.com/dljk0927prog/inbound_counting) |

---

## ✅ Quick Test Plan

- [ ] Run `install.php`, then log in as `admin` / `admin123`
- [ ] Create an inbound record (with photo if enabled)
- [ ] As a user, scan or search and complete a count (pause/resume if timer is on)
- [ ] Submit a stock request and import it as admin
- [ ] Toggle settings (barcode / photo / timer / remarks) and confirm UI updates
- [ ] Switch 简体中文 / English and light / dark theme

---

## 📄 License / Copyright

Copyright © 2026 Desmond Liew. All Rights Reserved.

---

⭐ If this project helps you, please star the repository!  
✨ Feel free to explore, fork, and improve it.
