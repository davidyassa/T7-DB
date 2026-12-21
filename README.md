# Online Bookstore Order Processing System (`T7-DB`)

A database-driven online bookstore management and order processing system built for the **Database Systems** course (Fall 2026) at the **Faculty of Engineering, Alexandria University** (Computer and Communications Program).[cite: 1]

---

## Overview

The system models and implements a full bookstore platform supporting two user roles—**Administrators** and **Customers**—with strict data integrity enforced through relational database constraints and triggers.[cite: 1, 5]

---

## Core Features

### Administrator Operations
* **Inventory & Catalog Management:** Add new books (with stock thresholds and full validation) and update existing records while preventing negative stock levels via `BEFORE UPDATE` triggers.
* **Automated Publisher Replenishment:** Automatically generate fixed-quantity publisher restock orders via `AFTER UPDATE` triggers whenever a book's stock drops below its defined threshold, and confirm deliveries to restock inventory.
* **Multi-Criteria Search:** Search books by ISBN, title, category (`Science`, `Art`, `Religion`, `History`, `Geography`), author, or publisher.
* **Reporting & Analytics:**
  * Total book sales within a custom date range.
  * Top 5 customers by total purchase amount over the last 3 months.
  * Top 3 best-selling books in a given category.
  * Total replenishment order count for any specific book.
  * Pending (unconfirmed) publisher replenishment orders.[cite: 1, 2, 3]

### Customer Operations
* **Account Management:** Register a new account, log in, update personal details/password, and log out (which automatically clears the active shopping cart).
* **Catalog Browsing:** Search books across all attributes and view real-time stock availability.
* **Shopping Cart & Checkout:** Add/remove books, view itemized and total costs, and complete purchases with credit card validation—automatically deducting purchased quantities from store inventory.
* **Order History:** View detailed past orders, including order numbers, dates, purchased ISBNs, titles, and total amounts.[cite: 2, 4]

---

## Repository Contents

* **Database Schema & Scripts:** DDL definitions, relational constraints, automated triggers, and sample seed data.
* **Application Source Code:** Backend and user interface logic for admin and customer workflows.
* **Documentation:** Entity-Relationship Diagram (ERD), relational schema, UI screen logic, and individual team member contributions.[cite: 5]

---

## Course & Team Info

* **Institution:** Faculty of Engineering, Alexandria University
* **Course:** Database Systems (Fall 2026) — Prof. Dr. Yousry Taha

## Testing locally with XAMPP

1. Place this project in XAMPP’s `htdocs/bookstore/` folder. Start **Apache** and **MySQL** from the XAMPP Control Panel.
2. For a fresh setup, open [phpMyAdmin](http://localhost/phpmyadmin/) and use **Import** to run the scripts from `queries/` in this order.

   1. `1-tables.sql` creates the `bookstore` database and its tables. Import this from the phpMyAdmin home page.
   2. `2-accounts.sql` adds account and cart constraints.
   3. `3-checkout.sql` installs the `Checkout` procedure.
   4. `4-inventory.sql` installs the stock and publisher order triggers.
   5. `seed.sql` loads sample publishers, books, authors, and publisher orders.

   After the first import, select the `bookstore` database for the remaining scripts. If you already ran `3-checkout.sql` from the **SQL** tab, check **Routines** in `bookstore`. If `Checkout` appears there, skip that import.
3. Open the [bookstore home page](http://localhost/bookstore/) and choose **Create account** or **Log in**.
   - **Customer:** Leave the **Admin code** field blank at signup. Log in, add an in-stock book to the cart, and open **Cart** → **Checkout**. Use a 16-digit test number and a future expiry month. Verify that the cart clears and the purchase appears in your order history.
   - **Administrator:** Sign up with the admin code and log in. Open **Pending orders**, confirm a seeded order, and verify that it disappears from the pending list and the book’s stock increases by the ordered quantity.

## How to enter as customer/admin?
You'll find an extra box in signup page, if left empty, the system will consider you a customer. If the secret code for admins was provided, the system will consider you an admin. If written wrong, it'll give an error.
