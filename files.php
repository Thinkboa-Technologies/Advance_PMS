<?php
require_once 'config.php';
require_once 'auth.php';
require_once 'file.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: index.php");
    exit();
}

$user_role = $_SESSION['user_role'];
$project_id = isset($_GET['project_id']) ? $_GET['project_id'] : null;
$task_id = isset($_GET['task_id']) ? $_GET['task_id'] : null;
$files = $project_id ? getFilesByProject($project_id) : ($task_id ? getFilesByTask($task_id) : getAllFiles());
$success = '';
$error = '';

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_file'])) {
    $project_id = $_POST['project_id'] ?: null;
    $task_id = $_POST['task_id'] ?: null;

    if (isset($_FILES['file'])) {
        $result = uploadFile($_FILES['file'], $project_id, $task_id);
        if ($result['success']) {
            $success = $result['message'];
            $files = $project_id ? getFilesByProject($project_id) : ($task_id ? getFilesByTask($task_id) : getAllFiles());
        } else {
            $error = $result['message'];
        }
    }
}

// Handle file download
if (isset($_GET['download']) && isset($_GET['file_id'])) {
    downloadFile($_GET['file_id']);
    exit();
}

// Handle file deletion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_file'])) {
    $file_id = $_POST['file_id'];
    $result = deleteFile($file_id);
    if ($result['success']) {
        $success = $result['message'];
        $files = $project_id ? getFilesByProject($project_id) : ($task_id ? getFilesByTask($task_id) : getAllFiles());
    } else {
        $error = $result['message'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Management System - Files</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background-color: #343a40;
        }
        .sidebar .nav-link {
            color: #adb5bd;
        }
        .sidebar .nav-link:hover {
            color: #fff;
            background-color: #495057;
        }
        .sidebar .nav-link.active {
            color: #fff;
            background-color: #007bff;
        }
        .main-content {
            margin-left: 250px;
        }
        .file-card {
            transition: transform 0.2s;
            cursor: pointer;
        }
        .file-card:hover {
            transform: translateY(-5px);
        }
        .file-icon {
            font-size: 3rem;
            color: #6c757d;
        }
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="d-flex">
        <nav class="sidebar p-3">
            <div class="text-center mb-4">
                <h4 class="text-white">PMS</h4>
                <small class="text-muted">Project Management System</small>
            </div>
            <ul class="nav nav-pills flex-column">
                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                </li>
                <?php if (hasRole('Manager')): ?>
                <li class="nav-item">
                    <a class="nav-link" href="projects.php">
                        <i class="fas fa-project-diagram me-2"></i>Projects
                    </a>
                </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link" href="tasks.php">
                        <i class="fas fa-tasks me-2"></i>Tasks
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="files.php">
                        <i class="fas fa-file me-2"></i>Files
                    </a>
                </li>
                <?php if (hasRole('Admin')): ?>
                <li class="nav-item">
                    <a class="nav-link" href="users.php">
                        <i class="fas fa-users me-2"></i>Users
                    </a>
                </li>
                <?php endif; ?>
                <li class="nav-item mt-auto">
                    <a class="nav-link" href="profile.php">
                        <i class="fas fa-user me-2"></i>Profile
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Main Content -->
        <div class="main-content flex-grow-1 p-4">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Files</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadFileModal">
                    <i class="fas fa-upload me-2"></i>Upload File
                </button>
            </div>

            <!-- Alerts -->
            <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Files Grid -->
            <div class="row">
                <?php if (empty($files)): ?>
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="fas fa-file fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">No files found</h4>
                        <p class="text-muted">Upload your first file to get started</p>
                    </div>
                </div>
                <?php else: ?>
                <?php foreach ($files as $file): ?>
                <div class="col-md-3 mb-4">
                    <div class="card file-card h-100" data-bs-toggle="modal" data-bs-target="#fileModal<?php echo $file['id']; ?>">
                        <div class="card-body text-center">
                            <i class="fas fa-file-<?php
                                $ext = strtolower(pathinfo($file['original_name'], PATHINFO_EXTENSION));
                                echo $ext == 'pdf' ? 'pdf' :
                                     ($ext == 'doc' || $ext == 'docx' ? 'word' :
                                     ($ext == 'xls' || $ext == 'xlsx' ? 'excel' :
                                     ($ext == 'jpg' || $ext == 'jpeg' || $ext == 'png' || $ext == 'gif' ? 'image' : 'alt')));
                            ?> file-icon mb-3"></i>
                            <h6 class="card-title"><?php echo substr($file['original_name'], 0, 20) . (strlen($file['original_name']) > 20 ? '...' : ''); ?></h6>
                            <p class="card-text text-muted small"><?php echo formatFileSize($file['file_size']); ?></p>
                            <small class="text-muted">
                                <?php echo date('M d, Y', strtotime($file['created_at'])); ?><br>
                                <?php echo $file['uploaded_by_name']; ?>
                            </small>
                        </div>
                        <div class="card-footer">
                            <a href="?download=1&file_id=<?php echo $file['id']; ?>" class="btn btn-sm btn-primary">
                                <i class="fas fa-download me-1"></i>Download
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Upload File Modal -->
    <div class="modal fade" id="uploadFileModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Upload File</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="file" class="form-label">Select File</label>
                            <input type="file" class="form-control" id="file" name="file" required>
                            <div class="form-text">
                                Allowed types: Images (JPG, PNG, GIF), PDF, Word, Excel, Text files<br>
                                Maximum size: 5MB
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="project_id" class="form-label">Associate with Project (Optional)</label>
                            <select class="form-control" id="project_id" name="project_id">
                                <option value="">Select Project</option>
                                <?php
                                require_once 'project.php';
                                $projects = getAllProjects();
                                foreach ($projects as $project): ?>
                                <option value="<?php echo $project['id']; ?>"><?php echo $project['name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="task_id" class="form-label">Associate with Task (Optional)</label>
                            <select class="form-control" id="task_id" name="task_id">
                                <option value="">Select Task</option>
                                <?php
                                require_once 'task.php';
                                $tasks = getAllTasks();
                                foreach ($tasks as $task): ?>
                                <option value="<?php echo $task['id']; ?>"><?php echo $task['title']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="upload_file" class="btn btn-primary">Upload File</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- File Details Modals -->
    <?php foreach ($files as $file): ?>
    <div class="modal fade" id="fileModal<?php echo $file['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $file['original_name']; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-3 text-center">
                            <i class="fas fa-file-<?php
                                $ext = strtolower(pathinfo($file['original_name'], PATHINFO_EXTENSION));
                                echo $ext == 'pdf' ? 'pdf' :
                                     ($ext == 'doc' || $ext == 'docx' ? 'word' :
                                     ($ext == 'xls' || $ext == 'xlsx' ? 'excel' :
                                     ($ext == 'jpg' || $ext == 'jpeg' || $ext == 'png' || $ext == 'gif' ? 'image' : 'alt')));
                            ?> fa-4x text-primary mb-3"></i>
                        </div>
                        <div class="col-md-9">
                            <p><strong>File Name:</strong> <?php echo $file['original_name']; ?></p>
                            <p><strong>Size:</strong> <?php echo formatFileSize($file['file_size']); ?></p>
                            <p><strong>Type:</strong> <?php echo $file['file_type']; ?></p>
                            <p><strong>Uploaded by:</strong> <?php echo $file['uploaded_by_name']; ?></p>
                            <p><strong>Upload Date:</strong> <?php echo date('M d, Y H:i', strtotime($file['created_at'])); ?></p>
                            <?php if ($file['project_name']): ?>
                            <p><strong>Project:</strong> <?php echo $file['project_name']; ?></p>
                            <?php endif; ?>
                            <?php if ($file['task_title']): ?>
                            <p><strong>Task:</strong> <?php echo $file['task_title']; ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="?download=1&file_id=<?php echo $file['id']; ?>" class="btn btn-primary">
                        <i class="fas fa-download me-2"></i>Download
                    </a>
                    <button type="button" class="btn btn-danger" onclick="deleteFile(<?php echo $file['id']; ?>, '<?php echo $file['original_name']; ?>')">
                        <i class="fas fa-trash me-2"></i>Delete
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deleteFile(fileId, fileName) {
            if (confirm('Are you sure you want to delete the file "' + fileName + '"? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="file_id" value="' + fileId + '"><input type="hidden" name="delete_file" value="1">';
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
