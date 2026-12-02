# FoodShare — Don't Waste Food. Share It.

A complete PHP + MySQL food donation platform connecting **Hotels / Restaurants (Donors)** with **NGOs (Receivers)**, managed by an **Admin**.

## Tech Stack
- **Frontend:** HTML5, CSS3, Vanilla JavaScript
- **Backend:** Core PHP 8+ (Sessions, `password_hash`, `mysqli` prepared statements, transactions, CSRF protection)
- **Database:** MySQL / MariaDB (`foodshare_db`)
- **Server:** XAMPP (Apache + MySQL) & phpMyAdmin

## Setup Instructions (XAMPP)

1. **Place the project in XAMPP `htdocs`**
   Copy (or move) this `foodshare` folder to:
   ```text
   C:\xampp\htdocs\foodshare
   ```
2. **Start Apache & MySQL**
   Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
3. **Import the Database**
   - Open `http://localhost/phpmyadmin`
   - Click **SQL** or **Import** and run `database.sql`
   - This creates `foodshare_db` with all 5 tables (`users`, `donations`, `requests`, `pickups`, `reports`) and demo data.
4. **Configure Database Credentials (if needed)**
   Default settings in `includes/db.php` match standard XAMPP:
   - Host: `localhost`
   - User: `root`
   - Password: `""` (empty)
   - Database: `foodshare_db`
5. **Open in Browser**
   Visit: `http://localhost/foodshare/`

## Demo Accounts
All seeded accounts in `database.sql` use password: **`Password@123`**

| Role | Email | Dashboard |
| :--- | :--- | :--- |
| **Donor (Hotel)** | `donor@foodshare.local` | `donor/dashboard.php` |
| **Donor (Hotel)** | `spice@foodshare.local` | `donor/dashboard.php` |
| **Receiver (NGO)** | `ngo@foodshare.local` | `receiver/dashboard.php` |
| **Receiver (NGO)** | `care@foodshare.local` | `receiver/dashboard.php` |
| **Admin** | `admin@foodshare.local` | `admin/dashboard.php` |
