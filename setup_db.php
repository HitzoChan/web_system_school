<?php
// Database setup script
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "schoolflow_mini";

// Create connection without database
$conn = new mysqli($servername, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if ($conn->query($sql) === TRUE) {
    echo "Database created successfully<br>";
} else {
    echo "Error creating database: " . $conn->error . "<br>";
}

// Select database
$conn->select_db($dbname);

// Execute table creation statements first
$table_statements = [
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'registrar', 'teacher', 'cashier') NOT NULL,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "CREATE TABLE IF NOT EXISTS students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id VARCHAR(20) UNIQUE NOT NULL,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        phone VARCHAR(20),
        address TEXT,
        date_of_birth DATE,
        enrollment_date DATE DEFAULT CURRENT_TIMESTAMP,
        status ENUM('active', 'inactive') DEFAULT 'active'
    )",
    "CREATE TABLE IF NOT EXISTS classes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class_name VARCHAR(50) NOT NULL,
        teacher_id INT,
        subject VARCHAR(50),
        FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL
    )",
    "CREATE TABLE IF NOT EXISTS grades (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        class_id INT NOT NULL,
        grade VARCHAR(5),
        term VARCHAR(20),
        date_recorded DATE DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
    )",
    "CREATE TABLE IF NOT EXISTS payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        payment_method ENUM('cash', 'card', 'bank_transfer', 'check', 'online') DEFAULT 'cash',
        payment_date DATE DEFAULT CURRENT_TIMESTAMP,
        description VARCHAR(255),
        reference VARCHAR(100),
        recorded_by INT NOT NULL,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE CASCADE
    )",
    "CREATE TABLE IF NOT EXISTS attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        class_id INT NOT NULL,
        date DATE NOT NULL,
        status ENUM('present', 'absent', 'late') DEFAULT 'present',
        recorded_by INT NOT NULL,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
        FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE CASCADE
    )"
];

foreach ($table_statements as $statement) {
    if ($conn->query($statement) === TRUE) {
        echo "Table created successfully<br>";
    } else {
        echo "Error creating table: " . $conn->error . "<br>";
    }
}

// Alter existing tables to add missing columns
$alter_statements = [
    "ALTER TABLE payments ADD COLUMN IF NOT EXISTS payment_method ENUM('cash', 'card', 'bank_transfer', 'check', 'online') DEFAULT 'cash'",
    "ALTER TABLE payments ADD COLUMN IF NOT EXISTS reference VARCHAR(100)"
];

foreach ($alter_statements as $statement) {
    if ($conn->query($statement) === TRUE) {
        echo "Table altered successfully<br>";
    } else {
        echo "Error altering table: " . $conn->error . "<br>";
    }
}

// Insert sample data (ignore duplicates)
$insert_statements = [
    "INSERT IGNORE INTO users (username, password, role, name, email) VALUES
    ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'System Admin', 'admin@schoolflow.com'),
    ('registrar', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'registrar', 'John Registrar', 'registrar@schoolflow.com'),
    ('teacher', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'Jane Teacher', 'teacher@schoolflow.com'),
    ('cashier', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'cashier', 'Bob Cashier', 'cashier@schoolflow.com')",
    "INSERT IGNORE INTO students (student_id, name, email, phone, address, date_of_birth) VALUES
    ('STU001', 'Alice Johnson', 'alice@example.com', '123-456-7890', '123 Main St', '2005-05-15'),
    ('STU002', 'Bob Smith', 'bob@example.com', '123-456-7891', '456 Elm St', '2004-08-20')",
    "INSERT IGNORE INTO classes (class_name, teacher_id, subject) VALUES
    ('Math 101', 3, 'Mathematics'),
    ('English 101', 3, 'English')",
    "INSERT IGNORE INTO payments (student_id, amount, payment_method, description, reference, recorded_by) VALUES
    (1, 500.00, 'cash', 'Tuition Fee - Semester 1', 'TXN001', 4),
    (1, 250.00, 'card', 'Book Payment', 'TXN002', 4),
    (2, 750.00, 'bank_transfer', 'Tuition Fee - Full Semester', 'TXN003', 4),
    (2, 150.00, 'online', 'Lab Fee', 'TXN004', 4),
    (1, 300.00, 'check', 'Exam Fee', 'CHK001', 4)"
];

foreach ($insert_statements as $statement) {
    if ($conn->query($statement) === TRUE) {
        echo "Data inserted successfully<br>";
    } else {
        echo "Error inserting data: " . $conn->error . "<br>";
    }
}

$conn->close();
echo "Database setup completed!";
?>
