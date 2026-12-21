# Online Bookstore Order Processing System

Database Systems · Fall 2026

Faculty of Engineering, Alexandria University

Computer and Communications Program · Prof. Dr. Yousry Taha

David, Malak, Nour, and Haneen

## The bookstore and our contributions

A customer can search for a book, check how many copies are available, and buy it online. At the counter, an administrator can record a walk-in sale against the same stock. We built the bookstore in PHP and MariaDB and run it locally with XAMPP.

Both kinds of sale produce a receipt. Each line keeps the price the buyer paid. For example, *Introduction to Physics* costs 250.00 in the demo catalog, but Amina’s earlier receipt still shows 235.00 per copy. Sales reports use the receipt price.

| Team member | Contribution |
| --- | --- |
| **David** | Built the catalog search, availability display, and forms for adding and editing books. Added catalog checks and the sales reports. Documented the ER diagram and the team’s features. |
| **Malak** | Built the publisher and stock screens, the order count, and the pending-order list. Added the rules that prevent negative stock, order more copies, and record deliveries. |
| **Nour** | Built registration, login, role checks, and profile and password changes. Implemented the shopping cart, its totals, and cart cleanup at logout. |
| **Haneen** | Built checkout and order history. Added checkout validation and the transaction that writes the receipt and deducts the copies sold. |

## Entity-relationship diagram

![Bookstore ER diagram in Chen notation. A publisher publishes books. Publisher orders restock books. An account can hold books in its cart and record receipts. Each receipt contains the books sold.](bookstore-erd.svg)

Follow **PUBLISHES** from publisher to book. A publisher can publish many books (N), and each book has one publisher (1). The double line on the book side marks required participation. A single line marks optional participation. M and N on opposite sides mean many-to-many.

An underlined oval marks an entity’s primary key. **Author_name** has a double oval because one book can have several authors. In SQL, each name gets a row in `BookAuthor`. **HAS_IN_CART** becomes `CartItem`, which holds the quantity for one account and ISBN. **CONTAINS** becomes `ReceiptBooks`, which holds the quantity sold and the price for that receipt.

Each receipt belongs to the account that recorded the sale. For a counter sale, that is the administrator. The diagram shows the bookstore’s rule that a completed receipt must contain a book. The sale transaction enforces that rule, just as the catalog form requires at least one author.

## Relational schema

The eight tables below implement the diagram. **PK** means primary key, **FK** means foreign key, and **UQ** means unique. Parentheses group the columns of a composite key. Every column is required. MariaDB assigns the numeric IDs for publishers, publisher orders, accounts, and receipts.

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

The catalog accepts five categories (Science, Art, Religion, History, and Geography) and publication years from 1 through 9999. ISBNs, titles, and author names must contain text. Prices, stock levels, and reorder thresholds must be zero or greater. Cart quantities must be at least one.

An account has either the `customer` or `admin` role. Usernames and email addresses must each be unique. The database stores a password hash. A publisher order starts as `Pending` and becomes `Confirmed` when the delivery arrives.

## Customer screens

| Screen | What happens |
| --- | --- |
| **Home** | Guests see links to sign up or log in. After login, the home page shows the links for that account’s role. |
| **Sign up** | A new customer enters a username, password, name, email, phone, and shipping address. The form checks the details and hashes the password before saving the account. Staff enter the local admin code to create an administrator account. |
| **Login** | The app looks up the username and checks the password against the stored hash. It saves the account ID and role in the session, then opens Books for a customer or Profile for an administrator. |
| **Profile** | The account holder can update contact details. To choose a new password, they must first enter their current one. |
| **Books** | Readers can combine filters for ISBN, title, author, category, publisher, year, and price. Searching for one author still shows all authors of a matching book. Each result shows the publisher, price, and availability. Customers can add available books to their cart. Administrators can add or edit titles. |
| **Cart** | Each row shows the title, quantity, price per copy, and subtotal. The cart checks stock when a customer adds copies, totals the rows, and lets the customer remove a title. |
| **Checkout** | The form checks the test card number format and expiry month. If the sale succeeds, the app saves the receipt, deducts the copies, and empties the cart. If stock runs short, the customer keeps the cart and can try again. |
| **My orders** | Customers see their own receipts by order number and date. Each receipt lists the ISBN, title, quantity, and price paid for each book, followed by the total. |
| **Logout** | Signing out clears the cart, ends the session, and returns the customer to Login. |

### How checkout keeps stock and receipts in step

`RecordSale` locks the account so two checkout requests for the same cart run one at a time. It creates a receipt, copies the items and their current prices onto it, deducts stock, and adds up the line totals. If any title has too few copies, MariaDB rolls back the whole sale, including any reorder it triggered.

## Administrator screens

| Screen | What happens |
| --- | --- |
| **Add/Edit Book** | Staff choose a publisher, enter the book details and reorder threshold, and list one or more authors. They set the opening stock when adding a book. Editing keeps its ISBN and stock level. The book and its author list are saved together. |
| **Publishers** | Staff can look up a publisher or add and edit its name, address, and phone. These records supply the publisher choices on the book form. |
| **Update stock** | Staff record a counter sale by entering an ISBN and the number of copies sold. The same transaction used at checkout deducts the copies and saves a receipt under the administrator’s account. |
| **Pending orders** | The list shows each open publisher order’s ID, ISBN, quantity, and date. Staff confirm an order when the shipment arrives. The database then adds those copies to stock. |
| **Order count** | Entering an ISBN gives the number of replenishment orders placed for that book, including pending and confirmed orders. |
| **Sales reports** | Staff choose a start and end date to see copies sold and sales value, including both dates. Two rankings show the five customers who spent the most in the last three months and the three best-selling titles in a chosen category by copies sold. Counter sales count toward sales and book rankings. Only customer accounts qualify for the spending ranking. |

### When the store orders more copies

A trigger rejects any update that would leave stock negative. Another places a pending order for 50 copies when stock moves from **above** the threshold to **below** it. For a threshold of 10, a drop from 11 to 9 places an order. A drop from 11 to 10 does not.

Delivery confirmation adds stock only when the order changes from Pending to Confirmed. Confirming the same delivery a second time therefore leaves the quantity unchanged.

## Setup and verification

Start Apache and MySQL in XAMPP. In phpMyAdmin, import [setup.sql](../queries/setup.sql) on a server with no existing `bookstore` database. Select `bookstore`, import [seed.sql](../queries/seed.sql), and open [the bookstore](http://localhost/bookstore/). The sample receipts use dates relative to the day of import.

### Catalog and reporting demo

Run these checks on the day you import the sample data. All demo accounts use the password **BookstoreDemo26!**.

1. **Check the opening figures.** Sign in as `demo_admin`. In **Sales reports**, set both dates to today. The four receipts total **13 copies** and **3,230.00**. The Science leaders are *Organic Chemistry Basics* (6 copies), *Cosmos Explained* (4), and *Introduction to Physics* (3).
2. **Check the three-month cutoff.** The top five are `demo_amina` (1,830.00), `demo_omar` (1,040.00), `demo_youssef` (950.00), `demo_laila` (675.00), and `demo_nour` (500.00). Nour’s purchase falls on the cutoff date. Sara ranks sixth. Karim’s older purchase falls outside the window.
3. **Try the catalog and accounts.** Search for **Laila Hassan** in **Science**. The Physics result credits both authors. *Modern Painting* has no stock. Add a two-author book and edit it. Register a new account and update its profile. Use `demo_sara` to try removal and logout with a two-title cart worth 740.00. Use `demo_amina` to see the earlier Physics price of 235.00.
4. **Buy the two Physics copies.** Sign in as `demo_customer`. **My orders** starts empty. Check out the two copies already in the cart for **500.00**, then open the new receipt. Today’s sales now total **15 copies** and **3,730.00**. Editing the catalog price later leaves the receipt at 500.00.
5. **Follow the delivery.** Physics stock falls from 11 to 9. As `demo_admin`, check that **Order count** for its ISBN rises from two to three. Confirm the new 50-copy order in **Pending orders**. Stock rises to **59** and stays there if you try to confirm it again.
6. **Record a counter sale.** Sell an available Science title in **Update stock**, then check its category figures and today’s totals. The sale counts toward both, and the customer ranking stays the same. Try selling more copies than are available. Stock and sales totals should stay where they were.

We also tested publisher entry and profile and password changes on a fresh database. When two checkout requests arrived for the same cart, the database recorded one receipt.

### References

Yousry Taha. *Order Processing System*. Database Systems project brief, Alexandria University, Fall 2026, pp. 1–5.

Yousry Taha. *Data Modeling Using the Entity Relationship Model*. Lectures 6–7, slides 19 and 23 (Chen notation and Employee ERD), and slides 32 and 34 (relational mapping).
