# Project Management System (PMS)

An advanced project management system built with PHP and MySQL, featuring role-based access control and file handling capabilities.

## Features

- **Project Management**: Create, update, and manage projects with different statuses
- **Task Management**: Assign and track tasks with priorities and due dates
- **File Handling**: Upload and download files related to projects and tasks
- **Role-Based Access**:
  - **Admin**: Full system access, user management
  - **Supervisor**: Manage projects and oversee tasks
  - **Manager**: Create projects and assign tasks
  - **Employee**: View and update assigned tasks
- **Dashboard**: Role-specific dashboards with statistics and recent activities

## Setup Instructions

### 1. Database Setup

1. Start XAMPP and ensure MySQL is running
2. Open phpMyAdmin (http://localhost/phpmyadmin)
3. Create a new database named `advance_pms`
4. Import the `database.sql` file to set up tables and sample data

### 2. File Setup

1. Copy all files to your XAMPP htdocs directory:
   ```
   /Applications/XAMPP/xamppfiles/htdocs/advance_pms/
   ```

2. Ensure the `uploads/` directory exists and is writable:
   ```
   /Applications/XAMPP/xamppfiles/htdocs/advance_pms/uploads/
   ```

### 3. Access the Application

Open your browser and go to:
```
http://localhost/advance_pms/index.php
```

## Default Login Credentials

- **Admin**: `admin` / `admin123`
- **Supervisor**: `supervisor1` / `admin123`
- **Manager**: `manager1` / `admin123`
- **Employee**: `employee1` / `admin123`

## File Structure

```
advance_pms/
├── index.php          # Login page
├── dashboard.php      # Main dashboard
├── projects.php       # Project management
├── tasks.php          # Task management
├── files.php          # File management
├── users.php          # User management (Admin only)
├── profile.php        # User profile
├── logout.php         # Logout
├── config.php         # Database configuration
├── auth.php           # Authentication functions
├── project.php        # Project CRUD operations
├── task.php           # Task CRUD operations
├── file.php           # File handling operations
├── database.sql       # Database schema and sample data
├── uploads/           # File upload directory
└── README.md          # This file
```

## Security Features

- Password hashing using bcrypt
- SQL injection prevention with prepared statements
- Role-based access control
- File upload validation and size limits
- Session-based authentication

## Technologies Used

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, Bootstrap 5, Font Awesome
- **Server**: XAMPP (Apache + MySQL)

## Support

For issues or questions, please check the application logs or contact the system administrator.
