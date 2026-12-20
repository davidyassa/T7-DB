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

## To test so far our project:
1. Add all the provided files into ./xampp/htdocs/bookstore/
2. For the SQL files, do the following exactly as stated:
    - Add the tables.sql file normally as how we normally add databases
    - Add accounts.sql (found in accounts_cart/ )
    - IMPORT checkout.sql (found in inventory_publishers/ )
       **How to import? Next to SQL at the top, you'll find 'import' click on it and choose the file
    - IMPORT seed.sql

3.Now, you have enetered the bookstore.

## How to enter as customer/admin?
You'll find an extra box in signup page, if left empty, the system will consider you a customer. If the secret code for admins was provided, the system will consider you an admin. If written wrong, it'll give an error.
