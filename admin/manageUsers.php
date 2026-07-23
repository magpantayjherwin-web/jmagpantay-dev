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
    <title>Manage Users - Smart Clinic</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../assets/css/buttons-standard.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: var(--light-color); padding-top: 80px; }
        /* FIXED: Match homepage container margins (1200px max-width, 20px padding) */
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 20px; }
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
        .page-header h1 { margin: 0; color: var(--primary-color); }
        .page-header p { margin: 0.5rem 0 0 0; color: var(--text-color); }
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
            overflow-x: auto; 
            margin-top: 1.5rem;
        }
        table { 
            width: 100%; 
            border-collapse: separate;
            border-spacing: 0;
        }
        th, td { 
            padding: 1rem; 
            text-align: left; 
            border-bottom: 1px solid #e5e7eb;
        }
        th {
            background: linear-gradient(135deg, #2563eb 0%, #10b981 100%);
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        th:first-child { border-top-left-radius: 12px; }
        th:last-child { border-top-right-radius: 12px; }
        
        /* Clean column widths */
        th:nth-child(1), td:nth-child(1) { width: 60px; text-align: center; } /* ID */
        th:nth-child(2), td:nth-child(2) { width: 200px; } /* Name */
        th:nth-child(3), td:nth-child(3) { width: 280px; } /* Email */
        th:nth-child(4), td:nth-child(4) { width: 120px; text-align: center; } /* Role */
        th:nth-child(5), td:nth-child(5) { width: 100px; text-align: center; } /* Status */
        th:nth-child(6), td:nth-child(6) { width: 200px; text-align: center; } /* Actions - compact icon buttons */
        
        .action-buttons { 
            display: flex;
            justify-content: center; 
            gap: 0.5rem;
        }
        .action-buttons .btn,
        .btn-action {
            font-size: 0.9rem !important;
            padding: 0.5rem !important;
            min-width: 40px !important;
            width: 40px !important;
            height: 40px !important;
            white-space: nowrap;
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            border-radius: 6px !important;
        }
        .action-buttons .btn i,
        .btn-action i {
            margin-right: 0 !important;
            font-size: 0.9rem;
        }
        th {
            background: var(--primary-color);
            color: var(--white-color);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 14px;
            letter-spacing: 0.5px;
        }
        tbody tr { transition: background 0.2s; }
        tbody tr:hover { background: var(--light-color); }
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
        }
        .badge-patient { background: rgba(74, 144, 226, 0.2); color: var(--primary-color); }
        .badge-doctor { background: rgba(80, 200, 120, 0.2); color: var(--success-color); }
        .badge-admin { background: rgba(231, 76, 60, 0.2); color: var(--danger-color); }
        .badge-verified { background: rgba(39, 174, 96, 0.2); color: var(--success-color); }
        .badge-unverified { background: rgba(243, 156, 18, 0.2); color: var(--warning-color); }
        .action-buttons { display: flex; gap: 8px; }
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
        .btn-edit { background: #ffc107; color: #000; }
        .btn-edit:hover { background: #ffb300; transform: scale(1.05); }
        .btn-delete { background: #dc3545; color: white; }
        .btn-delete:hover { background: #c82333; transform: scale(1.05); }
        .btn-toggle { background: #17a2b8; color: white; }
        .btn-toggle:hover { background: #138496; transform: scale(1.05); }
        .btn-reset { background: #6c757d; color: white; }
        .btn-reset:hover { background: #5a6268; transform: scale(1.05); }
        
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
        .modal.active { display: flex; align-items: center; justify-content: center; }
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
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        .modal-header h2 { margin: 0; color: var(--primary-color); }
        .close-modal {
            background: none;
            border: none;
            font-size: 28px;
            cursor: pointer;
            color: #999;
            transition: color 0.2s;
        }
        .close-modal:hover { color: #333; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-color);
            font-weight: 600;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid var(--light-color);
            border-radius: 8px;
            font-size: 16px;
            transition: border 0.3s;
        }
        .form-group input:focus, .form-group select:focus {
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
        .btn-submit:hover { background: var(--secondary-color); }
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
        .btn-cancel:hover { background: #5a6268; }
        .loading { text-align: center; padding: 2rem; color: var(--text-color); }
        .empty-state { text-align: center; padding: 3rem; color: #999; }
        .empty-state i { font-size: 64px; margin-bottom: 1rem; color: #ddd; }
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            display: none;
        }
        .alert.show { display: block; animation: slideDown 0.3s ease-out; }
        .alert-success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .alert-error { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        .info-note {
            background: #d1ecf1;
            border-left: 4px solid #17a2b8;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            color: #0c5460;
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
                <h1><i class="fas fa-users"></i> Manage Users</h1>
                <p>Add, edit, or remove users (patients & admins)</p>
            </div>
            <button class="btn-add" onclick="openAddModal()">
                <i class="fas fa-plus"></i> Add New User
            </button>
        </div>

        <div class="info-note">
            <strong><i class="fas fa-info-circle"></i> Note:</strong> For doctor accounts, please use "Manage Doctors" page. This page is for patients and admin accounts only.
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="usersTableBody">
                    <tr>
                        <td colspan="6" class="loading">
                            <i class="fas fa-spinner fa-spin"></i> Loading users...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add/Edit User Modal -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add New User</h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            <form id="userForm">
                <input type="hidden" id="userId" name="user_id">
                <input type="hidden" id="formAction" name="action" value="add">
                
                <div class="form-group">
                    <label for="userName">Full Name *</label>
                    <input type="text" id="userName" name="name" placeholder="e.g., John Doe" required>
                </div>
                
                <div class="form-group">
                    <label for="userEmail">Email *</label>
                    <input type="email" id="userEmail" name="email" placeholder="user@example.com" required>
                </div>
                
                <div class="form-group" id="passwordGroup">
                    <label for="userPassword">Password *</label>
                    <input type="password" id="userPassword" name="password" placeholder="Enter password" required>
                </div>
                
                <div class="form-group" id="roleGroup">
                    <label for="userRole">Role *</label>
                    <select id="userRole" name="role" required>
                        <option value="patient">Patient</option>
                        <option value="admin">Admin</option>
                    </select>
                    <small style="color: #666; font-size: 12px;">For doctors, use "Manage Doctors" page</small>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> Save User
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <div id="resetPasswordModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Reset Password</h2>
                <button class="close-modal" onclick="closeResetModal()">&times;</button>
            </div>
            <form id="resetPasswordForm">
                <input type="hidden" id="resetUserId" name="user_id">
                <input type="hidden" name="action" value="reset_password">
                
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
        let users = [];

        document.addEventListener('DOMContentLoaded', function() {
            loadUsers();
        });

        function loadUsers() {
            fetch('manageUsersAPI.php?action=get_all')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        users = data.users;
                        renderUsersTable();
                    } else {
                        showAlert('Error loading users: ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    showAlert('Error loading users: ' + error.message, 'error');
                });
        }

        function renderUsersTable() {
            const tbody = document.getElementById('usersTableBody');
            
            if (users.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="empty-state">
                            <i class="fas fa-users"></i>
                            <p>No users found.</p>
                        </td>
                    </tr>
                `;
                return;
            }
            
            // Sort users by ID numerically for proper sequential order
            const sortedUsers = users.sort((a, b) => parseInt(a.id) - parseInt(b.id));
            
            tbody.innerHTML = sortedUsers.map(user => `
                <tr>
                    <td>${user.id}</td>
                    <td><strong>${user.name}</strong></td>
                    <td>${user.email}</td>
                    <td><span class="badge badge-${user.role}">${user.role}</span></td>
                    <td><span class="badge badge-${user.verified === 'yes' ? 'verified' : 'unverified'}">${user.verified === 'yes' ? 'Verified' : 'Unverified'}</span></td>
                    <td>
                        <div class="action-buttons">
                            ${user.role !== 'doctor' ? `
                                <button class="btn-action btn-toggle" onclick="toggleVerified('${user.id}')" title="Toggle Verification">
                                    <i class="fas fa-check-circle"></i>
                                </button>
                                <button class="btn-action btn-reset" onclick="openResetPasswordModal('${user.id}', '${user.name}')" title="Reset Password"><i class="fas fa-key"></i></button>
                                <button class="btn-action btn-edit" onclick="openEditModal('${user.id}')" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-action btn-delete" onclick="deleteUser('${user.id}', '${user.name}')" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            ` : `
                                <button class="btn-action btn-reset" onclick="openResetPasswordModal('${user.id}', '${user.name}')" title="Reset Password"><i class="fas fa-key"></i></button>
                                <span style="color: #999; font-size: 11px; margin-left: 8px;">Use Manage Doctors for other actions</span>
                            `}
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Add New User';
            document.getElementById('formAction').value = 'add';
            document.getElementById('userForm').reset();
            document.getElementById('userId').value = '';
            document.getElementById('passwordGroup').style.display = 'block';
            document.getElementById('roleGroup').style.display = 'block';
            document.getElementById('userPassword').required = true;
            document.getElementById('userModal').classList.add('active');
        }

        function openEditModal(userId) {
            const user = users.find(u => u.id === userId);
            if (!user) return;
            
            if (user.role === 'doctor') {
                showAlert('Cannot edit doctor accounts here. Use "Manage Doctors" page.', 'error');
                return;
            }
            
            document.getElementById('modalTitle').textContent = 'Edit User';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('userId').value = user.id;
            document.getElementById('userName').value = user.name;
            document.getElementById('userEmail').value = user.email;
            document.getElementById('passwordGroup').style.display = 'none';
            document.getElementById('roleGroup').style.display = 'none';
            document.getElementById('userPassword').required = false;
            document.getElementById('userModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('userModal').classList.remove('active');
            document.getElementById('userForm').reset();
        }

        function openResetPasswordModal(userId, userName) {
            document.getElementById('resetUserId').value = userId;
            document.getElementById('resetPasswordModal').classList.add('active');
        }

        function closeResetModal() {
            document.getElementById('resetPasswordModal').classList.remove('active');
            document.getElementById('resetPasswordForm').reset();
        }

        document.getElementById('userForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('manageUsersAPI.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    closeModal();
                    loadUsers();
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(error => {
                showAlert('Error: ' + error.message, 'error');
            });
        });

        document.getElementById('resetPasswordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('manageUsersAPI.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    closeResetModal();
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(error => {
                showAlert('Error: ' + error.message, 'error');
            });
        });

        function toggleVerified(userId) {
            const user = users.find(u => u.id === userId);
            if (!user) return;
            
            const newStatus = user.verified === 'yes' ? 'unverified' : 'verified';
            
            if (!confirm(`Change ${user.name}'s verification status to ${newStatus}?`)) return;
            
            const formData = new FormData();
            formData.append('action', 'toggle_verified');
            formData.append('user_id', userId);
            
            fetch('manageUsersAPI.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    loadUsers();
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(error => {
                showAlert('Error: ' + error.message, 'error');
            });
        }

        function deleteUser(userId, userName) {
            if (!confirm(`Are you sure you want to delete ${userName}?\n\nThis action cannot be undone.`)) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('user_id', userId);
            
            fetch('manageUsersAPI.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    loadUsers();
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

        // Close modals when clicking outside
        document.getElementById('userModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
        document.getElementById('resetPasswordModal').addEventListener('click', function(e) {
            if (e.target === this) closeResetModal();
        });
    </script>
</body>
</html>
