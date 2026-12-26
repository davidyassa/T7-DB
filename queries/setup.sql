-- Fresh bookstore setup. Import this file once into a server without a bookstore database.

-- Database and tables
CREATE DATABASE bookstore;
USE bookstore;

CREATE TABLE Publisher (
    publisher_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    address VARCHAR(200) NOT NULL,
    phone VARCHAR(20) NOT NULL
);

CREATE TABLE Book (
    isbn VARCHAR(20) PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    publisher_id INT NOT NULL,
    publication_year INT NOT NULL,
    price DECIMAL(8,2) NOT NULL,
    category ENUM('Science', 'Art', 'Religion', 'History', 'Geography') NOT NULL,
    quantity INT NOT NULL,
    threshold INT NOT NULL,
    -- threshold hwa el minimum no. of books eli el store 3mlah ll ketab. Lw threshold 10, w hsal order khalah <10 hayhsl order ll restock
    FOREIGN KEY (publisher_id) REFERENCES Publisher(publisher_id) ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE BookAuthor (
    -- 'A book can have many authors' fola, yeb2a table ll author
    isbn VARCHAR(20),
    author_name VARCHAR(100),
    PRIMARY KEY (isbn, author_name),
    FOREIGN KEY (isbn) REFERENCES Book(isbn) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE PublisherOrder (
    -- da b2mana m2rthosh kwys, bs hawlt agm3 hagat
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    isbn VARCHAR(20) NOT NULL,
    order_quantity INT NOT NULL,
    order_date DATE NOT NULL,
    status ENUM('Pending', 'Confirmed') NOT NULL,
    FOREIGN KEY (isbn) REFERENCES Book(isbn) ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE UserAccount (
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

CREATE TABLE CartItem (
    user_id INT,
    isbn VARCHAR(20),
    quantity INT NOT NULL,
    PRIMARY KEY (user_id, isbn),
    FOREIGN KEY (user_id) REFERENCES UserAccount(user_id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (isbn) REFERENCES Book(isbn) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE Receipt (
    -- Da table feh el 'receipt' ll user
    receipt_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    receipt_date DATE NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES UserAccount(user_id) ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE ReceiptBooks (
    -- el ktob eli gwa el receipt
    receipt_id INT,
    isbn VARCHAR(20),
    quantity INT NOT NULL,
    unit_price DECIMAL(8,2) NOT NULL,
    PRIMARY KEY (receipt_id, isbn),
    FOREIGN KEY (receipt_id) REFERENCES Receipt(receipt_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (isbn) REFERENCES Book(isbn) ON DELETE RESTRICT ON UPDATE CASCADE
);

-- fe hagat zyada sena fel receiptbooks w receipt, l2eto taleb fel nos total w hagat kda
-- fa khalet l kol receipt el total price bt3o, w l kol ketab fel receipt el unit price. Lw ektshfna enena mst3mlnhmsh fel akher, DELETE

-- NOTE: Odam fel shoghl mhtagen n7dd lw fe conditions, w le 3mlna delete hayhsl eh w kda. Da base bs.

-- Account and cart constraints
-- user_id gets numbered automatically (needed for signup)
SET FOREIGN_KEY_CHECKS=0;
ALTER TABLE UserAccount MODIFY user_id INT NOT NULL AUTO_INCREMENT;
SET FOREIGN_KEY_CHECKS=1;
-- no two accounts with the same e-mail
ALTER TABLE UserAccount ADD UNIQUE (email);
-- cart quantity must be positive
ALTER TABLE CartItem ADD CHECK (quantity > 0);
-- cant make a publisher order w 0 or -ve order quantity
ALTER TABLE PublisherOrder ADD CHECK (order_quantity > 0);

-- Catalog constraints
-- Keep the original keys and foreign keys. These checks also cover direct SQL writes.
ALTER TABLE Book
    ADD CONSTRAINT book_isbn_not_blank CHECK (CHAR_LENGTH(TRIM(isbn)) > 0),
    ADD CONSTRAINT book_title_not_blank CHECK (CHAR_LENGTH(TRIM(title)) > 0),
    ADD CONSTRAINT book_year_valid CHECK (publication_year BETWEEN 1 AND 9999),
    ADD CONSTRAINT book_category_valid CHECK (category IN ('Science', 'Art', 'Religion', 'History', 'Geography')),
    ADD CONSTRAINT book_price_nonnegative CHECK (price >= 0),
    ADD CONSTRAINT book_quantity_nonnegative CHECK (quantity >= 0),
    ADD CONSTRAINT book_threshold_nonnegative CHECK (threshold >= 0);

-- The add/edit transaction also requires at least one author per book.
ALTER TABLE BookAuthor
    ADD CONSTRAINT book_author_not_blank CHECK (CHAR_LENGTH(TRIM(author_name)) > 0);

-- Checkout and inventory automation
DELIMITER $$

-- A NULL ISBN checks out the customer's cart. An ISBN records one counter sale.
CREATE PROCEDURE RecordSale(IN account_id INT, IN counter_isbn VARCHAR(20), IN copies_sold INT)
BEGIN
    DECLARE account_role VARCHAR(8);
    DECLARE sale_receipt_id INT;
    DECLARE item_count INT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- Serialize sales for one account and coordinate with cart updates.
    SELECT role INTO account_role FROM UserAccount WHERE user_id = account_id FOR UPDATE;
    IF account_role IS NULL
       OR (counter_isbn IS NULL AND account_role <> 'customer')
       OR (counter_isbn IS NOT NULL AND account_role <> 'admin') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'This account cannot record that sale';
    END IF;

    IF counter_isbn IS NOT NULL AND (copies_sold IS NULL OR copies_sold < 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Copies sold must be at least 1';
    END IF;

    INSERT INTO Receipt (user_id, receipt_date, total_price)
    VALUES (account_id, CURDATE(), 0);
    SET sale_receipt_id = LAST_INSERT_ID();

    -- Snapshot each quantity and price before updating stock.
    IF counter_isbn IS NULL THEN
        INSERT INTO ReceiptBooks (receipt_id, isbn, quantity, unit_price)
        SELECT sale_receipt_id, b.isbn, c.quantity, b.price
        FROM CartItem c JOIN Book b ON b.isbn = c.isbn
        WHERE c.user_id = account_id
        FOR UPDATE;
        SET item_count = ROW_COUNT();
        IF item_count = 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cart is empty';
        END IF;
    ELSE
        INSERT INTO ReceiptBooks (receipt_id, isbn, quantity, unit_price)
        SELECT sale_receipt_id, b.isbn, copies_sold, b.price
        FROM Book b WHERE b.isbn = counter_isbn
        FOR UPDATE;
        SET item_count = ROW_COUNT();
        IF item_count = 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No book with this ISBN';
        END IF;
    END IF;

    -- Deduct each line once. If a line lacks stock, undo the whole sale.
    UPDATE Book b JOIN ReceiptBooks rb ON rb.isbn = b.isbn
    SET b.quantity = b.quantity - rb.quantity
    WHERE rb.receipt_id = sale_receipt_id AND b.quantity >= rb.quantity;
    IF ROW_COUNT() <> item_count THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Not enough stock';
    END IF;

    UPDATE Receipt
    SET total_price = (SELECT SUM(quantity * unit_price) FROM ReceiptBooks
                       WHERE receipt_id = sale_receipt_id)
    WHERE receipt_id = sale_receipt_id;

    IF counter_isbn IS NULL THEN
        DELETE FROM CartItem WHERE user_id = account_id;
    END IF;

    COMMIT;
END$$

-- Keep the checkout page's existing entry point.
CREATE PROCEDURE Checkout(IN customer_id INT)
BEGIN
    CALL RecordSale(customer_id, NULL, NULL);
END$$

-- modify existing books
-- b,c)
create trigger checkstock before update on book for each row
begin
    if new.quantity<0 then
        signal sqlstate '45000' set message_text='Negative stock is rejected';
    end if;
end $$
-- Reorder only when stock moves from at or above to below the threshold.
CREATE TRIGGER reorderstock AFTER UPDATE ON Book FOR EACH ROW
BEGIN
    IF OLD.quantity >= NEW.threshold AND NEW.quantity < NEW.threshold THEN
        INSERT INTO PublisherOrder (isbn, order_quantity, order_date, status)
        VALUES (NEW.isbn, 50, CURDATE(), 'Pending');
    END IF;
END$$
-- confirm orders
create trigger confirmorders after update on publisherorder for each row
begin
    if old.status='Pending' and new.status='Confirmed' then
        update book set quantity=quantity+new.order_quantity where isbn=new.isbn;
    end if;
end $$

DELIMITER ;