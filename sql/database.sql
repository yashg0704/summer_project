USE summer_proj;

CREATE TABLE students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE,
    phone VARCHAR(15),
    address TEXT,
    date_of_birth DATE,
    course VARCHAR(100),
    batch VARCHAR(50),
    admission_date DATE DEFAULT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE fees (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id VARCHAR(20),
    fee_type ENUM('admission', 'monthly', 'exam', 'other') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    paid_amount DECIMAL(10,2) DEFAULT 0,
    due_date DATE,
    paid_date DATE,
    status ENUM('pending', 'paid', 'overdue') DEFAULT 'pending',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE
);

-- Insert sample data
INSERT INTO students (student_id, first_name, last_name, email, phone, address, date_of_birth, course, batch) VALUES
('STU001', 'John', 'Doe', 'john@email.com', '9876543210', '123 Main St', '2000-05-15', 'Mathematics', 'Batch-A'),
('STU002', 'Jane', 'Smith', 'jane@email.com', '9876543211', '456 Oak Ave', '1999-08-22', 'Physics', 'Batch-B'),
('STU003', 'Mike', 'Johnson', 'mike@email.com', '9876543212', '789 Pine Rd', '2001-01-10', 'Chemistry', 'Batch-A');

INSERT INTO fees (student_id, fee_type, amount, paid_amount, due_date, status) VALUES
('STU001', 'admission', 5000.00, 5000.00, '2024-01-15', 'paid'),
('STU001', 'monthly', 2000.00, 2000.00, '2024-02-01', 'paid'),
('STU002', 'admission', 5000.00, 5000.00, '2024-01-20', 'paid'),
('STU003', 'admission', 5000.00, 3000.00, '2024-01-25', 'pending');