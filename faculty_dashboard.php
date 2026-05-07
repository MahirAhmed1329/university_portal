<?php include 'db.php'; ?>

<?php
if (!isset($_SESSION['faculty_id'])) {
    header("Location: faculty_login.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Faculty Dashboard</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="header">
        <h2>Welcome, Faculty <?php echo $_SESSION['faculty_id']; ?></h2>
        <a href="logout.php" class="btn logout">Logout</a>
    </div>
    
    <div class="dashboard-container">
        <h3>Faculty Actions</h3>
        <div class="button-group">
            <a href="grade_management.php" class="btn blue">Grade Management</a>
            <a href="register_students.php" class="btn blue">Register Students</a>
            <a href="course_history.php" class="btn blue">View Course History</a>
        </div>
    </div>
    <footer class="site-footer">
        <p>Created By Mahir & Soumik on 4th of August 2025</p>
    </footer>
</body>
</html>