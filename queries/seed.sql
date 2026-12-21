USE bookstore;

-- Import once after setup.sql. All dates are relative to the day of import.
START TRANSACTION;


INSERT INTO Publisher (publisher_id, name, address, phone) VALUES
(1, 'Dar El Maaref',   'Cairo, Egypt',      '0223456789'),
(2, 'Nahdet Misr',     'Giza, Egypt',       '0233344455'),
(3, 'Oxford Press',    'Oxford, UK',        '+441865556767'),
(4, 'Dar Al Shorouk',  'Alexandria, Egypt', '0334455667');


INSERT INTO Book (isbn, title, publisher_id, publication_year, price, category, quantity, threshold) VALUES
('9780000000001', 'Introduction to Physics',   1, 2019, 250.00, 'Science',   11, 10), 
('9780000000002', 'Organic Chemistry Basics',  1, 2021, 320.00, 'Science',   40, 10),
('9780000000003', 'Cosmos Explained',          2, 2018, 180.00, 'Science',    8, 10), 
('9780000000004', 'History of Art',            2, 2017, 400.00, 'Art',       25,  5),
('9780000000005', 'Modern Painting',           3, 2020, 275.00, 'Art',        0,  5),
('9780000000006', 'Comparative Religions',     3, 2016, 150.00, 'Religion',  30,  8),
('9780000000007', 'Stories of the Prophets',   4, 2015, 120.00, 'Religion',   9,  8), 
('9780000000008', 'Ancient Egypt',             1, 2022, 300.00, 'History',   35, 10),
('9780000000009', 'World War II',              4, 2014, 350.00, 'History',   10, 10), 
('9780000000010', 'Atlas of the World',        2, 2023, 500.00, 'Geography', 15,  5),
('9780000000011', 'Marvel''s Avengers', 2, 2020, 450.00, 'Art', 20, 5);


INSERT INTO BookAuthor (isbn, author_name) VALUES
('9780000000001', 'Ahmed Samir'),
('9780000000001', 'Laila Hassan'),
('9780000000002', 'Omar Khaled'),
('9780000000003', 'Carl Sagan Jr.'),
('9780000000004', 'Mona Adel'),
('9780000000005', 'Mona Adel'),
('9780000000006', 'Yousef Nabil'),
('9780000000007', 'Hany Fathy'),
('9780000000008', 'Sara Mostafa'),
('9780000000009', 'Tarek Aly'),
('9780000000010', 'Nadia Farouk'),
('9780000000010', 'John Miller'),
('9780000000011', 'Stan Lee');


INSERT INTO PublisherOrder (isbn, order_quantity, order_date, status) VALUES
('9780000000001', 50, CURDATE() - INTERVAL 4 MONTH, 'Confirmed'),
('9780000000001', 50, CURDATE() - INTERVAL 1 MONTH, 'Confirmed'),
('9780000000003', 50, CURDATE() - INTERVAL 2 MONTH, 'Confirmed'),
('9780000000003', 50, CURDATE() - INTERVAL 10 DAY, 'Pending'),
('9780000000005', 50, CURDATE() - INTERVAL 6 DAY, 'Pending'),
('9780000000007', 50, CURDATE() - INTERVAL 3 MONTH, 'Confirmed'),
('9780000000010', 50, CURDATE() - INTERVAL 5 MONTH, 'Confirmed');

-- Demo logins use the same local-only password. Keep the stored value PHP-compatible.
SET @demo_password_hash = '$2y$10$SyLZHiq71rZNHAI/75F/luOnwT2fwOVhXDkzWg1FjlRqcL3owOtHq';

INSERT INTO UserAccount (user_id, username, password, first_name, last_name, email, phone, shipping_address, role) VALUES
(1, 'demo_admin',    @demo_password_hash, 'Demo',    'Admin',    'admin@example.test',    '5550101', '1 Demo Street', 'admin'),
(2, 'demo_amina',    @demo_password_hash, 'Amina',   'Hassan',   'amina@example.test',    '5550102', '2 Demo Street', 'customer'),
(3, 'demo_omar',     @demo_password_hash, 'Omar',    'Khaled',   'omar@example.test',     '5550103', '3 Demo Street', 'customer'),
(4, 'demo_laila',    @demo_password_hash, 'Laila',   'Nabil',    'laila@example.test',    '5550104', '4 Demo Street', 'customer'),
(5, 'demo_youssef',  @demo_password_hash, 'Youssef', 'Ali',      'youssef@example.test',  '5550105', '5 Demo Street', 'customer'),
(6, 'demo_nour',     @demo_password_hash, 'Nour',    'Samir',    'nour@example.test',     '5550106', '6 Demo Street', 'customer'),
(7, 'demo_sara',     @demo_password_hash, 'Sara',    'Mostafa',  'sara@example.test',     '5550107', '7 Demo Street', 'customer'),
(8, 'demo_karim',    @demo_password_hash, 'Karim',   'Adel',     'karim@example.test',    '5550108', '8 Demo Street', 'customer'),
(9, 'demo_customer', @demo_password_hash, 'Demo',    'Customer', 'customer@example.test', '5550109', '9 Demo Street', 'customer');

-- Four sales today populate the default date range, even on the first of the month.
-- Six customers qualify for the top five. Karim's older sale tests the cutoff.
INSERT INTO Receipt (receipt_id, user_id, receipt_date, total_price) VALUES
(1, 1, CURDATE(), 0),
(2, 2, CURDATE(), 0),
(3, 2, CURDATE() - INTERVAL 1 MONTH, 0),
(4, 3, CURDATE(), 0),
(5, 4, LAST_DAY(CURDATE() - INTERVAL 1 MONTH), 0),
(6, 5, CURDATE() - INTERVAL 35 DAY, 0),
(7, 6, CURDATE() - INTERVAL 3 MONTH, 0),
(8, 7, CURDATE(), 0),
(9, 8, CURDATE() - INTERVAL 4 MONTH, 0);

-- Receipt 1 is a counter sale. Receipt 2 includes a past price for Physics.
-- Book quantities above are current stock, so these historical sales do not deduct stock.
INSERT INTO ReceiptBooks (receipt_id, isbn, quantity, unit_price) VALUES
(1, '9780000000002', 2, 320.00),
(2, '9780000000001', 2, 235.00),
(2, '9780000000002', 3, 320.00),
(3, '9780000000004', 1, 400.00),
(4, '9780000000003', 4, 180.00),
(4, '9780000000002', 1, 320.00),
(5, '9780000000001', 1, 250.00),
(5, '9780000000005', 1, 275.00),
(5, '9780000000006', 1, 150.00),
(6, '9780000000008', 2, 300.00),
(6, '9780000000009', 1, 350.00),
(7, '9780000000010', 1, 500.00),
(8, '9780000000007', 1, 120.00),
(9, '9780000000011', 5, 450.00);

-- Derive the receipt totals from the same line prices used by the sales report.
UPDATE Receipt r JOIN (
    SELECT receipt_id, SUM(quantity * unit_price) AS total
    FROM ReceiptBooks
    WHERE receipt_id BETWEEN 1 AND 9
    GROUP BY receipt_id
) receipt_totals ON receipt_totals.receipt_id = r.receipt_id
SET r.total_price = receipt_totals.total;

-- One ready-to-checkout cart and one multi-title cart for remove/logout tests.
INSERT INTO CartItem (user_id, isbn, quantity) VALUES
(9, '9780000000001', 2),
(7, '9780000000007', 2),
(7, '9780000000010', 1);

SET @demo_password_hash = NULL;
COMMIT;
