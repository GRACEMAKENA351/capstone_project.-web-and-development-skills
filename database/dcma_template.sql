
CREATE DATABASE IF NOT EXISTS dcma;
USE dcma;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,         -- Unique ID for each user
    username VARCHAR(50) NOT NULL UNIQUE,     -- Username, must be unique
    password VARCHAR(255) NOT NULL,           -- Password (store hashed!)
    full_name VARCHAR(100) NOT NULL,          -- User's full name
    email VARCHAR(100) NOT NULL UNIQUE,       -- Email, must be unique
    role ENUM('student', 'lecturer') NOT NULL -- Role: either student or lecturer
);



CREATE TABLE classes (
    class_code VARCHAR(20) PRIMARY KEY,       -- Unique code for the class, e.g., "CS101"
    name VARCHAR(100) NOT NULL,               -- Class name, e.g., "Introduction to Programming"
    description TEXT,                         -- A short description of the class
    lecturer_id INT NOT NULL,                 -- References the lecturer (user id from users table)
    schedule VARCHAR(50),                     -- Class schedule, e.g., "Mon 10:00-12:00"
    room VARCHAR(50),                         -- Classroom, e.g., "Room 204"
    capacity INT NOT NULL,                     -- Max number of students
    FOREIGN KEY (lecturer_id) REFERENCES users(id) -- Link lecturer to users table
);



CREATE TABLE enrollments (
    enrollment_id INT AUTO_INCREMENT PRIMARY KEY,  -- Unique ID for each enrollment
    student_id INT NOT NULL,                       -- Links to the student (users.id)
    class_code VARCHAR(20) NOT NULL,              -- Links to the class (classes.class_code)
    status ENUM('enrolled', 'completed', 'dropped') DEFAULT 'enrolled', -- Enrollment status
    grade VARCHAR(2),                              -- Grade, e.g., "A", "B+"
    FOREIGN KEY (student_id) REFERENCES users(id), -- Ensure student exists
    FOREIGN KEY (class_code) REFERENCES classes(class_code), -- Ensure class exists
    UNIQUE(student_id, class_code)                 -- Prevent duplicate enrollments
);


CREATE TABLE attendance (
    attendance_id INT AUTO_INCREMENT PRIMARY KEY,   -- Unique ID for each record
    student_id INT NOT NULL,                        -- Link to the student (users.id)
    class_code VARCHAR(20) NOT NULL,               -- Link to the class (classes.class_code)
    attendance_date DATE NOT NULL,                  -- Date of the class
    status ENUM('present', 'absent', 'late') NOT NULL, -- Attendance status
    FOREIGN KEY (student_id) REFERENCES users(id), -- Ensure student exists
    FOREIGN KEY (class_code) REFERENCES classes(class_code), -- Ensure class exists
    UNIQUE(student_id, class_code, attendance_date) -- Prevent duplicate records for same day
);
