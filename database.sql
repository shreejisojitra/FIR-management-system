-- ============================================
-- FIR Management System - Database Schema
-- ============================================

CREATE DATABASE IF NOT EXISTS fir_management;
USE fir_management;

-- TABLE 1: users
CREATE TABLE users (
    user_id     INT AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(100) DEFAULT NULL,
    phone       VARCHAR(15)  NOT NULL UNIQUE,
    address     TEXT         DEFAULT NULL,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- TABLE 2: police_officers
CREATE TABLE police_officers (
    officer_id   INT AUTO_INCREMENT PRIMARY KEY,
    officer_name VARCHAR(100) NOT NULL,
    badge_number VARCHAR(20)  NOT NULL UNIQUE,
    station      VARCHAR(100) NOT NULL
);

-- TABLE 3: fir_reports
CREATE TABLE fir_reports (
    fir_id        INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT          NOT NULL,
    officer_id    INT          DEFAULT NULL,
    title         VARCHAR(200) NOT NULL,
    description   TEXT         NOT NULL,
    incident_date DATE         NOT NULL,
    location      VARCHAR(200) NOT NULL,
    status        ENUM('Filed','Investigating','Closed') DEFAULT 'Filed',
    filed_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_fir_user    FOREIGN KEY (user_id)    REFERENCES users(user_id)              ON DELETE CASCADE,
    CONSTRAINT fk_fir_officer FOREIGN KEY (officer_id) REFERENCES police_officers(officer_id) ON DELETE SET NULL
);

-- SAMPLE DATA
INSERT INTO users (full_name, email, phone, address) VALUES
('Rahul Sharma', 'rahul@example.com', '9876543210', '12 MG Road, Mumbai'),
('Priya Patel',  'priya@example.com', '9123456780', '45 Park Street, Delhi'),
('Amit Verma',   'amit@example.com',  '9988776655', '7 Lake View, Pune');

INSERT INTO police_officers (officer_name, badge_number, station) VALUES
('Inspector Desai',   'MH-101', 'Andheri Police Station'),
('Sub-Inspector Roy', 'DL-202', 'Connaught Place Station');

INSERT INTO fir_reports (user_id, officer_id, title, description, incident_date, location, status) VALUES
(1, 1,    'Mobile Phone Theft', 'My phone was snatched near the bus stop.',         '2024-06-01', 'Andheri Bus Stop, Mumbai', 'Investigating'),
(2, NULL, 'Vehicle Accident',   'A truck hit my car at the signal.',                '2024-06-05', 'India Gate, Delhi',        'Filed'),
(3, 2,    'House Break-in',     'Unknown persons broke into my house at midnight.', '2024-06-10', 'Lake View Colony, Pune',   'Closed'),
(1, NULL, 'Online Fraud',       'I was cheated of Rs 15,000 via fake UPI link.',    '2024-06-15', 'Online / Mumbai',          'Filed');
