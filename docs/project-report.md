# Online Bookstore Order Processing System

Database Systems · Fall 2026

Faculty of Engineering, Alexandria University

Computer and Communications Program · Prof. Dr. Yousry Taha

Project team · David, Malak, Nour, and Haneen

## Implemented features and contributions

The bookstore is a PHP application backed by MariaDB and run locally with XAMPP. Customers manage accounts, find books, and place orders. Administrators maintain the catalog and publisher inventory, record counter sales, and run reports.

| Contributor | Module | Implemented features |
| --- | --- | --- |
| David | Catalog and sales reporting | Shared book search and availability, admin book entry and editing, catalog constraints, sales totals, customer and book rankings, and the project ERD and feature inventory. |
| Malak | Inventory and publishers | Publisher records, stock updates, negative-stock prevention, automatic replenishment orders, delivery confirmation, publisher order counts, and the pending-order report. |
| Nour | Accounts and carts | Registration, login, role checks, profile and password changes, cart management and totals, and logout with cart cleanup. |
| Haneen | Checkout and order history | Checkout input validation, transactional receipt and stock handling, and detailed customer order history. |

The sales transaction is shared by customer checkout and walk-in sales. The database saves the selling price on each receipt line so later catalog edits preserve historical amounts.

## Entity-relationship diagram

```mermaid
erDiagram
    Publisher ||--o{ Book : publishes
    Book ||--o{ BookAuthor : credits
    Book ||--o{ PublisherOrder : replenishes
    UserAccount ||--o{ CartItem : holds
    Book ||--o{ CartItem : appears_in
    UserAccount ||--o{ Receipt : places
    Receipt ||--o{ ReceiptBooks : contains
    Book ||--o{ ReceiptBooks : appears_in

    Publisher {
        int publisher_id PK
        varchar name
        varchar address
        varchar phone
    }
    Book {
        varchar isbn PK
        varchar title
        int publisher_id FK
        int publication_year
        decimal price
        enum category
        int quantity
        int threshold
    }
    BookAuthor {
        varchar isbn PK, FK
        varchar author_name PK
    }
    PublisherOrder {
        int order_id PK
        varchar isbn FK
        int order_quantity
        date order_date
        enum status
    }
    UserAccount {
        int user_id PK
        varchar username UK
        varchar password
        varchar last_name
        varchar first_name
        varchar email UK
        varchar phone
        varchar shipping_address
        enum role
    }
    CartItem {
        int user_id PK, FK
        varchar isbn PK, FK
        int quantity
    }
    Receipt {
        int receipt_id PK
        int user_id FK
        date receipt_date
        decimal total_price
    }
    ReceiptBooks {
        int receipt_id PK, FK
        varchar isbn PK, FK
        int quantity
        decimal unit_price
    }
```

Publisher supplies books, BookAuthor records the authors credited for each ISBN, and PublisherOrder tracks replenishment by ISBN. CartItem and ReceiptBooks are associative relations. Each receipt belongs to one account. Counter-sale receipts belong to the recording administrator. The diagram shows the cardinalities enforced by the schema. The add/edit transaction requires at least one author, and the sale transaction requires at least one receipt line.

## Relational schema

**PK** denotes a primary key, **FK** a foreign key, and **UQ** a unique constraint. The key components in parentheses form a composite key. All listed attributes are required. The integer primary keys of Publisher, PublisherOrder, UserAccount, and Receipt auto-increment.

| Relation | Columns and types | Keys |
| --- | --- | --- |
| `Publisher` | `publisher_id INT`, `name VARCHAR(100)`, `address VARCHAR(200)`, `phone VARCHAR(20)` | PK `publisher_id` |
| `Book` | `isbn VARCHAR(20)`, `title VARCHAR(200)`, `publisher_id INT`, `publication_year INT`, `price DECIMAL(8,2)`, `category ENUM`, `quantity INT`, `threshold INT` | PK `isbn`. FK `publisher_id` → `Publisher.publisher_id`. |
| `BookAuthor` | `isbn VARCHAR(20)`, `author_name VARCHAR(100)` | PK `(isbn, author_name)`. FK `isbn` → `Book.isbn`. |
| `PublisherOrder` | `order_id INT`, `isbn VARCHAR(20)`, `order_quantity INT`, `order_date DATE`, `status ENUM` | PK `order_id`. FK `isbn` → `Book.isbn`. |
| `UserAccount` | `user_id INT`, `username VARCHAR(50)`, `password VARCHAR(255)`, `last_name VARCHAR(50)`, `first_name VARCHAR(50)`, `email VARCHAR(200)`, `phone VARCHAR(20)`, `shipping_address VARCHAR(200)`, `role ENUM` | PK `user_id`. UQ `username` and `email`. |
| `CartItem` | `user_id INT`, `isbn VARCHAR(20)`, `quantity INT` | PK `(user_id, isbn)`. FKs `user_id` → `UserAccount.user_id`, `isbn` → `Book.isbn`. |
| `Receipt` | `receipt_id INT`, `user_id INT`, `receipt_date DATE`, `total_price DECIMAL(10,2)` | PK `receipt_id`. FK `user_id` → `UserAccount.user_id`. |
| `ReceiptBooks` | `receipt_id INT`, `isbn VARCHAR(20)`, `quantity INT`, `unit_price DECIMAL(8,2)` | PK `(receipt_id, isbn)`. FKs `receipt_id` → `Receipt.receipt_id`, `isbn` → `Book.isbn`. |

**Domain rules.** Categories are Science, Art, Religion, History, and Geography. Order status is Pending or Confirmed. Account role is admin or customer. Catalog checks reject blank ISBNs, titles, and author names, invalid publication years, and negative prices, stock, or thresholds. Cart quantities must be positive. Passwords are stored as hashes.

**Inventory and transaction rules.** The before-update trigger rejects negative stock. A stock change from strictly above the threshold to below it creates a pending order for 50 copies. Changing an order from Pending to Confirmed adds its ordered quantity once. RecordSale locks the account, writes a header and item prices, deducts stock, and computes the receipt total. Customer checkout also clears its cart. An error rolls back the sale, including stock changes and any replenishment order it would have created.

## Screen logic

### Shared and customer screens

| Screen | Logic |
| --- | --- |
| **Home** | Reads the session to show login and signup links for guests or the appropriate navigation for the signed-in role. |
| **Sign up** | Collects username, password, name, email, phone, and shipping address. Validates the input, hashes the password, and saves the account. The local admin enrollment code selects the admin role. |
| **Login** | Looks up the username, verifies the password hash, and initializes the session with the account ID and role. Customers go to Books and administrators go to Profile. |
| **Profile** | Loads the signed-in account and saves validated contact changes. A password change requires the current password. |
| **Books** | Applies any combination of ISBN, title, author, category, publisher, year, and price filters. It returns one row per ISBN with all authors, the publisher, price, and availability. Customers can add available books to the cart. Admins have add and edit actions. |
| **Cart** | Lists the customer's items, quantities, unit prices, subtotals, and total. Additions check available stock, and Remove deletes the selected cart row. |
| **Checkout** | Checks the test card number format and expiry month, then invokes the checkout transaction. Success records the receipt, deducts stock, and clears the cart. An unsuccessful sale leaves the cart and inventory available for retry. |
| **My orders** | Queries the signed-in customer's receipts and groups items under their order number and date. It displays ISBN, title, quantity, recorded unit price, and receipt total. |
| **Logout** | Deletes the signed-in account's cart rows, ends the session, and redirects to Login. |

### Administrator screens

| Screen | Logic |
| --- | --- |
| **Add/Edit Book** | Accepts catalog fields, stock threshold, and one or more authors. Add sets the initial stock. Edit loads a book from search and keeps its ISBN and stock quantity. Book and author updates commit together. |
| **Publishers** | Lists publisher records and adds or edits name, address, and phone. Catalog forms select publishers from these records. |
| **Update stock** | Accepts an ISBN and number of copies sold. Records a counter-sale receipt under the admin's account and deducts stock in the same transaction. |
| **Pending orders** | Lists unconfirmed order IDs, ISBNs, quantities, and dates. Confirm changes the selected pending order's status and lets the inventory trigger add the received copies. |
| **Order count** | Accepts an ISBN and counts its publisher replenishment orders across both statuses. |
| **Sales reports** | Uses an inclusive date range to total copies and recorded line values. It ranks five customers by receipt totals for the last three months, and three books in the chosen category by copies sold. Counter sales count in sales totals and book rankings. The customer ranking includes customer accounts. |

## Setup and verification

In XAMPP, start Apache and MySQL. From phpMyAdmin, import [setup.sql](../queries/setup.sql), then select the bookstore database and import [seed.sql](../queries/seed.sql). Open the bookstore home page. The seed uses relative receipt dates, so the current sales reports are populated as soon as the import finishes.

The fresh-database tests exercised both roles, combined catalog search, book and publisher entry, registration, profile and password changes, cart removal and logout, customer checkout, order history, counter sales, insufficient-stock rollback, report totals, and publisher delivery confirmation. Concurrent checkout tests verified that a cart produces one sale. The test dataset contains past receipt prices, a sale on the three-month boundary, a sale outside that window, and an out-of-stock book.

### Catalog and reporting demo

All seeded accounts use **BookstoreDemo26!** on the local demo database. Use **demo_admin** for admin screens, **demo_customer** for checkout, and **demo_sara** for cart removal and logout. Sign up with a new username to test registration, then edit that account in **Profile**.

1. Open **Sales reports** as **demo_admin** before making new sales. Today's totals are **13 copies** and **3,230.00**. The top customers are **demo_amina** (1,830.00), **demo_omar** (1,040.00), **demo_youssef** (950.00), **demo_laila** (675.00), and **demo_nour** (500.00). Nour's sale lands exactly on the three-month boundary. **demo_sara** ranks sixth, **demo_karim** is outside the date range, and the counter sale belongs to the admin.
2. The **Science** ranking starts with *Organic Chemistry Basics* (6 copies), *Cosmos Explained* (4), and *Introduction to Physics* (3). Search Books for **Laila Hassan** and **Science** to check that Physics still displays both authors. *Modern Painting* starts out of stock.
3. Add a book with two authors as admin, then find and edit it. Sign in as **demo_sara** to test removal and logout with a two-title cart initially worth **740.00**. Sign in as **demo_amina** to view a multi-title receipt with the historical Physics price of **235.00**.
4. Sign in as **demo_customer** and check out the two Physics copies already in the cart for **500.00**. **My orders** starts empty and should show the receipt afterward. The sale raises today's totals to **15 copies** and **3,730.00**. Changing the book's catalog price after checkout leaves that receipt and total unchanged.
5. The checkout reduces Physics stock from 11 to 9 and creates a pending order for 50 copies. **Order count** moves from two to three orders. Confirm the new order and check that stock rises to 59. A repeat confirmation leaves it at 59.
6. Record a counter sale in **Update stock** and verify the date-range and category totals increase. The customer ranking stays the same. Try selling more than the available quantity and verify that stock and the totals stay the same.

## Reference

Yousry Taha. *Order Processing System*. Database Systems project brief, Alexandria University, Fall 2026, pp. 1-5.
