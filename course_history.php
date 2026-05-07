<?php include 'db.php'; ?>

<?php
if (!isset($_SESSION['faculty_id'])) {
    header("Location: faculty_login.php");
    exit();
}

// Get all courses
$courses = $conn->query("SELECT * FROM courses");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Course History</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="header">
        <h2>Course History</h2>
        <a href="faculty_dashboard.php" class="btn back">Back to Dashboard</a>
    </div>
    
    <div class="dashboard-container">
        <h3>All Courses</h3>
        <table>
            <tr><th>Course Code</th><th>Course Name</th><th>Credit Hours</th></tr>
            <?php while ($course = $courses->fetch_assoc()): ?>
                <tr>
                    <td><?= $course['code'] ?></td>
                    <td><?= $course['name'] ?></td>
                    <td><?= $course['credit'] ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
    <footer class="site-footer">
        <p>Created By Mahir & Soumik on 4th of August 2025</p>
    </footer>
</body>
</html>