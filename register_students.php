<?php include 'db.php'; ?>

<?php
if (!isset($_SESSION['faculty_id'])) {
    header("Location: faculty_login.php");
    exit();
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register'])) {
    $successCount = 0;
    $errorCount = 0;
    
    foreach ($_POST['id'] as $index => $student_id) {
        $student_id = clean_input($student_id);
        $name = clean_input($_POST['name'][$index]);
        $password = clean_input($_POST['password'][$index]);
        
        if (empty($student_id) || empty($name) || empty($password)) {
            $errorCount++;
            continue;
        }
        
        try {
            $stmt = $conn->prepare("INSERT INTO students (id, name, password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $student_id, $name, $password);
            $stmt->execute();
            $stmt->close();
            $successCount++;
        } catch (mysqli_sql_exception $e) {
            $errorCount++;
            $error = handle_db_error($e);
        }
    }
    
    $message = "Registration complete!<br>";
    $message .= "Successfully registered: $successCount students<br>";
    if ($errorCount > 0) {
        $message .= "Failed to register: $errorCount students";
    }
    
    echo "<script>alert('$message');</script>";
    
    if ($errorCount > 0 && empty($error)) {
        $error = "Some students could not be registered";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Register Students</title>
    <link rel="stylesheet" href="styles.css">
    <script>
        function addRow() {
            const container = document.getElementById('rows-container');
            const newRow = document.createElement('div');
            newRow.className = 'student-row';
            newRow.innerHTML = `
                <input type="text" name="id[]" placeholder="Student ID" required>
                <input type="text" name="name[]" placeholder="Full Name" required>
                <input type="password" name="password[]" placeholder="Password" required>
                <button type="button" class="btn remove" onclick="this.parentElement.remove()">Remove</button>
            `;
            container.appendChild(newRow);
        }
    </script>
</head>
<body>
    <div class="header">
        <h2>Register New Students</h2>
        <a href="faculty_dashboard.php" class="btn back">Back to Dashboard</a>
    </div>
    
    <div class="form-container">
        <?php if (!empty($error)): ?>
            <div class="error"><?= $error ?></div>
        <?php endif; ?>
        
        <h3>Register Multiple Students</h3>
        <form method="POST">
            <div id="rows-container" class="rows-container">
                <div class="student-row">
                    <input type="text" name="id[]" placeholder="Student ID" required>
                    <input type="text" name="name[]" placeholder="Full Name" required>
                    <input type="password" name="password[]" placeholder="Password" required>
                    <button type="button" class="btn remove" onclick="this.parentElement.remove()">Remove</button>
                </div>
            </div>
            <button type="button" class="btn blue" onclick="addRow()">Add Student</button>
            <button type="submit" name="register" class="btn green">Register Students</button>
        </form>
    </div>
    <footer class="site-footer">
        <p>Created By Mahir & Soumik on 4th of August 2025</p>
    </footer>
</body>
</html>