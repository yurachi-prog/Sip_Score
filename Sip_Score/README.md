# Sip Score: A Cafe, Coffee and Food Rating System

A PHP + MySQL + HTML5 + CSS web application styled with an **Expressive Material 3 + Neon** design system.

## Tech Stack (Aligned with Documentation)
- **PHP (PDO + Prepared Statements):** Handles MySQL connectivity, form processing, CRUD operations (`INSERT`, `SELECT`, `UPDATE`, `DELETE`), CSRF protection, password hashing, and session authentication.
- **MySQL:** Stores relational data across `users`, `cafes`, `menu_items`, `reviews`, and `comments`.
- **HTML5 & Expressive Material Neon CSS:** Dark tonal Material surfaces (`#08070d` – `#2d2846`), rounded pill geometry, spring motion curves, and glowing neon accents (`#00f5d4`, `#ff2e93`, `#ffb703`, `#b5ff00`) across desktop, tablet, and mobile viewports.

## Project Structure
- `database.sql` — MySQL schema and realistic seed data.
- `config/db.php` — PDO connection setup (configured for default XAMPP MySQL settings).
- `includes/auth.php` — Session management, login helpers, CSRF tokens, and flash messages.
- `includes/functions.php` — Prepared-statement query functions and HTML/star helpers.
- `includes/header.php` & `includes/footer.php` — Shared responsive Material Neon shell.
- `assets/css/style.css` & `assets/js/app.js` — Expressive Material + Neon styles and interactive enhancements.
- `index.php` — Cafe discovery, search/category filters, live stats, and recent reviews.
- `cafe.php` — Cafe profile, menu item average scores, rating/review CRUD, and comment threads.
- `manage_cafe.php` — Business Owner Studio to create/delete cafes and menu items.
- `login.php`, `register.php`, `logout.php` — Session-based customer & owner authentication.

## Quick Setup in XAMPP
1. Copy the `Sip_Score` folder into your XAMPP `htdocs` directory (e.g., `C:\xampp\htdocs\Sip_Score`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, click **Import**, and select `database.sql` to create the `sip_score` database and sample data.
4. Visit `http://localhost/Sip_Score/` in your browser.

### Demo Accounts (Password: `password`)
- **Customer:** `alex@sipscore.local`
- **Business Owner:** `owner@sipscore.local`
