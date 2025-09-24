<?php
require_once 'config.php';
require_once 'auth.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: index.php");
    exit();
}

// Allowed file types
$allowed_types = [
    'image/jpeg',
    'image/png',
    'image/gif',
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'text/plain',
    'text/csv'
];

// Maximum file size (5MB)
$max_file_size = 5 * 1024 * 1024;

// Upload directory
$upload_dir = 'uploads/';

// Create upload directory if it doesn't exist
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Upload file function
function uploadFile($file, $project_id = null, $task_id = null) {
    global $conn, $allowed_types, $max_file_size, $upload_dir;

    $file_name = $file['name'];
    $file_size = $file['size'];
    $file_tmp = $file['tmp_name'];
    $file_type = $file['type'];
    $file_error = $file['error'];

    // Check for errors
    if ($file_error !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error'];
    }

    // Check file size
    if ($file_size > $max_file_size) {
        return ['success' => false, 'message' => 'File size exceeds 5MB limit'];
    }

    // Check file type
    if (!in_array($file_type, $allowed_types)) {
        return ['success' => false, 'message' => 'File type not allowed'];
    }

    // Generate unique filename
    $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
    $unique_filename = uniqid() . '_' . time() . '.' . $file_extension;
    $file_path = $upload_dir . $unique_filename;

    // Move uploaded file
    if (move_uploaded_file($file_tmp, $file_path)) {
        // Save file info to database
        $original_name = sanitize($file_name);
        $file_path_db = sanitize($file_path);
        $file_size_db = sanitize($file_size);
        $file_type_db = sanitize($file_type);
        $uploaded_by = $_SESSION['user_id'];
        $project_id = $project_id ? sanitize($project_id) : 'NULL';
        $task_id = $task_id ? sanitize($task_id) : 'NULL';

        $sql = "INSERT INTO files (filename, original_name, file_path, file_size, file_type, uploaded_by, project_id, task_id)
                VALUES ('$unique_filename', '$original_name', '$file_path_db', '$file_size_db', '$file_type_db', '$uploaded_by', $project_id, $task_id)";

        if ($conn->query($sql) === TRUE) {
            return ['success' => true, 'message' => 'File uploaded successfully', 'file_id' => $conn->insert_id];
        } else {
            // Delete uploaded file if database insert fails
            unlink($file_path);
            return ['success' => false, 'message' => 'Database error'];
        }
    } else {
        return ['success' => false, 'message' => 'Failed to move uploaded file'];
    }
}

// Get all files
function getAllFiles() {
    global $conn;

    $sql = "SELECT f.*, u.full_name as uploaded_by_name, p.name as project_name, t.title as task_title
            FROM files f
            JOIN users u ON f.uploaded_by = u.id
            LEFT JOIN projects p ON f.project_id = p.id
            LEFT JOIN tasks t ON f.task_id = t.id
            ORDER BY f.created_at DESC";
    $result = $conn->query($sql);

    $files = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $files[] = $row;
        }
    }
    return $files;
}

// Get files by project
function getFilesByProject($project_id) {
    global $conn;

    $project_id = sanitize($project_id);
    $sql = "SELECT f.*, u.full_name as uploaded_by_name
            FROM files f
            JOIN users u ON f.uploaded_by = u.id
            WHERE f.project_id = '$project_id'
            ORDER BY f.created_at DESC";
    $result = $conn->query($sql);

    $files = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $files[] = $row;
        }
    }
    return $files;
}

// Get files by task
function getFilesByTask($task_id) {
    global $conn;

    $task_id = sanitize($task_id);
    $sql = "SELECT f.*, u.full_name as uploaded_by_name
            FROM files f
            JOIN users u ON f.uploaded_by = u.id
            WHERE f.task_id = '$task_id'
            ORDER BY f.created_at DESC";
    $result = $conn->query($sql);

    $files = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $files[] = $row;
        }
    }
    return $files;
}

// Get file by ID
function getFileById($file_id) {
    global $conn;

    $file_id = sanitize($file_id);
    $sql = "SELECT f.*, u.full_name as uploaded_by_name, p.name as project_name, t.title as task_title
            FROM files f
            JOIN users u ON f.uploaded_by = u.id
            LEFT JOIN projects p ON f.project_id = p.id
            LEFT JOIN tasks t ON f.task_id = t.id
            WHERE f.id = '$file_id'";
    $result = $conn->query($sql);

    if ($result->num_rows == 1) {
        return $result->fetch_assoc();
    }
    return false;
}

// Download file
function downloadFile($file_id) {
    $file = getFileById($file_id);

    if ($file) {
        $file_path = $file['file_path'];
        $original_name = $file['original_name'];

        if (file_exists($file_path)) {
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $original_name . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($file_path));
            readfile($file_path);
            exit();
        } else {
            return ['success' => false, 'message' => 'File not found'];
        }
    } else {
        return ['success' => false, 'message' => 'File not found in database'];
    }
}

// Delete file
function deleteFile($file_id) {
    global $conn;

    $file_id = sanitize($file_id);
    $file = getFileById($file_id);

    if ($file) {
        $file_path = $file['file_path'];

        // Delete from database
        $sql = "DELETE FROM files WHERE id = '$file_id'";
        if ($conn->query($sql) === TRUE) {
            // Delete physical file
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            return ['success' => true, 'message' => 'File deleted successfully'];
        } else {
            return ['success' => false, 'message' => 'Database error'];
        }
    } else {
        return ['success' => false, 'message' => 'File not found'];
    }
}

// Get user's uploaded files
function getMyFiles() {
    global $conn;

    $uploaded_by = $_SESSION['user_id'];
    $sql = "SELECT f.*, p.name as project_name, t.title as task_title
            FROM files f
            LEFT JOIN projects p ON f.project_id = p.id
            LEFT JOIN tasks t ON f.task_id = t.id
            WHERE f.uploaded_by = '$uploaded_by'
            ORDER BY f.created_at DESC";
    $result = $conn->query($sql);

    $files = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $files[] = $row;
        }
    }
    return $files;
}

// Format file size
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}
?>
