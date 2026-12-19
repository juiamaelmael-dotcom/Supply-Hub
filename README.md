# SupplyHub — School Supply Reservation System

A simple, fully functional School Supply Reservation System built with plain PHP, SQLite, PDO, Bootstrap 5, and vanilla JavaScript. Students can check availability, reserve books and uniforms (with sizes), and track their reservation status. The School Supply Office (Admin) manages supplies, inventory, and approvals.

This is **not** an online store — there is no payment, checkout, or shipping. Students reserve supplies online and claim/pay in person at the School Supply Office.

---

## 1. Tech Stack

- PHP 8+
- SQLite (via PDO, prepared statements only)
- HTML5 / CSS3 / Bootstrap 5 / Bootstrap Icons
- Vanilla JavaScript

No frameworks (no Laravel, React, Vue, etc.) — plain procedural PHP files, easy to read and modify.

---

## 2. How to Run

### Option A — PHP Built-in Server (recommended for quick demo)

```bash
cd supplyhub
php -S localhost:8000
```

Then open **http://localhost:8000/** in your browser.

### Option B — XAMPP

1. Copy the `supplyhub` folder into your XAMPP `htdocs` directory.
2. Start Apache from the XAMPP control panel.
3. Open **http://localhost/supplyhub/**.

The SQLite database (`database/supplyhub.sqlite`) is created **automatically** the first time the app runs, and seeded with demo data. No manual database import is needed.

If you ever want to reset the data, just delete `database/supplyhub.sqlite` and reload any page (or run `php database/setup.php` from the `supplyhub` folder).

> **Requirements:** the `pdo_sqlite` PHP extension must be enabled (it is enabled by default in most PHP 8 installs and in XAMPP).

---

## 3. Demo Accounts

| Role    | Login              | Password   |
|---------|---------------------|------------|
| Admin   | admin@supplyhub.test | password  |
| Student | 2026-0001            | password  |
| Student | 2026-0002            | password  |
| Student | 2026-0003            | password  |

Students can log in with either their **Student ID** or **email**. Both roles use the same login page and are redirected based on role.

---

## 4. Adding the Real School Logo & Uniform Images

No logo or uniform photos were provided yet, so the system currently shows clean placeholder graphics everywhere an image is expected (login, sidebar, landing page, catalog cards, printable reservation, etc.) — nothing is broken or "fake," it just falls back gracefully.

To use your real assets:

1. **School logo** — save it as `uploads/school/logo.png`. It will then automatically appear on the login page, header, sidebar, landing page, dashboards, printable reservation, and reports.
2. **Uniform images** — save them into `uploads/uniforms/` using these exact filenames (already referenced by the seed data):

   | Uniform                        | Expected filename        |
   |---------------------------------|---------------------------|
   | College Men's Uniform           | `college-mens.png`        |
   | College Women's Uniform         | `college-womens.png`      |
   | Senior High Men's Uniform       | `shs-mens.png`             |
   | Senior High Women's Uniform     | `shs-womens.png`           |
   | Elementary Uniform              | `elementary.png`           |
   | College PE Uniform              | `  `           |
   | Senior High PE Uniform          | `shs-pe.png`                |
   | Junior High PE Uniform          | `jhs-pe.png`                 |
   | Elementary PE Uniform           | `elementary-pe.png`          |

   Alternatively, you can upload new images per-uniform through **Admin → Manage Uniforms → Edit** (this uses the normal image upload flow and stores files under `uploads/uniforms/` with a generated filename).
3. Book cover images can be uploaded the same way via **Admin → Manage Books → Edit**.

---

## 5. Folder Structure

```
supplyhub/
├── index.php                 Landing page
├── login.php / logout.php
├── config/database.php       PDO/SQLite connection (auto-creates DB)
├── database/setup.php        Schema + demo data seeding
├── includes/                 auth, header, footer, sidebars, shared functions
├── student/                  Student-facing pages
├── admin/                    Admin-facing pages
├── actions/                  POST handlers (login, cart, reservations, CRUD, inventory)
├── uploads/                  school/ uniforms/ books/  — uploaded images
└── assets/                   css/ js/ images/ (placeholders)
```

---

## 6. Core Flow

```
Student Login → Browse Books/Uniforms → Check Availability → Select Supply
→ Select Quantity (+ Size for uniforms) → Review Reservation → Submit
→ Status: Pending → Admin Reviews → Approve/Reject
→ If Approved → Ready for Pickup → Student Claims Supply → Admin marks Completed
```

Reservations can include **multiple items** in one submission — students add books/uniforms to a reservation cart, review it on the Reserve page, then confirm.

---

## 7. Inventory Logic

- `Available = Stock Quantity − Reserved Quantity`, computed for books, uniforms (in aggregate), and uniform sizes (per size).
- All stock checks happen **server-side in PHP** (never trust the browser) — both when adding to the cart and again at final submission.
- **Submit reservation** → `reserved_quantity` increases.
- **Reject / Cancel** → `reserved_quantity` decreases (stock released).
- **Complete** → actual `stock_quantity` decreases and `reserved_quantity` is released.
- **Approve** re-checks stock is still sufficient; if not, approval is blocked with a clear message.
- Admin cannot set stock below the currently reserved quantity (prevents negative availability).

---

## 8. Security

- PDO prepared statements everywhere (no raw string interpolation into SQL).
- Passwords hashed with `password_hash()` / verified with `password_verify()`.
- Session-based authentication with role checks (`requireStudent()`, `requireAdmin()`) on every protected page and action.
- CSRF tokens on all state-changing forms.
- File uploads restricted to image extensions, saved under `uploads/` with generated filenames.
- Deleting a book/uniform/size that has reservation history automatically deactivates it instead, to preserve historical records.

---

## 9. Testing Checklist

**Authentication**
- [x] Admin login works
- [x] Student login works
- [x] Logout works
- [x] Admin cannot access student-only pages (redirected)
- [x] Student cannot access admin pages (redirected)

**Books**
- [x] Add / Edit / Deactivate / Delete book
- [x] Search & filter books
- [x] Reserve a book, stock updates correctly

**Uniforms**
- [x] Add / Edit uniform, upload image
- [x] Add / update / deactivate sizes
- [x] Reserve uniform with size selection
- [x] Out-of-stock size disabled in the dropdown

**Reservations**
- [x] Create reservation, reservation code generated (`SUP-YYYY-####`)
- [x] Appears in Admin reservations list
- [x] Admin approve / reject / ready for pickup / complete
- [x] Student sees live status + timeline

**Inventory**
- [x] Available stock calculated correctly everywhere
- [x] Cannot reserve more than available (checked client-side and re-checked server-side)
- [x] Rejected/cancelled reservations release stock
- [x] Completed reservations reduce actual stock

**Reports**
- [x] Reservation & supply totals correct
- [x] Most Reserved Supplies ranking
- [x] CSV export

**UI**
- [x] Responsive on desktop/tablet/mobile (collapsible sidebar)
- [x] No fake buttons — every action is wired to real PHP logic

---

## 10. Demo Script

1. Log in as **Student** (`2026-0001` / `password`).
2. Open **Uniforms**, filter by **College**, open **College Men's Uniform**.
3. Select size **M**, quantity 1, click **Reserve Uniform**.
4. Go to **Reserve** (cart), review, click **Confirm Reservation** — note the reservation code.
5. Open **My Reservations** — status is **Pending**.
6. Log out, log in as **Admin** (`admin@supplyhub.test` / `password`).
7. Open **Student Reservations**, find the reservation, open details.
8. Click **Approve**, then **Mark Ready for Pickup** — inventory updates.
9. Log out, log back in as the same student.
10. Open **My Reservations** — status is **Ready for Pickup**; open the printable reservation.
11. Also try: reserving a book, searching/filtering, viewing an out-of-stock size, updating stock from **Admin → Inventory**, and viewing **Admin → Reports**.
