<?php
require_once 'config.php';
require_once 'auth.php';
require_once 'project.php';

// Check if user has permission to access projects
if (!isLoggedIn() || !hasRole('Manager')) {
    header("Location: index.php");
    exit();
}

$user_role = $_SESSION['user_role'];
$projects = getAllProjects();
$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['create_project'])) {
        $name = $_POST['name'];
        $description = $_POST['description'];
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $status = $_POST['status'];

        if (createProject($name, $description, $start_date, $end_date, $status)) {
            $success = 'Project created successfully!';
            $projects = getAllProjects(); // Refresh the list
        } else {
            $error = 'Error creating project';
        }
    } elseif (isset($_POST['update_project'])) {
        $project_id = $_POST['project_id'];
        $name = $_POST['name'];
        $description = $_POST['description'];
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $status = $_POST['status'];

        if (updateProject($project_id, $name, $description, $start_date, $end_date, $status)) {
            $success = 'Project updated successfully!';
            $projects = getAllProjects(); // Refresh the list
        } else {
            $error = 'Error updating project';
        }
    } elseif (isset($_POST['delete_project'])) {
        $project_id = $_POST['project_id'];

        if (deleteProject($project_id)) {
            $success = 'Project deleted successfully!';
            $projects = getAllProjects(); // Refresh the list
        } else {
            $error = 'Error deleting project';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Management System - Projects</title>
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
        .project-card {
            transition: transform 0.2s;
            cursor: pointer;
        }
        .project-card:hover {
            transform: translateY(-5px);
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
                <li class="nav-item">
                    <a class="nav-link active" href="projects.php">
                        <i class="fas fa-project-diagram me-2"></i>Projects
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="tasks.php">
                        <i class="fas fa-tasks me-2"></i>Tasks
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="files.php">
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
                <h2>Projects</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createProjectModal">
                    <i class="fas fa-plus me-2"></i>Create Project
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

            <!-- Projects Grid -->
            <div class="row">
                <?php if (empty($projects)): ?>
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="fas fa-project-diagram fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">No projects found</h4>
                        <p class="text-muted">Create your first project to get started</p>
                    </div>
                </div>
                <?php else: ?>
                <?php foreach ($projects as $project): ?>
                <div class="col-md-4 mb-4">
                    <div class="card project-card h-100" data-bs-toggle="modal" data-bs-target="#projectModal<?php echo $project['id']; ?>">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo $project['name']; ?></h5>
                            <p class="card-text text-muted"><?php echo substr($project['description'], 0, 100) . (strlen($project['description']) > 100 ? '...' : ''); ?></p>
                            <div class="mb-2">
                                <span class="badge bg-<?php
                                    echo $project['status'] == 'Completed' ? 'success' :
                                         ($project['status'] == 'In Progress' ? 'primary' :
                                         ($project['status'] == 'On Hold' ? 'warning' : 'secondary')); ?>">
                                    <?php echo $project['status']; ?>
                                </span>
                            </div>
                            <small class="text-muted">
                                <i class="fas fa-calendar me-1"></i><?php echo date('M d, Y', strtotime($project['start_date'])); ?> - <?php echo date('M d, Y', strtotime($project['end_date'])); ?>
                            </small>
                        </div>
                        <div class="card-footer">
                            <small class="text-muted">Created by <?php echo $project['created_by_name']; ?></small>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Create Project Modal -->
    <div class="modal fade" id="createProjectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Project</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="name" class="form-label">Project Name</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <label for="start_date" class="form-label">Start Date</label>
                                <input type="date" class="form-control" id="start_date" name="start_date" required>
                            </div>
                            <div class="col-md-6">
                                <label for="end_date" class="form-label">End Date</label>
                                <input type="date" class="form-control" id="end_date" name="end_date" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-control" id="status" name="status" required>
                                <option value="Planning">Planning</option>
                                <option value="In Progress">In Progress</option>
                                <option value="On Hold">On Hold</option>
                                <option value="Completed">Completed</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create_project" class="btn btn-primary">Create Project</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Project Details Modals -->
    <?php foreach ($projects as $project): ?>
    <div class="modal fade" id="projectModal<?php echo $project['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $project['name']; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p><strong>Description:</strong> <?php echo $project['description']; ?></p>
                    <p><strong>Status:</strong> <span class="badge bg-<?php
                        echo $project['status'] == 'Completed' ? 'success' :
                             ($project['status'] == 'In Progress' ? 'primary' :
                             ($project['status'] == 'On Hold' ? 'warning' : 'secondary')); ?>">
                        <?php echo $project['status']; ?>
                    </span></p>
                    <p><strong>Duration:</strong> <?php echo date('M d, Y', strtotime($project['start_date'])); ?> - <?php echo date('M d, Y', strtotime($project['end_date'])); ?></p>
                    <p><strong>Created by:</strong> <?php echo $project['created_by_name']; ?></p>

                    <?php
                    $stats = getProjectStats($project['id']);
                    if ($stats):
                    ?>
                    <hr>
                    <h6>Project Statistics</h6>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center">
                                <h4 class="text-primary"><?php echo $stats['total_tasks']; ?></h4>
                                <small>Total Tasks</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h4 class="text-success"><?php echo $stats['completed_tasks']; ?></h4>
                                <small>Completed</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h4 class="text-info"><?php echo $stats['in_progress_tasks']; ?></h4>
                                <small>In Progress</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h4 class="text-warning"><?php echo $stats['todo_tasks']; ?></h4>
                                <small>To Do</small>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <a href="tasks.php?project_id=<?php echo $project['id']; ?>" class="btn btn-info">
                        <i class="fas fa-tasks me-2"></i>View Tasks
                    </a>
                    <a href="files.php?project_id=<?php echo $project['id']; ?>" class="btn btn-secondary">
                        <i class="fas fa-file me-2"></i>View Files
                    </a>
                    <button type="button" class="btn btn-primary" onclick="editProject(<?php echo $project['id']; ?>)">
                        <i class="fas fa-edit me-2"></i>Edit
                    </button>
                    <button type="button" class="btn btn-danger" onclick="deleteProject(<?php echo $project['id']; ?>, '<?php echo $project['name']; ?>')">
                        <i class="fas fa-trash me-2"></i>Delete
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editProject(projectId) {
            // This would typically load project data into the edit form
            alert('Edit functionality would be implemented here');
        }

        function deleteProject(projectId, projectName) {
            if (confirm('Are you sure you want to delete the project "' + projectName + '"? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="project_id" value="' + projectId + '"><input type="hidden" name="delete_project" value="1">';
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
