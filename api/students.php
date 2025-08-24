<?php
// api/students.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

try {
    switch($method) {
        case 'GET':
            if ($action === 'stats') {
                getDashboardStats($db);
            } elseif (isset($_GET['id'])) {
                getStudent($db, $_GET['id']);
            } else {
                getAllStudents($db);
            }
            break;
        
        case 'POST':
            createStudent($db);
            break;
        
        case 'PUT':
            updateStudent($db);
            break;
        
        case 'DELETE':
            deleteStudent($db);
            break;
    }
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function getDashboardStats($db) {
    // Total students
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM students WHERE status = 'active'");
    $stmt->execute();
    $totalStudents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Pending fees
    $stmt = $db->prepare("SELECT SUM(amount - paid_amount) as pending FROM fees WHERE status != 'paid'");
    $stmt->execute();
    $pendingFees = $stmt->fetch(PDO::FETCH_ASSOC)['pending'] ?? 0;
    
    // Monthly collection
    $stmt = $db->prepare("SELECT SUM(paid_amount) as monthly FROM fees WHERE MONTH(paid_date) = MONTH(CURDATE()) AND YEAR(paid_date) = YEAR(CURDATE())");
    $stmt->execute();
    $monthlyCollection = $stmt->fetch(PDO::FETCH_ASSOC)['monthly'] ?? 0;
    
    echo json_encode([
        'total_students' => $totalStudents,
        'pending_fees' => number_format($pendingFees, 2),
        'monthly_collection' => number_format($monthlyCollection, 2)
    ]);
}

function getAllStudents($db) {
    $stmt = $db->prepare("SELECT * FROM students ORDER BY created_at DESC");
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($students);
}

function getStudent($db, $id) {
    $stmt = $db->prepare("SELECT * FROM students WHERE student_id = ?");
    $stmt->execute([$id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($student) {
        // Also get fee records
        $feeStmt = $db->prepare("SELECT * FROM fees WHERE student_id = ? ORDER BY created_at DESC");
        $feeStmt->execute([$id]);
        $student['fees'] = $feeStmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    echo json_encode($student);
}

function createStudent($db) {
    $data = json_decode(file_get_contents("php://input"), true);
    
    $stmt = $db->prepare("INSERT INTO students (student_id, first_name, last_name, email, phone, address, date_of_birth, course, batch, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $success = $stmt->execute([
        $data['student_id'],
        $data['first_name'],
        $data['last_name'],
        $data['email'],
        $data['phone'],
        $data['address'],
        $data['date_of_birth'],
        $data['course'],
        $data['batch'],
        $data['status'] ?? 'active'
    ]);
    
    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Student created successfully']);
    } else {
        throw new Exception('Failed to create student');
    }
}

function updateStudent($db) {
    $data = json_decode(file_get_contents("php://input"), true);
    
    $stmt = $db->prepare("UPDATE students SET first_name = ?, last_name = ?, email = ?, phone = ?, address = ?, date_of_birth = ?, course = ?, batch = ?, status = ? WHERE student_id = ?");
    
    $success = $stmt->execute([
        $data['first_name'],
        $data['last_name'],
        $data['email'],
        $data['phone'],
        $data['address'],
        $data['date_of_birth'],
        $data['course'],
        $data['batch'],
        $data['status'],
        $data['student_id']
    ]);
    
    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Student updated successfully']);
    } else {
        throw new Exception('Failed to update student');
    }
}

function deleteStudent($db) {
    $data = json_decode(file_get_contents("php://input"), true);
    
    $stmt = $db->prepare("DELETE FROM students WHERE student_id = ?");
    $success = $stmt->execute([$data['student_id']]);
    
    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Student deleted successfully']);
    } else {
        throw new Exception('Failed to delete student');
    }
}