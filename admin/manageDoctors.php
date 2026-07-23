<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Doctors - Smart Clinic</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../assets/css/buttons-standard.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: var(--light-color);
            padding-top: 80px;
        }
        /* FIXED: Match homepage container margins (1200px max-width, 20px padding) */
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 20px;
        }
        .page-header {
            background: var(--white-color);
            padding: 2rem;
            border-radius: 12px;
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .page-header h1 {
            margin: 0;
            color: var(--primary-color);
        }
        .page-header p {
            margin: 0.5rem 0 0 0;
            color: var(--text-color);
        }
        .btn-add {
            background: var(--primary-color);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        .btn-add:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .table-container {
            background: var(--white-color);
            border-radius: 12px;
            box-shadow: var(--shadow-md);
            overflow: hidden;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--light-color);
        }
        th {
            background: var(--primary-color);
            color: var(--white-color);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 14px;
            letter-spacing: 0.5px;
        }
        tbody tr {
            transition: background 0.2s;
        }
        tbody tr:hover {
            background: var(--light-color);
        }
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
        }
        .status-available {
            background: #d4edda;
            color: #155724;
        }
        .status-unavailable {
            background: #f8d7da;
            color: #721c24;
        }
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        .btn-action {
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .btn-edit {
            background: #ffc107;
            color: #000;
        }
        .btn-edit:hover {
            background: #ffb300;
            transform: scale(1.05);
        }
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        .btn-delete:hover {
            background: #c82333;
            transform: scale(1.05);
        }
        .btn-toggle {
            background: #17a2b8;
            color: white;
        }
        .btn-toggle:hover {
            background: #138496;
            transform: scale(1.05);
        }
        .btn-reset {
            background: #6c757d;
            color: white;
        }
        .btn-reset:hover {
            background: #5a6268;
            transform: scale(1.05);
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(5px);
        }
        .modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 16px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: slideDown 0.3s ease-out;
        }
        @keyframes slideDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        .modal-header h2 {
            margin: 0;
            color: var(--primary-color);
        }
        .close-modal {
            background: none;
            border: none;
            font-size: 28px;
            cursor: pointer;
            color: #999;
            transition: color 0.2s;
        }
        .close-modal:hover {
            color: #333;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-color);
            font-weight: 600;
        }
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid var(--light-color);
            border-radius: 8px;
            font-size: 16px;
            transition: border 0.3s;
        }
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary-color);
        }
        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 2rem;
        }
        .btn-submit {
            background: var(--primary-color);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s;
        }
        .btn-submit:hover {
            background: var(--secondary-color);
        }
        .btn-cancel {
            background: #6c757d;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s;
        }
        .btn-cancel:hover {
            background: #5a6268;
        }
        .loading {
            text-align: center;
            padding: 2rem;
            color: var(--text-color);
        }
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #999;
        }
        .empty-state i {
            font-size: 64px;
            margin-bottom: 1rem;
            color: #ddd;
        }
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            display: none;
        }
        .alert.show {
            display: block;
            animation: slideDown 0.3s ease-out;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <i class="fas fa-hospital-alt"></i>
                <span>Smart Clinic</span>
            </div>
            <div class="nav-buttons">
                <button class="btn btn-secondary" onclick="window.location.href='dashboard.php'">Dashboard</button>
                <button class="btn btn-danger" onclick="logout()">Logout</button>
            </div>
        </div>
    </nav>

    <div class="container">
        <div id="alertContainer"></div>
        
        <div class="page-header">
            <div>
                <h1><i class="fas fa-user-md"></i> Manage Doctors</h1>
                <p>Add, edit, or remove doctors</p>
            </div>
            <button class="btn-add" onclick="openAddModal()">
                <i class="fas fa-plus"></i> Add New Doctor
            </button>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Specialization</th>
                        <th>Room</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="doctorsTableBody">
                    <tr>
                        <td colspan="6" class="loading">
                            <i class="fas fa-spinner fa-spin"></i> Loading doctors...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add/Edit Doctor Modal -->
    <div id="doctorModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add New Doctor</h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            <form id="doctorForm">
                <input type="hidden" id="doctorId" name="doctor_id">
                <input type="hidden" id="formAction" name="action" value="add">
                
                <div class="form-group">
                    <label for="doctorName">Doctor Name *</label>
                    <input type="text" id="doctorName" name="name" placeholder="e.g., Dr. John Smith" required>
                </div>
                
                <div class="form-group" id="emailGroup">
                    <label for="doctorEmail">Email *</label>
                    <input type="email" id="doctorEmail" name="email" placeholder="doctor@example.com" required>
                </div>
                
                <div class="form-group" id="passwordGroup">
                    <label for="doctorPassword">Password *</label>
                    <input type="password" id="doctorPassword" name="password" placeholder="Enter password" required>
                </div>
                
                <div class="form-group">
                    <label for="doctorSpecialization">Specialization *</label>
                    <input type="text" id="doctorSpecialization" name="specialization" placeholder="e.g., Cardiology" required>
                </div>
                
                <div class="form-group">
                    <label for="doctorRoom">Room Number *</label>
                    <input type="text" id="doctorRoom" name="room_number" placeholder="e.g., 101" required>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> Save Doctor
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <div id="resetPasswordModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Reset Doctor Password</h2>
                <button class="close-modal" onclick="closeResetModal()">&times;</button>
            </div>
            <form id="resetPasswordForm">
                <input type="hidden" id="resetDoctorId" name="doctor_id">
                <input type="hidden" name="action" value="reset_password">
                
                <div class="form-group">
                    <label for="resetDoctorName">Doctor Name</label>
                    <input type="text" id="resetDoctorName" readonly style="background: #f8f9fa; cursor: not-allowed;">
                </div>
                
                <div class="form-group">
                    <label for="newPassword">New Password *</label>
                    <input type="password" id="newPassword" name="new_password" placeholder="Enter new password" required minlength="6">
                    <small style="color: #666; font-size: 12px;">Minimum 6 characters</small>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeResetModal()">Cancel</button>
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-key"></i> Reset Password
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let doctors = [];

        // Load doctors on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadDoctors();
        });

        function loadDoctors() {
            fetch('manageDoctorsAPI.php?action=get_all')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        doctors = data.doctors;
                        renderDoctorsTable();
                    } else {
                        showAlert('Error loading doctors: ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    showAlert('Error loading doctors: ' + error.message, 'error');
                });
        }

        function renderDoctorsTable() {
            const tbody = document.getElementById('doctorsTableBody');
            
            if (doctors.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="empty-state">
                            <i class="fas fa-user-md"></i>
                            <p>No doctors found. Click "Add New Doctor" to get started.</p>
                        </td>
                    </tr>
                `;
                return;
            }
            
            tbody.innerHTML = doctors.map(doctor => `
                <tr>
                    <td>${doctor.id}</td>
                    <td><strong>${doctor.name}</strong></td>
                    <td>${doctor.specialization}</td>
                    <td>Room ${doctor.room_number}</td>
                    <td>
                        <span class="status-badge status-${doctor.status}">
                            ${doctor.status}
                        </span>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn-action btn-toggle" onclick="toggleStatus('${doctor.id}')" title="Toggle Status">
                                <i class="fas fa-exchange-alt"></i>
                            </button>
                            <button class="btn-action btn-reset" onclick="openResetPasswordModal('${doctor.id}', '${doctor.name}')" title="Reset Password">
                                <i class="fas fa-key"></i>
                            </button>
                            <button class="btn-action btn-edit" onclick="openEditModal('${doctor.id}')" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn-action btn-delete" onclick="deleteDoctor('${doctor.id}', '${doctor.name}')" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Add New Doctor';
            document.getElementById('formAction').value = 'add';
            document.getElementById('doctorForm').reset();
            document.getElementById('doctorId').value = '';
            document.getElementById('emailGroup').style.display = 'block';
            document.getElementById('passwordGroup').style.display = 'block';
            document.getElementById('doctorEmail').required = true;
            document.getElementById('doctorPassword').required = true;
            document.getElementById('doctorModal').classList.add('active');
        }

        function openEditModal(doctorId) {
            const doctor = doctors.find(d => d.id === doctorId);
            if (!doctor) return;
            
            document.getElementById('modalTitle').textContent = 'Edit Doctor';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('doctorId').value = doctor.id;
            document.getElementById('doctorName').value = doctor.name;
            document.getElementById('doctorSpecialization').value = doctor.specialization;
            document.getElementById('doctorRoom').value = doctor.room_number;
            document.getElementById('emailGroup').style.display = 'none';
            document.getElementById('passwordGroup').style.display = 'none';
            document.getElementById('doctorEmail').required = false;
            document.getElementById('doctorPassword').required = false;
            document.getElementById('doctorModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('doctorModal').classList.remove('active');
            document.getElementById('doctorForm').reset();
        }

        function openResetPasswordModal(doctorId, doctorName) {
            document.getElementById('resetDoctorId').value = doctorId;
            document.getElementById('resetDoctorName').value = doctorName;
            document.getElementById('resetPasswordModal').classList.add('active');
        }

        function closeResetModal() {
            document.getElementById('resetPasswordModal').classList.remove('active');
            document.getElementById('resetPasswordForm').reset();
        }

        document.getElementById('doctorForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const action = formData.get('action');
            
            fetch('manageDoctorsAPI.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    closeModal();
                    loadDoctors();
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(error => {
                showAlert('Error: ' + error.message, 'error');
            });
        });

        function toggleStatus(doctorId) {
            const doctor = doctors.find(d => d.id === doctorId);
            if (!doctor) return;
            
            const newStatus = doctor.status === 'available' ? 'unavailable' : 'available';
            
            if (!confirm(`Change ${doctor.name}'s status to ${newStatus}?`)) return;
            
            const formData = new FormData();
            formData.append('action', 'toggle_status');
            formData.append('doctor_id', doctorId);
            
            fetch('manageDoctorsAPI.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    loadDoctors();
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(error => {
                showAlert('Error: ' + error.message, 'error');
            });
        }

        function deleteDoctor(doctorId, doctorName) {
            if (!confirm(`Are you sure you want to delete ${doctorName}?\n\nThis will also remove their user account and cannot be undone.`)) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('doctor_id', doctorId);
            
            fetch('manageDoctorsAPI.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    loadDoctors();
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(error => {
                showAlert('Error: ' + error.message, 'error');
            });
        }

        function showAlert(message, type) {
            const alertContainer = document.getElementById('alertContainer');
            const alertClass = type === 'success' ? 'alert-success' : 'alert-error';
            
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert ${alertClass} show`;
            alertDiv.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                ${message}
            `;
            
            alertContainer.appendChild(alertDiv);
            
            setTimeout(() => {
                alertDiv.classList.remove('show');
                setTimeout(() => alertDiv.remove(), 300);
            }, 4000);
        }

        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = '../php/logout.php';
            }
        }

        document.getElementById('resetPasswordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('manageDoctorsAPI.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    closeResetModal();
                    loadDoctors();
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(error => {
                showAlert('Error: ' + error.message, 'error');
            });
        });

        // Close modal when clicking outside
        document.getElementById('doctorModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
        document.getElementById('resetPasswordModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeResetModal();
            }
        });
    </script>
</body>
</html>
