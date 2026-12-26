USE bookstore;

INSERT INTO Publisher (publisher_id, name, address, phone) VALUES
(1, 'Dar Al Maaref', 'Cairo, Egypt', '0223456789'),
(2, 'Oxford Press', 'Oxford, UK', '441865556767');

INSERT INTO Book (isbn, title, publisher_id, publication_year, price, category, quantity, threshold) VALUES
('9780000000001', 'Intro to Physics', 1, 2020, 150.00, 'Science', 20, 5),
('9780000000002', 'Art History', 2, 2018, 200.00, 'Art', 10, 3),
('9780000000003', 'World Religions', 1, 2019, 120.00, 'Religion', 8, 3),
('9780000000004', 'Ancient Egypt', 2, 2021, 180.00, 'History', 15, 5),
('9780000000005', 'Atlas of the World', 1, 2022, 250.00, 'Geography', 5, 2);

INSERT INTO BookAuthor (isbn, author_name) VALUES
('9780000000001', 'John Miller'),
('9780000000001', 'Laila Farouk'),
('9780000000002', 'Anna Rossi'),
('9780000000003', 'Omar Khaled'),
('9780000000004', 'Mona Salem'),
('9780000000005', 'Peter Grant');

-- Temporary test users
INSERT INTO UserAccount (user_id, username, password, last_name, first_name, email, phone, shipping_address, role) VALUES
(1, 'ahmed', 'test123', 'Hassan', 'Ahmed', 'ahmed@mail.com', '01000000001', 'Alexandria', 'customer'),
(2, 'sara', 'test123', 'Ali', 'Sara', 'sara@mail.com', '01000000002', 'Cairo', 'customer'),
(3, 'admin', 'test123', 'Admin', 'Admin', 'admin@mail.com', '01000000003', 'Alexandria', 'admin');

-- Temporary test carts
INSERT INTO CartItem (user_id, isbn, quantity) VALUES
(1, '9780000000001', 2),
(1, '9780000000004', 1),
(2, '9780000000005', 6);