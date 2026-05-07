<?php include 'db.php'; ?>

<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = clean_input($_POST['id']);
    $password = clean_input($_POST['password']);
    
    $stmt = $conn->prepare("SELECT id FROM students WHERE id = ? AND password = ?");
    $stmt->bind_param("ss", $id, $password);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $_SESSION['student_id'] = $id;
        header("Location: student_dashboard.php");
        exit();
    } else {
        $error = "Invalid credentials";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Login</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="center-container">
    <div class="login-box">
        <h2>Student Login</h2>
        <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>
        <form method="POST">
            <input type="text" name="id" placeholder="Student ID" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" class="btn blue">Login</button>
        </form>
        <a href="index.html" class="btn back">Back to Home</a>
    </div>
    <footer class="site-footer">
        <p>Created By Mahir & Soumik on 4th of August 2025</p>
    </footer>
</body>
</html>