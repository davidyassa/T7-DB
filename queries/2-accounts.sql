USE bookstore;
-- user_id gets numbered automatically (needed for signup)
SET FOREIGN_KEY_CHECKS=0;
ALTER TABLE UserAccount MODIFY user_id INT NOT NULL AUTO_INCREMENT;
SET FOREIGN_KEY_CHECKS=1;
-- no two accounts with the same e-mail
ALTER TABLE UserAccount ADD UNIQUE (email);
-- cart quantity must be positive
ALTER TABLE CartItem ADD CHECK (quantity > 0);
-- set admin user's role
USE bookstore;
UPDATE UserAccount SET role='admin' WHERE username='admin';

