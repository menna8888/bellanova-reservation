CREATE DATABASE IF NOT EXISTS BellaNova;
USE BellaNova;

-- Customers table to store customer information
CREATE TABLE IF NOT EXISTS customers (
    customer_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100) NOT NULL,
    customer_phone VARCHAR(11) NOT NULL UNIQUE,
    customer_address VARCHAR(255) NOT NULL
);

-- Restaurant tables info with capacity and current status
CREATE TABLE IF NOT EXISTS restaurant_tables (
    table_id INT AUTO_INCREMENT PRIMARY KEY,
    capacity INT NOT NULL,
    tables_status VARCHAR(20) DEFAULT 'Available'
);

-- Reservations table linking customers to tables with reservation time and status
CREATE TABLE IF NOT EXISTS reservations (
    res_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    table_id INT NOT NULL,
    res_date DATE NOT NULL,
    res_time TIME NOT NULL,
    res_status VARCHAR(20) DEFAULT 'Active', -- Reservation status (Active, Completed, Cancelled)
    FOREIGN KEY (customer_id) REFERENCES customers(customer_id),
    FOREIGN KEY (table_id) REFERENCES restaurant_tables(table_id)
);


DELIMITER //

-- Trigger: Before inserting a reservation, check if table is already reserved and update status
DROP TRIGGER IF EXISTS before_reservation_insert;
//
CREATE TRIGGER before_reservation_insert
BEFORE INSERT ON reservations
FOR EACH ROW
BEGIN
    -- Check if table exists and is available
    IF NOT EXISTS (
        SELECT 1 FROM restaurant_tables
        WHERE table_id = NEW.table_id
    ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Table does not exist.';
    END IF;

    IF EXISTS (
        SELECT 1 FROM restaurant_tables
        WHERE table_id = NEW.table_id
        AND tables_status = 'Reserved'
    ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Table is already reserved.';
    END IF;

    -- reserve table
    UPDATE restaurant_tables
    SET tables_status = 'Reserved'
    WHERE table_id = NEW.table_id;
END;
//

-- Trigger: After updating reservation, if status changed to Completed or Cancelled, free the table
DROP TRIGGER IF EXISTS after_reservation_update;
//
CREATE TRIGGER after_reservation_update
AFTER UPDATE ON reservations
FOR EACH ROW
BEGIN
    IF NEW.res_status IN ('Completed', 'Cancelled') THEN
        UPDATE restaurant_tables
        SET tables_status = 'Available'
        WHERE table_id = NEW.table_id;
    END IF;
END;
//

-- Trigger: After deleting a reservation, free the table

DROP TRIGGER IF EXISTS after_reservation_delete;
//
CREATE TRIGGER after_reservation_delete
AFTER DELETE ON reservations
FOR EACH ROW
BEGIN
    UPDATE restaurant_tables
    SET tables_status = 'Available'
    WHERE table_id = OLD.table_id;
END;
//

DELIMITER ;