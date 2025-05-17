<?php
require_once __DIR__ . '/../config/config.php';
secureSessionStart();

// Redirect if not logged in or not a coordinator
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'coordinator') {
    header("Location: login.php");
    exit;
}

// Database connection
$pdo = getDBConnection();

// Get coordinator info
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$coordinator = $stmt->fetch(PDO::FETCH_ASSOC);

// Initialize filters
$status_filter = $_GET['status'] ?? 'all';
$search_query = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Base query for student progress
$query = "SELECT 
            u.id as student_id,
            u.name as student_name,
            u.email as student_email,
            c.name as company_name,
            a.status as application_status,
            a.applied_date as date_applied, 
            (SELECT COUNT(*) FROM journals j WHERE j.student_id = u.id) as journal_count,
            (SELECT MAX(j.entry_date) FROM journals j WHERE j.student_id = u.id) as latest_entry_date
          FROM users u
          LEFT JOIN applications a ON u.id = a.student_id
          LEFT JOIN companies c ON a.company_id = c.id
          WHERE u.role = 'student'";

$where = [];
$params = [];

// Add filters
if ($status_filter !== 'all') {
    $where[] = "a.status = ?";
    $params[] = $status_filter;  // Directly use the filter value
}

if (!empty($search_query)) {
    $where[] = "(u.name LIKE ? OR c.name LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

// Complete query
if (!empty($where)) {
    $query .= " AND " . implode(" AND ", $where);
}

$query .= " GROUP BY u.id ORDER BY u.name ASC LIMIT ? OFFSET ?";
$params[] = $per_page;
$params[] = $offset;

// Get student progress data
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count for pagination
$count_query = "SELECT COUNT(DISTINCT u.id) FROM users u
                LEFT JOIN applications a ON u.id = a.student_id
                LEFT JOIN companies c ON a.company_id = c.id
                WHERE u.role = 'student'";
if (!empty($where)) {
    $count_query .= " AND " . implode(" AND ", $where);
}

$stmt = $pdo->prepare($count_query);
$stmt->execute(array_slice($params, 0, -2));
$total_students = $stmt->fetchColumn();
$total_pages = ceil($total_students / $per_page);

// Status options for filter
$status_options = [
    'all' => 'All Students',
    'Application Sent' => 'Application Submitted',
    'Under Review' => 'Under Review',
    'Interview Scheduled' => 'Interview Scheduled',
    'Accepted' => 'Internship Ongoing',
    'Rejected' => 'Application Rejected',
    'Withdrawn' => 'Withdrawn'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Progress | InternConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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


        .main-content {
            flex: 1;
            padding: 20px;
        }

        .dashboard-card {
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }

        .progress-card {
            border-left: 4px solid var(--primary-color);
            transition: all 0.3s ease;
        }

        .progress-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .progress-bar-custom {
            height: 10px;
            border-radius: 5px;
        }

        .status-badge {
            font-size: 0.75rem;
            padding: 0.3rem 0.6rem;
            border-radius: 20px;
            font-weight: 500;
        }

        .badge-submitted {
            background-color: #6c757d;
            color: white;
        }

        .badge-under_review {
            background-color: #17a2b8;
            color: white;
        }

        .badge-interview_scheduled {
            background-color: #ffc107;
            color: black;
        }

        .badge-accepted {
            background-color: #28a745;
            color: white;
        }

        .badge-rejected {
            background-color: #dc3545;
            color: white;
        }

        .journal-entry {
            border-left: 3px solid #dee2e6;
            padding-left: 15px;
            margin-bottom: 15px;
        }

        .nav-link {
            color: rgba(255,255,255,0.85);
            padding: 10px 15px;
            transition: all 0.2s;
        }

        .nav-link:hover, .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }

        .nav-link i {
            margin-right: 10px;
        }

        @media (max-width: 992px) {
            .main-nav {
                width: 80px;
            }
            .nav-link span {
                display: none;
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
                    <a href="coordinator-progress.php" class="nav-link active">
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
                    <a href="coordinator-reports.php" class="nav-link">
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

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <div class="top-bar bg-white p-3 mb-4 shadow-sm d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Student Progress Tracking</h5>
                <div class="dropdown">
                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i> <?= htmlspecialchars($coordinator['name']) ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="coordinator-profile.php">Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="../logout.php">Logout</a></li>
                    </ul>
                </div>
            </div>

            <!-- Filters Card -->
            <div class="dashboard-card card mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filters</h5>
                </div>
                <div class="card-body">
                    <form method="get" action="coordinator-progress.php">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Internship Status</label>
                                <select name="status" class="form-select">
                                    <?php foreach ($status_options as $value => $label): ?>
                                        <option value="<?= $value ?>" <?= $status_filter === $value ? 'selected' : '' ?>>
                                            <?= $label ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Search Students</label>
                                <div class="input-group">
                                    <input type="text" name="search" class="form-control" 
                                           placeholder="Search by student or company..." 
                                           value="<?= htmlspecialchars($search_query) ?>">
                                    <button class="btn btn-primary" type="submit">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-2 mb-3 d-flex align-items-end">
                                <a href="coordinator-progress.php" class="btn btn-outline-secondary w-100">
                                    <i class="fas fa-times me-1"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Student Progress Cards -->
            <div class="dashboard-card card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-users me-2"></i>Student Progress</h5>
                    <span class="badge bg-primary"><?= $total_students ?> students</span>
                </div>
                <div class="card-body">
                    <?php if (!empty($students)): ?>
                        <div class="row">
                            <?php foreach ($students as $student): ?>
                                <div class="col-md-6 mb-4">
                                    <div class="progress-card card h-100">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <div>
                                                    <h5 class="mb-1"><?= htmlspecialchars($student['student_name']) ?></h5>
                                                    <p class="text-muted small mb-2"><?= htmlspecialchars($student['student_email']) ?></p>
                                                    <?php if (!empty($student['application_status'])): ?>
                                                        <span class="status-badge badge-<?= strtolower(str_replace(' ', '_', $student['application_status'])) ?>">
                                                            <?= ucfirst(str_replace('_', ' ', $student['application_status'])) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            
                                            <?php if (!empty($student['company_name'])): ?>
                                                <div class="mb-3">
                                                    <p class="mb-1"><strong>Company:</strong> <?= htmlspecialchars($student['company_name']) ?></p>
                                                    <small class="text-muted">Applied on <?= date('M j, Y', strtotime($student['date_applied'])) ?></small>
                                                </div>
                                            <?php else: ?>
                                                <div class="alert alert-warning p-2 mb-3">
                                                    <i class="fas fa-exclamation-circle me-1"></i> No internship placement yet
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="mb-3">
                                                <h6>Progress Summary</h6>
                                                <div class="mb-2">
                                                    <div class="d-flex justify-content-between">
                                                        <span>Journal Entries</span>
                                                        <span><?= $student['journal_count'] ?? 0 ?> submitted</span>
                                                    </div>
                                                    <div class="progress progress-bar-custom mt-1">
                                                        <div class="progress-bar bg-success" 
                                                             style="width: <?= min(100, (($student['journal_count'] ?? 0) / 12 * 100)) ?>%">
                                                        </div>
                                                    </div>
                                                    <small class="text-muted">Assuming 12-week internship</small>
                                                </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <h6>Recent Journal Activity</h6>
                                                <?php 
                                                $journal_stmt = $pdo->prepare("
                                                    SELECT entry_date, content 
                                                    FROM journals 
                                                    WHERE student_id = ? 
                                                    ORDER BY entry_date DESC 
                                                    LIMIT 2
                                                ");
                                                $journal_stmt->execute([$student['student_id']]);
                                                $journals = $journal_stmt->fetchAll(PDO::FETCH_ASSOC);
                                                
                                                if (!empty($journals)): ?>
                                                    <?php foreach ($journals as $journal): ?>
                                                        <div class="journal-entry">
                                                            <h6 class="mb-1">Entry from <?= date('M j', strtotime($journal['entry_date'])) ?></h6>
                                                            <p class="mt-1 mb-0"><?= nl2br(htmlspecialchars(substr($journal['content'], 0, 150))) ?>...</p>
                                                        </div>
                                                    <?php endforeach; ?>
                                                    <a href="coordinator-journal.php?student_id=<?= $student['student_id'] ?>" class="btn btn-sm btn-outline-primary mt-2">
                                                        <i class="fas fa-eye me-1"></i> View All Entries
                                                    </a>
                                                <?php else: ?>
                                                    <p class="text-muted"><i class="fas fa-info-circle me-1"></i> No journal entries submitted yet</p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="card-footer bg-transparent">
                                            <div class="d-flex justify-content-between">
                                                <a href="coordinator-student-detail.php?id=<?= $student['student_id'] ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-user me-1"></i> Profile
                                                </a>
                                                <a href="mailto:<?= htmlspecialchars($student['student_email']) ?>" class="btn btn-sm btn-outline-secondary">
                                                    <i class="fas fa-envelope me-1"></i> Contact
                                                </a>
                                                <?php if (!empty($student['company_name'])): ?>
                                                    <a href="coordinator-company-detail.php?id=<?= $student['company_id'] ?? '' ?>" class="btn btn-sm btn-outline-info">
                                                        <i class="fas fa-building me-1"></i> Company
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Pagination -->
                        <nav aria-label="Page navigation">
                            <ul class="pagination justify-content-center mt-4">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" 
                                           href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                            <i class="fas fa-chevron-left me-1"></i> Previous
                                        </a>
                                    </li>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                        <a class="page-link" 
                                           href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" 
                                           href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                            Next <i class="fas fa-chevron-right ms-1"></i>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-user-graduate fa-3x text-muted mb-3"></i>
                            <h5>No students found</h5>
                            <p class="text-muted">Try adjusting your search filters</p>
                            <a href="coordinator-progress.php" class="btn btn-primary">
                                <i class="fas fa-times me-1"></i> Reset Filters
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize tooltips if needed
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>
</body>
</html>