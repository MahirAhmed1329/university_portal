<?php
require 'config.php';
require 'db_connection.php'; // Create this file

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $response = ['success' => false];
    
    if (!isset($_SESSION['user_id'])) {
        $response['message'] = 'Not authenticated';
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
    
    $enrollment_id = (int)($data['enrollment_id'] ?? 0);
    $section_id = (int)($data['section_id'] ?? 0);
    $faculty_id = $data['faculty_id'] ?? '';
    
    $conn = get_db();
    
    try {
        // Verify faculty has permission
        $stmt = $conn->prepare("SELECT s.faculty_id 
                               FROM enrollments e
                               JOIN sections s ON e.section_id = s.id
                               WHERE e.id = ? AND s.id = ?");
        $stmt->bind_param("ii", $enrollment_id, $section_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $section = $result->fetch_assoc();
            if ($section['faculty_id'] === $faculty_id) {
                $conn->query("DELETE FROM enrollments WHERE id = $enrollment_id");
                $response['success'] = true;
            } else {
                $response['message'] = 'Unauthorized action';
            }
        } else {
            $response['message'] = 'Enrollment not found';
        }
    } catch (mysqli_sql_exception $e) {
        $response['message'] = $e->getMessage();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}
?>