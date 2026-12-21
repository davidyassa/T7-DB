USE bookstore;

DELIMITER // -- hena bs bnghyr el end of command, 3shan el semi-colon mt3mlsh trigger l ay haga gowa el code

CREATE PROCEDURE Checkout(IN customer_id INT) -- t3ref el function 3ady
BEGIN
    DECLARE new_receipt_id INT;
    DECLARE cart_total_price DECIMAL(10,2);

    -- error case, ROLL BACK!
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- Hal cart empty?
    IF (SELECT COUNT(*) FROM CartItem WHERE user_id = customer_id) = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cart is empty';
    END IF;


    -- abl ay haga, lw mfish aslan kemeya kefaya, ERROR!
    IF EXISTS (
        SELECT * FROM CartItem
        JOIN Book ON CartItem.isbn = Book.isbn
        WHERE CartItem.user_id = customer_id
        AND CartItem.quantity > Book.quantity
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Not enough stock';
    END IF;

    -- el total price
    SELECT SUM(CartItem.quantity * Book.price) INTO cart_total_price
    FROM CartItem
    JOIN Book ON CartItem.isbn = Book.isbn
    WHERE CartItem.user_id = customer_id;

    -- N3ml el receipt
    INSERT INTO Receipt (user_id, receipt_date, total_price)
    VALUES (customer_id, CURDATE(), cart_total_price);

    SET new_receipt_id = LAST_INSERT_ID(); -- el receipt id AUTO INCREMENT, fahna 3yzeno fa bn2olo hat akher haga dkhltha

    -- El cart books ll receipt
    INSERT INTO ReceiptBooks (receipt_id, isbn, quantity, unit_price)
    SELECT new_receipt_id, CartItem.isbn, CartItem.quantity, Book.price
    FROM CartItem
    JOIN Book ON CartItem.isbn = Book.isbn
    WHERE CartItem.user_id = customer_id;

    -- Nn2as 3adad el books
    UPDATE Book
    JOIN CartItem ON Book.isbn = CartItem.isbn
    SET Book.quantity = Book.quantity - CartItem.quantity
    WHERE CartItem.user_id = customer_id;

    -- Empty el cart
    DELETE FROM CartItem WHERE user_id = customer_id;

    COMMIT; -- abl ma nwsl l de, MFISH AY HAGA KANT SAVED! 3shan lw hsl error fel nos, may2srsh 3ala 3adad el ktob aw ay haga
END // -- shokran, khlsna el // ka end of command

DELIMITER ; -- nerg3ha tane ll semicolon