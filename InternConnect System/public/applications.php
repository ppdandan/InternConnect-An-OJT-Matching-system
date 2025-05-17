<?php
require_once __DIR__ . '/../config/config.php';
secureSessionStart();

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
$pdo = getDBConnection();

// Authentication check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Get user info
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$user_name = $user ? $user['name'] : 'Student';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['submit_application'])) {
        // Process new application
        $company_id = filter_input(INPUT_POST, 'company_id', FILTER_SANITIZE_NUMBER_INT);
        $position_id = filter_input(INPUT_POST, 'position_id', FILTER_SANITIZE_NUMBER_INT);
        $notes = filter_input(INPUT_POST, 'notes', FILTER_SANITIZE_STRING);
        
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Insert application
            $stmt = $pdo->prepare("INSERT INTO applications 
                (student_id, company_id, position_id, status, applied_date, notes) 
                VALUES (?, ?, ?, 'Application Sent', NOW(), ?)");
            $stmt->execute([$user_id, $company_id, $position_id, $notes]);
            
            $application_id = $pdo->lastInsertId();

            // Handle file uploads
            $uploadDir = 'uploads/applications/' . $application_id . '/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Process resume (required)
            if (!empty($_FILES['resume']['name'])) {
                $resumePath = $uploadDir . 'resume_' . basename($_FILES['resume']['name']);
                if (move_uploaded_file($_FILES['resume']['tmp_name'], $resumePath)) {
                    $stmt = $pdo->prepare("INSERT INTO application_documents 
                        (application_id, document_type, file_path) 
                        VALUES (?, 'resume', ?)");
                    $stmt->execute([$application_id, $resumePath]);
                }
            }

            // Process cover letter (optional)
            if (!empty($_FILES['cover_letter']['name'])) {
                $coverLetterPath = $uploadDir . 'cover_letter_' . basename($_FILES['cover_letter']['name']);
                if (move_uploaded_file($_FILES['cover_letter']['tmp_name'], $coverLetterPath)) {
                    $stmt = $pdo->prepare("INSERT INTO application_documents 
                        (application_id, document_type, file_path) 
                        VALUES (?, 'cover_letter', ?)");
                    $stmt->execute([$application_id, $coverLetterPath]);
                }
            }

            // Process portfolio (optional)
            if (!empty($_FILES['portfolio']['name'])) {
                $portfolioPath = $uploadDir . 'portfolio_' . basename($_FILES['portfolio']['name']);
                if (move_uploaded_file($_FILES['portfolio']['tmp_name'], $portfolioPath)) {
                    $stmt = $pdo->prepare("INSERT INTO application_documents 
                        (application_id, document_type, file_path) 
                        VALUES (?, 'portfolio', ?)");
                    $stmt->execute([$application_id, $portfolioPath]);
                }
            }
            
            // Commit transaction
            $pdo->commit();
            
            $_SESSION['success_message'] = "Application submitted successfully!";
            header("Location: applications.php");
            exit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['error_message'] = "Error submitting application: " . $e->getMessage();
        }
    } 
    elseif (isset($_POST['withdraw_application'])) {
        // Process application withdrawal
        $application_id = filter_input(INPUT_POST, 'application_id', FILTER_SANITIZE_NUMBER_INT);
        
        try {
            $stmt = $pdo->prepare("UPDATE applications 
                SET status = 'Withdrawn' 
                WHERE id = ? AND student_id = ?");
            $stmt->execute([$application_id, $user_id]);
            
            if ($stmt->rowCount() > 0) {
                $_SESSION['success_message'] = "Application withdrawn successfully!";
            } else {
                $_SESSION['error_message'] = "Application not found or you don't have permission to withdraw it.";
            }
            header("Location: applications.php");
            exit();
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error withdrawing application: " . $e->getMessage();
        }
    }
}

// Get student's applications
try {
    $stmt = $pdo->prepare("
        SELECT a.*, c.name AS company_name, p.title AS position_title 
        FROM applications a
        JOIN companies c ON a.company_id = c.id
        JOIN positions p ON a.position_id = p.id
        WHERE a.student_id = ?
        ORDER BY a.applied_date DESC
    ");
    $stmt->execute([$user_id]);
    $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Add status colors
    foreach ($applications as &$app) {
        $app['status_color'] = match($app['status']) {
            'Accepted' => 'success',
            'Rejected', 'Withdrawn' => 'danger',
            'Under Review' => 'warning',
            default => 'primary'
        };
    }
} catch (PDOException $e) {
    $applications = [];
    $_SESSION['error_message'] = "Error fetching applications: " . $e->getMessage();
}

// Get all companies and their positions for the form dropdowns
try {
    // Get all active companies
    $companies = $pdo->query("
        SELECT id, name, description, logo 
        FROM companies 
        ORDER BY name
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all positions grouped by company
    $positionsByCompany = [];
    $positions = $pdo->query("
        SELECT id, company_id, title, description 
        FROM positions 
        ORDER BY company_id, title
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($positions as $position) {
        $positionsByCompany[$position['company_id']][] = $position;
    }
    
    // Enhance companies data with their positions
    foreach ($companies as &$company) {
        $company['positions'] = $positionsByCompany[$company['id']] ?? [];
    }
} catch (PDOException $e) {
    $companies = [];
    $_SESSION['error_message'] = "Error loading companies data: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Applications | InternConnect</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --light-gray: #f8f9fa;
            --medium-gray: #e9ecef;
            --dark-gray: #6c757d;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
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
        }

        .nav-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }

        .nav-header img {
            max-width: 180px;
            height: auto;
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

        .nav-link:hover, .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }

        .nav-link.active {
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
        }

        .logout-link {
            margin-top: 0.5rem;
            background: rgba(231, 76, 60, 0.1);
        }

        .logout-link:hover {
            background: rgba(231, 76, 60, 0.2) !important;
        }

        .main-content {
            flex: 1;
            padding: 2rem;
        }

        .application-card {
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .application-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .status-badge {
            font-size: 0.8rem;
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-weight: 500;
        }

        .badge-primary { background-color: #e3f2fd; color: #1565c0; }
        .badge-warning { background-color: #fff8e1; color: #ff8f00; }
        .badge-success { background-color: #e8f5e9; color: #2e7d32; }
        .badge-danger { background-color: #ffebee; color: #c62828; }

        .alert-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1100;
            min-width: 300px;
        }

        @media (max-width: 992px) {
            .main-nav {
                width: 80px;
            }
            .nav-header img {
                max-width: 50px;
            }
            .user-info, .nav-link span, .nav-divider {
                display: none;
            }
            .nav-link {
                justify-content: center;
                padding: 1rem 0.5rem;
            }
            .nav-link i {
                margin-right: 0;
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar Navigation -->
        <nav class="main-nav">
            <div class="nav-header text-center py-3">
                <img src="img/IC-logo.png" alt="InternConnect Logo" width="80%">
            </div>
            <ul class="nav-menu px-3">
                <li class="nav-item">
                    <a href="std_dashboard.php" class="nav-link">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="company.php" class="nav-link">
                        <i class="fas fa-building"></i>
                        <span>Companies</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="bookmark.php" class="nav-link">
                        <i class="fas fa-bookmark"></i>
                        <span>Bookmarks</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="applications.php" class="nav-link active">
                        <i class="fas fa-clipboard-list"></i>
                        <span>Applications</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="documents.php" class="nav-link">
                        <i class="fas fa-book"></i>
                        <span>Documents</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="journal.php" class="nav-link">
                        <i class="fas fa-book"></i>
                        <span>OJT Journal</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="resources.php" class="nav-link">
                        <i class="fas fa-book-open"></i>
                        <span>Resources</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="announcements.php" class="nav-link">
                        <i class="fas fa-bullhorn"></i>
                        <span>Announcements</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="feedback.php" class="nav-link">
                        <i class="fas fa-comment-alt"></i>
                        <span>Feedback</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="profile.php" class="nav-link">
                        <i class="fas fa-user"></i>
                        <span>Profile</span>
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

        <!-- Main Content -->
        <div class="main-content">
            <!-- Alert messages -->
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert-container">
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= $_SESSION['success_message'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                </div>
                <?php unset($_SESSION['success_message']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert-container">
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= $_SESSION['error_message'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                </div>
                <?php unset($_SESSION['error_message']); ?>
            <?php endif; ?>
            
            <!-- Top Bar -->
            <div class="top-bar bg-white p-3 mb-4 shadow-sm d-flex justify-content-between align-items-center">
                <h5 class="mb-0">My Applications</h5>
                <div class="dropdown">
                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i> <?= htmlspecialchars($user_name) ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="login.php">Logout</a></li>
                    </ul>
                </div>
            </div>

            <!-- Applications List -->
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-clipboard-list me-2"></i>My Applications</h5>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newApplicationModal">
                        <i class="fas fa-plus me-1"></i> New Application
                    </button>
                </div>
                <div class="card-body">
                    <?php if (!empty($applications)): ?>
                        <?php foreach ($applications as $application): ?>
                            <div class="application-card card mb-3">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="mb-1"><?= htmlspecialchars($application['position_title']) ?></h6>
                                            <p class="mb-1 small">
                                                <i class="fas fa-building me-1 text-muted"></i>
                                                <?= htmlspecialchars($application['company_name']) ?>
                                            </p>
                                        </div>
                                        <div>
                                            <span class="badge bg-<?= $application['status_color'] ?>">
                                                <?= htmlspecialchars($application['status']) ?>
                                            </span>
                                            <p class="small text-muted mb-0">
                                                <?= date('M j, Y', strtotime($application['applied_date'])) ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer bg-transparent py-2">
                                    <div class="d-flex justify-content-end">
                                        <button class="btn btn-sm btn-outline-primary me-2 view-application" 
                                                data-application-id="<?= $application['id'] ?>">
                                            <i class="fas fa-eye me-1"></i> View
                                        </button>
                                        <?php if ($application['status'] == 'Application Sent' || $application['status'] == 'Under Review'): ?>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="application_id" value="<?= $application['id'] ?>">
                                            <button type="submit" name="withdraw_application" class="btn btn-sm btn-outline-danger">
                                                <i class="fas fa-times me-1"></i> Withdraw
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-user-graduate fa-3x text-muted mb-3"></i>
                            <h5>No applications yet</h5>
                            <p class="text-muted">You haven't applied to any internships</p>
                            <button class="btn btn-primary mt-2" data-bs-toggle="modal" data-bs-target="#newApplicationModal">
                                <i class="fas fa-plus me-1"></i> Start Your First Application
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- New Application Modal -->
    <div class="modal fade" id="newApplicationModal" tabindex="-1" aria-labelledby="newApplicationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="newApplicationModalLabel">New Application</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="applicationForm" method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="companySelect" class="form-label">Company</label>
                                    <select class="form-select" id="companySelect" name="company_id" required>
                                        <option value="" selected disabled>Select a company</option>
                                        <?php foreach ($companies as $company): ?>
                                            <?php if (!empty($company['positions'])): ?>
                                                <option value="<?= $company['id'] ?>">
                                                    <?= htmlspecialchars($company['name']) ?>
                                                </option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="positionSelect" class="form-label">Position</label>
                                    <select class="form-select" id="positionSelect" name="position_id" required>
                                        <option value="" selected disabled>Select a position</option>
                                        <?php foreach ($companies as $company): ?>
                                            <?php if (!empty($company['positions'])): ?>
                                                <optgroup label="<?= htmlspecialchars($company['name']) ?>">
                                                    <?php foreach ($company['positions'] as $position): ?>
                                                        <option value="<?= $position['id'] ?>" data-company="<?= $company['id'] ?>">
                                                            <?= htmlspecialchars($position['title']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </optgroup>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="applicationDocuments" class="form-label">Required Documents</label>
                            <div class="border p-3 rounded bg-light">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="resumeUpload" required>
                                    <label class="form-check-label" for="resumeUpload">
                                        Resume (PDF recommended)
                                    </label>
                                    <input type="file" class="form-control mt-1" id="resumeFile" name="resume" accept=".pdf,.doc,.docx" required>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="coverLetterUpload">
                                    <label class="form-check-label" for="coverLetterUpload">
                                        Cover Letter (Optional)
                                    </label>
                                    <input type="file" class="form-control mt-1" id="coverLetterFile" name="cover_letter" accept=".pdf,.doc,.docx">
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="portfolioUpload">
                                    <label class="form-check-label" for="portfolioUpload">
                                        Portfolio/Work Samples (If applicable)
                                    </label>
                                    <input type="file" class="form-control mt-1" id="portfolioFile" name="portfolio" accept=".pdf,.zip,.jpg,.png">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="applicationNotes" class="form-label">Additional Notes</label>
                            <textarea class="form-control" id="applicationNotes" name="notes" rows="3" 
                                      placeholder="Any special instructions or comments for the employer"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" name="submit_application">
                            <i class="fas fa-paper-plane me-1"></i> Submit Application
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Application Details Modal -->
    <div class="modal fade" id="applicationDetailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Application Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="applicationDetailsContent">
                    <!-- Content loaded via AJAX -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap & JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Auto-hide alerts after 5 seconds
            setTimeout(function() {
                $('.alert').alert('close');
            }, 5000);
            
            // View application details
            $('.view-application').on('click', function() {
                const appId = $(this).data('application-id');
                
                $('#applicationDetailsContent').html(`
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2">Loading application details...</p>
                    </div>
                `);
                
                $('#applicationDetailsModal').modal('show');
                
                // AJAX call to get application details
                $.ajax({
                    url: 'get_application_details.php',
                    type: 'GET',
                    data: { id: appId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            const app = response.data.application;
                            const docs = response.data.documents;
                            
                            let documentsHtml = '';
                            if (docs && docs.length > 0) {
                                docs.forEach(doc => {
                                    const fileInfo = doc.file_path.split('/').pop();
                                    documentsHtml += `
                                        <div class="mb-2">
                                            <i class="fas fa-file me-2"></i>
                                            ${fileInfo} 
                                            <a href="${doc.file_path}" class="btn btn-sm btn-outline-primary float-end" download>
                                                <i class="fas fa-download"></i>
                                            </a>
                                        </div>
                                    `;
                                });
                            } else {
                                documentsHtml = '<div class="alert alert-info">No documents submitted</div>';
                            }
                            
                            $('#applicationDetailsContent').html(`
                                <h4>${app.position_title}</h4>
                                <p class="text-muted">${app.company_name}</p>
                                
                                <div class="row mt-4">
                                    <div class="col-md-6">
                                        <h5>Application Details</h5>
                                        <ul class="list-group list-group-flush">
                                            <li class="list-group-item d-flex justify-content-between">
                                                <span>Status:</span>
                                                <span class="badge bg-${app.status === 'Accepted' ? 'success' : 
                                                                    app.status === 'Rejected' ? 'danger' : 
                                                                    app.status === 'Under Review' ? 'warning' : 
                                                                    app.status === 'Interview Scheduled' ? 'info' : 'primary'}">
                                                    ${app.status}
                                                </span>
                                            </li>
                                            <li class="list-group-item d-flex justify-content-between">
                                                <span>Applied Date:</span>
                                                <span>${new Date(app.applied_date).toLocaleDateString()}</span>
                                            </li>
                                            <li class="list-group-item d-flex justify-content-between">
                                                <span>Interview Date:</span>
                                                <span>${app.interview_date ? new Date(app.interview_date).toLocaleDateString() : 'Not scheduled'}</span>
                                            </li>
                                        </ul>
                                    </div>
                                    <div class="col-md-6">
                                        <h5>Submitted Documents</h5>
                                        <div class="list-group">
                                            ${documentsHtml}
                                        </div>
                                    </div>
                                </div>
                                
                                ${app.notes ? `
                                <div class="mt-3">
                                    <h5>Additional Notes</h5>
                                    <div class="card">
                                        <div class="card-body">
                                            ${app.notes}
                                        </div>
                                    </div>
                                </div>` : ''}
                            `);
                        } else {
                            $('#applicationDetailsContent').html(`
                                <div class="alert alert-danger">
                                    ${response.message || 'Error loading application details'}
                                </div>
                            `);
                        }
                    },
                    error: function(xhr, status, error) {
                        $('#applicationDetailsContent').html(`
                            <div class="alert alert-danger">
                                Error loading application details: ${error}
                            </div>
                        `);
                    }
                });
            });
            
            // File upload validation
            $('#resumeFile, #coverLetterFile, #portfolioFile').on('change', function() {
                const fileInput = $(this);
                const file = fileInput[0].files[0];
                const checkbox = fileInput.siblings('.form-check-input');
                
                if (file) {
                    checkbox.prop('checked', true);
                } else {
                    checkbox.prop('checked', false);
                }
            });
            
            // Company selection filter for positions
            $('#companySelect').on('change', function() {
                const companyId = $(this).val();
                const positionSelect = $('#positionSelect');
                
                // Show all positions but highlight matching ones
                positionSelect.find('option').show();
                if (companyId) {
                    positionSelect.find('option[data-company]').not('[data-company="'+companyId+'"]').hide();
                }
                
                // Reset selection
                positionSelect.val('');
            });
            
            // Form validation
            $('#applicationForm').on('submit', function(e) {
                // Validate required fields
                if (!$('#companySelect').val()) {
                    alert('Please select a company');
                    e.preventDefault();
                    return false;
                }
                
                if (!$('#positionSelect').val()) {
                    alert('Please select a position');
                    e.preventDefault();
                    return false;
                }
                
                // Validate at least resume is uploaded
                if (!$('#resumeFile')[0].files[0]) {
                    alert('Please upload your resume');
                    e.preventDefault();
                    return false;
                }
                
                // Validate file types
                const resumeFile = $('#resumeFile')[0].files[0];
                if (resumeFile && !resumeFile.name.match(/\.(pdf|doc|docx)$/i)) {
                    alert('Resume must be PDF or Word document');
                    e.preventDefault();
                    return false;
                }
                
                const coverLetterFile = $('#coverLetterFile')[0].files[0];
                if (coverLetterFile && !coverLetterFile.name.match(/\.(pdf|doc|docx)$/i)) {
                    alert('Cover letter must be PDF or Word document');
                    e.preventDefault();
                    return false;
                }
                
                const portfolioFile = $('#portfolioFile')[0].files[0];
                if (portfolioFile && !portfolioFile.name.match(/\.(pdf|zip|jpg|jpeg|png)$/i)) {
                    alert('Portfolio must be PDF, ZIP, JPG, or PNG');
                    e.preventDefault();
                    return false;
                }
                
                return true;
            });
        });
    </script>
</body>
</html>