<?php
// pages/reports.php - COMPLETE VERSION
include '../includes/header.php';
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get date range from URL parameters
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

// Total students by status
$stmt = $db->prepare("SELECT status, COUNT(*) as total FROM students GROUP BY status");
$stmt->execute();
$studentStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
$totalStudents = array_sum(array_column($studentStats, 'total'));

// Course-wise distribution
$stmt = $db->prepare("SELECT course, COUNT(*) as count FROM students WHERE course IS NOT NULL GROUP BY course ORDER BY count DESC");
$stmt->execute();
$courseStats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Batch-wise distribution
$stmt = $db->prepare("SELECT batch, COUNT(*) as count FROM students WHERE batch IS NOT NULL GROUP BY batch ORDER BY count DESC");
$stmt->execute();
$batchStats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fee statistics
$stmt = $db->prepare("
    SELECT 
        SUM(amount) as total_fees,
        SUM(paid_amount) as total_paid,
        SUM(amount - paid_amount) as total_pending,
        COUNT(*) as total_records,
        COUNT(CASE WHEN status = 'paid' THEN 1 END) as paid_records,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_records
    FROM fees
");
$stmt->execute();
$feeStats = $stmt->fetch(PDO::FETCH_ASSOC);

// Monthly collection for the last 12 months
$stmt = $db->prepare("
    SELECT 
        DATE_FORMAT(paid_date, '%Y-%m') as month,
        SUM(paid_amount) as amount,
        COUNT(*) as transactions
    FROM fees 
    WHERE paid_date IS NOT NULL 
    AND paid_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(paid_date, '%Y-%m')
    ORDER BY month DESC
");
$stmt->execute();
$monthlyStats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fee type distribution
$stmt = $db->prepare("
    SELECT 
        fee_type,
        SUM(amount) as total_amount,
        SUM(paid_amount) as paid_amount,
        COUNT(*) as count
    FROM fees 
    GROUP BY fee_type
    ORDER BY total_amount DESC
");
$stmt->execute();
$feeTypeStats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent admissions (last 30 days)
$stmt = $db->prepare("
    SELECT student_id, first_name, last_name, course, batch, admission_date 
    FROM students 
    WHERE admission_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    ORDER BY admission_date DESC 
    LIMIT 15
");
$stmt->execute();
$recentStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Overdue fees
$stmt = $db->prepare("
    SELECT f.*, s.first_name, s.last_name,
           DATEDIFF(CURDATE(), f.due_date) as days_overdue
    FROM fees f 
    JOIN students s ON f.student_id = s.student_id 
    WHERE f.status = 'pending' 
    AND f.due_date < CURDATE()
    AND (f.amount - f.paid_amount) > 0
    ORDER BY f.due_date ASC
    LIMIT 20
");
$stmt->execute();
$overdueFees = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top paying students
$stmt = $db->prepare("
    SELECT s.student_id, s.first_name, s.last_name, s.course,
           SUM(f.paid_amount) as total_paid,
           COUNT(f.id) as fee_count
    FROM students s
    JOIN fees f ON s.student_id = f.student_id
    WHERE f.paid_amount > 0
    GROUP BY s.student_id
    ORDER BY total_paid DESC
    LIMIT 10
");
$stmt->execute();
$topPayingStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate percentages
$collectionPercent = $feeStats['total_fees'] > 0 ? ($feeStats['total_paid'] / $feeStats['total_fees']) * 100 : 0;
$pendingPercent = $feeStats['total_fees'] > 0 ? ($feeStats['total_pending'] / $feeStats['total_fees']) * 100 : 0;
?>

<div class="container">
    <div class="reports-header">
        <h2 class="page-title"><i class="fas fa-chart-bar"></i> Reports & Analytics</h2>
        <div class="report-actions">
            <button onclick="exportReport()" class="btn btn-success">
                <i class="fas fa-download"></i> Export Report
            </button>
            <button onclick="printReport()" class="btn btn-info">
                <i class="fas fa-print"></i> Print Report
            </button>
        </div>
    </div>
    
    <!-- Overview Cards -->
    <div class="dashboard-cards">
        <div class="card gradient-blue">
            <div class="card-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="card-content">
                <h3>Total Students</h3>
                <p class="stat-number"><?php echo $totalStudents; ?></p>
                <div class="stat-details">
                    <?php foreach($studentStats as $stat): ?>
                        <small><?php echo ucfirst($stat['status']); ?>: <?php echo $stat['total']; ?></small><br>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <div class="card gradient-green">
            <div class="card-icon">
                <i class="fas fa-rupee-sign"></i>
            </div>
            <div class="card-content">
                <h3>Total Fees</h3>
                <p class="stat-number">₹<?php echo number_format($feeStats['total_fees'] ?? 0, 0); ?></p>
                <div class="stat-details">
                    <small>Total Records: <?php echo $feeStats['total_records'] ?? 0; ?></small>
                </div>
            </div>
        </div>
        
        <div class="card gradient-purple">
            <div class="card-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="card-content">
                <h3>Collected</h3>
                <p class="stat-number">₹<?php echo number_format($feeStats['total_paid'] ?? 0, 0); ?></p>
                <div class="stat-details">
                    <small><?php echo number_format($collectionPercent, 1); ?>% collected</small><br>
                    <small><?php echo $feeStats['paid_records'] ?? 0; ?> payments</small>
                </div>
            </div>
        </div>
        
        <div class="card gradient-red">
            <div class="card-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="card-content">
                <h3>Pending</h3>
                <p class="stat-number">₹<?php echo number_format($feeStats['total_pending'] ?? 0, 0); ?></p>
                <div class="stat-details">
                    <small><?php echo number_format($pendingPercent, 1); ?>% pending</small><br>
                    <small><?php echo count($overdueFees); ?> overdue</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Charts Section -->
    <div class="charts-container">
        <div class="chart-row">
            <!-- Course Distribution -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-graduation-cap"></i> Course Distribution</h3>
                    <span class="chart-subtitle"><?php echo count($courseStats); ?> courses</span>
                </div>
                <div class="chart-container">
                    <canvas id="courseChart"></canvas>
                </div>
            </div>
            
            <!-- Monthly Collection Trend -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-line-chart"></i> Collection Trend</h3>
                    <span class="chart-subtitle">Last 12 months</span>
                </div>
                <div class="chart-container">
                    <canvas id="monthlyChart"></canvas>
                </div>
            </div>
        </div>
        
        <div class="chart-row">
            <!-- Fee Type Distribution -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-tags"></i> Fee Type Distribution</h3>
                    <span class="chart-subtitle">By amount collected</span>
                </div>
                <div class="chart-container">
                    <canvas id="feeTypeChart"></canvas>
                </div>
            </div>
            
            <!-- Batch Distribution -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-layer-group"></i> Batch Distribution</h3>
                    <span class="chart-subtitle"><?php echo count($batchStats); ?> batches</span>
                </div>
                <div class="chart-container">
                    <canvas id="batchChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Data Tables Section -->
    <div class="tables-container">
        <div class="table-row">
            <!-- Recent Admissions -->
            <div class="data-table">
                <div class="table-header">
                    <h3><i class="fas fa-user-plus"></i> Recent Admissions</h3>
                    <span class="table-subtitle">Last 30 days</span>
                </div>
                <div class="table-content">
                    <?php if (count($recentStudents) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Student ID</th>
                                <th>Name</th>
                                <th>Course</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recentStudents as $student): ?>
                            <tr>
                                <td><?php echo $student['student_id']; ?></td>
                                <td><?php echo $student['first_name'] . ' ' . $student['last_name']; ?></td>
                                <td>
                                    <span class="course-badge"><?php echo $student['course']; ?></span>
                                    <?php if ($student['batch']): ?>
                                        <small class="batch-info"><?php echo $student['batch']; ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d M Y', strtotime($student['admission_date'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-user-plus fa-2x"></i>
                        <p>No new admissions in the last 30 days</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Top Paying Students -->
            <div class="data-table">
                <div class="table-header">
                    <h3><i class="fas fa-trophy"></i> Top Paying Students</h3>
                    <span class="table-subtitle">Highest fee payments</span>
                </div>
                <div class="table-content">
                    <?php if (count($topPayingStudents) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Student</th>
                                <th>Course</th>
                                <th>Total Paid</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($topPayingStudents as $index => $student): ?>
                            <tr>
                                <td>
                                    <span class="rank-badge rank-<?php echo min($index + 1, 3); ?>">
                                        #<?php echo $index + 1; ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?php echo $student['first_name'] . ' ' . $student['last_name']; ?></strong>
                                    <br><small><?php echo $student['student_id']; ?></small>
                                </td>
                                <td><?php echo $student['course']; ?></td>
                                <td>
                                    <strong class="text-success">₹<?php echo number_format($student['total_paid'], 2); ?></strong>
                                    <br><small><?php echo $student['fee_count']; ?> payments</small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-trophy fa-2x"></i>
                        <p>No payment records found</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Overdue Fees Table -->
        <?php if (count($overdueFees) > 0): ?>
        <div class="data-table full-width">
            <div class="table-header">
                <h3><i class="fas fa-exclamation-triangle text-danger"></i> Overdue Fees</h3>
                <span class="table-subtitle"><?php echo count($overdueFees); ?> overdue payments</span>
            </div>
            <div class="table-content">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Fee Type</th>
                            <th>Amount Due</th>
                            <th>Due Date</th>
                            <th>Days Overdue</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($overdueFees as $fee): ?>
                        <tr class="overdue-row">
                            <td>
                                <strong><?php echo $fee['first_name'] . ' ' . $fee['last_name']; ?></strong>
                                <br><small><?php echo $fee['student_id']; ?></small>
                            </td>
                            <td>
                                <span class="fee-type-badge fee-<?php echo $fee['fee_type']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $fee['fee_type'])); ?>
                                </span>
                            </td>
                            <td>
                                <strong class="text-danger">
                                    ₹<?php echo number_format($fee['amount'] - $fee['paid_amount'], 2); ?>
                                </strong>
                            </td>
                            <td><?php echo date('d M Y', strtotime($fee['due_date'])); ?></td>
                            <td>
                                <span class="overdue-badge">
                                    <?php echo $fee['days_overdue']; ?> days
                                </span>
                            </td>
                            <td>
                                <a href="../pages/fee_management.php?student=<?php echo $fee['student_id']; ?>" 
                                   class="btn btn-sm btn-warning">
                                    <i class="fas fa-money-bill-wave"></i> Collect
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Fee Type Summary -->
    <div class="summary-section">
        <div class="summary-header">
            <h3><i class="fas fa-chart-pie"></i> Fee Type Summary</h3>
        </div>
        <div class="summary-grid">
            <?php foreach($feeTypeStats as $feeStat): ?>
            <div class="summary-card">
                <div class="summary-icon">
                    <i class="fas fa-<?php 
                        echo $feeStat['fee_type'] == 'admission' ? 'door-open' : 
                            ($feeStat['fee_type'] == 'monthly' ? 'calendar' : 
                            ($feeStat['fee_type'] == 'exam' ? 'file-alt' : 'tags')); 
                    ?>"></i>
                </div>
                <div class="summary-info">
                    <h4><?php echo ucfirst(str_replace('_', ' ', $feeStat['fee_type'])); ?> Fee</h4>
                    <div class="summary-stats">
                        <div class="stat-item">
                            <span class="stat-label">Total:</span>
                            <span class="stat-value">₹<?php echo number_format($feeStat['total_amount'], 0); ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Collected:</span>
                            <span class="stat-value text-success">₹<?php echo number_format($feeStat['paid_amount'], 0); ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Records:</span>
                            <span class="stat-value"><?php echo $feeStat['count']; ?></span>
                        </div>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php 
                            echo $feeStat['total_amount'] > 0 ? 
                                ($feeStat['paid_amount'] / $feeStat['total_amount']) * 100 : 0; 
                        ?>%"></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
<script>
// Chart colors
const chartColors = {
    primary: ['#667eea', '#764ba2', '#f093fb', '#f5576c', '#4facfe', '#43e97b'],
    success: '#2ecc71',
    danger: '#e74c3c',
    warning: '#f39c12',
    info: '#3498db'
};

// Course Distribution Chart
const courseData = <?php echo json_encode($courseStats); ?>;
const courseCtx = document.getElementById('courseChart').getContext('2d');
new Chart(courseCtx, {
    type: 'doughnut',
    data: {
        labels: courseData.map(item => item.course),
        datasets: [{
            data: courseData.map(item => item.count),
            backgroundColor: chartColors.primary,
            borderWidth: 0,
            hoverOffset: 10
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    padding: 20,
                    usePointStyle: true,
                    font: { size: 12 }
                }
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = ((context.raw / total) * 100).toFixed(1);
                        return context.label + ': ' + context.raw + ' (' + percentage + '%)';
                    }
                }
            }
        }
    }
});

// Monthly Collection Chart
const monthlyData = <?php echo json_encode(array_reverse($monthlyStats)); ?>;
const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
new Chart(monthlyCtx, {
    type: 'line',
    data: {
        labels: monthlyData.map(item => {
            const date = new Date(item.month + '-01');
            return date.toLocaleDateString('en-US', { month: 'short', year: '2-digit' });
        }),
        datasets: [{
            label: 'Collection Amount (₹)',
            data: monthlyData.map(item => item.amount),
            borderColor: chartColors.success,
            backgroundColor: chartColors.success + '20',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointRadius: 6,
            pointHoverRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '₹' + value.toLocaleString();
                    }
                },
                grid: {
                    color: '#f0f0f0'
                }
            },
            x: {
                grid: {
                    display: false
                }
            }
        },
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return 'Amount: ₹' + context.raw.toLocaleString();
                    },
                    afterLabel: function(context) {
                        const dataIndex = context.dataIndex;
                        if (monthlyData[dataIndex]) {
                            return 'Transactions: ' + monthlyData[dataIndex].transactions;
                        }
                    }
                }
            }
        }
    }
});

// Fee Type Distribution Chart
const feeTypeData = <?php echo json_encode($feeTypeStats); ?>;
const feeTypeCtx = document.getElementById('feeTypeChart').getContext('2d');
new Chart(feeTypeCtx, {
    type: 'bar',
    data: {
        labels: feeTypeData.map(item => item.fee_type.charAt(0).toUpperCase() + item.fee_type.slice(1).replace('_', ' ')),
        datasets: [{
            label: 'Total Amount',
            data: feeTypeData.map(item => item.total_amount),
            backgroundColor: chartColors.primary[0] + '80',
            borderColor: chartColors.primary[0],
            borderWidth: 2
        }, {
            label: 'Collected Amount',
            data: feeTypeData.map(item => item.paid_amount),
            backgroundColor: chartColors.success + '80',
            borderColor: chartColors.success,
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '₹' + value.toLocaleString();
                    }
                }
            }
        },
        plugins: {
            legend: {
                position: 'top'
            }
        }
    }
});

// Batch Distribution Chart
const batchData = <?php echo json_encode($batchStats); ?>;
const batchCtx = document.getElementById('batchChart').getContext('2d');
new Chart(batchCtx, {
    type: 'polarArea',
    data: {
        labels: batchData.map(item => item.batch),
        datasets: [{
            data: batchData.map(item => item.count),
            backgroundColor: chartColors.primary.map(color => color + '80'),
            borderColor: chartColors.primary,
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Export functionality
function exportReport() {
    const reportData = {
        generated_date: new Date().toISOString(),
        total_students: <?php echo $totalStudents; ?>,
        total_fees: <?php echo $feeStats['total_fees'] ?? 0; ?>,
        collected_amount: <?php echo $feeStats['total_paid'] ?? 0; ?>,
        pending_amount: <?php echo $feeStats['total_pending'] ?? 0; ?>,
        course_distribution: courseData,
        monthly_collection: monthlyData,
        fee_type_stats: feeTypeData,
        overdue_count: <?php echo count($overdueFees); ?>
    };
    
    const dataStr = JSON.stringify(reportData, null, 2);
    const blob = new Blob([dataStr], { type: 'application/json' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'student_report_' + new Date().toISOString().split('T')[0] + '.json';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
    
    showAlert('Report exported successfully!', 'success');
}

function printReport() {
    window.print();
}
</script>

<style>
.reports-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.report-actions {
    display: flex;
    gap: 1rem;
}

.card {
    position: relative;
    overflow: hidden;
}

.card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    opacity: 0.1;
    background: linear-gradient(45deg, transparent 49%, white 50%, transparent 51%);
}

.gradient-blue { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.gradient-green { background: linear-gradient(135deg, #56ab2f 0%, #a8e6cf 100%); }
.gradient-purple { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.gradient-red { background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%); }

.card-icon {
    position: absolute;
    top: 1rem;
    right: 1rem;
    font-size: 2rem;
    opacity: 0.3;
}

.card-content {
    position: relative;
    z-index: 1;
}

.charts-container {
    margin: 3rem 0;
}

.chart-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    margin-bottom: 2rem;
}

.chart-card {
    background: white;
    border-radius: 15px;
    padding: 1.5rem;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    border: 1px solid rgba(255,255,255,0.2);
}

.chart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #f0f0f0;
}

.chart-header h3 {
    color: #333;
    margin: 0;
}

.chart-subtitle {
    color: #666;
    font-size: 0.9rem;
}

.chart-container {
    height: 300px;
    position: relative;
}

.tables-container {
    margin: 3rem 0;
}

.table-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    margin-bottom: 2rem;
}

.data-table {
    background: white;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    overflow: hidden;
}

.data-table.full-width {
    grid-column: 1 / -1;
}

.table-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 1.5rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.table-content {
    padding: 0;
}

.table {
    margin: 0;
}

.course-badge {
    background: #e3f2fd;
    color: #1976d2;
    padding: 0.25rem 0.5rem;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: bold;
}

.batch-info {
    color: #666;
    font-style: italic;
}

.rank-badge {
    padding: 0.25rem 0.5rem;
    border-radius: 50%;
    font-weight: bold;
    font-size: 0.8rem;
}

.rank-1 { background: #ffd700; color: #333; }
.rank-2 { background: #c0c0c0; color: #333; }
.rank-3 { background: #cd7f32; color: white; }

.overdue-row {
    background-color: #ffebee;
    border-left: 4px solid #f44336;
}

.overdue-badge {
    background: #ffcdd2;
    color: #d32f2f;
    padding: 0.25rem 0.5rem;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: bold;
}

.fee-type-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: bold;
    text-transform: uppercase;
}

.fee-admission { background: #e3f2fd; color: #1976d2; }
.fee-monthly { background: #f3e5f5; color: #7b1fa2; }
.fee-exam { background: #fff3e0; color: #f57c00; }
.fee-other { background: #e8f5e8; color: #388e3c; }

.summary-section {
    margin: 3rem 0;
}

.summary-header {
    text-align: center;
    margin-bottom: 2rem;
    color: white;
}

.summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
}

.summary-card {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 15px;
    padding: 2rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.summary-icon {
    font-size: 2.5rem;
    color: #667eea;
    width: 80px;
    text-align: center;
}

.summary-info {
    flex: 1;
}

.summary-info h4 {
    margin: 0 0 1rem 0;
    color: #333;
}

.summary-stats {
    margin-bottom: 1rem;
}

.stat-item {
    display: flex;
    justify-content: space-between;
    margin-bottom: 0.5rem;
}

.stat-label {
    color: #666;
    font-size: 0.9rem;
}

.stat-value {
    font-weight: bold;
    color: #333;
}

.progress-bar {
    height: 8px;
    background: #e0e0e0;
    border-radius: 4px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
    transition: width 0.3s ease;
}

.empty-state {
    text-align: center;
    padding: 3rem 2rem;
    color: #999;
}

.empty-state i {
    color: #ddd;
    margin-bottom: 1rem;
}

@media (max-width: 1200px) {
    .chart-row, .table-row {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .reports-header {
        flex-direction: column;
        gap: 1rem;
        text-align: center;
    }
    
    .report-actions {
        justify-content: center;
    }
    
    .dashboard-cards {
        grid-template-columns: 1fr 1fr;
    }
    
    .summary-grid {
        grid-template-columns: 1fr;
    }
    
    .summary-card {
        flex-direction: column;
        text-align: center;
    }
}

@media (max-width: 480px) {
    .dashboard-cards {
        grid-template-columns: 1fr;
    }
}

@media print {
    .report-actions,
    .btn {
        display: none !important;
    }
    
    .container {
        max-width: none;
        padding: 1rem;
    }
    
    .chart-container {
        height: 200px;
    }
}
</style>

<?php include '../includes/footer.php'; ?>