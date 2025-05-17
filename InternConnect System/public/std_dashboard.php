<?php
require_once __DIR__ . '/../config/config.php';
secureSessionStart();

// Redirect if not logged in or not a student
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    error_log("Dashboard access denied - missing session variables");
    error_log("Session contents: " . print_r($_SESSION, true));
    header("Location: login.php");
    exit;
}

// Get database connection
$pdo = getDBConnection();

// Get current user data
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$user_name = $user['name'];
$user_avatar = "student-".$user_id.".jpg";

// Get bookmarked companies
$bookmarked_companies = [];
$stmt = $pdo->prepare("
    SELECT c.id, c.name, c.industry, c.description, c.slots_available, 
           c.contact_email, c.status, c.deadline 
    FROM companies c
    JOIN bookmarks b ON c.id = b.company_id
    WHERE b.user_id = ?
");
$stmt->execute([$user_id]);
$bookmarked_companies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get active applications
$active_applications = [];
$stmt = $pdo->prepare("
    SELECT a.id, c.name as company, a.status, a.applied_date 
    FROM applications a
    JOIN companies c ON a.company_id = c.id
    WHERE a.student_id = ? AND a.status != 'Application Sent'
    ORDER BY a.applied_date DESC
    LIMIT 5
");
$stmt->execute([$user_id]);
$active_applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get upcoming deadlines
$upcoming_deadlines = [];
$stmt = $pdo->prepare("
    SELECT id, name as company, description as position, 
           slots_available, deadline
    FROM companies 
    WHERE status = 'active' AND deadline > CURDATE()
    ORDER BY deadline ASC
    LIMIT 3
");
$stmt->execute();
$upcoming_deadlines = $stmt->fetchAll(PDO::FETCH_ASSOC);

$announcements = [];
$stmt = $pdo->prepare("
    SELECT title, content, created_at as date, posted_by
    FROM announcements
    ORDER BY updated_at DESC
    LIMIT 2
");
$stmt->execute();
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate profile completion (with fallback)
try {
    $profile_complete = 60; // Default value
    
    // Check if student_profiles table exists
    $table_check = $pdo->query("SHOW TABLES LIKE 'student_profiles'")->rowCount();
    
    if ($table_check > 0) {
        $stmt = $pdo->prepare("
            SELECT 
                (IFNULL((SELECT 20 FROM student_profiles WHERE user_id = ?), 0) +
                IFNULL((SELECT 20 FROM documents WHERE user_id = ? LIMIT 1), 0) +
                IF(name IS NOT NULL, 20, 0) + 
                IF(email IS NOT NULL, 20, 0) + 
                IF((SELECT COUNT(*) FROM applications WHERE user_id  = ?) > 0, 20, 0)
            ) as completion
            FROM users 
            WHERE id = ?
        ");
        $stmt->execute([$user_id, $user_id, $user_id, $user_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $profile_complete = $result ? $result['completion'] : 60;
    }
} catch (PDOException $e) {
    error_log("Profile completion calculation failed: " . $e->getMessage());
}

// Get document count (with fallback)
try {
    $doc_count = 0;
    $table_check = $pdo->query("SHOW TABLES LIKE 'documents'")->rowCount();
    
    if ($table_check > 0) {
        $doc_stmt = $pdo->prepare("SELECT COUNT(*) FROM documents WHERE user_id = ?");
        $doc_stmt->execute([$user_id]);
        $doc_count = $doc_stmt->fetchColumn();
    }
} catch (PDOException $e) {
    error_log("Document count query failed: " . $e->getMessage());
}

// Get OJT progress (with fallback)
$progress = [
    'submitted' => 0,
    'under_review' => 0,
    'interview' => 0,
    'accepted' => 0
];

// NEW: Get OJT duration information
$ojt_info = [
    'start_date' => null,
    'end_date' => null,
    'days_remaining' => 0,
    'days_completed' => 0,
    'percentage_complete' => 0,
    'has_ojt' => false,
    'application_status' => 'not_started' // can be: not_started, applied, accepted
];

try {
    $table_check = $pdo->query("SHOW TABLES LIKE 'applications'")->rowCount();
    
    if ($table_check > 0) {
        // Check if user has any applications
        $app_check = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE user_id = ?");
        $app_check->execute([$user_id]);
        $has_applications = $app_check->fetchColumn() > 0;

        if ($has_applications) {
            $ojt_info['application_status'] = 'applied';
            
            // Check for accepted applications
            $ojt_stmt = $pdo->prepare("
                SELECT start_date, end_date 
                FROM applications 
                WHERE user_id = ? AND status = 'accepted' 
                ORDER BY end_date DESC 
                LIMIT 1
            ");
            $ojt_stmt->execute([$user_id]);
            $ojt_result = $ojt_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($ojt_result && $ojt_result['start_date'] && $ojt_result['end_date']) {
                $ojt_info['has_ojt'] = true;
                $ojt_info['application_status'] = 'accepted';
                $ojt_info['start_date'] = $ojt_result['start_date'];
                $ojt_info['end_date'] = $ojt_result['end_date'];
                
                // Calculate progress (same as before)
                // ...
            }
        }
    }
} catch (PDOException $e) {
    error_log("Progress query failed: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | InternConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --light-gray: #f8f9fa;
            --medium-gray: #e9ecef;
            --dark-gray: #6c757d;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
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
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            overflow-y: auto;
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

        /* Mobile responsiveness */
        @media (max-width: 992px) {
            .main-nav {
                width: 70px;
                overflow: hidden;
            }
            
            .nav-header, .user-info, .nav-link span {
                display: none;
            }
            
            .nav-link {
                justify-content: center;
                padding: 0.75rem;
            }
            
            .nav-link i {
                margin-right: 0;
                font-size: 1.25rem;
            }
        }

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 2rem;
        }

        /* Dashboard Header */
        .dashboard-header {
            margin-bottom: 2rem;
        }

        .welcome-card {
            background: linear-gradient(135deg, var(--primary-color) 0%, #2e86de 100%);
            color: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .dashboard-card {
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }

        .dashboard-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .dashboard-card .card-header {
            background-color: white;
            border-bottom: 1px solid var(--medium-gray);
            font-weight: 600;
            color: var(--secondary-color);
        }

        .company-logo-sm {
            width: 40px;
            height: 40px;
            object-fit: contain;
            border-radius: 4px;
            border: 1px solid var(--medium-gray);
            background-color: white;
            padding: 0.25rem;
        }

        .status-badge {
            font-size: 0.75rem;
            padding: 0.3rem 0.6rem;
            border-radius: 20px;
            font-weight: 500;
        }

        .badge-warning {
            background-color: var(--warning-color);
            color: black;
        }

        .badge-info {
            background-color: var(--info-color);
            color: white;
        }

        .badge-success {
            background-color: var(--success-color);
            color: white;
        }

        .deadline-badge {
            background-color: #fff8e1;
            color: #ff6f00;
            font-size: 0.75rem;
            padding: 0.3rem 0.6rem;
            border-radius: 4px;
        }

        .progress-thin {
            height: 6px;
        }

        .quick-action-btn {
            width: 100%;
            padding: 1rem;
            margin-bottom: 1rem;
            text-align: center;
            border-radius: 8px;
            transition: all 0.2s;
            cursor: pointer;
        }

        .quick-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .action-icon {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: var(--primary-color);
        }

        /* Progress circle */
        .progress-circle {
            position: relative;
        }
        .progress-circle svg {
            width: 100%;
            height: 100%;
        }
        .progress-circle .progress-bg {
            fill: none;
            stroke: rgba(255,255,255,0.2);
            stroke-width: 8;
        }
        .progress-circle .progress-fill {
            fill: none;
            stroke: white;
            stroke-width: 8;
            stroke-linecap: round;
            stroke-dasharray: 251.2;
            transform: rotate(-90deg);
            transform-origin: 50% 50%;
        }
        .progress-circle .progress-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-weight: bold;
            color: white;
        }

        .ojt-tracker {
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            color: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .ojt-progress-circle {
            position: relative;
            width: 100px;
            height: 100px;
            margin: 0 auto 1rem;
        }
        
        .ojt-progress-circle svg {
            width: 100%;
            height: 100%;
        }
        
        .ojt-progress-bg {
            fill: none;
            stroke: rgba(255,255,255,0.2);
            stroke-width: 8;
        }
        
        .ojt-progress-fill {
            fill: none;
            stroke: white;
            stroke-width: 8;
            stroke-linecap: round;
            stroke-dasharray: 251.2;
            transform: rotate(-90deg);
            transform-origin: 50% 50%;
        }
        
        .ojt-progress-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-weight: bold;
            color: white;
            font-size: 1.5rem;
        }
        
        .ojt-days-info {
            display: flex;
            justify-content: space-around;
            text-align: center;
            margin-top: 1rem;
        }
        
        .ojt-days-box {
            background: rgba(255,255,255,0.15);
            border-radius: 6px;
            padding: 0.5rem;
            width: 45%;
        }
        
        .ojt-days-label {
            font-size: 0.8rem;
            opacity: 0.8;
        }
        
        .ojt-days-value {
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        .ojt-date-range {
            text-align: center;
            margin-top: 1rem;
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        @media (max-width: 768px) {
            .ojt-progress-circle {
                width: 80px;
                height: 80px;
            }
            
            .ojt-days-value {
                font-size: 1rem;
            }
        }

        @media (max-width: 992px) {
            .main-nav {
                width: 80px;
            }
        }

        @media (max-width: 768px) {
            .dashboard-header h1 {
                font-size: 1.8rem;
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
                    <a href="std_dashboard.php" class="nav-link active">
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
                    <a href="applications.php" class="nav-link">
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
            <div class="top-bar bg-white p-3 mb-4 shadow-sm d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Student Dashboard</h5>
                <div class="dropdown">
                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i> <?php echo htmlspecialchars($user_name); ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                        <li><a class="dropdown-item" href="#">Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php">Logout</a></li>
                    </ul>
                </div>
            </div>

            <!-- Welcome Card -->
            <div class="welcome-card">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h2 class="h3">Welcome back, <?php echo htmlspecialchars($user_name); ?>!</h2>
                        <p class="mb-0">Track your internship progress and discover new opportunities</p>
                    </div>
                    <div class="col-md-4 text-center">
                        <div class="progress-circle mx-auto" style="width: 80px; height: 80px;">
                            <svg viewBox="0 0 100 100">
                                <circle class="progress-bg" cx="50" cy="50" r="40"></circle>
                                <circle class="progress-fill" cx="50" cy="50" r="40" 
                                        stroke-dashoffset="calc(251.2 - (251.2 * <?= $profile_complete ?>) / 100)"></circle>
                            </svg>
                            <div class="progress-text"><?= $profile_complete ?>%</div>
                        </div>
                        <p class="text-white small mt-2 mb-0">Profile Completion</p>
                    </div>
                </div>
            </div>

            <div class="ojt-tracker">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h3 class="h4 mb-3">Your OJT Journey</h3>
                        
                        <?php if ($ojt_info['application_status'] === 'not_started'): ?>
                            <div class="alert alert-info">
                                <p>You haven't started your OJT journey yet.</p>
                                <a href="company.php" class="btn btn-primary">Browse Companies</a>
                            </div>
                        <?php elseif ($ojt_info['application_status'] === 'applied'): ?>
                            <div class="alert alert-warning">
                                <p>Your applications are under review. Check back soon for updates!</p>
                                <a href="applications.php" class="btn btn-warning">View Applications</a>
                            </div>
                        <?php else: ?>
                            <!-- Show the regular progress tracker -->
                            <div class="ojt-days-info">
                                <div class="ojt-days-box">
                                    <div class="ojt-days-label">Days Completed</div>
                                    <div class="ojt-days-value"><?= $ojt_info['days_completed'] ?></div>
                                </div>
                                <div class="ojt-days-box">
                                    <div class="ojt-days-label">Days Remaining</div>
                                    <div class="ojt-days-value"><?= $ojt_info['days_remaining'] ?></div>
                                </div>
                            </div>
                            <div class="ojt-date-range mt-2">
                                <?= date('M j, Y', strtotime($ojt_info['start_date'])) ?> - <?= date('M j, Y', strtotime($ojt_info['end_date'])) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4 text-center">
                        <?php if ($ojt_info['application_status'] === 'not_started'): ?>
                            <div class="ojt-progress-circle">
                                <i class="fas fa-flag fa-3x text-light"></i>
                            </div>
                            <p class="text-light mt-2">Ready to start!</p>
                        <?php elseif ($ojt_info['application_status'] === 'applied'): ?>
                            <div class="ojt-progress-circle">
                                <i class="fas fa-hourglass-half fa-3x text-light"></i>
                            </div>
                            <p class="text-light mt-2">Under Review</p>
                        <?php else: ?>
                            <div class="ojt-progress-circle">
                                <svg viewBox="0 0 100 100">
                                    <circle class="ojt-progress-bg" cx="50" cy="50" r="40"></circle>
                                    <circle class="ojt-progress-fill" cx="50" cy="50" r="40" 
                                            stroke-dashoffset="calc(251.2 - (251.2 * <?= $ojt_info['percentage_complete'] ?>) / 100)"></circle>
                                </svg>
                                <div class="ojt-progress-text"><?= $ojt_info['percentage_complete'] ?>%</div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="quick-action-btn bg-white" onclick="location.href='bookmark.php?bookmarked=true'">
                        <div class="action-icon">
                            <i class="fas fa-bookmark"></i>
                        </div>
                        <h6 class="mb-0">Bookmark Listings</h6>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="quick-action-btn bg-white" onclick="location.href='company.php'">
                        <div class="action-icon">
                            <i class="fas fa-briefcase"></i>
                        </div>
                        <h6 class="mb-0">Apply for Internships</h6>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="quick-action-btn bg-white" onclick="location.href='documents.php'">
                        <div class="action-icon">
                            <i class="fas fa-file-upload"></i>
                        </div>
                        <h6 class="mb-0">Upload Documents</h6>
                        <span class="badge <?= $doc_count == 2 ? 'bg-success' : 'bg-warning' ?> mt-1">
                            <?= $doc_count ?>/2 documents
                        </span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="quick-action-btn bg-white" onclick="location.href='applications.php'">
                        <div class="action-icon">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <h6 class="mb-0">Track Progress</h6>
                    </div>
                </div>
            </div>

            <!-- Dashboard Content -->
            <div class="row">
                <div class="col-lg-8">
                    <div class="dashboard-card card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-bookmark me-2 text-primary"></i> Bookmarked Listings</span>
                            <a href="company.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (count($bookmarked_companies) > 0): ?>
                                <?php foreach ($bookmarked_companies as $company): ?>
                                    <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                                        <div class="company-icon me-3">
                                            <i class="fas fa-building fa-2x text-muted"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h5 class="h6 mb-1"><?php echo htmlspecialchars($company['name']); ?></h5>
                                            <p class="small text-muted mb-1">
                                                <?php echo htmlspecialchars($company['industry']); ?>
                                            </p>
                                            <?php if (!empty($company['deadline'])): ?>
                                                <span class="badge bg-light text-dark">
                                                    <i class="far fa-clock me-1"></i>
                                                    Apply by <?php echo date('M j', strtotime($company['deadline'])); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" 
                                                    data-bs-toggle="dropdown">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li><a class="dropdown-item" href="apply.php?company_id=<?= $company['id'] ?>">Apply Now</a></li>
                                                <li><a class="dropdown-item" href="company_details.php?id=<?= $company['id'] ?>">View Details</a></li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li><a class="dropdown-item text-danger" href="bookmark_action.php?action=remove&company_id=<?= $company['id'] ?>">Remove Bookmark</a></li>
                                            </ul>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-bookmark fa-2x text-muted mb-3"></i>
                                    <p class="text-muted">You haven't bookmarked any companies yet.</p>
                                    <a href="company.php" class="btn btn-sm btn-primary">
                                        Browse Companies
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="dashboard-card card mt-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-clipboard-list me-2 text-primary"></i> Active Applications</span>
                            <a href="applications.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (count($active_applications) > 0): ?>
                                <?php foreach ($active_applications as $application): ?>
                                    <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                                        <div class="flex-grow-1">
                                            <h5 class="h6 mb-1"><?= htmlspecialchars($application['company']) ?></h5>
                                            <span class="badge status-badge badge-<?= 
                                                $application['status'] == 'pending' ? 'warning' : 
                                                ($application['status'] == 'approved' ? 'success' : 'info') 
                                            ?>">
                                                <?= htmlspecialchars($application['status']) ?>
                                            </span>
                                        </div>
                                        <div class="text-end">
                                            <p class="small text-muted mb-1">
                                                Applied <?= date('M j', strtotime($application['applied_date'])) ?>
                                            </p>
                                            <a href="application_status.php?id=<?= $application['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                View Status
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-file-alt fa-2x text-muted mb-3"></i>
                                    <p class="text-muted">You don't have any active applications.</p>
                                    <a href="company.php" class="btn btn-sm btn-primary">
                                        Apply Now
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Right Column -->
                <div class="col-lg-4">
                    <!-- Upcoming Deadlines -->
                    <div class="dashboard-card card">
                        <div class="card-header">
                            <i class="fas fa-calendar-alt me-2 text-primary"></i> Upcoming Deadlines
                        </div>
                        <div class="card-body">
                            <?php if (count($upcoming_deadlines) > 0): ?>
                                <?php foreach ($upcoming_deadlines as $deadline): ?>
                                    <div class="mb-3 pb-3 border-bottom">
                                        <h5 class="h6 mb-1"><?= htmlspecialchars($deadline['position']) ?></h5>
                                        <p class="small text-muted mb-1">
                                            <?= htmlspecialchars($deadline['company']) ?>
                                        </p>
                                        <?php if (!empty($deadline['deadline'])): ?>
                                            <span class="deadline-badge">
                                                <i class="far fa-clock me-1"></i>
                                                Due <?= date('M j', strtotime($deadline['deadline'])) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                                <a href="company.php" class="btn btn-sm btn-outline-primary w-100 mt-2">
                                    View All Opportunities
                                </a>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-calendar fa-2x text-muted mb-3"></i>
                                    <p class="text-muted">No upcoming deadlines</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Recent Announcements -->
                    <div class="dashboard-card card mt-4">
                        <div class="card-header">
                            <i class="fas fa-bullhorn me-2 text-primary"></i> Recent Announcements
                        </div>
                        <div class="card-body">
                            <?php if (count($announcements) > 0): ?>
                                <?php foreach ($announcements as $announcement): ?>
                                    <div class="mb-3 pb-3 border-bottom">
                                        <h5 class="h6 mb-1"><?= htmlspecialchars($announcement['title']) ?></h5>
                                        <p class="small text-muted mb-2">
                                            <i class="far fa-calendar me-1"></i>
                                            <?= date('M j', strtotime($announcement['date'])) ?>
                                        </p>
                                        <p class="small mb-0"><?= htmlspecialchars($announcement['content']) ?></p>
                                    </div>
                                <?php endforeach; ?>
                                <a href="announcements.php" class="btn btn-sm btn-outline-primary w-100 mt-2">
                                    View All Announcements
                                </a>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-bell fa-2x text-muted mb-3"></i>
                                    <p class="text-muted">No recent announcements</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- OJT Progress -->
                    <div class="dashboard-card card mt-4">
                        <div class="card-header">
                            <i class="fas fa-tasks me-2 text-primary"></i> OJT Progress
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="small">Applications Submitted</span>
                                    <span class="small"><?= $progress['submitted'] ?></span>
                                </div>
                                <div class="progress progress-thin">
                                    <div class="progress-bar bg-primary" style="width: <?= min(100, ($progress['submitted']*25)) ?>%"></div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="small">Under Review</span>
                                    <span class="small"><?= $progress['under_review'] ?></span>
                                </div>
                                <div class="progress progress-thin">
                                    <div class="progress-bar bg-info" style="width: <?= min(100, ($progress['under_review']*25)) ?>%"></div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="small">Interview Stage</span>
                                    <span class="small"><?= $progress['interview'] ?></span>
                                </div>
                                <div class="progress progress-thin">
                                    <div class="progress-bar bg-warning" style="width: <?= min(100, ($progress['interview']*25)) ?>%"></div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="small">Accepted Offers</span>
                                    <span class="small"><?= $progress['accepted'] ?></span>
                                </div>
                                <div class="progress progress-thin">
                                    <div class="progress-bar bg-success" style="width: <?= min(100, ($progress['accepted']*100)) ?>%"></div>
                                </div>
                            </div>
                            
                            <div class="text-center">
                                <a href="applications.php" class="btn btn-sm btn-primary mt-2">
                                    View Application Details
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
             document.addEventListener('DOMContentLoaded', function() {
            // Make quick action buttons clickable
            document.querySelectorAll('.quick-action-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const action = this.querySelector('h6').textContent;
                    switch(action) {
                        case 'Bookmark Listings':
                            window.location.href = 'bookmark.php?bookmarked=true';
                            break;
                        case 'Apply for Internships':
                            window.location.href = 'company.php';
                            break;
                        case 'Upload Documents':
                            window.location.href = 'documents.php';
                            break;
                        case 'Track Progress':
                            window.location.href = 'applications.php';
                            break;
                    }
                });
            });
            
            // Initialize tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
                });
            });
            
            // NEW: Update OJT progress daily
            <?php if ($ojt_info['has_ojt']): ?>
            function updateOJTProgress() {
                const today = new Date();
                const startDate = new Date('<?= $ojt_info['start_date'] ?>');
                const endDate = new Date('<?= $ojt_info['end_date'] ?>');
                
                // Calculate days completed and remaining
                let daysCompleted, daysRemaining, percentage;
                
                if (today < startDate) {
                    // OJT hasn't started yet
                    daysRemaining = Math.ceil((endDate - startDate) / (1000 * 60 * 60 * 24));
                    daysCompleted = 0;
                    percentage = 0;
                } else if (today > endDate) {
                    // OJT has ended
                    daysRemaining = 0;
                    daysCompleted = Math.ceil((endDate - startDate) / (1000 * 60 * 60 * 24));
                    percentage = 100;
                } else {
                    // OJT in progress
                    daysCompleted = Math.ceil((today - startDate) / (1000 * 60 * 60 * 24));
                    daysRemaining = Math.ceil((endDate - today) / (1000 * 60 * 60 * 24));
                    const totalDays = Math.ceil((endDate - startDate) / (1000 * 60 * 60 * 24));
                    percentage = Math.round((daysCompleted / totalDays) * 100);
                }
                
                // Update the UI
                document.querySelector('.ojt-days-value:first-child').textContent = daysCompleted;
                document.querySelector('.ojt-days-value:last-child').textContent = daysRemaining;
                document.querySelector('.ojt-progress-text').textContent = percentage + '%';
                
                // Update the progress circle
                const circle = document.querySelector('.ojt-progress-fill');
                if (circle) {
                    const circumference = 251.2;
                    const offset = circumference - (percentage / 100) * circumference;
                    circle.style.strokeDashoffset = offset;
                }
            }
            
            // Update immediately and then daily
            updateOJTProgress();
            setInterval(updateOJTProgress, 86400000); // Update every 24 hours
            <?php endif; ?>
        });
    </script>
</body>
</html>