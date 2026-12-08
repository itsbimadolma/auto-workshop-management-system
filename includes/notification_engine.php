<?php
// includes/notification_engine.php
// Automatically runs on every page load to check for upcoming services.
// Requires $conn to be already defined.

if (!isset($conn)) {
    return; // Silently skip if no DB connection available
}

// Ensure reminder_sent column exists (safe migration, runs silently)
try {
    $conn->exec("ALTER TABLE services ADD COLUMN IF NOT EXISTS reminder_sent TINYINT(1) DEFAULT 0");
} catch (PDOException $e) {
    // Ignore if column already exists
}

// Only run the notification check if a user is logged in
if (!isset($_SESSION['user_id'])) {
    return;
}

// Generate 1-day-ahead reminders for ALL customers (runs server-side on every page)
try {
    $tomorrow = date('Y-m-d', strtotime('+1 day'));

    $stmt = $conn->prepare("
        SELECT s.id as service_id, s.start_date, s.next_service_date, 
               v.vehicle_name, v.registration_number,
               c.user_id as customer_user_id
        FROM services s
        JOIN vehicles v ON s.vehicle_id = v.id
        JOIN customers c ON v.customer_id = c.id
        WHERE s.reminder_sent = 0 
          AND c.user_id IS NOT NULL
          AND (
              s.start_date = :tomorrow1
              OR s.next_service_date = :tomorrow2
          )
    ");
    $stmt->execute([':tomorrow1' => $tomorrow, ':tomorrow2' => $tomorrow]);
    $upcoming_services = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($upcoming_services)) {
        $insert_notif = $conn->prepare(
            "INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())"
        );
        $update_service = $conn->prepare(
            "UPDATE services SET reminder_sent = 1 WHERE id = ?"
        );

        $conn->beginTransaction();
        foreach ($upcoming_services as $service) {
            $vehicle_label = htmlspecialchars($service['vehicle_name'] . ' (' . $service['registration_number'] . ')');
            
            if ($service['start_date'] === $tomorrow) {
                $message = "🔔 Reminder: Your vehicle {$vehicle_label} has a service appointment tomorrow!";
            } else {
                $message = "🔔 Reminder: Your vehicle {$vehicle_label} is due for maintenance tomorrow!";
            }

            $insert_notif->execute([$service['customer_user_id'], $message]);
            $update_service->execute([$service['service_id']]);
        }
        $conn->commit();
    }
} catch (PDOException $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log("Notification Engine Error: " . $e->getMessage());
}
?>
