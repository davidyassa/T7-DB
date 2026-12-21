CREATE DATABASE IF NOT EXISTS bookstore;
USE bookstore;

CREATE TABLE IF NOT EXISTS Publisher (
    publisher_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    address VARCHAR(200) NOT NULL,
    phone VARCHAR(20) NOT NULL
);

CREATE TABLE IF NOT EXISTS Book (
    isbn VARCHAR(20) PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    publisher_id INT NOT NULL,
    publication_year INT NOT NULL,
    price DECIMAL(8,2) NOT NULL,
    category ENUM('Science', 'Art', 'Religion', 'History', 'Geography') NOT NULL,
    quantity INT NOT NULL,
    threshold INT NOT NULL, 
    -- threshold hwa el minimum no. of books eli el store 3mlah ll ketab. Lw threshold 10, w hsal order khalah <10 hayhsl order ll restock
    FOREIGN KEY (publisher_id) REFERENCES Publisher(publisher_id)
);

CREATE TABLE IF NOT EXISTS BookAuthor (
    -- 'A book can have many authors' fola, yeb2a table ll author
    isbn VARCHAR(20),
    author_name VARCHAR(100),
    PRIMARY KEY (isbn, author_name),
    FOREIGN KEY (isbn) REFERENCES Book(isbn)
);

CREATE TABLE IF NOT EXISTS PublisherOrder (
    -- da b2mana m2rthosh kwys, bs hawlt agm3 hagat
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    isbn VARCHAR(20) NOT NULL,
    order_quantity INT NOT NULL,
    order_date DATE NOT NULL,
    status ENUM('Pending', 'Confirmed') NOT NULL,
    FOREIGN KEY (isbn) REFERENCES Book(isbn)
);

CREATE TABLE IF NOT EXISTS UserAccount (
    -- f part 2 mktob kol da. w el role han7tago fel nos
    user_id INT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    email VARCHAR(200) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    shipping_address VARCHAR(200) NOT NULL,
    role ENUM('admin', 'customer') NOT NULL
);

CREATE TABLE IF NOT EXISTS CartItem (
    user_id INT,
    isbn VARCHAR(20),
    quantity INT NOT NULL,
    PRIMARY KEY (user_id, isbn),
    FOREIGN KEY (user_id) REFERENCES UserAccount(user_id),
    FOREIGN KEY (isbn) REFERENCES Book(isbn)
);

CREATE TABLE IF NOT EXISTS Receipt (
    -- Da table feh el 'receipt' ll user
    receipt_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    receipt_date DATE NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES UserAccount(user_id)
);

CREATE TABLE IF NOT EXISTS ReceiptBooks (
    -- el ktob eli gwa el receipt
    receipt_id INT,
    isbn VARCHAR(20),
    quantity INT NOT NULL,
    unit_price DECIMAL(8,2) NOT NULL,
    PRIMARY KEY (receipt_id, isbn),
    FOREIGN KEY (receipt_id) REFERENCES Receipt(receipt_id),
    FOREIGN KEY (isbn) REFERENCES Book(isbn)
);

-- fe hagat zyada sena fel receiptbooks w receipt, l2eto taleb fel nos total w hagat kda
-- fa khalet l kol receipt el total price bt3o, w l kol ketab fel receipt el unit price. Lw ektshfna enena mst3mlnhmsh fel akher, DELETE

-- NOTE: Odam fel shoghl mhtagen n7dd lw fe conditions, w le 3mlna delete hayhsl eh w kda. Da base bs.