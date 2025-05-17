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

// Base query
// Base query
$query = "SELECT a.id, u.name as student_name, c.name as company_name, 
                 a.status, a.applied_date, a.interview_date
          FROM applications a
          JOIN users u ON a.student_id = u.id
          JOIN companies c ON a.company_id = c.id";

$where = [];
$params = [];

// Add filters
if ($status_filter !== 'all') {
    $where[] = "a.status = ?";
    $params[] = $status_filter;
}

if (!empty($search_query)) {
    $where[] = "(u.name LIKE ? OR c.name LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

// Complete query
if (!empty($where)) {
    $query .= " WHERE " . implode(" AND ", $where);
}

// Fixed ORDER BY clause
$query .= " ORDER BY a.applied_date DESC LIMIT ? OFFSET ?";
$params[] = $per_page;
$params[] = $offset;

// Get applications
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count for pagination
$count_query = "SELECT COUNT(*) FROM applications a
                JOIN users u ON a.student_id = u.id
                JOIN companies c ON a.company_id = c.id";
if (!empty($where)) {
    $count_query .= " WHERE " . implode(" AND ", $where);
}

$stmt = $pdo->prepare($count_query);
$stmt->execute(array_slice($params, 0, -2)); // Remove LIMIT and OFFSET params
$total_applications = $stmt->fetchColumn();
$total_pages = ceil($total_applications / $per_page);

// Status options for filter
$status_options = [
    'all' => 'All Statuses',
    'Application Sent' => 'Application Sent',
    'Under Review' => 'Under Review',
    'Interview Scheduled' => 'Interview Scheduled',
    'Accepted' => 'Accepted',
    'Rejected' => 'Rejected',
    'Withdrawn' => 'Withdrawn'
];

function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    
    // Calculate weeks separately
    $weeks = floor($diff->d / 7);
    $remaining_days = $diff->d % 7;
    
    $string = array(
        'y' => 'year',
        'm' => 'month',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    
    // Add weeks if they exist
    if ($weeks > 0) {
        $string['w'] = $weeks . ' week' . ($weeks > 1 ? 's' : '');
        $diff->d = $remaining_days; // Update days to remaining days
    }
    
    foreach ($string as $k => &$v) {
        if (isset($diff->$k) && $diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Applications | InternConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --light-gray: #f8f9fa;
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

        .hover-details {
            position: absolute;
            left: 0;
            top: 100%;
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 8px;
            z-index: 10;
            width: 200px;
            display: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        td:hover .hover-details {
            display: block;
        }

        .detail-item {
            padding: 4px 0;
            font-size: 0.85rem;
        }

        .main-content {
            flex: 1;
            padding: 20px;
        }

        .status-badge {
            font-size: 0.75rem;
            padding: 0.3rem 0.6rem;
            border-radius: 20px;
            font-weight: 500;
        }

        .badge-application_sent {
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

        .badge-withdrawn {
            background-color: #6c757d;
            color: white;
        }
        .application-card {
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-color);
        }

        .application-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        .bg-application-sent { background-color: #6c757d !important; }
        .bg-under-review { background-color: #17a2b8 !important; }
        .bg-interview-scheduled { background-color: #ffc107 !important; color: #000 !important; }
        .bg-accepted { background-color: #28a745 !important; }
        .bg-rejected { background-color: #dc3545 !important; }
        .bg-withdrawn { background-color: #6c757d !important; }

        .application-card:hover {
            background-color: #f8f9fa;
        }

        .position-relative {
            position: relative;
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
                    <a href="coordinator-applications.php" class="nav-link active">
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
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4>Manage Applications</h4>
                <div class="text-muted"><?= date('F j, Y') ?></div>
            </div>

            <!-- Filters Card -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="get" action="coordinator-applications.php">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <?php foreach ($status_options as $value => $label): ?>
                                        <option value="<?= $value ?>" <?= $status_filter === $value ? 'selected' : '' ?>>
                                            <?= $label ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Search</label>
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
                                <a href="coordinator-applications.php" class="btn btn-outline-secondary w-100">
                                    Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Applications List -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Application Records</h5>
                    <span class="badge bg-primary"><?= $total_applications ?> total</span>
                </div>
                <div class="card-body">
                    <?php if (!empty($applications)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Student</th>
                                        <th>Company</th>
                                        <th>Date & Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($applications as $app): ?>
                                        <tr class="application-card">
                                            <!-- Student Column -->
                                            <td>
                                                <div class="fw-medium"><?= htmlspecialchars($app['student_name']) ?></div>
                                            </td>
                                            
                                            <!-- Company Column -->
                                            <td>
                                                <div><?= htmlspecialchars($app['company_name']) ?></div>
                                            </td>
                                            
                                            <!-- Combined Date/Status Column -->
                                            <td class="position-relative">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="text-nowrap">
                                                        <i class="far fa-calendar-alt me-1 text-muted"></i>
                                                        <?= date('M j, Y', strtotime($app['applied_date'])) ?>
                                                    </div>
                                                    <span class="badge status-badge bg-<?= strtolower(str_replace(' ', '-', $app['status'])) ?>">
                                                        <?= $app['status'] ?>
                                                    </span>
                                                </div>
                                                
                                                <!-- Hover Details -->
                                                <div class="hover-details">
                                                    <?php if ($app['interview_date']): ?>
                                                        <div class="detail-item">
                                                            <i class="fas fa-calendar-day me-1 text-primary"></i>
                                                            Interview: <?= date('M j, Y g:i a', strtotime($app['interview_date'])) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div class="detail-item">
                                                        <i class="fas fa-history me-1 text-muted"></i>
                                                        <?= time_elapsed_string($app['applied_date']) ?> ago
                                                    </div>
                                                    <div class="detail-item">
                                                        <i class="fas fa-info-circle me-1 text-info"></i>
                                                        <?= ucfirst(str_replace('_', ' ', $app['status'])) ?>
                                                    </div>
                                                </div>
                                            </td>
                                            
                                            <!-- Actions Column -->
                                            <td>
                                                <div class="d-flex gap-2">
                                                    <a href="coordinator-application-detail.php?id=<?= $app['id'] ?>" 
                                                    class="btn btn-sm btn-outline-primary"
                                                    data-bs-toggle="tooltip" 
                                                    title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                        <span class="d-none d-md-inline">View</span>
                                                    </a>
                                                    <button class="btn btn-sm btn-outline-secondary" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#statusModal"
                                                            data-app-id="<?= $app['id'] ?>"
                                                            data-current-status="<?= $app['status'] ?>"
                                                            data-bs-toggle="tooltip"
                                                            title="Update Status">
                                                        <i class="fas fa-edit"></i>
                                                        <span class="d-none d-md-inline">Update</span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <!-- Pagination -->
                        <nav aria-label="Page navigation">
                            <ul class="pagination justify-content-center mt-4">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" 
                                           href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                            Previous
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
                                            Next
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                            <h5>No applications found</h5>
                            <p class="text-muted">Try adjusting your search filters</p>
                            <a href="coordinator-applications.php" class="btn btn-primary">
                                Reset Filters
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Update Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1" aria-labelledby="statusModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="statusModalLabel">Update Application Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="statusForm" method="post" action="update-application-status.php">
                    <div class="modal-body">
                        <input type="hidden" name="application_id" id="modalAppId">
                        <div class="mb-3">
                            <label for="statusSelect" class="form-label">New Status</label>
                            <select class="form-select" id="statusSelect" name="status">
                                <option value="Application Sent">Application Sent</option>
                                <option value="Under Review">Under Review</option>
                                <option value="Interview Scheduled">Interview Scheduled</option>
                                <option value="Accepted">Accepted</option>
                                <option value="Rejected">Rejected</option>
                                <option value="Withdrawn">Withdrawn</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="statusNotes" class="form-label">Notes (Optional)</label>
                            <textarea class="form-control" id="statusNotes" name="notes" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize modal with application data
        document.addEventListener('DOMContentLoaded', function() {
            var statusModal = document.getElementById('statusModal');
            statusModal.addEventListener('show.bs.modal', function(event) {
                var button = event.relatedTarget;
                var appId = button.getAttribute('data-app-id');
                var currentStatus = button.getAttribute('data-current-status');
                
                document.getElementById('modalAppId').value = appId;
                document.getElementById('statusSelect').value = currentStatus;
            });
            
            // Update form action with filters to return to same page
            var statusForm = document.getElementById('statusForm');
            statusForm.action = 'update-application-status.php?' + new URLSearchParams(window.location.search);
        });

        // Initialize tooltips if not already present
        document.addEventListener('DOMContentLoaded', function() {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>
</body>
</html>