<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'doctor') {
    header('Location: ../index.php');
    exit;
}

// Get doctor ID
$doctorsFile = '../database/doctors.xml';
$doctorsXml = simplexml_load_file($doctorsFile);
$doctorId = null;

foreach ($doctorsXml->doctor as $doctor) {
    if ((string)$doctor->user_id === $_SESSION['user_id']) {
        $doctorId = (string)$doctor['id'];
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Patients - Smart Clinic</title>
    <link rel="stylesheet" href="../style.css">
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
        }
        .patient-card {
            background: var(--white-color);
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: var(--shadow-md);
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--primary-color);
        }
        .patient-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .patient-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .patient-info-item {
            display: flex;
            flex-direction: column;
        }
        .patient-info-item label {
            color: var(--gray-color);
            font-size: 0.85rem;
            margin-bottom: 0.25rem;
        }
        .patient-info-item span {
            font-weight: 600;
            color: var(--dark-color);
        }
        .patient-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        .no-patients {
            text-align: center;
            padding: 3rem;
            color: var(--gray-color);
        }
        .no-patients i {
            font-size: 4rem;
            margin-bottom: 1rem;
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
                <button class="btn btn-secondary" onclick="window.location.href='doctorDashboard.php'">Dashboard</button>
                <button class="btn btn-danger" onclick="logout()">Logout</button>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-users"></i> My Patient Queue</h1>
            <p>Manage your patient consultations</p>
        </div>

        <div id="patientsDisplay">
            <!-- Patients will be loaded here -->
        </div>

        <div style="text-align: center; margin-top: 1rem; color: var(--gray-color);">
            <i class="fas fa-sync-alt"></i> Auto-refreshing every 5 seconds
        </div>
    </div>

    <script>
        const doctorId = '<?php echo $doctorId; ?>';

        let allPatients = []; // Store all patients for cross-reference
        
        function loadPatients() {
            fetch(`getMyPatients.php?doctor_id=${doctorId}`)
                .then(response => response.json())
                .then(data => {
                    const display = document.getElementById('patientsDisplay');
                    
                    if (data.patients && data.patients.length > 0) {
                        allPatients = data.patients; // Store for cross-reference
                        display.innerHTML = '';
                        data.patients.forEach(patient => {
                            const card = createPatientCard(patient);
                            display.innerHTML += card;
                        });
                    } else {
                        allPatients = [];
                        display.innerHTML = `
                            <div class="patient-card">
                                <div class="no-patients">
                                    <i class="fas fa-inbox"></i>
                                    <h3>No Patients in Queue</h3>
                                    <p>You have no patients waiting at the moment.</p>
                                </div>
                            </div>
                        `;
                    }
                })
                .catch(error => console.error('Error loading patients:', error));
        }

        function createPatientCard(patient) {
            let statusBadge = '';
            let actions = '';
            
            // Check if there's already a patient in consultation
            const hasActiveConsultation = allPatients.some(p => p.status === 'in-consultation');
            
            if (patient.status === 'waiting') {
                statusBadge = '<span class="doctor-status status-available">Waiting</span>';
                
                if (hasActiveConsultation) {
                    // Disable start button if doctor has active consultation
                    actions = `
                        <button class="btn btn-secondary" disabled title="Complete current consultation first">
                            <i class="fas fa-pause"></i> Waiting for Current Consultation
                        </button>
                    `;
                } else {
                    // Allow starting consultation if no active consultation
                    actions = `
                        <button class="btn btn-primary" onclick="startConsultation(${patient.id})">
                            <i class="fas fa-play"></i> Start Consultation
                        </button>
                    `;
                }
            } else if (patient.status === 'in-consultation') {
                statusBadge = '<span class="doctor-status status-busy">In Consultation</span>';
                actions = `
                    <button class="btn btn-secondary" onclick="openNotesModal(${patient.id}, '${patient.patient_name}')">
                        <i class="fas fa-notes-medical"></i> Add Notes
                    </button>
                    <button class="btn btn-success" onclick="completeConsultation(${patient.id})">
                        <i class="fas fa-check"></i> Complete
                    </button>
                `;
            }
            
            return `
                <div class="patient-card">
                    <div class="patient-header">
                        <h3><i class="fas fa-user"></i> Queue #${patient.queue_number} - ${patient.patient_name}</h3>
                        ${statusBadge}
                    </div>
                    <div class="patient-info">
                        <div class="patient-info-item">
                            <label>Joined At</label>
                            <span>${formatTime(patient.timestamp)}</span>
                        </div>
                        <div class="patient-info-item">
                            <label>${patient.status === 'in-consultation' ? 'Consultation Time' : 'Wait Time'}</label>
                            <span>${calculateWaitTime(patient.timestamp, patient.status, patient.start_time)}</span>
                        </div>
                        ${patient.status === 'waiting' ? createConsultationInfo(patient) : ''}
                        <div class="patient-info-item">
                            <label>Status</label>
                            <span>${patient.status.replace('-', ' ').toUpperCase()}</span>
                        </div>
                    </div>
                    <div class="patient-actions">
                        ${actions}
                    </div>
                </div>
            `;
        }

        function startConsultation(queueId) {
            // Double-check if there's already a patient in consultation
            const hasActiveConsultation = allPatients.some(p => p.status === 'in-consultation');
            
            if (hasActiveConsultation) {
                showAlert('You already have a patient in consultation. Please complete the current consultation first.', 'warning');
                return;
            }
            
            if (confirm('Start consultation with this patient?')) {
                fetch('startConsultation.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `queue_id=${queueId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert(data.message, 'success');
                        loadPatients();
                    } else {
                        showAlert(data.message, 'danger');
                    }
                })
                .catch(error => console.error('Error:', error));
            }
        }

        function completeConsultation(queueId) {
            if (confirm('Mark this consultation as complete?')) {
                fetch('completeConsultation.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `queue_id=${queueId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert(data.message, 'success');
                        loadPatients();
                    } else {
                        showAlert(data.message, 'danger');
                    }
                })
                .catch(error => console.error('Error:', error));
            }
        }

        function openNotesModal(queueId, patientName) {
            const notes = prompt(`Add consultation notes for ${patientName}:`);
            if (notes !== null && notes.trim() !== '') {
                saveNotes(queueId, notes);
            }
        }

        function saveNotes(queueId, notes) {
            fetch('saveNotes.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `queue_id=${queueId}&notes=${encodeURIComponent(notes)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                } else {
                    showAlert(data.message, 'danger');
                }
            })
            .catch(error => console.error('Error:', error));
        }

        function formatTime(timestamp) {
            const date = new Date(timestamp);
            return date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
        }

        function calculateWaitTime(timestamp, status, startTime) {
            let start, now = new Date();
            
            if (status === 'in-consultation' && startTime) {
                // For in-consultation patients, show consultation duration
                start = new Date(startTime);
            } else {
                // For waiting patients, show wait time from join time
                start = new Date(timestamp);
            }
            
            const diff = Math.floor((now - start) / 60000); // minutes
            return `${diff} min`;
        }

        function createConsultationInfo(patient) {
            // Find patient currently in consultation with same doctor
            const inConsultationPatient = allPatients.find(p => 
                p.status === 'in-consultation' && 
                parseInt(p.queue_number) < parseInt(patient.queue_number)
            );
            
            if (inConsultationPatient && inConsultationPatient.start_time) {
                const consultationTime = calculateWaitTime(null, 'in-consultation', inConsultationPatient.start_time);
                return `
                    <div class="patient-info-item">
                        <label>Current Consultation (Queue #${inConsultationPatient.queue_number})</label>
                        <span style="color: #dc3545; font-weight: bold;">${consultationTime}</span>
                    </div>
                `;
            }
            
            return '';
        }

        function showAlert(message, type) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type}`;
            alertDiv.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${message}`;
            alertDiv.style.position = 'fixed';
            alertDiv.style.top = '100px';
            alertDiv.style.right = '20px';
            alertDiv.style.zIndex = '3000';
            alertDiv.style.minWidth = '300px';
            document.body.appendChild(alertDiv);
            setTimeout(() => document.body.removeChild(alertDiv), 3000);
        }

        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = '../php/logout.php';
            }
        }

        // Initialize
        loadPatients();
        setInterval(loadPatients, 5000);
    </script>
</body>
</html>
