<?php
require_once 'config/database.php';

try {
    // Add password_resets table
    $conn->exec("CREATE TABLE IF NOT EXISTS password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL,
        token VARCHAR(255) NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "password_resets table created.\n";

    // Add profile_photo to users
    try {
        $conn->exec("ALTER TABLE users ADD COLUMN profile_photo VARCHAR(255) DEFAULT NULL AFTER role");
        echo "Added profile_photo to users.\n";
    } catch(Exception $e) {
        echo "profile_photo already exists or error: " . $e->getMessage() . "\n";
    }

    // Add invoice_number to invoices
    try {
        $conn->exec("ALTER TABLE invoices ADD COLUMN invoice_number VARCHAR(30) DEFAULT NULL AFTER id");
        echo "Added invoice_number to invoices.\n";
    } catch(Exception $e) {
        echo "invoice_number already exists or error: " . $e->getMessage() . "\n";
    }

    // Update existing invoices with invoice numbers
    $invs = $conn->query('SELECT id, created_at FROM invoices WHERE invoice_number IS NULL')->fetchAll(PDO::FETCH_ASSOC);
    foreach($invs as $inv) {
        $num = 'INV-' . date('Y', strtotime($inv['created_at'])) . '-' . str_pad($inv['id'], 4, '0', STR_PAD_LEFT);
        $conn->prepare('UPDATE invoices SET invoice_number=? WHERE id=?')->execute([$num, $inv['id']]);
    }
    echo "Updated existing invoice numbers.\n";

    // Add Under Inspection status
    try {
        $conn->exec("ALTER TABLE services MODIFY COLUMN status ENUM('Pending','Under Inspection','In Progress','Waiting for Parts','Completed','Delivered') NOT NULL DEFAULT 'Pending'");
        echo "Modified services status enum.\n";
    } catch(Exception $e) {
        echo "services status enum error: " . $e->getMessage() . "\n";
    }

    echo "Migration completed successfully!\n";
} catch(PDOException $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
