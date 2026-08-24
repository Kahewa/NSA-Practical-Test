-- NSA Employee Management System - schema + seed data
-- Run this once against your database (local Laragon or your online host).

CREATE TABLE IF NOT EXISTS departments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL UNIQUE,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS employees (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    first_name    VARCHAR(60)  NOT NULL,
    last_name     VARCHAR(60)  NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    phone         VARCHAR(30)  DEFAULT NULL,
    job_title     VARCHAR(100) DEFAULT NULL,
    department_id INT          DEFAULT NULL,
    status        ENUM('active','on_leave','terminated') NOT NULL DEFAULT 'active',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_employee_department
        FOREIGN KEY (department_id) REFERENCES departments(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_employees_status (status),
    INDEX idx_employees_department (department_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO departments (id, name) VALUES
    (1, 'Human Resources'),
    (2, 'Finance'),
    (3, 'Information Technology'),
    (4, 'Operations'),
    (5, 'Marketing');

INSERT IGNORE INTO employees
    (first_name, last_name, email, phone, job_title, department_id, status) VALUES
    ('Tendai',  'Moyo',    'tendai.moyo@nsa.na',    '+264 81 100 0001', 'HR Officer', 1, 'active'),
    ('Talo',  'Mekenzi',    'talo.mekenzi@nsa.na',    '+264 81 100 0002', 'HR Officer', 1, 'on_leave'),
    ('Liam',    'Payne', 'liam.payne@nsa.na',   '+264 81 100 0003', 'Accountant',  2, 'active'),
    ('Rudo',    'Chikafu', 'rudo.chikafu@nsa.na',   '+264 81 100 0002', 'Accountant',        2, 'active'),
    ('Farai',   'Ndlovu',  'farai.ndlovu@nsa.na',   '+264 81 100 0003', 'Software Engineer', 3, 'active'),
    ('Nyasha',  'Banda',   'nyasha.banda@nsa.na',   '+264 81 100 0004', 'Systems Analyst',   3, 'on_leave'),
    ('Kudzai',  'Sibanda', 'kudzai.sibanda@nsa.na', '+264 81 100 0005', 'Operations Lead',   4, 'active'),
    ('Chipo',   'Dube',    'chipo.dube@nsa.na',     '+264 81 100 0006', 'Marketing Officer', 5, 'active');
