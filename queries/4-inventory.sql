USE bookstore;
-- modify existing books
-- b,c)
delimiter $$
drop trigger if exists checkstock$$
create trigger checkstock before update on book for each row
begin
    if new.quantity<0 then 
        signal sqlstate '45000' set message_text='Negative stock is rejected';
    end if;
end $$
delimiter ;
-- place orders on books
delimiter $$
drop trigger if exists reorderstock$$
create trigger reorderstock after update on book for each row -- lazem n5ly el order_id f publisherorder autoincrement 34an mtdrb4 menna
begin
    if old.quantity>=new.threshold and new.quantity<new.threshold then
        insert into publisherorder(isbn,order_quantity,order_date,status) values(old.isbn,50,curdate(),'Pending');
    end if;
end $$
delimiter ;
-- confirm orders
delimiter $$
drop trigger if exists confirmorders$$
create trigger confirmorders after update on publisherorder for each row
begin 
    if old.status='Pending' and new.status='Confirmed' then
        update book set quantity=quantity+new.order_quantity where isbn=new.isbn;
    end if;
end $$
delimiter ;
-- system reports
-- d)how many orders 4 a particular book (isbn)
-- select count(order_id) as times_ordered from publisherorder where isbn=?; -- el mfrood el ? dih el input ml admin m3rf4 hn implement dah ezay
-- 7atteina el line elly fo2 dahfl php :P
-- e)pending orders from publisher order showing orderid isbn orderquant orderdate 
-- select order_id, isbn, order_quantity, order_date from publisherorder where status='Pending';
-- 7atteina dah kman fl php :p