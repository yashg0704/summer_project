<?php
// api/fees.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch($method) {
        case 'GET':
            if (isset($_GET['student_id'])) {
                getStudentFees($db, $_GET['student_id']);
            } else {
                getAllFees($db);
            }
            break;
        
        case 'POST':
            createFee($db);
            break;
        
        case 'PUT':
            updateFeePayment($db);
            break;
    }
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function getAllFees($db) {
    $stmt = $db->prepare("
        SELECT f.*, s.first_name, s.last_name 
        FROM fees f 
        JOIN students s ON f.student_id = s.student_id 
        ORDER BY f.created_at DESC
    ");
    $stmt->execute();
    $fees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($fees);
}

function getStudentFees($db, $studentId) {
    $stmt = $db->prepare("SELECT * FROM fees WHERE student_id = ? ORDER BY created_at DESC");
    $stmt->execute([$studentId]);
    $fees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($fees);
}

function createFee($db) {
    $data = json_decode(file_get_contents("php://input"), true);
    
    $stmt = $db->prepare("INSERT INTO fees (student_id, fee_type, amount, due_date, description, status) VALUES (?, ?, ?, ?, ?, ?)");
    
    $success = $stmt->execute([
        $data['student_id'],
        $data['fee_type'],
        $data['amount'],
        $data['due_date'],
        $data['description'] ?? '',
        'pending'
    ]);
    
    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Fee record created successfully']);
    } else {
        throw new Exception('Failed to create fee record');
    }
}

function updateFeePayment($db) {
    $data = json_decode(file_get_contents("php://input"), true);
    
    $stmt = $db->prepare("UPDATE fees SET paid_amount = ?, paid_date = ?, status = ? WHERE id = ?");
    
    $status = ($data['paid_amount'] >= $data['total_amount']) ? 'paid' : 'pending';
    
    $success = $stmt->execute([
        $data['paid_amount'],
        $data['paid_date'],
        $status,
        $data['fee_id']
    ]);
    
    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Payment updated successfully']);
    } else {
        throw new Exception('Failed to update payment');
    }
}
