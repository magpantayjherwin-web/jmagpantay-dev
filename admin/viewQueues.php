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
    <title>Manage Queues - Smart Clinic</title>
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
        .btn-clear {
            background: #dc3545;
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
        .btn-clear:hover {
            background: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .filter-bar {
            background: var(--white-color);
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: var(--shadow-md);
            margin-bottom: 1.5rem;
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        .filter-bar select {
            padding: 10px 15px;
            border: 2px solid var(--light-color);
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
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
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
        }
        .status-waiting { background: #fff3cd; color: #856404; }
        .status-in-consultation { background: #cfe2ff; color: #084298; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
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
        .btn-status { background: #17a2b8; color: white; }
        .btn-status:hover { background: #138496; transform: scale(1.05); }
        .btn-cancel { background: #dc3545; color: white; }
        .btn-cancel:hover { background: #c82333; transform: scale(1.05); }
        .btn-delete { background: #6c757d; color: white; }
        .btn-delete:hover { background: #5a6268; transform: scale(1.05); }
        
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
            max-width: 400px;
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
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid var(--light-color);
            border-radius: 8px;
            font-size: 16px;
            transition: border 0.3s;
        }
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
        .btn-submit:hover { background: var(--secondary-color); }
        .btn-cancel-modal {
            background: #6c757d;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s;
        }
        .btn-cancel-modal:hover { background: #5a6268; }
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
                <h1><i class="fas fa-clipboard-list"></i> Manage Queues</h1>
                <p>Monitor and manage all patient queues</p>
            </div>
            <button class="btn-clear" onclick="clearCompleted()">
                <i class="fas fa-trash-alt"></i> Clear Completed
            </button>
        </div>

        <div class="filter-bar">
            <label><strong>Filter by Status:</strong></label>
            <select id="statusFilter" onchange="filterQueues()">
                <option value="all">All Queues</option>
                <option value="waiting">Waiting</option>
                <option value="in-consultation">In Consultation</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <span id="queueCount" style="margin-left: auto; color: #666;"></span>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Queue #</th>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Status</th>
                        <th>Timestamp</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="queuesTableBody">
                    <tr>
                        <td colspan="6" class="loading">
                            <i class="fas fa-spinner fa-spin"></i> Loading queues...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Update Queue Status</h2>
                <button class="close-modal" onclick="closeStatusModal()">&times;</button>
            </div>
            <form id="statusForm">
                <input type="hidden" id="queueId" name="queue_id">
                <input type="hidden" name="action" value="update_status">
                
                <div class="form-group">
                    <label for="newStatus">Select New Status *</label>
                    <select id="newStatus" name="status" required>
                        <option value="waiting">Waiting</option>
                        <option value="in-consultation">In Consultation</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn-cancel-modal" onclick="closeStatusModal()">Cancel</button>
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> Update Status
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let queues = [];
        let filteredQueues = [];

        document.addEventListener('DOMContentLoaded', function() {
            loadQueues();
            // Auto-refresh every 10 seconds
            setInterval(loadQueues, 10000);
        });

        function loadQueues() {
            fetch('manageQueuesAPI.php?action=get_all')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        queues = data.queues;
                        filterQueues();
                    } else {
                        showAlert('Error loading queues: ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    showAlert('Error loading queues: ' + error.message, 'error');
                });
        }

        function filterQueues() {
            const filter = document.getElementById('statusFilter').value;
            
            if (filter === 'all') {
                filteredQueues = queues;
            } else {
                filteredQueues = queues.filter(q => q.status === filter);
            }
            
            renderQueuesTable();
            updateQueueCount();
        }

        function updateQueueCount() {
            const count = filteredQueues.length;
            const total = queues.length;
            const filter = document.getElementById('statusFilter').value;
            
            let text = `Showing ${count} of ${total} queues`;
            if (filter !== 'all') {
                text = `Showing ${count} ${filter.replace('-', ' ')} queue(s)`;
            }
            
            document.getElementById('queueCount').textContent = text;
        }

        function renderQueuesTable() {
            const tbody = document.getElementById('queuesTableBody');
            
            if (filteredQueues.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="empty-state">
                            <i class="fas fa-clipboard-list"></i>
                            <p>No queues found.</p>
                        </td>
                    </tr>
                `;
                return;
            }
            
            tbody.innerHTML = filteredQueues.map(queue => `
                <tr>
                    <td><strong>#${queue.queue_number}</strong></td>
                    <td>${queue.patient_name}</td>
                    <td>${queue.doctor_name}</td>
                    <td><span class="status-badge status-${queue.status}">${queue.status.replace('-', ' ')}</span></td>
                    <td>${formatDate(queue.timestamp)}</td>
                    <td>
                        <div class="action-buttons">
                            ${queue.status !== 'completed' && queue.status !== 'cancelled' ? `
                                <button class="btn-action btn-status" onclick="openStatusModal('${queue.id}', '${queue.status}')" title="Update Status">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-action btn-cancel" onclick="cancelQueue('${queue.id}', '${queue.queue_number}')" title="Cancel Queue">
                                    <i class="fas fa-ban"></i>
                                </button>
                            ` : ''}
                            <button class="btn-action btn-delete" onclick="deleteQueue('${queue.id}', '${queue.queue_number}')" title="Delete">
                                <i class="fas fa-trash"></i>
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

        function openStatusModal(queueId, currentStatus) {
            document.getElementById('queueId').value = queueId;
            document.getElementById('newStatus').value = currentStatus;
            document.getElementById('statusModal').classList.add('active');
        }

        function closeStatusModal() {
            document.getElementById('statusModal').classList.remove('active');
            document.getElementById('statusForm').reset();
        }

        document.getElementById('statusForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('manageQueuesAPI.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    closeStatusModal();
                    loadQueues();
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(error => {
                showAlert('Error: ' + error.message, 'error');
            });
        });

        function cancelQueue(queueId, queueNumber) {
            if (!confirm(`Cancel queue #${queueNumber}?`)) return;
            
            const formData = new FormData();
            formData.append('action', 'cancel_queue');
            formData.append('queue_id', queueId);
            
            fetch('manageQueuesAPI.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    loadQueues();
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(error => {
                showAlert('Error: ' + error.message, 'error');
            });
        }

        function deleteQueue(queueId, queueNumber) {
            if (!confirm(`Delete queue #${queueNumber}?\n\nThis action cannot be undone.`)) return;
            
            const formData = new FormData();
            formData.append('action', 'delete_queue');
            formData.append('queue_id', queueId);
            
            fetch('manageQueuesAPI.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    loadQueues();
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(error => {
                showAlert('Error: ' + error.message, 'error');
            });
        }

        function clearCompleted() {
            const completedCount = queues.filter(q => q.status === 'completed' || q.status === 'cancelled').length;
            
            if (completedCount === 0) {
                showAlert('No completed or cancelled queues to clear', 'error');
                return;
            }
            
            if (!confirm(`Clear ${completedCount} completed/cancelled queue(s)?`)) return;
            
            const formData = new FormData();
            formData.append('action', 'clear_completed');
            
            fetch('manageQueuesAPI.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    loadQueues();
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

        // Close modal when clicking outside
        document.getElementById('statusModal').addEventListener('click', function(e) {
            if (e.target === this) closeStatusModal();
        });
    </script>
</body>
</html>
