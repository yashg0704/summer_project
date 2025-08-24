<?php
// pages/student_details.php
include '../includes/header.php';
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

if (!isset($_GET['id'])) {
    header('Location: view_students.php');
    exit;
}

$studentId = $_GET['id'];

// Get student details
$stmt = $db->prepare("SELECT * FROM students WHERE student_id = ?");
$stmt->execute([$studentId]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    header('Location: view_students.php');
    exit;
}

// Get fee records
$feeStmt = $db->prepare("SELECT * FROM fees WHERE student_id = ? ORDER BY created_at DESC");
$feeStmt->execute([$studentId]);
$fees = $feeStmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$totalFees = array_sum(array_column($fees, 'amount'));
$totalPaid = array_sum(array_column($fees, 'paid_amount'));
$totalPending = $totalFees - $totalPaid;
?>

<div class="container">
    <h2 class="page-title">Student Details</h2>
    
    <div class="form-container">
        <div class="student-header">
            <h3><?php echo $student['first_name'] . ' ' . $student['last_name']; ?></h3>
            <span class="status-badge status-<?php echo $student['status']; ?>">
                <?php echo ucfirst($student['status']); ?>
            </span>
        </div>
        
        <div class="student-info">
            <div class="info-grid">
                <div class="info-item">
                    <label>Student ID:</label>
                    <span><?php echo $student['student_id']; ?></span>
                </div>
                <div class="info-item">
                    <label>Email:</label>
                    <span><?php echo $student['email']; ?></span>
                </div>
                <div class="info-item">
                    <label>Phone:</label>
                    <span><?php echo $student['phone']; ?></span>
                </div>
                <div class="info-item">
                    <label>Date of Birth:</label>
                    <span><?php echo $student['date_of_birth'] ? date('d M Y', strtotime($student['date_of_birth'])) : 'N/A'; ?></span>
                </div>
                <div class="info-item">
                    <label>Course:</label>
                    <span><?php echo $student['course']; ?></span>
                </div>
                <div class="info-item">
                    <label>Batch:</label>
                    <span><?php echo $student['batch']; ?></span>
                </div>
                <div class="info-item">
                    <label>Admission Date:</label>
                    <span><?php echo date('d M Y', strtotime($student['admission_date'])); ?></span>
                </div>
                <div class="info-item full-width">
                    <label>Address:</label>
                    <span><?php echo $student['address']; ?></span>
                </div>
            </div>
        </div>
        
        <div class="action-buttons">
            <a href="add_student.php?edit=<?php echo $student['student_id']; ?>" class="btn btn-primary">Edit Student</a>
            <a href="fee_management.php?student=<?php echo $student['student_id']; ?>" class="btn btn-success">Manage Fees</a>
            <a href="view_students.php" class="btn btn-secondary">Back to List</a>
        </div>
    </div>
    
    <!-- Fee Summary -->
    <div class="form-container">
        <h3>Fee Summary</h3>
        <div class="fee-summary">
            <div class="summary-item">
                <h4>Total Fees</h4>
                <span class="amount">₹<?php echo number_format($totalFees, 2); ?></span>
            </div>
            <div class="summary-item">
                <h4>Total Paid</h4>
                <span class="amount paid">₹<?php echo number_format($totalPaid, 2); ?></span>
            </div>
            <div class="summary-item">
                <h4>Pending</h4>
                <span class="amount pending">₹<?php echo number_format($totalPending, 2); ?></span>
            </div>
        </div>
    </div>
    
    <!-- Fee Records -->
    <div class="students-table">
        <div style="padding: 1rem; background: #f8f9fa;">
            <h3>Fee Records</h3>
        </div>
        
        <?php if (count($fees) > 0): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Fee Type</th>
                    <th>Amount</th>
                    <th>Paid</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($fees as $fee): ?>
                <tr>
                    <td><?php echo ucfirst($fee['fee_type']); ?></td>
                    <td>₹<?php echo number_format($fee['amount'], 2); ?></td>
                    <td>₹<?php echo number_format($fee['paid_amount'], 2); ?></td>
                    <td><?php echo $fee['due_date'] ? date('d M Y', strtotime($fee['due_date'])) : 'N/A'; ?></td>
                    <td>
                        <span class="status-badge status-<?php echo $fee['status']; ?>">
                            <?php echo ucfirst($fee['status']); ?>
                        </span>
                    </td>
                    <td><?php echo $fee['description']; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div style="padding: 2rem; text-align: center; color: #666;">
            No fee records found for this student.
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.student-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #eee;
}

.info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 2rem;
}

.info-item {
    display: flex;
    flex-direction: column;
}

.info-item.full-width {
    grid-column: 1 / -1;
}

.info-item label {
    font-weight: bold;
    color: #555;
    margin-bottom: 0.25rem;
}

.fee-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin: 1rem 0;
}

.summary-item {
    text-align: center;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
}

.summary-item h4 {
    margin-bottom: 0.5rem;
    color: #666;
}

.amount {
    font-size: 1.5rem;
    font-weight: bold;
    color: #333;
}

.amount.paid {
    color: #28a745;
}

.amount.pending {
    color: #dc3545;
}

@media (max-width: 768px) {
    .info-grid {
        grid-template-columns: 1fr;
    }
    
    .student-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
}
</style>

<?php include '../includes/footer.php'; ?>