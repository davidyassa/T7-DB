USE bookstore;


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
('9780000000005', 'Modern Painting',           3, 2020, 275.00, 'Art',        4,  5), 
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
('9780000000001', 50, '2026-08-15', 'Confirmed'),
('9780000000001', 50, '2026-11-02', 'Confirmed'),
('9780000000003', 50, '2026-10-01', 'Confirmed'),
('9780000000003', 50, '2026-12-10', 'Pending'),
('9780000000005', 50, '2026-12-14', 'Pending'),
('9780000000007', 50, '2026-09-20', 'Confirmed'),
('9780000000010', 50, '2026-07-05', 'Confirmed');