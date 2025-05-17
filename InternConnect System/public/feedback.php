<?php
require_once __DIR__ . '/../config/config.php';
secureSessionStart();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$user_name = $user ? $user['name'] : 'Student';

// Fetch submitted feedback from database
$submitted_feedback = [];
try {
    $stmt = $pdo->prepare("
        SELECT f.id, c.name AS company, f.rating, f.status, f.created_at AS date
        FROM feedback f
        JOIN companies c ON f.company_id = c.id
        WHERE f.user_id = ?
        ORDER BY f.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $submitted_feedback = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching feedback: " . $e->getMessage());
}

// Fetch pending issues from database
$pending_issues = [];
try {
    $stmt = $pdo->prepare("
        SELECT i.id, i.subject, i.status, i.priority, i.created_at AS date
        FROM issues i
        WHERE i.user_id = ? AND i.status != 'resolved'
        ORDER BY 
            CASE priority 
                WHEN 'high' THEN 1 
                WHEN 'medium' THEN 2 
                WHEN 'low' THEN 3 
            END,
            i.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $pending_issues = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching issues: " . $e->getMessage());
}

// Fetch companies for dropdowns
$companies = [];
try {
    $stmt = $pdo->prepare("
        SELECT c.id, c.name 
        FROM companies c
        JOIN applications a ON c.id = a.company_id
        WHERE a.user_id = ? AND a.status = 'approved'
    ");
    $stmt->execute([$user_id]);
    $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching companies: " . $e->getMessage());
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['submit_feedback'])) {
        // Process feedback form
        $company_id = filter_input(INPUT_POST, 'company', FILTER_VALIDATE_INT);
        $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
        $positive_comments = filter_input(INPUT_POST, 'positive_comments', FILTER_SANITIZE_STRING);
        $improvement_comments = filter_input(INPUT_POST, 'improvement_comments', FILTER_SANITIZE_STRING);
        $would_recommend = filter_input(INPUT_POST, 'would_recommend', FILTER_SANITIZE_STRING);
        $is_anonymous = isset($_POST['anonymous']) ? 1 : 0;

        if ($company_id && $rating && $positive_comments && $improvement_comments && $would_recommend) {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO feedback (
                        user_id, company_id, rating, positive_comments, 
                        improvement_comments, would_recommend, is_anonymous
                    ) VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $user_id, $company_id, $rating, $positive_comments,
                    $improvement_comments, $would_recommend, $is_anonymous
                ]);
                
                $_SESSION['success_message'] = "Thank you for your feedback!";
                header("Location: feedback.php");
                exit;
            } catch (PDOException $e) {
                error_log("Error saving feedback: " . $e->getMessage());
                $_SESSION['error_message'] = "Failed to submit feedback. Please try again.";
            }
        } else {
            $_SESSION['error_message'] = "Please fill all required fields.";
        }
    } elseif (isset($_POST['submit_issue'])) {
        // Process issue form
        $company_id = filter_input(INPUT_POST, 'company', FILTER_VALIDATE_INT);
        $subject = filter_input(INPUT_POST, 'subject', FILTER_SANITIZE_STRING);
        $priority = filter_input(INPUT_POST, 'priority', FILTER_SANITIZE_STRING);
        $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
        $discussed = filter_input(INPUT_POST, 'discussed', FILTER_SANITIZE_STRING) === 'yes' ? 1 : 0;
        $is_confidential = isset($_POST['confidential']) ? 1 : 0;

        if ($company_id && $subject && $priority && $description) {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO issues (
                        user_id, company_id, subject, description, 
                        priority, discussed_with_supervisor, is_confidential
                    ) VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $user_id, $company_id, $subject, $description,
                    $priority, $discussed, $is_confidential
                ]);
                
                $_SESSION['success_message'] = "Your issue has been reported. A coordinator will contact you soon.";
                header("Location: feedback.php");
                exit;
            } catch (PDOException $e) {
                error_log("Error saving issue: " . $e->getMessage());
                $_SESSION['error_message'] = "Failed to submit issue. Please try again.";
            }
        } else {
            $_SESSION['error_message'] = "Please fill all required fields.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback | InternConnect</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- RateYo CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/rateYo/2.3.2/jquery.rateyo.min.css">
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
            
            .nav-item {
                margin: 0.15rem 0.25rem;
            }
        }

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 2rem;
        }

        /* Feedback Header */
        .feedback-header {
            margin-bottom: 2rem;
            border-bottom: 1px solid var(--medium-gray);
            padding-bottom: 1rem;
        }

        /* Feedback Cards */
        .feedback-card {
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }

        .feedback-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .rating-stars {
            color: var(--warning-color);
            font-size: 1.2rem;
        }

        .status-badge {
            font-size: 0.8rem;
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-weight: 500;
        }

        .badge-submitted {
            background-color: #e3f2fd;
            color: #1565c0;
        }

        .badge-reviewed {
            background-color: #e8f5e9;
            color: #2e7d32;
        }

        .badge-in-progress {
            background-color: #fff8e1;
            color: #ff8f00;
        }

        .badge-resolved {
            background-color: #f5f5f5;
            color: #616161;
        }

        .issue-priority {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }

        .priority-high {
            background-color: var(--danger-color);
        }

        .priority-medium {
            background-color: var(--warning-color);
        }

        .priority-low {
            background-color: var(--success-color);
        }

        .feedback-tabs .nav-link {
            color: var(--dark-gray);
            font-weight: 500;
            border: none;
            padding: 0.75rem 1.5rem;
        }

        .feedback-tabs .nav-link.active {
            color: var(--primary-color);
            border-bottom: 3px solid var(--primary-color);
            background: transparent;
        }

        @media (max-width: 992px) {
            .main-nav {
                width: 80px;
            }
        }

        @media (max-width: 768px) {
            .feedback-header h1 {
                font-size: 1.8rem;
            }
        }

        /* RateYo overrides */
        .jq-ry-container {
            padding: 0 !important;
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
                    <a href="feedback.php" class="nav-link active">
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
            <!-- Top Bar -->
            <div class="top-bar bg-white p-3 mb-4 shadow-sm d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Feedback & Issues</h5>
                <div class="dropdown">
                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i> <?php echo $user_name; ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                        <li><a class="dropdown-item" href="#">Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="login.php">Logout</a></li>
                    </ul>
                </div>
            </div>

            <!-- Feedback Header -->
            <div class="feedback-header">
                <h1 class="display-5">Feedback & Issue Reporting</h1>
                <p class="text-muted">Share your OJT experience and report any concerns</p>
            </div>

            <!-- Feedback Tabs -->
            <ul class="nav nav-tabs feedback-tabs mb-4" id="feedbackTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="experience-tab" data-bs-toggle="tab" data-bs-target="#experience" type="button" role="tab">
                        <i class="fas fa-star me-1"></i> OJT Experience
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="issues-tab" data-bs-toggle="tab" data-bs-target="#issues" type="button" role="tab">
                        <i class="fas fa-exclamation-circle me-1"></i> Issue Reports
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="employer-tab" data-bs-toggle="tab" data-bs-target="#employer" type="button" role="tab">
                        <i class="fas fa-building me-1"></i> Employer Feedback
                    </button>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content" id="feedbackTabsContent">
                <!-- OJT Experience Tab -->
                <div class="tab-pane fade show active" id="experience" role="tabpanel">
                    <div class="row">
                        <div class="col-lg-8">
                            <!-- Display success/error messages -->
                            <?php if (isset($_SESSION['success_message'])): ?>
                                <div class="alert alert-success">
                                    <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                                </div>
                            <?php endif; ?>
                            <?php if (isset($_SESSION['error_message'])): ?>
                                <div class="alert alert-danger">
                                    <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Submitted Feedback -->
                            <h3 class="h5 mb-3">Your Submitted Feedback</h3>
                            
                            <?php if (count($submitted_feedback) > 0): ?>
                                <?php foreach ($submitted_feedback as $feedback): ?>
                                    <div class="feedback-card card mb-3">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h4 class="h5 mb-1"><?php echo htmlspecialchars($feedback['company']); ?></h4>
                                                    <p class="text-muted mb-2">
                                                        <i class="far fa-calendar-alt me-1"></i>
                                                        Submitted on <?php echo date('M j, Y', strtotime($feedback['date'])); ?>
                                                    </p>
                                                    <div class="rating-stars mb-2">
                                                        <?php 
                                                        $fullStars = $feedback['rating'];
                                                        $emptyStars = 5 - $fullStars;
                                                        
                                                        for ($i = 0; $i < $fullStars; $i++) {
                                                            echo '<i class="fas fa-star"></i>';
                                                        }
                                                        
                                                        for ($i = 0; $i < $emptyStars; $i++) {
                                                            echo '<i class="far fa-star"></i>';
                                                        }
                                                        ?>
                                                    </div>
                                                </div>
                                                <span class="status-badge badge-<?php echo strtolower($feedback['status']); ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $feedback['status'])); ?>
                                                </span>
                                            </div>
                                            <div class="d-flex justify-content-end">
                                                <button class="btn btn-sm btn-outline-primary view-feedback" 
                                                        data-feedback-id="<?php echo $feedback['id']; ?>">
                                                    <i class="fas fa-eye me-1"></i> View Details
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    You haven't submitted any feedback yet.
                                </div>
                            <?php endif; ?>
                            
                            <!-- New Feedback Form -->
                            <div class="feedback-card card mt-4">
                                <div class="card-body">
                                    <h3 class="h5 mb-3">Submit New Feedback</h3>
                                    <form id="experienceFeedbackForm" method="POST">
                                        <input type="hidden" name="submit_feedback" value="1">
                                        <div class="mb-3">
                                            <label class="form-label">Company</label>
                                            <select class="form-select" name="company" required>
                                                <option value="" selected disabled>Select company</option>
                                                <?php foreach ($companies as $company): ?>
                                                    <option value="<?php echo $company['id']; ?>">
                                                        <?php echo htmlspecialchars($company['name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Overall Rating</label>
                                            <input type="hidden" name="rating" id="ratingValue" required>
                                            <div id="experienceRating"></div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">What did you enjoy most about your OJT experience?</label>
                                            <textarea class="form-control" name="positive_comments" rows="3" required></textarea>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">What could be improved?</label>
                                            <textarea class="form-control" name="improvement_comments" rows="3" required></textarea>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Would you recommend this company to other students?</label>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="would_recommend" id="recommendYes" value="yes" required>
                                                <label class="form-check-label" for="recommendYes">Yes</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="would_recommend" id="recommendNo" value="no">
                                                <label class="form-check-label" for="recommendNo">No</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="would_recommend" id="recommendMaybe" value="maybe">
                                                <label class="form-check-label" for="recommendMaybe">Maybe, with reservations</label>
                                            </div>
                                        </div>
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" type="checkbox" name="anonymous" id="anonymousFeedback">
                                            <label class="form-check-label" for="anonymousFeedback">
                                                Submit feedback anonymously
                                            </label>
                                        </div>
                                        <div class="d-flex justify-content-end">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-paper-plane me-1"></i> Submit Feedback
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="feedback-card card">
                                <div class="card-body">
                                    <h3 class="h5 mb-3">Feedback Guidelines</h3>
                                    <ul class="fa-ul">
                                        <li class="mb-2">
                                            <span class="fa-li"><i class="fas fa-check-circle text-success"></i></span>
                                            Be honest but professional
                                        </li>
                                        <li class="mb-2">
                                            <span class="fa-li"><i class="fas fa-check-circle text-success"></i></span>
                                            Focus on specific experiences
                                        </li>
                                        <li class="mb-2">
                                            <span class="fa-li"><i class="fas fa-check-circle text-success"></i></span>
                                            Provide constructive suggestions
                                        </li>
                                        <li class="mb-2">
                                            <span class="fa-li"><i class="fas fa-check-circle text-success"></i></span>
                                            Avoid personal comments
                                        </li>
                                        <li class="mb-2">
                                            <span class="fa-li"><i class="fas fa-check-circle text-success"></i></span>
                                            Your feedback helps improve the program
                                        </li>
                                    </ul>
                                    <div class="alert alert-info mt-3">
                                        <i class="fas fa-info-circle me-2"></i>
                                        Feedback is reviewed by OJT coordinators before being shared with companies.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Issue Reports Tab -->
                <div class="tab-pane fade" id="issues" role="tabpanel">
                    <div class="row">
                        <div class="col-lg-8">
                            <!-- Pending Issues -->
                            <h3 class="h5 mb-3">Your Reported Issues</h3>
                            
                            <?php if (count($pending_issues) > 0): ?>
                                <?php foreach ($pending_issues as $issue): ?>
                                    <div class="feedback-card card mb-3">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h4 class="h5 mb-1"><?php echo htmlspecialchars($issue['subject']); ?></h4>
                                                    <p class="text-muted mb-2">
                                                        <i class="far fa-calendar-alt me-1"></i>
                                                        Reported on <?php echo date('M j, Y', strtotime($issue['date'])); ?>
                                                    </p>
                                                    <span class="issue-priority priority-<?php echo $issue['priority']; ?>"></span>
                                                    <small class="text-muted"><?php echo ucfirst($issue['priority']); ?> Priority</small>
                                                </div>
                                                <span class="status-badge badge-<?php echo str_replace('_', '-', $issue['status']); ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $issue['status'])); ?>
                                                </span>
                                            </div>
                                            <div class="d-flex justify-content-end mt-2">
                                                <button class="btn btn-sm btn-outline-primary me-2 view-issue" 
                                                        data-issue-id="<?php echo $issue['id']; ?>">
                                                    <i class="fas fa-eye me-1"></i> View Details
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger">
                                                    <i class="fas fa-times me-1"></i> Cancel Report
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    You haven't reported any issues yet.
                                </div>
                            <?php endif; ?>
                            
                            <!-- New Issue Form -->
                            <div class="feedback-card card mt-4">
                                <div class="card-body">
                                    <h3 class="h5 mb-3">Report New Issue</h3>
                                    <form id="issueReportForm" method="POST">
                                        <input type="hidden" name="submit_issue" value="1">
                                        <div class="mb-3">
                                            <label class="form-label">Company</label>
                                            <select class="form-select" name="company" required>
                                                <option value="" selected disabled>Select company</option>
                                                <?php foreach ($companies as $company): ?>
                                                    <option value="<?php echo $company['id']; ?>">
                                                        <?php echo htmlspecialchars($company['name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Issue Subject</label>
                                            <input type="text" class="form-control" name="subject" placeholder="Briefly describe the issue" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Priority Level</label>
                                            <select class="form-select" name="priority" required>
                                                <option value="" selected disabled>Select priority</option>
                                                <option value="high">High - Needs immediate attention</option>
                                                <option value="medium">Medium - Important but not urgent</option>
                                                <option value="low">Low - Minor inconvenience</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Detailed Description</label>
                                            <textarea class="form-control" name="description" rows="4" placeholder="Describe the issue in detail..." required></textarea>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Have you discussed this with your supervisor?</label>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="discussed" id="discussedYes" value="yes" required>
                                                <label class="form-check-label" for="discussedYes">Yes</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="discussed" id="discussedNo" value="no">
                                                <label class="form-check-label" for="discussedNo">No</label>
                                            </div>
                                        </div>
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" type="checkbox" name="confidential" id="confidentialIssue">
                                            <label class="form-check-label" for="confidentialIssue">
                                                Mark as confidential (only visible to OJT coordinators)
                                            </label>
                                        </div>
                                        <div class="d-flex justify-content-end">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-paper-plane me-1"></i> Submit Issue Report
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="feedback-card card">
                                <div class="card-body">
                                    <h3 class="h5 mb-3">Issue Reporting Guidelines</h3>
                                    <ul class="fa-ul">
                                        <li class="mb-2">
                                            <span class="fa-li"><i class="fas fa-exclamation-triangle text-warning"></i></span>
                                            Report serious issues immediately
                                        </li>
                                        <li class="mb-2">
                                            <span class="fa-li"><i class="fas fa-exclamation-triangle text-warning"></i></span>
                                            Try to resolve minor issues directly first
                                        </li>
                                        <li class="mb-2">
                                            <span class="fa-li"><i class="fas fa-exclamation-triangle text-warning"></i></span>
                                            Be specific about dates and people involved
                                        </li>
                                        <li class="mb-2">
                                            <span class="fa-li"><i class="fas fa-exclamation-triangle text-warning"></i></span>
                                            Provide evidence when possible
                                        </li>
                                        <li class="mb-2">
                                            <span class="fa-li"><i class="fas fa-exclamation-triangle text-warning"></i></span>
                                            Serious complaints will be investigated
                                        </li>
                                    </ul>
                                    <div class="alert alert-warning mt-3">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        For emergencies, please contact your OJT coordinator directly.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Employer Feedback Tab -->
                <div class="tab-pane fade" id="employer" role="tabpanel">
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="feedback-card card">
                                <div class="card-body">
                                    <h3 class="h5 mb-3">Employer Evaluation Form</h3>
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle me-2"></i>
                                        This form will be available after your OJT completion. Your employer will evaluate
                                        your performance and provide feedback.
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="feedback-card card">
                                <div class="card-body">
                                    <h3 class="h5 mb-3">About Employer Feedback</h3>
                                    <p>After completing your OJT, your employer will submit an evaluation that includes:</p>
                                    <ul class="fa-ul">
                                        <li class="mb-2">
                                            <span class="fa-li"><i class="fas fa-check-circle text-success"></i></span>
                                            Performance rating
                                        </li>
                                        <li class="mb-2">
                                            <span class="fa-li"><i class="fas fa-check-circle text-success"></i></span>
                                            Strengths and accomplishments
                                        </li>
                                        <li class="mb-2">
                                            <span class="fa-li"><i class="fas fa-check-circle text-success"></i></span>
                                            Areas for improvement
                                        </li>
                                        <li class="mb-2">
                                            <span class="fa-li"><i class="fas fa-check-circle text-success"></i></span>
                                            Recommendation for future roles
                                        </li>
                                    </ul>
                                    <div class="alert alert-success mt-3">
                                        <i class="fas fa-lightbulb me-2"></i>
                                        This feedback can be valuable for your career development and future job applications.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Feedback Details Modal -->
    <div class="modal fade" id="feedbackDetailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Feedback Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="feedbackDetailsContent">
                    <!-- Content will be loaded via JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Issue Details Modal -->
    <div class="modal fade" id="issueDetailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Issue Report Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="issueDetailsContent">
                    <!-- Content will be loaded via JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary">
                        <i class="fas fa-comment me-1"></i> Add Update
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap & JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery (needed for RateYo) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- RateYo -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/rateYo/2.3.2/jquery.rateyo.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize rating system
            $("#experienceRating").rateYo({
                rating: 0,
                starWidth: "30px",
                fullStar: true,
                onSet: function(rating, rateYoInstance) {
                    document.getElementById('ratingValue').value = rating;
                }
            });

            // View Feedback Details - Now fetches from database
            document.querySelectorAll('.view-feedback').forEach(btn => {
                btn.addEventListener('click', function() {
                    const feedbackId = this.dataset.feedbackId;
                    fetch('get_feedback_details.php?id=' + feedbackId)
                        .then(response => response.json())
                        .then(data => {
                            let html = `
                                <h4>${data.company}</h4>
                                <p class="text-muted">Submitted on ${new Date(data.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}</p>
                                
                                <div class="mb-4">
                                    <h5>Rating</h5>
                                    <div class="rating-stars">`;
                            
                            // Add stars based on rating
                            for (let i = 0; i < 5; i++) {
                                html += i < data.rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                            }
                            
                            html += `</div></div>
                                <div class="mb-4">
                                    <h5>Positive Feedback</h5>
                                    <p>${data.positive_comments}</p>
                                </div>
                                
                                <div class="mb-4">
                                    <h5>Areas for Improvement</h5>
                                    <p>${data.improvement_comments}</p>
                                </div>
                                
                                <div class="mb-4">
                                    <h5>Recommendation</h5>
                                    <p><strong>Would recommend to other students:</strong> ${data.would_recommend.charAt(0).toUpperCase() + data.would_recommend.slice(1)}</p>
                                </div>`;
                            
                            if (data.is_anonymous) {
                                html += `<div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    This feedback has been submitted anonymously.
                                </div>`;
                            }
                            
                            document.getElementById('feedbackDetailsContent').innerHTML = html;
                            $('#feedbackDetailsModal').modal('show');
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            document.getElementById('feedbackDetailsContent').innerHTML = `
                                <div class="alert alert-danger">
                                    Failed to load feedback details. Please try again.
                                </div>`;
                            $('#feedbackDetailsModal').modal('show');
                        });
                });
            });

            // View Issue Details - Now fetches from database
            document.querySelectorAll('.view-issue').forEach(btn => {
                btn.addEventListener('click', function() {
                    const issueId = this.dataset.issueId;
                    fetch('get_issue_details.php?id=' + issueId)
                        .then(response => response.json())
                        .then(data => {
                            let html = `
                                <h4>${data.subject}</h4>
                                <p class="text-muted">Reported on ${new Date(data.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })} • 
                                <span class="issue-priority priority-${data.priority}"></span> ${data.priority.charAt(0).toUpperCase() + data.priority.slice(1)} Priority</p>
                                
                                <div class="mb-4">
                                    <h5>Company</h5>
                                    <p>${data.company}</p>
                                </div>
                                
                                <div class="mb-4">
                                    <h5>Description</h5>
                                    <p>${data.description}</p>
                                </div>
                                
                                <div class="mb-4">
                                    <h5>Discussion with Supervisor</h5>
                                    <p>${data.discussed_with_supervisor ? 'Yes' : 'No'}</p>
                                </div>`;
                            
                            if (data.is_confidential) {
                                html += `<div class="alert alert-warning">
                                    <i class="fas fa-lock me-2"></i>
                                    This issue report is marked as confidential and only visible to you and OJT coordinators.
                                </div>`;
                            }
                            
                            document.getElementById('issueDetailsContent').innerHTML = html;
                            $('#issueDetailsModal').modal('show');
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            document.getElementById('issueDetailsContent').innerHTML = `
                                <div class="alert alert-danger">
                                    Failed to load issue details. Please try again.
                                </div>`;
                            $('#issueDetailsModal').modal('show');
                        });
                });
            });

            // Form submission handlers are no longer needed as we're using native form submission
        });
    </script>
</body>
</html>