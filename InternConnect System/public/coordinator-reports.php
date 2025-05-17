<?php
require_once __DIR__ . '/../config/config.php';
secureSessionStart();

// Redirect if not logged in or not a coordinator
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'coordinator') {
    header("Location: login.php");
    exit;
}

$pdo = getDBConnection();
$coordinator_id = $_SESSION['user_id'];

// Handle API requests
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    try {
        switch ($_GET['action']) {
            case 'get_reports':
                $status = $_GET['status'] ?? 'all';
                $query = "SELECT * FROM coordinator_reports WHERE coordinator_id = ?";
                $params = [$coordinator_id];
                
                if ($status !== 'all') {
                    $query .= " AND status = ?";
                    $params[] = $status;
                }
                
                $query .= " ORDER BY deadline_date DESC";
                
                $stmt = $pdo->prepare($query);
                $stmt->execute($params);
                $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Get attachments for each report
                foreach ($reports as &$report) {
                    $stmt = $pdo->prepare("SELECT * FROM report_attachments WHERE report_id = ?");
                    $stmt->execute([$report['report_id']]);
                    $report['attachments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                
                echo json_encode(['success' => true, 'data' => $reports]);
                exit;
                
            case 'get_department_reports':
                // First get the coordinator's department
                $stmt = $pdo->prepare("SELECT department FROM coordinators WHERE coordinator_id = ?");
                $stmt->execute([$coordinator_id]);
                $coordinator = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$coordinator) {
                    echo json_encode(['success' => false, 'error' => 'Coordinator not found']);
                    exit;
                }
                
                // Get all reports from coordinators in the same department
                $stmt = $pdo->prepare("SELECT cr.*, c.name as coordinator_name 
                                      FROM coordinator_reports cr
                                      JOIN coordinators c ON cr.coordinator_id = c.coordinator_id
                                      WHERE c.department = ? AND cr.coordinator_id != ?
                                      ORDER BY cr.submission_date DESC");
                $stmt->execute([$coordinator['department'], $coordinator_id]);
                $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $reports]);
                exit;
                
            default:
                echo json_encode(['success' => false, 'error' => 'Invalid action']);
                exit;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Handle POST requests (create/update/delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        switch ($_POST['action']) {
            case 'create_report':
                // Validate input
                $required = ['title', 'type', 'deadline', 'content', 'status'];
                foreach ($required as $field) {
                    if (empty($_POST[$field])) {
                        echo json_encode(['success' => false, 'error' => "Missing required field: $field"]);
                        exit;
                    }
                }
                
                $pdo->beginTransaction();
                
                // Insert the report
                $stmt = $pdo->prepare("INSERT INTO coordinator_reports 
                                      (coordinator_id, title, report_type, report_content, deadline_date, status) 
                                      VALUES (?, ?, ?, ?, ?, ?)");
                
                $stmt->execute([
                    $coordinator_id,
                    $_POST['title'],
                    $_POST['type'],
                    $_POST['content'],
                    $_POST['deadline'],
                    $_POST['status']
                ]);
                
                $report_id = $pdo->lastInsertId();
                
                // Handle file uploads
                if (!empty($_FILES['attachments'])) {
                    $uploadDir = 'uploads/reports/';
                    if (!file_exists($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    
                    foreach ($_FILES['attachments']['tmp_name'] as $key => $tmp_name) {
                        $fileName = basename($_FILES['attachments']['name'][$key]);
                        $filePath = $uploadDir . uniqid() . '_' . $fileName;
                        $fileType = $_FILES['attachments']['type'][$key];
                        $fileSize = $_FILES['attachments']['size'][$key];
                        
                        if (move_uploaded_file($tmp_name, $filePath)) {
                            $stmt = $pdo->prepare("INSERT INTO report_attachments 
                                                  (report_id, file_name, file_path, file_type, file_size) 
                                                  VALUES (?, ?, ?, ?, ?)");
                            $stmt->execute([$report_id, $fileName, $filePath, $fileType, $fileSize]);
                        }
                    }
                }
                
                $pdo->commit();
                echo json_encode(['success' => true, 'report_id' => $report_id]);
                exit;
                
            case 'update_report':
                if (empty($_POST['report_id'])) {
                    echo json_encode(['success' => false, 'error' => 'Missing report ID']);
                    exit;
                }
                
                $pdo->beginTransaction();
                
                // Update the report
                $stmt = $pdo->prepare("UPDATE coordinator_reports 
                                      SET title = ?, report_type = ?, report_content = ?, 
                                          deadline_date = ?, status = ?
                                      WHERE report_id = ? AND coordinator_id = ?");
                
                $stmt->execute([
                    $_POST['title'],
                    $_POST['type'],
                    $_POST['content'],
                    $_POST['deadline'],
                    $_POST['status'],
                    $_POST['report_id'],
                    $coordinator_id
                ]);
                
                if ($stmt->rowCount() === 0) {
                    $pdo->rollBack();
                    echo json_encode(['success' => false, 'error' => 'Report not found or update failed']);
                    exit;
                }
                
                $pdo->commit();
                echo json_encode(['success' => true]);
                exit;
                
            case 'delete_report':
                if (empty($_POST['report_id'])) {
                    echo json_encode(['success' => false, 'error' => 'Missing report ID']);
                    exit;
                }
                
                $pdo->beginTransaction();
                
                // First delete attachments
                $stmt = $pdo->prepare("DELETE FROM report_attachments WHERE report_id = ?");
                $stmt->execute([$_POST['report_id']]);
                
                // Then delete the report
                $stmt = $pdo->prepare("DELETE FROM coordinator_reports 
                                      WHERE report_id = ? AND coordinator_id = ?");
                $stmt->execute([$_POST['report_id'], $coordinator_id]);
                
                $pdo->commit();
                echo json_encode(['success' => $stmt->rowCount() > 0]);
                exit;
                
            default:
                echo json_encode(['success' => false, 'error' => 'Invalid action']);
                exit;
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// If not an API request, show the HTML page
$stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
$stmt->execute([$coordinator_id]);
$coordinator = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>Coordinator Reports Module</title>
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2980b9;
            --success-color: #2ecc71;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --light-gray: #ecf0f1;
            --dark-gray: #7f8c8d;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid #ddd;
        }
        
        .main-nav {
            width: 280px;
            background: linear-gradient(180deg, #2c3e50 0%, #1a252f 100%);
            color: white;
            padding: 0;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .nav-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }

        .nav-header img {
            max-width: 180px;
            height: auto;
            transition: all 0.3s ease;
        }

        .user-info {
            display: flex;
            align-items: center;
            padding: 1.2rem 1.5rem;
            margin-bottom: 0.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            background-color: rgba(0,0,0,0.1);
        }

        .user-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3498db 0%, #2ecc71 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 0.75rem;
            font-weight: bold;
            color: white;
            font-size: 1.1rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }

        .user-name {
            font-weight: 600;
            font-size: 0.95rem;
            margin-bottom: 0.1rem;
        }

        .user-role {
            font-size: 0.75rem;
            opacity: 0.8;
            color: #bdc3c7;
        }

        .nav-menu {
            list-style: none;
            padding: 0.5rem 0;
            margin: 0;
        }

        .nav-item {
            margin: 0.15rem 0.75rem;
            border-radius: 6px;
            overflow: hidden;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            color: rgba(255,255,255,0.85);
            text-decoration: none;
            transition: all 0.2s;
            font-size: 0.9rem;
            position: relative;
        }

        .nav-link:hover {
            background: rgba(255,255,255,0.1);
            color: white;
            transform: translateX(3px);
        }

        .nav-link.active {
            background: rgba(52, 152, 219, 0.2);
            color: white;
            font-weight: 500;
        }

        .nav-link.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 3px;
            background: #3498db;
        }

        .nav-link i {
            margin-right: 0.8rem;
            width: 20px;
            text-align: center;
            font-size: 1rem;
            color: #bdc3c7;
        }

        .nav-link.active i,
        .nav-link:hover i {
            color: white;
        }

        .nav-divider {
            height: 1px;
            background: rgba(255,255,255,0.1);
            margin: 1rem 1.5rem;
        }

        .logout-link {
            margin-top: 0.5rem;
            background: rgba(231, 76, 60, 0.1);
        }

        .logout-link:hover {
            background: rgba(231, 76, 60, 0.2) !important;
        }

        .logout-link i {
            color: #e74c3c !important;
        }

        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        .card-header {
            padding: 15px 20px;
            background: var(--primary-color);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-body {
            padding: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        
        textarea {
            min-height: 200px;
            resize: vertical;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--secondary-color);
        }
        
        .btn-success {
            background: var(--success-color);
            color: white;
        }
        
        .btn-warning {
            background: var(--warning-color);
            color: white;
        }
        
        .btn-danger {
            background: var(--danger-color);
            color: white;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
        }
        
        .status-draft {
            background: var(--light-gray);
            color: var(--dark-gray);
        }
        
        .status-submitted {
            background: #d4edda;
            color: #155724;
        }
        
        .status-approved {
            background: #c3e6cb;
            color: #155724;
        }
        
        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th, .table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .table th {
            background: var(--light-gray);
            font-weight: 600;
        }
        
        .table tr:hover {
            background: rgba(52, 152, 219, 0.1);
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .tab-container {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
        }
        
        .tab {
            padding: 10px 20px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
        }
        
        .tab.active {
            border-bottom: 3px solid var(--primary-color);
            font-weight: 600;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .attachment-list {
            margin-top: 10px;
        }
        
        .attachment-item {
            display: flex;
            align-items: center;
            padding: 8px;
            background: var(--light-gray);
            margin-bottom: 5px;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <nav class="main-nav">
            <div class="nav-header text-center py-3">
                <img src="img/IC-logo.png" alt="InternConnect Logo" width="80%">
            </div>
            <ul class="nav-menu px-3">
                <li class="nav-item">
                    <a href="coordinator-dashboard.php" class="nav-link ">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="coordinator-company.php" class="nav-link">
                        <i class="fas fa-building"></i>
                        <span>Company Management</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="coordinator-applications.php" class="nav-link">
                        <i class="fas fa-clipboard-check"></i>
                        <span>Application Review</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="coordinator-progress.php" class="nav-link">
                        <i class="fas fa-chart-line"></i>
                        <span>Student Progress</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="coordinator-announcements.php" class="nav-link">
                        <i class="fas fa-bullhorn"></i>
                        <span>Announcements</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="coordinator-reports.php" class="nav-link active">
                        <i class="fas fa-file-alt"></i>
                        <span>Reports</span>
                    </a>
                </li>
                <li class="nav-item mt-3">
                    <a href="login.php" class="nav-link logout-link">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </nav>
        <div class="container">
            <div class="header">
                <h1>Coordinator Reports</h1>
                <button class="btn btn-primary" id="newReportBtn">+ New Report</button>
            </div>
            
            <div class="tab-container">
                <div class="tab active" data-tab="my-reports">My Reports</div>
                <div class="tab" data-tab="department-reports">Department Reports</div>
                <div class="tab" data-tab="templates">Report Templates</div>
            </div>
            
                <div class="tab-content active" id="my-reports">
                    <div class="card">
                        <div class="card-header">
                            <h3>My Reports</h3>
                            <div>
                                <select id="reportFilter">
                                    <option value="all">All Reports</option>
                                    <option value="draft">Drafts</option>
                                    <option value="submitted">Submitted</option>
                                    <option value="under_review">Under Review</option>
                                    <option value="approved">Approved</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                        </div>
                        <div class="card-body">
                            <table class="table" id="reportsTable">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Type</th>
                                        <th>Submission Date</th>
                                        <th>Deadline</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="reportsTableBody">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            
            <div class="tab-content" id="department-reports">
                <div class="card">
                    <div class="card-header">
                        <h3>Department Reports</h3>
                    </div>
                    <div class="card-body">
                        <p>Reports submitted by other coordinators in your department will appear here.</p>
                    </div>
                </div>
            </div>
            
            <div class="tab-content" id="templates">
                <div class="card">
                    <div class="card-header">
                        <h3>Report Templates</h3>
                    </div>
                    <div class="card-body">
                        <p>Standard templates for different report types:</p>
                        <ul>
                            <li><a href="#">Monthly Report Template</a></li>
                            <li><a href="#">Weekly Progress Template</a></li>
                            <li><a href="#">Annual Report Template</a></li>
                            <li><a href="#">Special Event Template</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="modal" id="reportModal" style="display: none;">
                <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; max-width: 800px; margin: 20px auto;">
                    <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h2>Create New Report</h2>
                        <button class="close-modal" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
                    </div>
                    <div class="modal-body">
                        <form id="reportForm">
                            <div class="form-group">
                                <label for="reportTitle">Report Title</label>
                                <input type="text" id="reportTitle" name="reportTitle" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="reportType">Report Type</label>
                                <select id="reportType" name="reportType" required>
                                    <option value="">Select a type</option>
                                    <option value="weekly">Weekly</option>
                                    <option value="monthly">Monthly</option>
                                    <option value="quarterly">Quarterly</option>
                                    <option value="annual">Annual</option>
                                    <option value="special">Special</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="deadlineDate">Deadline Date</label>
                                <input type="date" id="deadlineDate" name="deadlineDate" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="reportContent">Report Content</label>
                                <textarea id="reportContent" name="reportContent" required></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="reportAttachments">Attachments</label>
                                <input type="file" id="reportAttachments" name="reportAttachments" multiple>
                                <div class="attachment-list" id="attachmentPreview"></div>
                            </div>
                            
                            <div class="form-group">
                                <label for="reportStatus">Status</label>
                                <select id="reportStatus" name="reportStatus">
                                    <option value="draft">Save as Draft</option>
                                    <option value="submitted">Submit Report</option>
                                </select>
                            </div>
                            
                            <div class="form-actions" style="display: flex; justify-content: flex-end; gap: 10px;">
                                <button type="button" class="btn btn-danger close-modal">Cancel</button>
                                <button type="submit" class="btn btn-success">Save Report</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>    


    <script>
        let currentCoordinatorId = 1; 
        let reportsData = [];
        
        document.addEventListener('DOMContentLoaded', function() {
            loadReports();
            setupEventListeners();
        });
        
        function setupEventListeners() {
            document.querySelectorAll('.tab').forEach(tab => {
                tab.addEventListener('click', () => {
                    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                    
                    tab.classList.add('active');
                    const tabId = tab.getAttribute('data-tab');
                    document.getElementById(tabId).classList.add('active');
                    
                    if (tabId === 'department-reports') {
                        loadDepartmentReports();
                    }
                });
            });
            
            document.getElementById('reportFilter').addEventListener('change', function() {
                filterReports(this.value);
            });
            
        }
        
        async function loadReports() {
            try {
                const response = await fetch('api/reports.php?action=get_reports&coordinator_id=' + currentCoordinatorId);
                
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                
                const data = await response.json();
                
                if (data.error) {
                    showError(data.error);
                    return;
                }
                
                reportsData = data;
                displayReports(data);
                
                document.getElementById('loadingIndicator').style.display = 'none';
                document.getElementById('mainContent').style.display = 'block';
            } catch (error) {
                showError('Failed to load reports: ' + error.message);
                console.error('Error:', error);
            }
        }
        
        async function loadDepartmentReports() {
            try {
                const response = await fetch('api/reports.php?action=get_department_reports&coordinator_id=' + currentCoordinatorId);
                const data = await response.json();
                
                if (data.error) {
                    showError(data.error);
                    return;
                }
                
                console.log('Department reports:', data);
            } catch (error) {
                showError('Failed to load department reports: ' + error.message);
            }
        }
        
        function displayReports(reports) {
            const tbody = document.getElementById('reportsTableBody');
            tbody.innerHTML = '';
            
            if (reports.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align: center;">No reports found</td></tr>';
                return;
            }
            
            reports.forEach(report => {
                const row = document.createElement('tr');
                
                const subDate = new Date(report.submission_date);
                const deadlineDate = new Date(report.deadline_date);
                
                const statusClass = `status-${report.status.toLowerCase().replace(' ', '_')}`;
                
                let actions = '';
                if (report.status === 'draft') {
                    actions = `
                        <button class="btn btn-primary" onclick="viewReport(${report.report_id})">View</button>
                        <button class="btn btn-warning" onclick="editReport(${report.report_id})">Edit</button>
                        <button class="btn btn-danger" onclick="deleteReport(${report.report_id})">Delete</button>
                    `;
                } else {
                    actions = `
                        <button class="btn btn-primary" onclick="viewReport(${report.report_id})">View</button>
                        ${report.status === 'submitted' ? `<button class="btn btn-secondary" onclick="withdrawReport(${report.report_id})">Withdraw</button>` : ''}
                    `;
                }
                
                row.innerHTML = `
                    <td>${report.title}</td>
                    <td>${report.report_type.charAt(0).toUpperCase() + report.report_type.slice(1)}</td>
                    <td>${subDate.toLocaleDateString()}</td>
                    <td>${deadlineDate.toLocaleDateString()}</td>
                    <td><span class="status-badge ${statusClass}">${report.status.replace('_', ' ')}</span></td>
                    <td class="action-buttons">${actions}</td>
                `;
                
                tbody.appendChild(row);
            });
        }
        
        function filterReports(status) {
            if (status === 'all') {
                displayReports(reportsData);
            } else {
                const filtered = reportsData.filter(report => 
                    report.status.toLowerCase() === status.toLowerCase()
                );
                displayReports(filtered);
            }
        }
        
        function viewReport(reportId) {
            const report = reportsData.find(r => r.report_id == reportId);
            if (report) {
                alert(`Viewing report: ${report.title}\nStatus: ${report.status}\n\n${report.report_content}`);
            }
        }
        
        function editReport(reportId) {
            const report = reportsData.find(r => r.report_id == reportId);
            if (report && report.status === 'draft') {
                document.getElementById('reportTitle').value = report.title;
                document.getElementById('reportType').value = report.report_type;
                document.getElementById('deadlineDate').value = report.deadline_date.split(' ')[0];
                document.getElementById('reportContent').value = report.report_content;
                document.getElementById('reportStatus').value = 'draft';
                
                document.getElementById('reportForm').dataset.reportId = reportId;
                
                document.getElementById('reportModal').style.display = 'block';
            }
        }
        
        async function deleteReport(reportId) {
            if (confirm('Are you sure you want to delete this report?')) {
                try {
                    const response = await fetch('api/reports.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'delete_report',
                            report_id: reportId,
                            coordinator_id: currentCoordinatorId
                        })
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        // Remove from local data and refresh display
                        reportsData = reportsData.filter(r => r.report_id != reportId);
                        displayReports(reportsData);
                    } else {
                        showError(result.error || 'Failed to delete report');
                    }
                } catch (error) {
                    showError('Error deleting report: ' + error.message);
                }
            }
        }
        
        // Show error message
        function showError(message) {
            const errorContainer = document.getElementById('errorContainer');
            errorContainer.textContent = message;
            errorContainer.style.display = 'block';
            
            // Hide loading indicator
            document.getElementById('loadingIndicator').style.display = 'none';
        }
        
        // Form submission handler (updated for both create and update)
        document.getElementById('reportForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = {
                title: document.getElementById('reportTitle').value,
                type: document.getElementById('reportType').value,
                deadline: document.getElementById('deadlineDate').value,
                content: document.getElementById('reportContent').value,
                status: document.getElementById('reportStatus').value,
                coordinator_id: currentCoordinatorId
            };
            
            const isUpdate = this.dataset.reportId;
            const action = isUpdate ? 'update_report' : 'create_report';
            
            try {
                const response = await fetch('api/reports.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: action,
                        report_id: isUpdate,
                        ...formData
                    })
                });
                
                const result = await response.json();
                
                if (result.error) {
                    showError(result.error);
                    return;
                }
                
                // Refresh reports
                await loadReports();
                
                // Close modal and reset form
                document.getElementById('reportModal').style.display = 'none';
                this.reset();
                this.removeAttribute('data-report-id');
                document.getElementById('attachmentPreview').innerHTML = '';
                
            } catch (error) {
                showError('Error saving report: ' + error.message);
            }
        });
    </script>
</body>
</html>