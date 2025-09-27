<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/is_admin.php';
require_once __DIR__ . '/includes/db.php';

if (session_status() == PHP_SESSION_NONE) session_start();

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF token validation failed.");
    }

    // ADD USER
    if (isset($_POST['add_user']) && $_SESSION['role'] === 'admin') {
        $username = mysqli_real_escape_string($conn, $_POST['username']);
        $email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
        $password = $_POST['password'];
        $role = in_array($_POST['role'], ['admin', 'manager', 'client']) ? $_POST['role'] : 'client';

        if (strlen($password) < 8) {
            $_SESSION['error'] = "Password must be at least 8 characters";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $username, $email, $hashed_password, $role);
            $stmt->execute() ? $_SESSION['success'] = "User added successfully" : $_SESSION['error'] = "Error adding user: " . $conn->error;
        }
    }

    // UPDATE USER
    if (isset($_POST['update_user'])) {
        $id = intval($_POST['id']);
        $username = mysqli_real_escape_string($conn, $_POST['username']);
        $email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);

        if ($_SESSION['role'] === 'admin') {
            $role = in_array($_POST['role'], ['admin', 'manager', 'client']) ? $_POST['role'] : 'client';
        } else {
            $role = $conn->query("SELECT role FROM users WHERE id = $id")->fetch_assoc()['role'] ?? 'client';
        }

        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET username=?, email=?, password=?, role=? WHERE id=?");
            $stmt->bind_param("ssssi", $username, $email, $password, $role, $id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET username=?, email=?, role=? WHERE id=?");
            $stmt->bind_param("sssi", $username, $email, $role, $id);
        }

        $stmt->execute() ? $_SESSION['success'] = "User updated successfully" : $_SESSION['error'] = "Error updating user: " . $conn->error;
    }

    header("Location: users.php");
    exit;
}

// DELETE USER
if (isset($_GET['delete']) && $_SESSION['role'] === 'admin') {
    $id = intval($_GET['delete']);
    $has_requests = $conn->query("SELECT COUNT(*) FROM materials_requests WHERE user_id=$id")->fetch_row()[0];
    $has_deliveries = $conn->query("SELECT COUNT(*) FROM delivery_receipts WHERE prepared_by=$id")->fetch_row()[0];
    $has_movements = $conn->query("SELECT COUNT(*) FROM inventory_movements WHERE user_id=$id")->fetch_row()[0];

    if ($has_requests || $has_deliveries || $has_movements) {
        $_SESSION['error'] = "Cannot delete user with existing records.";
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute() ? $_SESSION['success'] = "User deleted successfully" : $_SESSION['error'] = "Error deleting user: " . $conn->error;
    }

    header("Location: users.php");
    exit;
}

// Fetch users
$users = mysqli_query($conn, "SELECT id, username, email, role FROM users ORDER BY username");

$view = 'views/users.php';
include 'templates/layout.php';
