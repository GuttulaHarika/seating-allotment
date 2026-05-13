-- Create the database
CREATE DATABASE IF NOT EXISTS admin_kmce;

-- Use the database
USE admin_kmce;

-- Create admin_table
CREATE TABLE IF NOT EXISTS admin_table (
    userid VARCHAR(50) UNIQUE NOT NULL,
    pwd VARCHAR(255) NOT NULL
);

-- Create rooms table
CREATE TABLE IF NOT EXISTS rooms (
    room_number VARCHAR(20) UNIQUE NOT NULL,
    floor VARCHAR(20) NOT NULL,
    student_capacity INT NOT NULL DEFAULT 40,
    current_students INT NOT NULL DEFAULT 0,
    CONSTRAINT check_student_capacity CHECK (current_students >= 0 AND current_students <= student_capacity)
);

-- Create teacher_data table
CREATE TABLE IF NOT EXISTS teacher_data (
    teacher_name VARCHAR(100) NOT NULL,
    teacher_id VARCHAR(50) UNIQUE NOT NULL,
    floor VARCHAR(20) NOT NULL,
    room_num VARCHAR(20) UNIQUE NOT NULL,
    FOREIGN KEY (room_num) REFERENCES rooms(room_number)
);

-- Create student_assignments table
CREATE TABLE IF NOT EXISTS student_assignments (
    student_id VARCHAR(50) UNIQUE NOT NULL,
    class VARCHAR(20) NOT NULL,
    year_of_study INT NOT NULL,
    semester INT NOT NULL,
    room_number VARCHAR(20) NOT NULL,
    FOREIGN KEY (room_number) REFERENCES rooms(room_number)
);

-- Create exams table
CREATE TABLE IF NOT EXISTS exams (
    exam_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    exam_date DATE NOT NULL,
    exam_time TIME NOT NULL,
    duration INT NOT NULL,
    type VARCHAR(100) NOT NULL,
    exam_for VARCHAR(50) NOT NULL,
    branch VARCHAR(100) NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert a default admin user (userid: admin, password: admin123)
-- Using INSERT IGNORE to prevent duplicate entry errors
INSERT IGNORE INTO admin_table (userid, pwd) VALUES ('teacher', 'admin123');

-- Insert default rooms with student capacities
-- Using INSERT IGNORE to prevent duplicate entry errors
INSERT IGNORE INTO rooms (room_number, floor, student_capacity) VALUES
('FF101', 'first', 60),    -- Regular classrooms with 60 student capacity
('FF102', 'first', 60),
('FF103', 'first', 60),
('FF104', 'first', 60),
('SF201', 'second', 60),
('SF202', 'second', 60),
('SF203', 'second', 60),
('SF204', 'second', 60),
('FS1', 'fs', 30),      -- Computer labs with 30 student capacity
('FS2', 'fs', 30),
('FS3', 'fs', 30),
('FS4', 'fs', 30),
('SH1', 'sh', 25);      -- Special hall with 25 student capacity 