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
    <title>Manage Newsletter - Smart Clinic</title>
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
        .header-actions {
            display: flex;
            gap: 10px;
        }
        .btn-action-header {
            background: var(--primary-color);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        .btn-action-header:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
        }
        .btn-bulk-delete {
            background: #dc3545;
        }
        .btn-bulk-delete:hover {
            background: #c82333;
        }
        .table-container { background: var(--white-color); border-radius: 12px; box-shadow: var(--shadow-md); overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid var(--light-color); }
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
        .btn-delete { background: #dc3545; color: white; }
        .btn-delete:hover { background: #c82333; transform: scale(1.05); }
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
        @keyframes slideDown {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .alert-success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .alert-error { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        .checkbox-cell {
            width: 40px;
            text-align: center;
        }
        .checkbox-cell input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        .stats-bar {
            background: #d1ecf1;
            border-left: 4px solid #17a2b8;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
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
                <h1><i class="fas fa-envelope"></i> Manage Newsletter</h1>
                <p>View and manage newsletter subscribers</p>
            </div>
            <div class="header-actions">
                <button class="btn-action-header btn-bulk-delete" onclick="bulkDelete()" id="bulkDeleteBtn" style="display: none;">
                    <i class="fas fa-trash-alt"></i> Delete Selected (<span id="selectedCount">0</span>)
                </button>
            </div>
        </div>

        <div class="stats-bar">
            <span><strong><i class="fas fa-users"></i> Total Subscribers:</strong> <span id="totalCount">0</span></span>
            <span id="selectionInfo"></span>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th class="checkbox-cell">
                            <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                        </th>
                        <th>Email Address</th>
                        <th>Subscribed On</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="subscribersTableBody">
                    <tr>
                        <td colspan="4" class="loading">
                            <i class="fas fa-spinner fa-spin"></i> Loading subscribers...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        let subscribers = [];
        let selectedIds = new Set();

        document.addEventListener('DOMContentLoaded', function() {
            loadSubscribers();
        });

        function loadSubscribers() {
            fetch('manageNewsletterAPI.php?action=get_all')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        subscribers = data.subscribers;
                        renderSubscribersTable();
                        updateStats();
                    } else {
                        showAlert('Error loading subscribers: ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    showAlert('Error loading subscribers: ' + error.message, 'error');
                });
        }

        function renderSubscribersTable() {
            const tbody = document.getElementById('subscribersTableBody');
            
            if (subscribers.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="4" class="empty-state">
                            <i class="fas fa-envelope"></i>
                            <p>No newsletter subscribers yet.</p>
                        </td>
                    </tr>
                `;
                return;
            }
            
            tbody.innerHTML = subscribers.map(subscriber => `
                <tr>
                    <td class="checkbox-cell">
                        <input type="checkbox" 
                               class="subscriber-checkbox" 
                               value="${subscriber.id}" 
                               onchange="toggleSelection('${subscriber.id}')"
                               ${selectedIds.has(subscriber.id) ? 'checked' : ''}>
                    </td>
                    <td><strong>${subscriber.address}</strong></td>
                    <td>${formatDate(subscriber.timestamp)}</td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn-action btn-delete" onclick="deleteSubscriber('${subscriber.id}', '${subscriber.address}')" title="Delete">
                                <i class="fas fa-trash"></i> Remove
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function formatDate(timestamp) {
            const date = new Date(timestamp);
            const options = { 
                year: 'numeric', 
                month: 'short', 
                day: 'numeric', 
                hour: '2-digit', 
                minute: '2-digit'
            };
            return date.toLocaleDateString('en-US', options);
        }

        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.subscriber-checkbox');
            
            if (selectAll.checked) {
                checkboxes.forEach(cb => {
                    cb.checked = true;
                    selectedIds.add(cb.value);
                });
            } else {
                checkboxes.forEach(cb => {
                    cb.checked = false;
                });
                selectedIds.clear();
            }
            
            updateSelectionUI();
        }

        function toggleSelection(id) {
            if (selectedIds.has(id)) {
                selectedIds.delete(id);
            } else {
                selectedIds.add(id);
            }
            
            // Update "select all" checkbox
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.subscriber-checkbox');
            const allChecked = Array.from(checkboxes).every(cb => cb.checked);
            selectAll.checked = allChecked;
            
            updateSelectionUI();
        }

        function updateSelectionUI() {
            const count = selectedIds.size;
            document.getElementById('selectedCount').textContent = count;
            document.getElementById('bulkDeleteBtn').style.display = count > 0 ? 'flex' : 'none';
            
            if (count > 0) {
                document.getElementById('selectionInfo').textContent = `${count} selected`;
            } else {
                document.getElementById('selectionInfo').textContent = '';
            }
        }

        function updateStats() {
            document.getElementById('totalCount').textContent = subscribers.length;
        }

        function deleteSubscriber(subscriberId, email) {
            if (!confirm(`Remove ${email} from newsletter?\n\nThis action cannot be undone.`)) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('subscriber_id', subscriberId);
            
            fetch('manageNewsletterAPI.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    selectedIds.delete(subscriberId);
                    loadSubscribers();
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(error => {
                showAlert('Error: ' + error.message, 'error');
            });
        }

        function bulkDelete() {
            const count = selectedIds.size;
            
            if (count === 0) {
                showAlert('No subscribers selected', 'error');
                return;
            }
            
            if (!confirm(`Remove ${count} subscriber(s) from newsletter?\n\nThis action cannot be undone.`)) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'bulk_delete');
            formData.append('subscriber_ids', JSON.stringify(Array.from(selectedIds)));
            
            fetch('manageNewsletterAPI.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    selectedIds.clear();
                    document.getElementById('selectAll').checked = false;
                    loadSubscribers();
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
    </script>
</body>
</html>
