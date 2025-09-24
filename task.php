<?php
require_once 'config.php';
require_once 'auth.php';

// Check if user is logged in and has appropriate permissions
if (!isLoggedIn() || !hasRole('Employee')) {
    header("Location: index.php");
    exit();
}

// Get all tasks
function getAllTasks() {
    global $conn;

    $sql = "SELECT t.*, p.name as project_name, u1.full_name as assigned_to_name, u2.full_name as created_by_name
            FROM tasks t
            JOIN projects p ON t.project_id = p.id
            LEFT JOIN users u1 ON t.assigned_to = u1.id
            JOIN users u2 ON t.created_by = u2.id
            ORDER BY t.created_at DESC";
    $result = $conn->query($sql);

    $tasks = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $tasks[] = $row;
        }
    }
    return $tasks;
}

// Get task by ID
function getTaskById($task_id) {
    global $conn;

    $task_id = sanitize($task_id);
    $sql = "SELECT t.*, p.name as project_name, u1.full_name as assigned_to_name, u2.full_name as created_by_name
            FROM tasks t
            JOIN projects p ON t.project_id = p.id
            LEFT JOIN users u1 ON t.assigned_to = u1.id
            JOIN users u2 ON t.created_by = u2.id
            WHERE t.id = '$task_id'";
    $result = $conn->query($sql);

    if ($result->num_rows == 1) {
        return $result->fetch_assoc();
    }
    return false;
}

// Get tasks by project ID
function getTasksByProject($project_id) {
    global $conn;

    $project_id = sanitize($project_id);
    $sql = "SELECT t.*, u1.full_name as assigned_to_name, u2.full_name as created_by_name
            FROM tasks t
            LEFT JOIN users u1 ON t.assigned_to = u1.id
            JOIN users u2 ON t.created_by = u2.id
            WHERE t.project_id = '$project_id'
            ORDER BY t.created_at DESC";
    $result = $conn->query($sql);

    $tasks = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $tasks[] = $row;
        }
    }
    return $tasks;
}

// Get tasks assigned to current user
function getMyTasks() {
    global $conn;

    $assigned_to = $_SESSION['user_id'];
    $sql = "SELECT t.*, p.name as project_name, u2.full_name as created_by_name
            FROM tasks t
            JOIN projects p ON t.project_id = p.id
            JOIN users u2 ON t.created_by = u2.id
            WHERE t.assigned_to = '$assigned_to'
            ORDER BY t.due_date ASC, t.priority DESC";
    $result = $conn->query($sql);

    $tasks = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $tasks[] = $row;
        }
    }
    return $tasks;
}

// Create new task
function createTask($title, $description, $project_id, $assigned_to, $priority, $status, $due_date) {
    global $conn;

    $title = sanitize($title);
    $description = sanitize($description);
    $project_id = sanitize($project_id);
    $assigned_to = sanitize($assigned_to);
    $priority = sanitize($priority);
    $status = sanitize($status);
    $due_date = sanitize($due_date);
    $created_by = $_SESSION['user_id'];

    $sql = "INSERT INTO tasks (title, description, project_id, assigned_to, priority, status, due_date, created_by)
            VALUES ('$title', '$description', '$project_id', '$assigned_to', '$priority', '$status', '$due_date', '$created_by')";

    if ($conn->query($sql) === TRUE) {
        return $conn->insert_id;
    } else {
        return false;
    }
}

// Update task
function updateTask($task_id, $title, $description, $assigned_to, $priority, $status, $due_date) {
    global $conn;

    $task_id = sanitize($task_id);
    $title = sanitize($title);
    $description = sanitize($description);
    $assigned_to = sanitize($assigned_to);
    $priority = sanitize($priority);
    $status = sanitize($status);
    $due_date = sanitize($due_date);

    $sql = "UPDATE tasks SET title = '$title', description = '$description', assigned_to = '$assigned_to',
            priority = '$priority', status = '$status', due_date = '$due_date', updated_at = CURRENT_TIMESTAMP
            WHERE id = '$task_id'";

    if ($conn->query($sql) === TRUE) {
        return true;
    } else {
        return false;
    }
}

// Update task status
function updateTaskStatus($task_id, $status) {
    global $conn;

    $task_id = sanitize($task_id);
    $status = sanitize($status);

    $sql = "UPDATE tasks SET status = '$status', updated_at = CURRENT_TIMESTAMP WHERE id = '$task_id'";

    if ($conn->query($sql) === TRUE) {
        return true;
    } else {
        return false;
    }
}

// Delete task
function deleteTask($task_id) {
    global $conn;

    $task_id = sanitize($task_id);

    // Delete related files first
    $sql = "DELETE FROM files WHERE task_id = '$task_id'";
    $conn->query($sql);

    // Then delete the task
    $sql = "DELETE FROM tasks WHERE id = '$task_id'";

    if ($conn->query($sql) === TRUE) {
        return true;
    } else {
        return false;
    }
}

// Get all users for assignment (excluding current user if needed)
function getUsersForAssignment() {
    global $conn;

    $sql = "SELECT id, full_name, role FROM users ORDER BY role, full_name";
    $result = $conn->query($sql);

    $users = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
    }
    return $users;
}

// Get overdue tasks
function getOverdueTasks() {
    global $conn;

    $today = date('Y-m-d');
    $sql = "SELECT t.*, p.name as project_name, u1.full_name as assigned_to_name, u2.full_name as created_by_name
            FROM tasks t
            JOIN projects p ON t.project_id = p.id
            LEFT JOIN users u1 ON t.assigned_to = u1.id
            JOIN users u2 ON t.created_by = u2.id
            WHERE t.due_date < '$today' AND t.status != 'Done'
            ORDER BY t.due_date ASC";
    $result = $conn->query($sql);

    $tasks = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $tasks[] = $row;
        }
    }
    return $tasks;
}
?>
