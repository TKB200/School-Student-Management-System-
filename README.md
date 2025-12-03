# School Management System

## Setup Instructions

1.  **Database Setup**:
    *   Open your database management tool (e.g., phpMyAdmin).
    *   Create a new database named `school_db` (or whatever you prefer).
    *   Import the `db_schema.sql` file located in this directory into your database.

2.  **Configuration**:
    *   Open `config.php`.
    *   Update the `$servername`, `$username`, `$password`, and `$dbname` variables to match your local database credentials.

3.  **Running the Application**:
    *   Place this entire folder in your web server's root directory (e.g., `htdocs` in XAMPP).
    *   Open your browser and navigate to `http://localhost/SMSSystem/`.

## Default Admin Credentials
*   **Username**: AminVNS
*   **Password**: VNS123

## Features
*   **Login**: Role-based login for Admin, Teachers, and Students.
*   **Registration**: Separate registration pages for Students and Teachers.
*   **Teacher Dashboard**:
    *   Mark Attendance (Grade/Class/Date).
    *   Enter Marks (Auto-creates subjects if missing for a Grade).
    *   Request Leave & Assign Work.
*   **Student Dashboard**:
    *   View Attendance Stats & History.
    *   View Academic Progress (Marks for all years).
*   **Admin Dashboard**:
    *   System Overview.
    *   Monitor Attendance.
    *   Manage Teacher Leaves.
