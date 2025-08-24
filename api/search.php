<?php
// api/search.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

try {
    $searchTerm = isset($_GET['search']) ? $_GET['search'] : '';
    $course = isset($_GET['course']) ? $_GET['course'] : '';
    $status = isset($_GET['status']) ? $_GET['status'] : '';
    
    $sql = "SELECT * FROM students WHERE 1=1";
    $params = [];
    
    if (!empty($searchTerm)) {
        $sql .= " AND (first_name LIKE ? OR last_name LIKE ? OR student_id LIKE ? OR email LIKE ? OR phone LIKE ?)";
        $searchParam = "%$searchTerm%";
        $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam, $searchParam]);
    }
    
    if (!empty($course)) {
        $sql .= " AND course = ?";
        $params[] = $course;
    }
    
    if (!empty($status)) {
        $sql .= " AND status = ?";
        $params[] = $status;
    }
    
    $sql .= " ORDER BY created_at DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($students);
    
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}