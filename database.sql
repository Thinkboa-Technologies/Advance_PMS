-- Project Management System Database Schema

CREATE DATABASE IF NOT EXISTS advance_pms;
USE advance_pms;

-- Users table with roles
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('Admin', 'Supervisor', 'Manager', 'Employee') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Projects table
CREATE TABLE projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    start_date DATE,
    end_date DATE,
    status ENUM('Planning', 'In Progress', 'On Hold', 'Completed', 'Cancelled') DEFAULT 'Planning',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Tasks table
CREATE TABLE tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    project_id INT NOT NULL,
    assigned_to INT,
    priority ENUM('Low', 'Medium', 'High', 'Urgent') DEFAULT 'Medium',
    status ENUM('To Do', 'In Progress', 'Review', 'Done') DEFAULT 'To Do',
    due_date DATE,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Files table for file handling
CREATE TABLE files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT NOT NULL,
    file_type VARCHAR(100),
    uploaded_by INT NOT NULL,
    project_id INT,
    task_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE
);

-- Insert default admin user (password: admin123 - hashed)
INSERT INTO users (username, password, email, full_name, role) VALUES
('admin', '$2y$12$V3AhNT03d0kQ.qVE/KhRDep0SetpvVi3oC7rVjG9GKEn38aTldKZ2', 'admin@example.com', 'System Administrator', 'Admin');

-- Insert sample users for testing
INSERT INTO users (username, password, email, full_name, role) VALUES
('supervisor1', '$2y$12$V3AhNT03d0kQ.qVE/KhRDep0SetpvVi3oC7rVjG9GKEn38aTldKZ2', 'supervisor@example.com', 'John Supervisor', 'Supervisor'),
('manager1', '$2y$12$V3AhNT03d0kQ.qVE/KhRDep0SetpvVi3oC7rVjG9GKEn38aTldKZ2', 'manager@example.com', 'Jane Manager', 'Manager'),
('employee1', '$2y$12$V3AhNT03d0kQ.qVE/KhRDep0SetpvVi3oC7rVjG9GKEn38aTldKZ2', 'employee@example.com', 'Bob Employee', 'Employee');

-- Insert sample projects
INSERT INTO projects (name, description, start_date, end_date, status, created_by) VALUES
('Website Redesign', 'Complete overhaul of company website', '2023-01-01', '2023-06-01', 'In Progress', 1),
('Mobile App Development', 'Develop new mobile application', '2023-02-01', '2023-08-01', 'Planning', 2);

-- Insert sample tasks
INSERT INTO tasks (title, description, project_id, assigned_to, priority, status, due_date, created_by) VALUES
('Design Homepage', 'Create wireframes and mockups for homepage', 1, 4, 'High', 'In Progress', '2023-03-01', 1),
('Develop Backend API', 'Build RESTful API for the application', 2, 3, 'High', 'To Do', '2023-04-01', 2);
