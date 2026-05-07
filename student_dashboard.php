<?php include 'db.php'; ?>

<?php
if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit();
}

$id = $_SESSION['student_id'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="header">
        <h2>Welcome, Student <?php echo $id; ?></h2>
        <a href="logout.php" class="btn logout">Logout</a>
    </div>
    
    <div class="dashboard-container">
        <h3>Your Results</h3>
        <table>
            <tr><th>Course Code</th><th>Course Name</th><th>Credits</th><th>Grade</th><th>GP</th></tr>
            <?php
            $q = "SELECT 
                    c.code, c.name, c.credit, 
                    r.grade, gp.gp
                  FROM enrollment e
                  JOIN course_offering co ON e.course_offering_id = co.id
                  JOIN courses c ON co.course_code = c.code
                  JOIN results r ON e.id = r.enrollment_id
                  JOIN grade_points gp ON r.grade = gp.grade
                  WHERE e.student_id = ?";
            $stmt = $conn->prepare($q);
            $stmt->bind_param("s", $id);
            $stmt->execute();
            $r = $stmt->get_result();
            
            $total_quality_points = 0;
            $total_credits = 0;
            while ($row = $r->fetch_assoc()) {
                $credit = $row['credit'];
                $credit_display = (int)$credit == $credit ? (int)$credit : number_format($credit, 1);
                
                echo "<tr>
                        <td>{$row['code']}</td>
                        <td>{$row['name']}</td>
                        <td>{$credit_display}</td>
                        <td>{$row['grade']}</td>
                        <td>{$row['gp']}</td>
                      </tr>";
                $total_quality_points += $row['gp'] * $row['credit'];
                $total_credits += $row['credit'];
            }
            
            $cgpa = $total_credits ? $total_quality_points / $total_credits : 0;
            $total_credits_display = (int)$total_credits == $total_credits ? 
                                     (int)$total_credits : number_format($total_credits, 1);
            
            echo "<tr class='total-row'>
                    <td colspan='3'>Total Credits</td>
                    <td colspan='2'>{$total_credits_display}</td>
                  </tr>
                  <tr class='total-row'>
                    <td colspan='3'>CGPA</td>
                    <td colspan='2'>".number_format($cgpa, 2)."</td>
                  </tr>";
            ?>
        </table>
    </div>
    <footer class="site-footer">
        <p>Created By Mahir & Soumik on 4th of August 2025</p>
    </footer>
</body>
</html>