// Global functions for the application
document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips or any global functionality
    console.log('Student Management System Loaded');
});

// Search functionality
function searchStudents() {
    const searchTerm = document.getElementById('searchInput').value;
    const course = document.getElementById('courseFilter').value;
    const status = document.getElementById('statusFilter').value;

    const params = new URLSearchParams();
    if (searchTerm) params.append('search', searchTerm);
    if (course) params.append('course', course);
    if (status) params.append('status', status);

    fetch(`../api/search.php?${params.toString()}`)
        .then(response => response.json())
        .then(data => {
            updateStudentsTable(data);
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Error searching students', 'error');
        });
}

// Update students table with search results
function updateStudentsTable(students) {
    const tbody = document.getElementById('studentsTableBody');
    if (!tbody) return;

    tbody.innerHTML = '';
    
    students.forEach(student => {
        const row = `
            <tr>
                <td>${student.student_id}</td>
                <td>${student.first_name} ${student.last_name}</td>
                <td>${student.email}</td>
                <td>${student.phone}</td>
                <td>${student.course}</td>
                <td><span class="status-badge status-${student.status}">${student.status}</span></td>
                <td>
                    <a href="student_details.php?id=${student.student_id}" class="btn btn-info btn-sm">View</a>
                    <a href="add_student.php?edit=${student.student_id}" class="btn btn-secondary btn-sm">Edit</a>
                </td>
            </tr>
        `;
        tbody.innerHTML += row;
    });
}

// Show alert messages
function showAlert(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.textContent = message;
    
    // Add styles for alerts
    alertDiv.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 1rem 2rem;
        border-radius: 8px;
        color: white;
        z-index: 1000;
        animation: slideIn 0.3s ease-out;
    `;
    
    // Set background color based on type
    const colors = {
        success: '#2ecc71',
        error: '#e74c3c',
        warning: '#f39c12',
        info: '#3498db'
    };
    
    alertDiv.style.backgroundColor = colors[type] || colors.info;
    
    document.body.appendChild(alertDiv);
    
    // Remove after 3 seconds
    setTimeout(() => {
        alertDiv.remove();
    }, 3000);
}

// Form validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    const inputs = form.querySelectorAll('input[required], select[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.style.borderColor = '#e74c3c';
            isValid = false;
        } else {
            input.style.borderColor = '#ddd';
        }
    });
    
    return isValid;
}

// Format currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR'
    }).format(amount);
}

// Format date
function formatDate(dateString) {
    return new Date(dateString).toLocaleDateString('en-IN');
}