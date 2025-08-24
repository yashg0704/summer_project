<?php include 'includes/header.php'; ?>

<div class="container">
    <div class="hero-section">
        <h1>Student Record Management System</h1>
        <p>Manage student records and fee tracking efficiently</p>
    </div>

    <div class="dashboard-cards">
        <div class="card">
            <h3>Total Students</h3>
            <p class="stat-number" id="totalStudents">Loading...</p>
        </div>
        <div class="card">
            <h3>Pending Fees</h3>
            <p class="stat-number" id="pendingFees">Loading...</p>
        </div>
        <div class="card">
            <h3>This Month Collection</h3>
            <p class="stat-number" id="monthlyCollection">Loading...</p>
        </div>
    </div>

    <div class="quick-actions">
        <h2>Quick Actions</h2>
        <div class="action-buttons">
            <a href="pages/add_student.php" class="btn btn-primary">Add New Student</a>
            <a href="pages/view_students.php" class="btn btn-secondary">View All Students</a>
            <a href="pages/fee_management.php" class="btn btn-success">Fee Management</a>
            <a href="pages/reports.php" class="btn btn-info">Reports</a>
        </div>
    </div>
</div>

<script>
// Load dashboard statistics
document.addEventListener('DOMContentLoaded', function() {
    loadDashboardStats();
});

function loadDashboardStats() {
    fetch('api/students.php?action=stats')
        .then(response => response.json())
        .then(data => {
            document.getElementById('totalStudents').textContent = data.total_students;
            document.getElementById('pendingFees').textContent = '₹' + data.pending_fees;
            document.getElementById('monthlyCollection').textContent = '₹' + data.monthly_collection;
        })
        .catch(error => console.error('Error:', error));
}
</script>

<?php include 'includes/footer.php'; ?>