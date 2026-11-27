<?php
/**
 * Event Registration Processing Page
 * Student Club Management System
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// Check student login
if (!isStudent()) {
    $targetEventId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $_SESSION['redirect_after_login'] = url('event-register.php?id=' . $targetEventId);
    setFlash('info', 'Please log in to your student account to register for events.');
    header('Location: ' . url('login.php'));
    exit;
}

$studentId = $_SESSION['user_id'];
$eventId = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['event_id']) ? (int)$_POST['event_id'] : 0);
$action = $_GET['action'] ?? ($_POST['action'] ?? 'register');

if ($eventId <= 0) {
    setFlash('error', 'Invalid event selected.');
    header('Location: ' . url('events.php'));
    exit;
}

try {
    // 1. Check whether event exists
    $stmt = $pdo->prepare("SELECT e.*, c.club_name FROM events e JOIN clubs c ON e.club_id = c.club_id WHERE e.event_id = ? LIMIT 1");
    $stmt->execute([$eventId]);
    $event = $stmt->fetch();

    if (!$event) {
        setFlash('error', 'The event you selected does not exist.');
        header('Location: ' . url('events.php'));
        exit;
    }

    // 2. Check existing registration
    $checkReg = $pdo->prepare("SELECT registration_id, status FROM event_registrations WHERE student_id = ? AND event_id = ? LIMIT 1");
    $checkReg->execute([$studentId, $eventId]);
    $existingReg = $checkReg->fetch();

    // 3. Handle Cancel Action
    if ($action === 'cancel') {
        if ($existingReg) {
            $cancelStmt = $pdo->prepare("DELETE FROM event_registrations WHERE student_id = ? AND event_id = ?");
            $cancelStmt->execute([$studentId, $eventId]);
            setFlash('info', 'Your registration for "' . $event['event_name'] . '" has been cancelled.');
        }
        header('Location: ' . url('student-dashboard.php'));
        exit;
    }

    // 4. Handle Register Action
    // Check if already registered
    if ($existingReg) {
        setFlash('warning', 'You are already registered for "' . $event['event_name'] . '" (Status: ' . $existingReg['status'] . ').');
        header('Location: ' . url('student-dashboard.php'));
        exit;
    }

    // Check registration deadline
    if (strtotime($event['registration_deadline']) < time()) {
        setFlash('error', 'Sorry, the registration deadline for "' . $event['event_name'] . '" has already passed.');
        header('Location: ' . url('events.php'));
        exit;
    }

    // 5. Insert registration
    $insertStmt = $pdo->prepare("
        INSERT INTO event_registrations (student_id, event_id, registration_date, status)
        VALUES (?, ?, NOW(), 'Registered')
    ");
    $insertStmt->execute([$studentId, $eventId]);

    setFlash('success', 'Successfully registered for "' . $event['event_name'] . '"! We look forward to seeing you there.');
    header('Location: ' . url('student-dashboard.php'));
    exit;

} catch (PDOException $e) {
    setFlash('error', 'Registration error. Duplicate entry prevented.');
    header('Location: ' . url('events.php'));
    exit;
}
