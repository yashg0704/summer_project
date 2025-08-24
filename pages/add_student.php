<?php
// pages/add_student.php
include '../includes/header.php';
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$isEdit = isset($_GET['edit']);
$student = null;

if ($isEdit) {
    $stmt = $db->prepare("SELECT * FROM students WHERE student_id = ?");
    $stmt->execute([$_GET['edit']]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($isEdit) {
            $stmt = $db->prepare("UPDATE students SET first_name = ?, last_name = ?, email = ?, phone = ?, address = ?, date_of_birth = ?, course = ?, batch = ?, status = ? WHERE student_id = ?");
            $success = $stmt->execute([
                $_POST['first_name'], $_POST['last_name'], $_POST['email'], $_POST['phone'],
                $_POST['address'], $_POST['date_of_birth'], $_POST['course'], $_POST['batch'],
                $_POST['status'], $_POST['student_id']
            ]);
        } else {
            // Generate student ID
            $stmt = $db->prepare("SELECT MAX(CAST(SUBSTRING(student_id, 4) AS UNSIGNED)) as max_id FROM students WHERE student_id LIKE 'STU%'");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $nextId = ($result['max_id'] ?? 0) + 1;
            $studentId = 'STU' . str_pad($nextId, 3, '0', STR_PAD_LEFT);
            
            $stmt = $db->prepare("INSERT INTO students (student_id, first_name, last_name, email, phone, address, date_of_birth, course, batch, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $success = $stmt->execute([
                $studentId, $_POST['first_name'], $_POST['last_name'], $_POST['email'], $_POST['phone'],
                $_POST['address'], $_POST['date_of_birth'], $_POST['course'], $_POST['batch'],
                $_POST['status']
            ]);
        }
        
        if ($success) {
            $message = $isEdit ? 'Student updated successfully!' : 'Student added successfully!';
            echo "<script>showAlert('$message', 'success');</script>";
        }
    } catch(PDOException $e) {
        echo "<script>showAlert('Error: " . $e->getMessage() . "', 'error');</script>";
    }
}
?>

<div class="container">
    <h2 class="page-title"><?php echo $isEdit ? 'Edit Student' : 'Add New Student'; ?></h2>
    
    <form class="form-container" method="POST" id="studentForm">
        <?php if ($isEdit): ?>
            <input type="hidden" name="student_id" value="<?php echo $student['student_id']; ?>">
            <div class="form-group">
                <label>Student ID</label>
                <input type="text" value="<?php echo $student['student_id']; ?>" readonly class="form-control">
            </div>
        <?php endif; ?>
        
        <div class="form-row">
            <div class="form-group">
                <label for="first_name">First Name *</label>
                <input type="text" name="first_name" id="first_name" required 
                       value="<?php echo $student['first_name'] ?? ''; ?>">
            </div>
            <div class="form-group">
                <label for="last_name">Last Name *</label>
                <input type="text" name="last_name" id="last_name" required 
                       value="<?php echo $student['last_name'] ?? ''; ?>">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" 
                       value="<?php echo $student['email'] ?? ''; ?>">
            </div>
            <div class="form-group">
                <label for="phone">Phone *</label>
                <input type="tel" name="phone" id="phone" required 
                       value="<?php echo $student['phone'] ?? ''; ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label for="address">Address</label>
            <textarea name="address" id="address" rows="3"><?php echo $student['address'] ?? ''; ?></textarea>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="date_of_birth">Date of Birth</label>
                <input type="date" name="date_of_birth" id="date_of_birth" 
                       value="<?php echo $student['date_of_birth'] ?? ''; ?>">
            </div>
            <div class="form-group">
                <label for="course">Course *</label>
                <select name="course" id="course" required>
                    <option value="">Select Course</option>
                    <option value="Mathematics" <?php echo ($student['course'] ?? '') === 'Mathematics' ? 'selected' : ''; ?>>Mathematics</option>
                    <option value="Physics" <?php echo ($student['course'] ?? '') === 'Physics' ? 'selected' : ''; ?>>Physics</option>
                    <option value="Chemistry" <?php echo ($student['course'] ?? '') === 'Chemistry' ? 'selected' : ''; ?>>Chemistry</option>
                    <option value="Biology" <?php echo ($student['course'] ?? '') === 'Biology' ? 'selected' : ''; ?>>Biology</option>
                    <option value="English" <?php echo ($student['course'] ?? '') === 'English' ? 'selected' : ''; ?>>English</option>
                </select>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="batch">Batch</label>
                <select name="batch" id="batch">
                    <option value="">Select Batch</option>
                    <option value="Batch-A" <?php echo ($student['batch'] ?? '') === 'Batch-A' ? 'selected' : ''; ?>>Batch-A</option>
                    <option value="Batch-B" <?php echo ($student['batch'] ?? '') === 'Batch-B' ? 'selected' : ''; ?>>Batch-B</option>
                    <option value="Batch-C" <?php echo ($student['batch'] ?? '') === 'Batch-C' ? 'selected' : ''; ?>>Batch-C</option>
                </select>
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select name="status" id="status">
                    <option value="active" <?php echo ($student['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo ($student['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <?php echo $isEdit ? 'Update Student' : 'Add Student'; ?>
            </button>
            <a href="view_students.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<style>
.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.form-actions {
    margin-top: 2rem;
    display: flex;
    gap: 1rem;
}

.page-title {
    color: white;
    text-align: center;
    margin-bottom: 2rem;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include '../includes/footer.php'; ?>