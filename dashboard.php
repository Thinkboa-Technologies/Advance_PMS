<?php
require_once 'config.php';
require_once 'auth.php';
require_once 'project.php';
require_once 'task.php';
require_once 'file.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: index.php");
    exit();
}

$user_role = $_SESSION['user_role'];
$user_name = $_SESSION['full_name'];

// Get dashboard data based on role
$projects = [];
$tasks = [];
$files = [];
$stats = [];

if (hasRole('Admin') || hasRole('Supervisor')) {
    $projects = getAllProjects();
    $tasks = getAllTasks();
    $files = getAllFiles();
} elseif (hasRole('Manager')) {
    $projects = getMyProjects();
    $tasks = getMyTasks();
    $files = getMyFiles();
} else { // Employee
    $tasks = getMyTasks();
    $files = getMyFiles();
}

// Get statistics
if (hasRole('Admin') || hasRole('Supervisor') || hasRole('Manager')) {
    $total_projects = count($projects);
    $total_tasks = count($tasks);
    $completed_tasks = count(array_filter($tasks, function($task) {
        return $task['status'] == 'Done';
    }));
    $overdue_tasks = count(getOverdueTasks());
} else {
    $total_tasks = count($tasks);
    $completed_tasks = count(array_filter($tasks, function($task) {
        return $task['status'] == 'Done';
    }));
    $overdue_tasks = count(array_filter($tasks, function($task) {
        return $task['status'] != 'Done' && strtotime($task['due_date']) < time();
    }));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Management System - Dashboard</title>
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
        .stats-card {
            transition: transform 0.2s;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
            .sidebar {
                position: fixed;
                z-index: 1000;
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
                    <a class="nav-link active" href="dashboard.php">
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
                <h2>Welcome, <?php echo $user_name; ?>!</h2>
                <div>
                    <span class="badge bg-primary fs-6"><?php echo $user_role; ?></span>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <?php if (hasRole('Manager')): ?>
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="card-body text-center">
                            <i class="fas fa-project-diagram fa-2x text-primary mb-2"></i>
                            <h5 class="card-title">Total Projects</h5>
                            <h3 class="text-primary"><?php echo $total_projects; ?></h3>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="card-body text-center">
                            <i class="fas fa-tasks fa-2x text-info mb-2"></i>
                            <h5 class="card-title">Total Tasks</h5>
                            <h3 class="text-info"><?php echo $total_tasks; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="card-body text-center">
                            <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                            <h5 class="card-title">Completed</h5>
                            <h3 class="text-success"><?php echo $completed_tasks; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="card-body text-center">
                            <i class="fas fa-exclamation-triangle fa-2x text-warning mb-2"></i>
                            <h5 class="card-title">Overdue</h5>
                            <h3 class="text-warning"><?php echo $overdue_tasks; ?></h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Projects -->
            <?php if (hasRole('Manager') && !empty($projects)): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Recent Projects</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Status</th>
                                            <th>Start Date</th>
                                            <th>End Date</th>
                                            <th>Created By</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (array_slice($projects, 0, 5) as $project): ?>
                                        <tr>
                                            <td><?php echo $project['name']; ?></td>
                                            <td>
                                                <span class="badge bg-<?php
                                                    echo $project['status'] == 'Completed' ? 'success' :
                                                         ($project['status'] == 'In Progress' ? 'primary' :
                                                         ($project['status'] == 'On Hold' ? 'warning' : 'secondary')); ?>">
                                                    <?php echo $project['status']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($project['start_date'])); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($project['end_date'])); ?></td>
                                            <td><?php echo $project['created_by_name']; ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Recent Tasks -->
            <?php if (!empty($tasks)): ?>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Recent Tasks</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Project</th>
                                            <th>Priority</th>
                                            <th>Status</th>
                                            <th>Due Date</th>
                                            <?php if (hasRole('Manager')): ?>
                                            <th>Assigned To</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (array_slice($tasks, 0, 5) as $task): ?>
                                        <tr>
                                            <td><?php echo $task['title']; ?></td>
                                            <td><?php echo $task['project_name']; ?></td>
                                            <td>
                                                <span class="badge bg-<?php
                                                    echo $task['priority'] == 'Urgent' ? 'danger' :
                                                         ($task['priority'] == 'High' ? 'warning' :
                                                         ($task['priority'] == 'Medium' ? 'info' : 'secondary')); ?>">
                                                    <?php echo $task['priority']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php
                                                    echo $task['status'] == 'Done' ? 'success' :
                                                         ($task['status'] == 'In Progress' ? 'primary' :
                                                         ($task['status'] == 'Review' ? 'warning' : 'secondary')); ?>">
                                                    <?php echo $task['status']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo $task['due_date'] ? date('M d, Y', strtotime($task['due_date'])) : 'No due date'; ?></td>
                                            <?php if (hasRole('Manager')): ?>
                                            <td><?php echo $task['assigned_to_name'] ?: 'Unassigned'; ?></td>
                                            <?php endif; ?>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
