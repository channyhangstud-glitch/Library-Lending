/* Library Lending Management - SQL Server schema (13 tables)
   Fails without changing anything if the database already exists. */
USE master;
GO
CREATE DATABASE [Library Lending Management];
GO
USE [Library Lending Management];
GO
SET ANSI_NULLS ON;
SET QUOTED_IDENTIFIER ON;
SET XACT_ABORT ON;
GO

BEGIN TRANSACTION;

/* ---------- Catalog zone ---------- */
CREATE TABLE dbo.PUBLISHERS (
    publisher_id     INT IDENTITY(1,1) NOT NULL,
    publisher_name   VARCHAR(150) NOT NULL,
    address          VARCHAR(255) NULL,
    phone            VARCHAR(20)  NULL,
    CONSTRAINT PK_PUBLISHERS PRIMARY KEY (publisher_id)
);

CREATE TABLE dbo.AUTHORS (
    author_id        INT IDENTITY(1,1) NOT NULL,
    full_name        VARCHAR(150) NOT NULL,
    biography        VARCHAR(MAX) NULL,          -- TEXT in the diagram (TEXT is deprecated)
    CONSTRAINT PK_AUTHORS PRIMARY KEY (author_id)
);

CREATE TABLE dbo.CATEGORIES (
    category_id      INT IDENTITY(1,1) NOT NULL,
    category_name    VARCHAR(100) NOT NULL,
    CONSTRAINT PK_CATEGORIES PRIMARY KEY (category_id)
);

CREATE TABLE dbo.BOOKS (
    book_id          INT IDENTITY(1,1) NOT NULL,
    isbn             VARCHAR(20)  NOT NULL,
    title            VARCHAR(255) NOT NULL,
    publication_year INT NULL,
    publisher_id     INT NOT NULL,
    CONSTRAINT PK_BOOKS PRIMARY KEY (book_id),
    CONSTRAINT UQ_BOOKS_isbn UNIQUE (isbn),
    CONSTRAINT FK_BOOKS_PUBLISHERS FOREIGN KEY (publisher_id) REFERENCES dbo.PUBLISHERS (publisher_id)
);

CREATE TABLE dbo.BOOK_AUTHORS (
    book_id          INT NOT NULL,
    author_id        INT NOT NULL,
    CONSTRAINT PK_BOOK_AUTHORS PRIMARY KEY (book_id, author_id),
    CONSTRAINT FK_BOOK_AUTHORS_BOOKS   FOREIGN KEY (book_id)   REFERENCES dbo.BOOKS (book_id),
    CONSTRAINT FK_BOOK_AUTHORS_AUTHORS FOREIGN KEY (author_id) REFERENCES dbo.AUTHORS (author_id)
);

CREATE TABLE dbo.BOOK_CATEGORIES (
    book_id          INT NOT NULL,
    category_id      INT NOT NULL,
    CONSTRAINT PK_BOOK_CATEGORIES PRIMARY KEY (book_id, category_id),
    CONSTRAINT FK_BOOK_CATEGORIES_BOOKS      FOREIGN KEY (book_id)     REFERENCES dbo.BOOKS (book_id),
    CONSTRAINT FK_BOOK_CATEGORIES_CATEGORIES FOREIGN KEY (category_id) REFERENCES dbo.CATEGORIES (category_id)
);

/* ---------- Security & RBAC zone ---------- */
CREATE TABLE dbo.ROLES (
    role_id          INT IDENTITY(1,1) NOT NULL,
    role_name        VARCHAR(50)  NOT NULL,
    description      VARCHAR(255) NULL,
    CONSTRAINT PK_ROLES PRIMARY KEY (role_id),
    CONSTRAINT UQ_ROLES_role_name UNIQUE (role_name)
);

CREATE TABLE dbo.PERMISSIONS (
    permission_id    INT IDENTITY(1,1) NOT NULL,
    permission_key   VARCHAR(100) NOT NULL,
    description      VARCHAR(255) NULL,
    CONSTRAINT PK_PERMISSIONS PRIMARY KEY (permission_id),
    CONSTRAINT UQ_PERMISSIONS_permission_key UNIQUE (permission_key)
);

CREATE TABLE dbo.ROLE_PERMISSIONS (
    role_id          INT NOT NULL,
    permission_id    INT NOT NULL,
    CONSTRAINT PK_ROLE_PERMISSIONS PRIMARY KEY (role_id, permission_id),
    CONSTRAINT FK_ROLE_PERMISSIONS_ROLES       FOREIGN KEY (role_id)       REFERENCES dbo.ROLES (role_id),
    CONSTRAINT FK_ROLE_PERMISSIONS_PERMISSIONS FOREIGN KEY (permission_id) REFERENCES dbo.PERMISSIONS (permission_id)
);

CREATE TABLE dbo.USERS (
    user_id          INT IDENTITY(1,1) NOT NULL,
    role_id          INT NOT NULL,
    username         VARCHAR(50)  NOT NULL,
    email            VARCHAR(100) NOT NULL,
    password_hash    VARCHAR(255) NOT NULL,
    is_active        BIT NOT NULL CONSTRAINT DF_USERS_is_active DEFAULT (1),   -- BOOLEAN in the diagram
    CONSTRAINT PK_USERS PRIMARY KEY (user_id),
    CONSTRAINT UQ_USERS_username UNIQUE (username),
    CONSTRAINT FK_USERS_ROLES FOREIGN KEY (role_id) REFERENCES dbo.ROLES (role_id)
);

/* ---------- Members zone ---------- */
CREATE TABLE dbo.MEMBERS (
    member_id        INT IDENTITY(1,1) NOT NULL,
    user_id          INT NOT NULL,
    full_name        VARCHAR(150) NOT NULL,
    email            VARCHAR(100) NULL,
    phone            VARCHAR(20)  NULL,
    member_type      VARCHAR(20)  NOT NULL,
    status           VARCHAR(20)  NOT NULL,
    CONSTRAINT PK_MEMBERS PRIMARY KEY (member_id),
    CONSTRAINT FK_MEMBERS_USERS FOREIGN KEY (user_id) REFERENCES dbo.USERS (user_id)
);

/* ---------- Inventory & lending zone ---------- */
CREATE TABLE dbo.BOOK_COPIES (
    copy_id          INT IDENTITY(1,1) NOT NULL,
    book_id          INT NOT NULL,
    barcode          VARCHAR(50) NOT NULL,
    shelf_location   VARCHAR(50) NULL,
    status           VARCHAR(20) NOT NULL,
    CONSTRAINT PK_BOOK_COPIES PRIMARY KEY (copy_id),
    CONSTRAINT UQ_BOOK_COPIES_barcode UNIQUE (barcode),
    CONSTRAINT FK_BOOK_COPIES_BOOKS FOREIGN KEY (book_id) REFERENCES dbo.BOOKS (book_id)
);

CREATE TABLE dbo.LOANS (
    loan_id              INT IDENTITY(1,1) NOT NULL,
    copy_id              INT NOT NULL,
    member_id            INT NOT NULL,
    processed_by_user_id INT NOT NULL,
    issue_date           DATE NOT NULL,
    due_date             DATE NOT NULL,
    return_date          DATE NULL,              -- NULL until the book is returned
    loan_status          VARCHAR(20) NOT NULL,
    CONSTRAINT PK_LOANS PRIMARY KEY (loan_id),
    CONSTRAINT FK_LOANS_BOOK_COPIES FOREIGN KEY (copy_id)              REFERENCES dbo.BOOK_COPIES (copy_id),
    CONSTRAINT FK_LOANS_MEMBERS     FOREIGN KEY (member_id)            REFERENCES dbo.MEMBERS (member_id),
    CONSTRAINT FK_LOANS_USERS       FOREIGN KEY (processed_by_user_id) REFERENCES dbo.USERS (user_id)
);

COMMIT TRANSACTION;
GO
