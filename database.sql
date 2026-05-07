CREATE DATABASE IF NOT EXISTS portal;
USE portal;

-- Departments
CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL
);

-- Programs
CREATE TABLE programs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    department_id INT,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

-- Students
CREATE TABLE students (
    id VARCHAR(20) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    program_id INT,
    FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE SET NULL
);

-- Faculty
CREATE TABLE faculty (
    id VARCHAR(20) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    department_id INT,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

-- Courses
CREATE TABLE courses (
    code VARCHAR(20) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    credit FLOAT NOT NULL,
    department_id INT,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

-- Semester
CREATE TABLE semester (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL
);

-- Course Offering
CREATE TABLE course_offering (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20) NOT NULL,
    semester_id INT NOT NULL,
    section VARCHAR(10) NOT NULL,
    FOREIGN KEY (course_code) REFERENCES courses(code) ON DELETE CASCADE,
    FOREIGN KEY (semester_id) REFERENCES semester(id) ON DELETE CASCADE,
    UNIQUE KEY (course_code, semester_id, section)
);

-- Faculty Assignment
CREATE TABLE faculty_assignment (
    faculty_id VARCHAR(20) NOT NULL,
    course_offering_id INT NOT NULL,
    PRIMARY KEY (faculty_id, course_offering_id),
    FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
    FOREIGN KEY (course_offering_id) REFERENCES course_offering(id) ON DELETE CASCADE
);

-- Enrollment
CREATE TABLE enrollment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) NOT NULL,
    course_offering_id INT NOT NULL,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (course_offering_id) REFERENCES course_offering(id) ON DELETE CASCADE,
    UNIQUE KEY (student_id, course_offering_id)
);

-- Grade Points
CREATE TABLE grade_points (
    grade VARCHAR(2) PRIMARY KEY,
    gp DECIMAL(3,2) NOT NULL
);

-- Results
CREATE TABLE results (
    enrollment_id INT PRIMARY KEY,
    grade VARCHAR(2) NOT NULL,
    FOREIGN KEY (enrollment_id) REFERENCES enrollment(id) ON DELETE CASCADE,
    FOREIGN KEY (grade) REFERENCES grade_points(grade) ON DELETE CASCADE
);

-- Insert grade points
INSERT INTO grade_points (grade, gp) VALUES
('A+', 4.00), ('A', 3.75), ('A-', 3.50),
('B+', 3.25), ('B', 3.00), ('B-', 2.75),
('C+', 2.50), ('C', 2.25), ('C-', 2.00),
('D', 1.00), ('F', 0.00);