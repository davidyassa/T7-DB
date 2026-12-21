-- Apply to an existing bookstore database. Keep these definitions in sync with setup.sql.
USE bookstore;

DELIMITER $$

DROP PROCEDURE IF EXISTS Checkout$$
DROP PROCEDURE IF EXISTS RecordSale$$
DROP TRIGGER IF EXISTS reorderstock$$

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

-- Reorder only when stock moves from strictly above to below the threshold.
CREATE TRIGGER reorderstock AFTER UPDATE ON Book FOR EACH ROW
BEGIN
    IF OLD.quantity > NEW.threshold AND NEW.quantity < NEW.threshold THEN
        INSERT INTO PublisherOrder (isbn, order_quantity, order_date, status)
        VALUES (NEW.isbn, 50, CURDATE(), 'Pending');
    END IF;
END$$

DELIMITER ;
