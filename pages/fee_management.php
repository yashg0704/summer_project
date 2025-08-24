<?php
// pages/fee_management.php
include '../includes/header.php';
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Keep selected student from the filter to persist context
$selectedStudent = isset($_GET['student']) ? $_GET['student'] : '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add new fee (relies on schema defaults: paid_amount=0, status='pending')
        if (isset($_POST['add_fee'])) {
            $stmt = $db->prepare("
                INSERT INTO fees (student_id, fee_type, amount, due_date, description)
                VALUES (?, ?, ?, ?, ?)
            ");
            $success = $stmt->execute([
                $_POST['student_id'],
                $_POST['fee_type'],
                $_POST['amount'],
                !empty($_POST['due_date']) ? $_POST['due_date'] : null,
                !empty($_POST['description']) ? $_POST['description'] : null
            ]);

            if ($success) {
                echo "<script>showAlert('Fee record added successfully!', 'success');</script>";
                // Persist student selection after insert
                if (!empty($_POST['student_id'])) {
                    $selectedStudent = $_POST['student_id'];
                }
            }
        }

        // Record payment (full/partial) with overdue handling
        if (isset($_POST['record_payment'])) {
            // Fetch current fee details to compute status correctly
            $fetch = $db->prepare("SELECT amount, due_date FROM fees WHERE id = ?");
            $fetch->execute([$_POST['fee_id']]);
            $feeRow = $fetch->fetch(PDO::FETCH_ASSOC);

            if ($feeRow) {
                $newPaid = (float)$_POST['paid_amount'];
                $amount  = (float)$feeRow['amount'];
                $due     = $feeRow['due_date'];

                // Clamp to avoid paid_amount > amount
                if ($newPaid > $amount) {
                    $newPaid = $amount;
                }

                // Determine status based on amount and due date
                $status = ($newPaid >= $amount) ? 'paid' : 'pending';
                if ($status === 'pending' && $due && $due < date('Y-m-d')) {
                    $status = 'overdue';
                }

                $stmt = $db->prepare("
                    UPDATE fees
                    SET paid_amount = ?, paid_date = ?, status = ?
                    WHERE id = ?
                ");
                $success = $stmt->execute([
                    $newPaid,
                    !empty($_POST['paid_date']) ? $_POST['paid_date'] : date('Y-m-d'),
                    $status,
                    $_POST['fee_id']
                ]);

                if ($success) {
                    echo "<script>showAlert('Payment recorded successfully!', 'success');</script>";
                }
            }
        }
    } catch(PDOException $e) {
        echo "<script>showAlert('Error: " . htmlspecialchars($e->getMessage(), ENT_QUOTES) . "', 'error');</script>";
    }
}

// Get all active students for dropdowns
$studentStmt = $db->prepare("
    SELECT student_id, first_name, last_name
    FROM students
    WHERE status = 'active'
    ORDER BY first_name, last_name
");
$studentStmt->execute();
$students = $studentStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch fees (all or by selected student)
if (!empty($selectedStudent)) {
    $feeStmt = $db->prepare("
        SELECT f.*, s.first_name, s.last_name
        FROM fees f
        JOIN students s ON f.student_id = s.student_id
        WHERE f.student_id = ?
        ORDER BY f.created_at DESC
    ");
    $feeStmt->execute([$selectedStudent]);
} else {
    $feeStmt = $db->prepare("
        SELECT f.*, s.first_name, s.last_name
        FROM fees f
        JOIN students s ON f.student_id = s.student_id
        ORDER BY f.created_at DESC
    ");
    $feeStmt->execute();
}
$fees = $feeStmt->fetchAll(PDO::FETCH_ASSOC);

// Helper: status badge class
function statusClass($status) {
    switch ($status) {
        case 'paid': return 'status-paid';
        case 'overdue': return 'status-overdue';
        default: return 'status-pending';
    }
}
?>

<div class="container">
    <h2 class="page-title">Fee Management</h2>

    <!-- Add New Fee -->
    <div class="form-container">
        <h3>Add New Fee</h3>
        <form method="POST" autocomplete="off">
            <input type="hidden" name="add_fee" value="1">

            <div class="form-row">
                <div class="form-group">
                    <label for="student_id">Select Student *</label>
                    <select name="student_id" id="student_id" required>
                        <option value="">Select Student</option>
                        <?php foreach ($students as $student): ?>
                            <option value="<?php echo htmlspecialchars($student['student_id']); ?>"
                                <?php echo ($selectedStudent === $student['student_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($student['student_id'] . ' - ' . $student['first_name'] . ' ' . $student['last_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="fee_type">Fee Type *</label>
                    <select name="fee_type" id="fee_type" required>
                        <option value="">Select Type</option>
                        <option value="admission">Admission</option>
                        <option value="monthly">Monthly</option>
                        <option value="exam">Exam</option>
                        <option value="other">Other</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="amount">Amount *</label>
                    <input type="number" name="amount" id="amount" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label for="due_date">Due Date</label>
                    <input type="date" name="due_date" id="due_date">
                </div>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea name="description" id="description" rows="3" placeholder="Optional notes..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Add Fee Record</button>
        </form>
    </div>

    <!-- Filter by Student -->
    <div class="search-container">
        <form class="search-form" method="GET">
            <div class="form-group">
                <label for="student_filter" style="color: white;">Filter by Student</label>
                <select name="student" id="student_filter" onchange="this.form.submit()">
                    <option value="">All Students</option>
                    <?php foreach ($students as $student): ?>
                        <option value="<?php echo htmlspecialchars($student['student_id']); ?>"
                            <?php echo ($selectedStudent === $student['student_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>

    <!-- Fee Records -->
    <div class="fees-table">
        <h3>Fee Records</h3>

        <?php if (count($fees) > 0): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Fee Type</th>
                        <th>Amount</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th>Due Date</hth>
                        <th>Paid Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($fees as $fee):
                    $balance = (float)$fee['amount'] - (float)$fee['paid_amount'];
                ?>
                    <tr class="<?php echo ($fee['status'] === 'overdue') ? 'row-overdue' : ''; ?>">
                        <td>
                            <strong><?php echo htmlspecialchars($fee['first_name'] . ' ' . $fee['last_name']); ?></strong><br>
                            <small><?php echo htmlspecialchars($fee['student_id']); ?></small>
                        </td>
                        <td>
                            <span class="fee-type-badge fee-<?php echo htmlspecialchars($fee['fee_type']); ?>">
                                <?php echo ucfirst(htmlspecialchars($fee['fee_type'])); ?>
                            </span>
                        </td>
                        <td>₹<?php echo number_format((float)$fee['amount'], 2); ?></td>
                        <td>₹<?php echo number_format((float)$fee['paid_amount'], 2); ?></td>
                        <td>₹<?php echo number_format(max($balance, 0), 2); ?></td>
                        <td>
                            <span class="status-badge <?php echo statusClass($fee['status']); ?>">
                                <?php echo ucfirst(htmlspecialchars($fee['status'])); ?>
                            </span>
                        </td>
                        <td><?php echo $fee['due_date'] ? date('d M Y', strtotime($fee['due_date'])) : '-'; ?></td>
                        <td><?php echo $fee['paid_date'] ? date('d M Y', strtotime($fee['paid_date'])) : '-'; ?></td>
                        <td>
                            <?php if ($fee['status'] !== 'paid'): ?>
                                <form method="POST" class="inline-form" autocomplete="off">
                                    <input type="hidden" name="record_payment" value="1">
                                    <input type="hidden" name="fee_id" value="<?php echo (int)$fee['id']; ?>">
                                    <div class="inline-fields">
                                        <input type="number" name="paid_amount"
                                            step="0.01" min="0" max="<?php echo htmlspecialchars($fee['amount']); ?>"
                                            placeholder="Amount" required>
                                        <input type="date" name="paid_date" value="<?php echo date('Y-m-d'); ?>" required>
                                        <button type="submit" class="btn btn-success btn-sm">Record</button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <span class="text-success">Settled</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-file-invoice-dollar fa-2x"></i>
                <p>No fee records found.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
/* Minimal styling helpers for badges and inline form */
.inline-form { display: inline-block; }
.inline-fields { display: flex; gap: 0.5rem; align-items: center; }
.status-badge { padding: 0.25rem 0.5rem; border-radius: 10px; font-size: 0.8rem; font-weight: 600; }
.status-paid { background: #e8f5e9; color: #2e7d32; }
.status-pending { background: #fff8e1; color: #8d6e63; }
.status-overdue { background: #ffebee; color: #c62828; }
.row-overdue { background: #fff5f5; }
.fee-type-badge { padding: 0.25rem 0.5rem; border-radius: 10px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; }
.fee-admission { background: #e3f2fd; color: #1976d2; }
.fee-monthly { background: #f3e5f5; color: #7b1fa2; }
.fee-exam { background: #fff3e0; color: #ef6c00; }
.fee-other { background: #e8f5e9; color: #2e7d32; }
</style>

<?php include '../includes/footer.php'; ?>
