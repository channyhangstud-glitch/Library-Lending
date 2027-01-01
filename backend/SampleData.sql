/* Made-up sample data for Library Lending Management.
   Stops without changing anything if any table already has rows. */
USE [Library Lending Management];
GO
SET NOCOUNT ON;
SET XACT_ABORT ON;

IF EXISTS (SELECT 1 FROM sys.partitions p JOIN sys.tables t ON t.object_id = p.object_id
           WHERE p.index_id IN (0,1) AND p.rows > 0 AND t.name <> 'sysdiagrams')
    THROW 50001, 'Some tables already contain data. Nothing was added.', 1;

BEGIN TRANSACTION;

SET IDENTITY_INSERT dbo.PUBLISHERS ON;
INSERT dbo.PUBLISHERS (publisher_id, publisher_name, address, phone) VALUES
(1, 'Riverbend Press',      '12 River Street',   '555-0101'),
(2, 'Blue Lantern Books',   '48 Market Road',    '555-0102'),
(3, 'Northfield Academic',  '7 College Avenue',  '555-0103');
SET IDENTITY_INSERT dbo.PUBLISHERS OFF;

SET IDENTITY_INSERT dbo.AUTHORS ON;
INSERT dbo.AUTHORS (author_id, full_name, biography) VALUES
(1, 'Clara Whitmore', 'Writes mystery novels set in small towns.'),
(2, 'Daniel Osei',    'Teacher and author of computing textbooks.'),
(3, 'Mei Tanaka',     'Writes illustrated stories for children.'),
(4, 'Lucas Ferreira', 'Historian interested in trade and travel.'),
(5, 'Hannah Brandt',  NULL);
SET IDENTITY_INSERT dbo.AUTHORS OFF;

SET IDENTITY_INSERT dbo.CATEGORIES ON;
INSERT dbo.CATEGORIES (category_id, category_name) VALUES
(1, 'Fiction'), (2, 'Mystery'), (3, 'Technology'), (4, 'History'), (5, 'Children');
SET IDENTITY_INSERT dbo.CATEGORIES OFF;

SET IDENTITY_INSERT dbo.BOOKS ON;
INSERT dbo.BOOKS (book_id, isbn, title, publication_year, publisher_id) VALUES
(1, 'SAMPLE-0001', 'The Clockmaker''s Secret',    2018, 1),
(2, 'SAMPLE-0002', 'Shadows on Harbor Lane',      2021, 1),
(3, 'SAMPLE-0003', 'Databases for Beginners',     2022, 3),
(4, 'SAMPLE-0004', 'Programming Step by Step',    2020, 3),
(5, 'SAMPLE-0005', 'The Little Paper Boat',       2019, 2),
(6, 'SAMPLE-0006', 'Roads of Silk and Salt',      2015, 3),
(7, 'SAMPLE-0007', 'The Moon Rabbit''s Garden',   2023, 2),
(8, 'SAMPLE-0008', 'A Short History of Maps',     2017, 2);
SET IDENTITY_INSERT dbo.BOOKS OFF;

INSERT dbo.BOOK_AUTHORS (book_id, author_id) VALUES
(1,1),(2,1),(3,2),(3,5),(4,2),(5,3),(6,4),(7,3),(8,4),(8,5);

INSERT dbo.BOOK_CATEGORIES (book_id, category_id) VALUES
(1,1),(1,2),(2,1),(2,2),(3,3),(4,3),(5,1),(5,5),(6,4),(7,5),(8,4);

SET IDENTITY_INSERT dbo.ROLES ON;
INSERT dbo.ROLES (role_id, role_name, description) VALUES
(1, 'Administrator', 'Full access to the system'),
(2, 'Librarian',     'Manages books and loans'),
(3, 'Member',        'Can view the catalog');
SET IDENTITY_INSERT dbo.ROLES OFF;

SET IDENTITY_INSERT dbo.PERMISSIONS ON;
INSERT dbo.PERMISSIONS (permission_id, permission_key, description) VALUES
(1, 'catalog.view',   'View books'),
(2, 'catalog.edit',   'Add and change books'),
(3, 'loans.manage',   'Issue and return books'),
(4, 'members.manage', 'Add and change members'),
(5, 'users.manage',   'Add and change user accounts');
SET IDENTITY_INSERT dbo.PERMISSIONS OFF;

INSERT dbo.ROLE_PERMISSIONS (role_id, permission_id) VALUES
(1,1),(1,2),(1,3),(1,4),(1,5),(2,1),(2,2),(2,3),(2,4),(3,1);

/* password_hash is a placeholder, not a usable password */
SET IDENTITY_INSERT dbo.USERS ON;
INSERT dbo.USERS (user_id, role_id, username, email, password_hash, is_active) VALUES
(1, 1, 'admin',       'admin@example.com',       'SAMPLE_NOT_A_REAL_HASH', 1),
(2, 2, 'librarian1',  'librarian1@example.com',  'SAMPLE_NOT_A_REAL_HASH', 1),
(3, 2, 'librarian2',  'librarian2@example.com',  'SAMPLE_NOT_A_REAL_HASH', 1),
(4, 3, 'anna.reed',   'anna.reed@example.com',   'SAMPLE_NOT_A_REAL_HASH', 1),
(5, 3, 'ben.carter',  'ben.carter@example.com',  'SAMPLE_NOT_A_REAL_HASH', 1),
(6, 3, 'chen.li',     'chen.li@example.com',     'SAMPLE_NOT_A_REAL_HASH', 1),
(7, 3, 'dara.moss',   'dara.moss@example.com',   'SAMPLE_NOT_A_REAL_HASH', 1),
(8, 3, 'elena.cruz',  'elena.cruz@example.com',  'SAMPLE_NOT_A_REAL_HASH', 0);
SET IDENTITY_INSERT dbo.USERS OFF;

SET IDENTITY_INSERT dbo.MEMBERS ON;
INSERT dbo.MEMBERS (member_id, user_id, full_name, email, phone, member_type, status) VALUES
(1, 4, 'Anna Reed',  'anna.reed@example.com',  '555-0111', 'Student', 'Active'),
(2, 5, 'Ben Carter', 'ben.carter@example.com', '555-0112', 'Student', 'Active'),
(3, 6, 'Chen Li',    'chen.li@example.com',    '555-0113', 'Teacher', 'Active'),
(4, 7, 'Dara Moss',  'dara.moss@example.com',  '555-0114', 'Public',  'Active'),
(5, 8, 'Elena Cruz', 'elena.cruz@example.com', '555-0115', 'Public',  'Inactive');
SET IDENTITY_INSERT dbo.MEMBERS OFF;

SET IDENTITY_INSERT dbo.BOOK_COPIES ON;
INSERT dbo.BOOK_COPIES (copy_id, book_id, barcode, shelf_location, status) VALUES
(1,  1, 'BC-0001', 'A1', 'On Loan'),
(2,  1, 'BC-0002', 'A1', 'Available'),
(3,  2, 'BC-0003', 'A2', 'Available'),
(4,  3, 'BC-0004', 'B1', 'On Loan'),
(5,  3, 'BC-0005', 'B1', 'Available'),
(6,  4, 'BC-0006', 'B2', 'On Loan'),
(7,  5, 'BC-0007', 'C1', 'Available'),
(8,  6, 'BC-0008', 'D1', 'Available'),
(9,  7, 'BC-0009', 'C2', 'On Loan'),
(10, 8, 'BC-0010', 'D2', 'Available');
SET IDENTITY_INSERT dbo.BOOK_COPIES OFF;

SET IDENTITY_INSERT dbo.LOANS ON;
INSERT dbo.LOANS (loan_id, copy_id, member_id, processed_by_user_id, issue_date, due_date, return_date, loan_status) VALUES
(1, 3, 1, 2, '20261102', '20261116', '20261114', 'Returned'),
(2, 8, 3, 2, '20261110', '20261124', '20261127', 'Returned'),
(3, 7, 5, 3, '20261116', '20261130', '20261125', 'Returned'),
(4, 6, 2, 3, '20261201', '20261215', NULL,       'Overdue'),
(5, 1, 1, 2, '20261218', '20270101', NULL,       'Borrowed'),
(6, 4, 3, 3, '20261221', '20270104', NULL,       'Borrowed'),
(7, 9, 4, 2, '20261223', '20270106', NULL,       'Borrowed');
SET IDENTITY_INSERT dbo.LOANS OFF;

COMMIT TRANSACTION;
GO
