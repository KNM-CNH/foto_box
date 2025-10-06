<?php
require_once 'config/database.php';

// Connect to MySQL server
$conn = get_db_connection();

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME;
if ($conn->query($sql) === TRUE) {
    echo "Database created successfully or already exists.\n";
} else {
    die("Error creating database: " . $conn->error . "\n");
}

// Select the database
$conn->select_db(DB_NAME);

// SQL to create tables
$sql = "
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS albums (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS media (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_size INT,
    mime_type VARCHAR(100),
    user_name VARCHAR(100) NOT NULL,
    album_id INT DEFAULT NULL,
    reported BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (album_id) REFERENCES albums(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    media_id INT NOT NULL,
    reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE
);
";

// Execute multi query
if ($conn->multi_query($sql)) {
    // To prevent "Commands out of sync" error
    while ($conn->next_result()) {
        if ($res = $conn->store_result()) {
            $res->free();
        }
    }
    echo "Tables created successfully or already exist.\n";
} else {
    echo "Error creating tables: " . $conn->error . "\n";
}

// Add indexes for performance
$sql_indexes = "
ALTER TABLE media ADD INDEX (album_id);
ALTER TABLE media ADD INDEX (reported);
ALTER TABLE reports ADD INDEX (media_id);
";

if ($conn->multi_query($sql_indexes)) {
    while ($conn->next_result()) {
        if ($res = $conn->store_result()) {
            $res->free();
        }
    }
    echo "Indexes added successfully.\n";
} else {
    // It might fail if indexes already exist, which is not critical
    echo "Could not add indexes, they might already exist. Error: " . $conn->error . "\n";
}


$conn->close();

echo "Setup complete.\n";
?>