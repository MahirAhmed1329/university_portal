<?php include 'db.php'; ?>
<?php
if (!isset($_SESSION['faculty_id'])) {
    header("Location: faculty_login.php");
    exit();
}

$faculty_id = $_SESSION['faculty_id'];

// Get current semester if not selected
$semester_id = $_GET['semester_id'] ?? 0;
if (!$semester_id) {
    $current_semester = $conn->query("
        SELECT * FROM semester 
        WHERE start_date <= CURDATE() AND end_date >= CURDATE() 
        LIMIT 1
    ")->fetch_assoc();
    $semester_id = $current_semester['id'] ?? 0;
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $course_offering_id = $_POST['course_offering_id'];
    $enrollment_ids = $_POST['enrollment_id'] ?? [];
    $grades = $_POST['grade'] ?? [];
    $new_student_ids = $_POST['new_student_id'] ?? [];
    $new_grades = $_POST['new_grade'] ?? [];
    
    $successCount = 0;
    $errorCount = 0;
    $errors = [];
    
    // Process existing students
    foreach ($enrollment_ids as $index => $enrollment_id) {
        if (!isset($grades[$index])) continue;
        
        $grade = clean_input($grades[$index]);
        
        try {
            $stmt = $conn->prepare("
                INSERT INTO results (enrollment_id, grade)
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE grade = ?
            ");
            $stmt->bind_param("iss", $enrollment_id, $grade, $grade);
            $stmt->execute();
            $successCount++;
        } catch (mysqli_sql_exception $e) {
            $errorCount++;
            $errors[] = handle_db_error($e);
        }
    }
    
    // Process new students
    foreach ($new_student_ids as $index => $student_id) {
        if (!isset($new_grades[$index]) || empty($student_id)) continue;
        
        $student_id = clean_input($student_id);
        $grade = clean_input($new_grades[$index]);
        
        try {
            // Check if student exists
            $stmt = $conn->prepare("SELECT id FROM students WHERE id = ?");
            $stmt->bind_param("s", $student_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows == 0) {
                $errors[] = "Student $student_id does not exist";
                $errorCount++;
                continue;
            }
            
            // Enroll student in course
            $stmt = $conn->prepare("
                INSERT INTO enrollment (student_id, course_offering_id)
                VALUES (?, ?)
            ");
            $stmt->bind_param("si", $student_id, $course_offering_id);
            $stmt->execute();
            $enrollment_id = $stmt->insert_id;
            
            // Add grade
            $stmt = $conn->prepare("
                INSERT INTO results (enrollment_id, grade)
                VALUES (?, ?)
            ");
            $stmt->bind_param("is", $enrollment_id, $grade);
            $stmt->execute();
            $successCount++;
        } catch (mysqli_sql_exception $e) {
            $errorCount++;
            if ($e->getCode() == 1062) {
                $errors[] = "Student $student_id is already enrolled";
            } else {
                $errors[] = handle_db_error($e);
            }
        }
    }
    
    // Show success/error messages
    if ($successCount > 0) {
        $message = "Successfully processed $successCount student(s)";
        if ($errorCount > 0) {
            $message .= ". Errors: " . implode(", ", array_unique($errors));
        }
        echo "<script>alert('$message');</script>";
    } elseif ($errorCount > 0) {
        $error = "Errors: " . implode(", ", array_unique($errors));
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Grade Management | Metropolitan University</title>
    <link rel="stylesheet" href="styles.css">
    <script>
        const gradeMap = <?= json_encode($grade_map) ?>;
        
        function updateGP(selectElement, elementId) {
            const grade = selectElement.value;
            document.getElementById(elementId).textContent = gradeMap[grade] || '';
        }
        
        function addNewStudentRow() {
            const container = document.getElementById('new-students-container');
            const rowCount = container.children.length;
            const newRow = document.createElement('div');
            newRow.className = 'result-row';
            newRow.innerHTML = `
                <input type="text" name="new_student_id[]" placeholder="Student ID" required>
                <select name="new_grade[]" onchange="updateGP(this, 'new-gp-${rowCount}')" required>
                    <option value="">Select Grade</option>
                    <?php foreach ($grade_map as $grade => $gp): ?>
                        <option value="<?= $grade ?>"><?= $grade ?></option>
                    <?php endforeach; ?>
                </select>
                <span>GP: <span id="new-gp-${rowCount}"></span></span>
                <button type="button" class="btn remove" onclick="this.parentElement.remove()">Remove</button>
            `;
            container.appendChild(newRow);
        }
    </script>
</head>
<body>
    <div class="header">
        <h2>Grade Management</h2>
        <a href="faculty_dashboard.php" class="btn back">Back to Dashboard</a>
        <a href="logout.php" class="btn logout">Logout</a>
    </div>
    
    <div class="dashboard-container">
        <div class="form-section">
            <h3>Select Course</h3>
            <form method="GET">
                <div class="form-group">
                    <label>Semester:</label>
                    <select name="semester_id" onchange="this.form.submit()">
                        <?php
                        $semesters = $conn->query("SELECT * FROM semester ORDER BY start_date DESC");
                        while ($semester = $semesters->fetch_assoc()):
                        ?>
                            <option value="<?= $semester['id'] ?>" 
                                <?= ($semester_id == $semester['id']) ? 'selected' : '' ?>>
                                <?= $semester['name'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </form>
            
            <?php if ($semester_id): ?>
                <div class="form-group">
                    <label>Select Course:</label>
                    <form method="GET">
                        <input type="hidden" name="semester_id" value="<?= $semester_id ?>">
                        <select name="course_offering_id" onchange="this.form.submit()">
                            <option value="">Select a course</option>
                            <?php
                            $courses = $conn->prepare("
                                SELECT co.id, c.code, c.name
                                FROM faculty_assignment fa
                                JOIN course_offering co ON fa.course_offering_id = co.id
                                JOIN courses c ON co.course_code = c.code
                                WHERE fa.faculty_id = ? AND co.semester_id = ?
                            ");
                            $courses->bind_param("si", $faculty_id, $semester_id);
                            $courses->execute();
                            $course_result = $courses->get_result();
                            
                            if ($course_result->num_rows > 0) {
                                while ($course = $course_result->fetch_assoc()):
                            ?>
                                <option value="<?= $course['id'] ?>" 
                                    <?= (isset($_GET['course_offering_id']) && $_GET['course_offering_id'] == $course['id']) ? 'selected' : '' ?>>
                                    <?= $course['code'] ?> - <?= $course['name'] ?>
                                </option>
                            <?php 
                                endwhile;
                            } else {
                                echo "<option value=''>No courses assigned</option>";
                            }
                            ?>
                        </select>
                    </form>
                </div>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($_GET['course_offering_id'])): 
            $course_offering_id = clean_input($_GET['course_offering_id']);
            
            // Fetch course info
            $course_info = $conn->prepare("
                SELECT c.code, c.name, s.name AS semester
                FROM course_offering co
                JOIN courses c ON co.course_code = c.code
                JOIN semester s ON co.semester_id = s.id
                WHERE co.id = ?
            ");
            $course_info->bind_param("i", $course_offering_id);
            $course_info->execute();
            $course = $course_info->get_result()->fetch_assoc();
            
            // Fetch existing students
            $students = $conn->prepare("
                SELECT 
                    e.id AS enrollment_id,
                    st.id AS student_id,
                    st.name AS student_name,
                    r.grade
                FROM enrollment e
                JOIN students st ON e.student_id = st.id
                LEFT JOIN results r ON e.id = r.enrollment_id
                WHERE e.course_offering_id = ?
                ORDER BY st.name
            ");
            $students->bind_param("i", $course_offering_id);
            $students->execute();
            $student_result = $students->get_result();
            $student_count = $student_result->num_rows;
            ?>
            
            <div class="grade-entry-section">
                <h3>Enter Grades: <?= $course['code'] ?> - <?= $course['name'] ?> (<?= $course['semester'] ?>)</h3>
                
                <form method="POST">
                    <input type="hidden" name="course_offering_id" value="<?= $course_offering_id ?>">
                    
                    <h4>Existing Students</h4>
                    <?php if ($student_count > 0): ?>
                    <table>
                        <tr>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>Grade</th>
                            <th>GP</th>
                        </tr>
                        <?php
                        while ($student = $student_result->fetch_assoc()):
                            $current_grade = $student['grade'] ?? '';
                        ?>
                            <tr>
                                <td><?= $student['student_id'] ?></td>
                                <td><?= $student['student_name'] ?></td>
                                <td>
                                    <input type="hidden" name="enrollment_id[]" value="<?= $student['enrollment_id'] ?>">
                                    <select name="grade[]" onchange="updateGP(this, 'gp-<?= $student['enrollment_id'] ?>')">
                                        <option value="">Select Grade</option>
                                        <?php foreach ($grade_map as $grade => $gp): ?>
                                            <option value="<?= $grade ?>" <?= $current_grade == $grade ? 'selected' : '' ?>>
                                                <?= $grade ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="gp-display" id="gp-<?= $student['enrollment_id'] ?>">
                                    <?= $grade_map[$current_grade] ?? '' ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </table>
                    <?php else: ?>
                        <p>No students currently enrolled in this course.</p>
                    <?php endif; ?>
                    
                    <h4>Add New Students</h4>
                    <div id="new-students-container" class="rows-container">
                        <div class="result-row">
                            <input type="text" name="new_student_id[]" placeholder="Student ID" required>
                            <select name="new_grade[]" onchange="updateGP(this, 'new-gp-0')" required>
                                <option value="">Select Grade</option>
                                <?php foreach ($grade_map as $grade => $gp): ?>
                                    <option value="<?= $grade ?>"><?= $grade ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span>GP: <span id="new-gp-0"></span></span>
                            <button type="button" class="btn remove" onclick="this.parentElement.remove()">Remove</button>
                        </div>
                    </div>
                    <button type="button" class="btn blue" onclick="addNewStudentRow()">Add Another Student</button>
                    
                    <div class="form-footer">
                        <button type="submit" class="btn green">Save All Changes</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
    
    <style>
        .form-footer {
            margin-top: 20px;
            text-align: center;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        h4 {
            margin: 15px 0 10px 0;
            padding-bottom: 5px;
            border-bottom: 1px solid #ddd;
        }
    </style>
    
    <footer class="site-footer">
        <p>Created By Mahir & Soumik on 4th of August 2025</p>
    </footer>
</body>
</html>