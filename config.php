<?php
// Database configuration
$servername = "localhost";
$username = "root"; // Default XAMPP username
$password = ""; // Default XAMPP password (empty)
$dbname = "advance_pms";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8
$conn->set_charset("utf8");

// Function to sanitize input
function sanitize($data) {
    global $conn;
    return mysqli_real_escape_string($conn, trim($data));
}

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to check user role
function hasRole($required_role) {
    if (!isLoggedIn()) {
        return false;
    }

    $user_role = $_SESSION['user_role'];
    $roles_hierarchy = [
        'Employee' => 1,
        'Manager' => 2,
        'Supervisor' => 3,
        'Admin' => 4
    ];

    return $roles_hierarchy[$user_role] >= $roles_hierarchy[$required_role];
}

// Function to redirect based on role
function redirectByRole() {
    if (!isLoggedIn()) {
        header("Location: index.php");
        exit();
    }

    $role = $_SESSION['user_role'];
    switch ($role) {
        case 'Admin':
            header("Location: dashboard.php");
            break;
        case 'Supervisor':
            header("Location: dashboard.php");
            break;
        case 'Manager':
            header("Location: dashboard.php");
            break;
        case 'Employee':
            header("Location: dashboard.php");
            break;
        default:
            header("Location: index.php");
            break;
    }
    exit();
}
?>
