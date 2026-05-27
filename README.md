# 🍽️ Smart Table — Restaurant Ordering System

A full-featured digital restaurant table ordering system with table-side ordering, real-time kitchen/admin dashboard, and multi-language support (English / Amharic).

---

## Requirements

- XAMPP (Apache + MySQL) — https://www.apachefriends.org
- PHP 7.4+
- Modern web browser (Chrome, Firefox, Edge)

---

## Installation

1. Copy the `smart_table/` folder into your XAMPP `htdocs` directory:
   - Windows: `C:\xampp\htdocs\smart_table\`
   - macOS: `/Applications/XAMPP/htdocs/smart_table/`
   - Linux: `/opt/lampp/htdocs/smart_table/`

2. Start Apache + MySQL from XAMPP Control Panel.

3. Import the database:
   - Open http://localhost/phpmyadmin
   - Create a database named `smart_table`
   - Import `database.sql` (schema + seed data)

4. (Optional) Run the migration for image support:
   - Import `migration_add_image_url.sql` in phpMyAdmin, or run:
     ```
     mysql -u root smart_table < migration_add_image_url.sql
     ```

5. Open in browser:
   - **Table login:** http://localhost/smart_table/
   - **Admin dashboard:** http://localhost/smart_table/admin/login.html

---

## Login Credentials

### Tables
| Table | Username | Password |
|-------|----------|----------|
| 1     | table01  | table01  |
| 2     | table02  | table02  |
| 3     | table03  | table03  |
| 4     | table04  | table04  |
| 5     | table05  | table05  |

### Staff
| Role    | Username | Password   |
|---------|----------|------------|
| Waiter  | waiter   | admin123   |
| Manager | manager  | manager123 |

---

## Features

### Table Interface (`table.html`)
- Browse menu by category (Food / Drinks / Desserts) with **images** (falls back to emoji)
- Item detail modal with ingredients, prep time, price
- Add to cart with quantity and special requests
- Place order → real-time status tracking with countdown timer
- Payment via CBE Birr (QR code), Telebirr (QR code), or Cash
- **Notification panel** — bell icon in topbar shows notification history (order status updates, admin messages)
- Toast popups for real-time alerts
- Star rating + comment feedback after meal is served
- Call waiter button
- English / Amharic language toggle
- Split bill (percentage-based)

### Admin Dashboard (`admin/dashboard.html`)

**Live Orders** — real-time view with polling
- Update status: Received → Cooking → Ready → Served → **Paid**
- Orders remain visible until marked paid
- Set prep time → countdown timer sent to table
- View order notes and special requests
- Cancel orders

**Table Map**
- View all tables with current status (Available / Occupied / Cleaning)
- Set table status (Free / Clean)
- **Manager only:** Add new tables (auto-generates username/password)

**Notifications**
- Incoming waiter calls, new orders, status updates
- Acknowledge individually

**Send Notification**
- Push custom messages to specific tables

**Menu Management**
- View all menu items with images
- Add / Edit / Delete items
- Upload images for each item (JPG, PNG, WebP, GIF)
- Toggle item availability (show/hide from menu)

**Sales Report** *(manager only)*
- Daily revenue breakdown by table
- Category breakdown (Food / Drinks / Desserts)
- Payment method split (CBE / Telebirr / Cash)
- Bar chart visualization

**Feedback Dashboard**
- Filter by table or star rating
- View customer comments

---

## Database Schema

| Table           | Purpose                          |
|-----------------|----------------------------------|
| `tables_info`   | Restaurant tables + credentials  |
| `menu_items`    | Menu items, prices, images       |
| `orders`        | Customer orders, status, payment |
| `order_items`   | Individual line items per order  |
| `feedback`      | Star ratings + comments          |
| `notifications` | System and admin notifications   |
| `waiter_calls`  | Waiter call requests             |
| `admin_users`   | Staff accounts (waiter/manager)  |
| `split_bills`   | Bill splitting data              |

---

## API Endpoints (`api/api.php`)

### Auth
- `table_login`, `admin_login`, `logout`, `check_session`

### Menu
- `get_menu` — available items for table view
- `admin_get_all_menu` — all items (including hidden)
- `admin_add_menu_item`, `admin_update_menu_item`, `admin_delete_menu_item`
- `admin_upload_image`, `admin_delete_image`

### Orders
- `place_order`, `get_my_orders`, `get_order_details`
- `set_payment`, `admin_get_orders`, `admin_update_status`
- `admin_set_prep_time`, `admin_mark_paid`

### Tables
- `admin_get_tables`, `admin_set_table_status`, `admin_add_table`

### Notifications
- `get_notifications`, `admin_get_notifications`, `admin_ack_notification`
- `admin_send_notification`, `call_waiter`

### Feedback
- `submit_feedback`, `admin_get_feedback`

### Reporting
- `admin_sales_report`, `admin_get_served_orders`

---

## File Structure

```
smart_table/
├── index.html                 ← Table login
├── table.html                 ← Table ordering interface
├── database.sql               ← Schema + seed data
├── reset_database.sql         ← Drop + recreate
├── migration_add_image_url.sql
├── app-ui.css                 ← Shared styles
├── theme.js                   ← Theme toggle logic
├── includes/
│   └── db.php                 ← DB connection + session config
├── api/
│   └── api.php                ← All API endpoints
├── admin/
│   ├── login.html             ← Staff login
│   └── dashboard.html         ← Full admin dashboard
├── uploads/
│   └── menu/                  ← Uploaded menu images
└── sessions/                  ← PHP session files
```

---

## Real-Time Updates

Uses JavaScript polling (every 3 seconds for orders + notifications, every 1 second for countdown timers). No WebSockets required — works on standard XAMPP.

---

## Security Notes

- SQL injection prevention via `real_escape_string`
- Session-based authentication (PHP sessions)
- Table users cannot access admin routes
- Admin role enforcement (waiter vs manager)
- File upload type validation (images only)
- Change default passwords before production use


##Images
*Table:
<img width="1898" height="899" alt="image" src="https://github.com/user-attachments/assets/6e0203b4-1a1c-4b4e-84c9-9379db7b4849" />

*Waiter:
<img width="1903" height="889" alt="image" src="https://github.com/user-attachments/assets/593c4f24-1845-40e0-9000-bb11b5706295" />

*Manager:
<img width="1919" height="894" alt="image" src="https://github.com/user-attachments/assets/8ffad5ba-b7df-48f4-a19d-69cf01334750" />
