# Online Bookstore Order Processing System

A PHP and MariaDB project for Database Systems, Fall 2026, at Alexandria University. Customers browse and purchase books. Administrators manage the catalog, record counter sales, replenish stock, and run reports.

- [Final project report (PDF)](output/pdf/Bookstore_Project_Report.pdf)
- [Relational schema, ERD, screen logic, and team contributions](docs/project-report.md)

## Features

- **Catalog:** Search by ISBN, title, author, category, publisher, publication year, or price. Administrators add and edit books and their author lists.
- **Customer accounts:** Register, sign in, edit profile details and passwords, manage the cart, check out, and view order history. Logout clears the cart.
- **Sales and inventory:** Checkout and counter sales share one receipt and stock transaction. A drop from above the stock threshold to below it creates a 50-copy publisher order. Confirming delivery adds the quantity once.
- **Reports:** Sales totals by date range, top five customers over the last three months, top three books in a category, replenishment count by ISBN, and pending publisher orders.

## Testing locally with XAMPP

- Put the project in `htdocs/bookstore/` and start **Apache** and **MySQL**.
- In [phpMyAdmin](http://localhost/phpmyadmin/), import [setup.sql](queries/setup.sql), then select `bookstore` and import [seed.sql](queries/seed.sql).
- Open the [bookstore](http://localhost/bookstore/) and sign in as `demo_admin` for reports or `demo_customer` for the preloaded checkout. Both use `BookstoreDemo26!`.
- Follow the [demo checklist](docs/project-report.md#catalog-and-reporting-demo) for expected report totals and inventory changes.
- For an existing database from before the counter-sale update, import [upgrade-sales.sql](queries/upgrade-sales.sql) to install the shared sale procedure and updated restock trigger.
