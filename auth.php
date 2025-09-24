<?php
session_start();
require_once 'config.php';

// Login function
function login($username, $password) {
    global $conn;

    $username = sanitize($username);
    // Don't sanitize password as it needs to be in original form for password_verify()

    $sql = "SELECT id, username, password, email, full_name, role FROM users WHERE username = '$username'";
    $result = $conn->query($sql);

    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        if (password_verify($password, $row['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['email'] = $row['email'];
            $_SESSION['full_name'] = $row['full_name'];
            $_SESSION['user_role'] = $row['role'];

            return true;
        }
    }
    return false;
}

// Logout function
function logout() {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}

// Register function (for admin use)
function register($username, $password, $email, $full_name, $role) {
    global $conn;

    $username = sanitize($username);
    $password = sanitize($password);
    $email = sanitize($email);
    $full_name = sanitize($full_name);
    $role = sanitize($role);

    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO users (username, password, email, full_name, role) VALUES ('$username', '$hashed_password', '$email', '$full_name', '$role')";

    if ($conn->query($sql) === TRUE) {
        return true;
    } else {
        return false;
    }
}

// Get user details
function getUserDetails($user_id) {
    global $conn;

    $user_id = sanitize($user_id);
    $sql = "SELECT id, username, email, full_name, role, created_at FROM users WHERE id = '$user_id'";
    $result = $conn->query($sql);

    if ($result->num_rows == 1) {
        return $result->fetch_assoc();
    }
    return false;
}

// Get all users (for admin)
function getAllUsers() {
    global $conn;

    $sql = "SELECT id, username, email, full_name, role, created_at FROM users ORDER BY role, full_name";
    $result = $conn->query($sql);

    $users = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
    }
    return $users;
}

// Update user profile
function updateUserProfile($user_id, $email, $full_name) {
    global $conn;

    $user_id = sanitize($user_id);
    $email = sanitize($email);
    $full_name = sanitize($full_name);

    $sql = "UPDATE users SET email = '$email', full_name = '$full_name', updated_at = CURRENT_TIMESTAMP WHERE id = '$user_id'";

    if ($conn->query($sql) === TRUE) {
        return true;
    } else {
        return false;
    }
}

// Change password
function changePassword($user_id, $old_password, $new_password) {
    global $conn;

    $user_id = sanitize($user_id);
    // Don't sanitize passwords as they need to be in original form for password_verify() and hashing

    // Get current password
    $sql = "SELECT password FROM users WHERE id = '$user_id'";
    $result = $conn->query($sql);

    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        if (password_verify($old_password, $row['password'])) {
            $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET password = '$hashed_new_password', updated_at = CURRENT_TIMESTAMP WHERE id = '$user_id'";

            if ($conn->query($sql) === TRUE) {
                return true;
            }
        }
    }
    return false;
}
?>
