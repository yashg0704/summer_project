<?php
// pages/view_students.php
include '../includes/header.php';
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get all students
$stmt = $db->prepare("SELECT * FROM students ORDER BY created_at DESC");
$stmt->execute();
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unique courses for filter
$courseStmt = $db->prepare("SELECT DISTINCT course FROM students WHERE course IS NOT NULL ORDER BY course");
$courseStmt->execute();
$courses = $courseStmt->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="container">
    <h2 class="page-title">Student Records</h2>
    
    <div class="search-container">
        <form class="search-form" onsubmit="event.preventDefault(); searchStudents();">
            <div class="search-input">
                <label for="searchInput" style="color: white;">Search Students</label>
                <input type="text" id="searchInput" placeholder="Search by name, ID, email, or phone...">
            </div>
            <div class="form-group">
                <label for="courseFilter" style="color: white;">Course</label>
                <select id="courseFilter">
                    <option value="">All Courses</option>
                    <?php foreach($courses as $course): ?>
                        <option value="<?php echo $course; ?>"><?php echo $course; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="statusFilter" style="color: white;">Status</label>
                <select id="statusFilter">
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Search</button>
                <button type="button" class="btn btn-secondary" onclick="resetSearch()">Reset</button>
            </div>
        </form>
    </div>
    
    <div class="students-table">
        <div style="padding: 1rem; display: flex; justify-content: space-between; align-items: center; background: #f8f9fa;">
            <h3>All Students (<?php echo count($students); ?>)</h3>
            <a href="add_student.php" class="btn btn-primary">Add New Student</a>
        </div>
        
        <table class="table">
            <thead>
                <tr>
                    <th>Student ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Course</th>
                    <th>Batch</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="studentsTableBody">
                <?php foreach($students as $student): ?>
                <tr>
                    <td><?php echo $student['student_id']; ?></td>
                    <td><?php echo $student['first_name'] . ' ' . $student['last_name']; ?></td>
                    <td><?php echo $student['email']; ?></td>
                    <td><?php echo $student['phone']; ?></td>
                    <td><?php echo $student['course']; ?></td>
                    <td><?php echo $student['batch']; ?></td>
                    <td>
                        <span class="status-badge status-<?php echo $student['status']; ?>">
                            <?php echo ucfirst($student['status']); ?>
                        </span>
                    </td>
                    <td>
                        <a href="student_details.php?id=<?php echo $student['student_id']; ?>" class="btn btn-info btn-sm">View</a>
                        <a href="add_student.php?edit=<?php echo $student['student_id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                        <button onclick="deleteStudent('<?php echo $student['student_id']; ?>')" class="btn btn-danger btn-sm">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function resetSearch() {
    document.getElementById('searchInput').value = '';
    document.getElementById('courseFilter').value = '';
    document.getElementById('statusFilter').value = '';
    location.reload();
}

function deleteStudent(studentId) {
    if (confirm('Are you sure you want to delete this student? This action cannot be undone.')) {
        fetch('../api/students.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({student_id: studentId})
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Student deleted successfully', 'success');
                setTimeout(() => location.reload(), 1500);
            } else {
                showAlert('Error deleting student', 'error');
            }
        })
        .catch(error => {
            showAlert('Error deleting student', 'error');
        });
    }
}
</script>

<style>
.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.8rem;
    margin: 0 0.2rem;
}
</style>

<?php include '../includes/footer.php'; ?>
