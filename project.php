<?php
require_once 'config.php';
require_once 'auth.php';

// Check if user is logged in and has appropriate permissions
if (!isLoggedIn() || !hasRole('Manager')) {
    header("Location: index.php");
    exit();
}

// Get all projects
function getAllProjects() {
    global $conn;

    $sql = "SELECT p.*, u.full_name as created_by_name FROM projects p JOIN users u ON p.created_by = u.id ORDER BY p.created_at DESC";
    $result = $conn->query($sql);

    $projects = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $projects[] = $row;
        }
    }
    return $projects;
}

// Get project by ID
function getProjectById($project_id) {
    global $conn;

    $project_id = sanitize($project_id);
    $sql = "SELECT p.*, u.full_name as created_by_name FROM projects p JOIN users u ON p.created_by = u.id WHERE p.id = '$project_id'";
    $result = $conn->query($sql);

    if ($result->num_rows == 1) {
        return $result->fetch_assoc();
    }
    return false;
}

// Create new project
function createProject($name, $description, $start_date, $end_date, $status) {
    global $conn;

    $name = sanitize($name);
    $description = sanitize($description);
    $start_date = sanitize($start_date);
    $end_date = sanitize($end_date);
    $status = sanitize($status);
    $created_by = $_SESSION['user_id'];

    $sql = "INSERT INTO projects (name, description, start_date, end_date, status, created_by) VALUES ('$name', '$description', '$start_date', '$end_date', '$status', '$created_by')";

    if ($conn->query($sql) === TRUE) {
        return $conn->insert_id;
    } else {
        return false;
    }
}

// Update project
function updateProject($project_id, $name, $description, $start_date, $end_date, $status) {
    global $conn;

    $project_id = sanitize($project_id);
    $name = sanitize($name);
    $description = sanitize($description);
    $start_date = sanitize($start_date);
    $end_date = sanitize($end_date);
    $status = sanitize($status);

    $sql = "UPDATE projects SET name = '$name', description = '$description', start_date = '$start_date', end_date = '$end_date', status = '$status', updated_at = CURRENT_TIMESTAMP WHERE id = '$project_id'";

    if ($conn->query($sql) === TRUE) {
        return true;
    } else {
        return false;
    }
}

// Delete project
function deleteProject($project_id) {
    global $conn;

    $project_id = sanitize($project_id);

    // First, delete related tasks and files
    $sql = "DELETE FROM tasks WHERE project_id = '$project_id'";
    $conn->query($sql);

    $sql = "DELETE FROM files WHERE project_id = '$project_id'";
    $conn->query($sql);

    // Then delete the project
    $sql = "DELETE FROM projects WHERE id = '$project_id'";

    if ($conn->query($sql) === TRUE) {
        return true;
    } else {
        return false;
    }
}

// Get projects created by current user
function getMyProjects() {
    global $conn;

    $created_by = $_SESSION['user_id'];
    $sql = "SELECT p.*, u.full_name as created_by_name FROM projects p JOIN users u ON p.created_by = u.id WHERE p.created_by = '$created_by' ORDER BY p.created_at DESC";
    $result = $conn->query($sql);

    $projects = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $projects[] = $row;
        }
    }
    return $projects;
}

// Get project statistics
function getProjectStats($project_id) {
    global $conn;

    $project_id = sanitize($project_id);

    $sql = "SELECT
                COUNT(*) as total_tasks,
                SUM(CASE WHEN status = 'Done' THEN 1 ELSE 0 END) as completed_tasks,
                SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress_tasks,
                SUM(CASE WHEN status = 'To Do' THEN 1 ELSE 0 END) as todo_tasks
            FROM tasks WHERE project_id = '$project_id'";
    $result = $conn->query($sql);

    if ($result->num_rows == 1) {
        return $result->fetch_assoc();
    }
    return false;
}
?>
