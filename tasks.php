<?php
require_once 'config.php';
require_once 'auth.php';
require_once 'task.php';

// Check if user has permission to access tasks
if (!isLoggedIn() || !hasRole('Employee')) {
    header("Location: index.php");
    exit();
}

$user_role = $_SESSION['user_role'];
$project_id = isset($_GET['project_id']) ? $_GET['project_id'] : null;
$tasks = $project_id ? getTasksByProject($project_id) : getAllTasks();
$users = getUsersForAssignment();
$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['create_task'])) {
        $title = $_POST['title'];
        $description = $_POST['description'];
        $project_id = $_POST['project_id'];
        $assigned_to = $_POST['assigned_to'];
        $priority = $_POST['priority'];
        $status = $_POST['status'];
        $due_date = $_POST['due_date'];

        if (createTask($title, $description, $project_id, $assigned_to, $priority, $status, $due_date)) {
            $success = 'Task created successfully!';
            $tasks = $project_id ? getTasksByProject($project_id) : getAllTasks(); // Refresh the list
        } else {
            $error = 'Error creating task';
        }
    } elseif (isset($_POST['update_task'])) {
        $task_id = $_POST['task_id'];
        $title = $_POST['title'];
        $description = $_POST['description'];
        $assigned_to = $_POST['assigned_to'];
        $priority = $_POST['priority'];
        $status = $_POST['status'];
        $due_date = $_POST['due_date'];

        if (updateTask($task_id, $title, $description, $assigned_to, $priority, $status, $due_date)) {
            $success = 'Task updated successfully!';
            $tasks = $project_id ? getTasksByProject($project_id) : getAllTasks(); // Refresh the list
        } else {
            $error = 'Error updating task';
        }
    } elseif (isset($_POST['update_status'])) {
        $task_id = $_POST['task_id'];
        $status = $_POST['status'];

        if (updateTaskStatus($task_id, $status)) {
            $success = 'Task status updated successfully!';
            $tasks = $project_id ? getTasksByProject($project_id) : getAllTasks(); // Refresh the list
        } else {
            $error = 'Error updating task status';
        }
    } elseif (isset($_POST['delete_task'])) {
        $task_id = $_POST['task_id'];

        if (deleteTask($task_id)) {
            $success = 'Task deleted successfully!';
            $tasks = $project_id ? getTasksByProject($project_id) : getAllTasks(); // Refresh the list
        } else {
            $error = 'Error deleting task';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Management System - Tasks</title>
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
        .task-card {
            transition: transform 0.2s;
            cursor: pointer;
        }
        .task-card:hover {
            transform: translateY(-5px);
        }
        .priority-urgent { border-left: 5px solid #dc3545; }
        .priority-high { border-left: 5px solid #fd7e14; }
        .priority-medium { border-left: 5px solid #0dcaf0; }
        .priority-low { border-left: 5px solid #198754; }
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
                    <a class="nav-link active" href="tasks.php">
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
                <h2>Tasks</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createTaskModal">
                    <i class="fas fa-plus me-2"></i>Create Task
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

            <!-- Tasks Grid -->
            <div class="row">
                <?php if (empty($tasks)): ?>
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="fas fa-tasks fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">No tasks found</h4>
                        <p class="text-muted">Create your first task to get started</p>
                    </div>
                </div>
                <?php else: ?>
                <?php foreach ($tasks as $task): ?>
                <div class="col-md-4 mb-4">
                    <div class="card task-card h-100 priority-<?php echo strtolower($task['priority']); ?>" data-bs-toggle="modal" data-bs-target="#taskModal<?php echo $task['id']; ?>">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo $task['title']; ?></h5>
                            <p class="card-text text-muted"><?php echo substr($task['description'], 0, 100) . (strlen($task['description']) > 100 ? '...' : ''); ?></p>
                            <div class="mb-2">
                                <span class="badge bg-<?php
                                    echo $task['priority'] == 'Urgent' ? 'danger' :
                                         ($task['priority'] == 'High' ? 'warning' :
                                         ($task['priority'] == 'Medium' ? 'info' : 'success')); ?>">
                                    <?php echo $task['priority']; ?>
                                </span>
                                <span class="badge bg-<?php
                                    echo $task['status'] == 'Done' ? 'success' :
                                         ($task['status'] == 'In Progress' ? 'primary' :
                                         ($task['status'] == 'Review' ? 'warning' : 'secondary')); ?>">
                                    <?php echo $task['status']; ?>
                                </span>
                            </div>
                            <small class="text-muted">
                                <i class="fas fa-calendar me-1"></i><?php echo $task['due_date'] ? date('M d, Y', strtotime($task['due_date'])) : 'No due date'; ?>
                            </small>
                        </div>
                        <div class="card-footer">
                            <small class="text-muted">
                                Project: <?php echo $task['project_name']; ?><br>
                                Assigned to: <?php echo $task['assigned_to_name'] ?: 'Unassigned'; ?>
                            </small>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Create Task Modal -->
    <div class="modal fade" id="createTaskModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Task</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="title" class="form-label">Task Title</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="project_id" class="form-label">Project</label>
                            <select class="form-control" id="project_id" name="project_id" required>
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
                            <label for="assigned_to" class="form-label">Assign To</label>
                            <select class="form-control" id="assigned_to" name="assigned_to">
                                <option value="">Select User</option>
                                <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>"><?php echo $user['full_name'] . ' (' . $user['role'] . ')'; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <label for="priority" class="form-label">Priority</label>
                                <select class="form-control" id="priority" name="priority" required>
                                    <option value="Low">Low</option>
                                    <option value="Medium" selected>Medium</option>
                                    <option value="High">High</option>
                                    <option value="Urgent">Urgent</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-control" id="status" name="status" required>
                                    <option value="To Do">To Do</option>
                                    <option value="In Progress">In Progress</option>
                                    <option value="Review">Review</option>
                                    <option value="Done">Done</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="due_date" class="form-label">Due Date</label>
                            <input type="date" class="form-control" id="due_date" name="due_date">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create_task" class="btn btn-primary">Create Task</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Task Details Modals -->
    <?php foreach ($tasks as $task): ?>
    <div class="modal fade" id="taskModal<?php echo $task['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $task['title']; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p><strong>Description:</strong> <?php echo $task['description']; ?></p>
                    <p><strong>Project:</strong> <?php echo $task['project_name']; ?></p>
                    <p><strong>Priority:</strong> <span class="badge bg-<?php
                        echo $task['priority'] == 'Urgent' ? 'danger' :
                             ($task['priority'] == 'High' ? 'warning' :
                             ($task['priority'] == 'Medium' ? 'info' : 'success')); ?>">
                        <?php echo $task['priority']; ?>
                    </span></p>
                    <p><strong>Status:</strong> <span class="badge bg-<?php
                        echo $task['status'] == 'Done' ? 'success' :
                             ($task['status'] == 'In Progress' ? 'primary' :
                             ($task['status'] == 'Review' ? 'warning' : 'secondary')); ?>">
                        <?php echo $task['status']; ?>
                    </span></p>
                    <p><strong>Due Date:</strong> <?php echo $task['due_date'] ? date('M d, Y', strtotime($task['due_date'])) : 'No due date'; ?></p>
                    <p><strong>Assigned to:</strong> <?php echo $task['assigned_to_name'] ?: 'Unassigned'; ?></p>
                    <p><strong>Created by:</strong> <?php echo $task['created_by_name']; ?></p>
                </div>
                <div class="modal-footer">
                    <a href="files.php?task_id=<?php echo $task['id']; ?>" class="btn btn-info">
                        <i class="fas fa-file me-2"></i>View Files
                    </a>
                    <button type="button" class="btn btn-primary" onclick="editTask(<?php echo $task['id']; ?>)">
                        <i class="fas fa-edit me-2"></i>Edit
                    </button>
                    <button type="button" class="btn btn-danger" onclick="deleteTask(<?php echo $task['id']; ?>, '<?php echo $task['title']; ?>')">
                        <i class="fas fa-trash me-2"></i>Delete
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editTask(taskId) {
            // This would typically load task data into the edit form
            alert('Edit functionality would be implemented here');
        }

        function deleteTask(taskId, taskTitle) {
            if (confirm('Are you sure you want to delete the task "' + taskTitle + '"? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="task_id" value="' + taskId + '"><input type="hidden" name="delete_task" value="1">';
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
