<?php
require_once __DIR__ . '/../config/config.php';
secureSessionStart();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !isset($user['name'])) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$user_name = $user['name'];

// Handle bookmark removal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_bookmark'])) {
    $company_id = $_POST['company_id'];
    $stmt = $pdo->prepare("DELETE FROM bookmarks WHERE user_id = ? AND company_id = ?");
    $stmt->execute([$user_id, $company_id]);
    $_SESSION['success'] = "Bookmark removed successfully";
    header("Location: bookmark.php");
    exit;
}

// Get bookmarked companies with their details
$stmt = $pdo->prepare("
    SELECT c.*, 
           (SELECT COUNT(*) FROM internship_slots WHERE company_id = c.id AND available = 1) AS available_slots
    FROM companies c
    JOIN bookmarks b ON c.id = b.company_id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
");
$stmt->execute([$user_id]);
$bookmarked_companies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get skills for each company
foreach ($bookmarked_companies as &$company) {
    $stmt = $pdo->prepare("SELECT skill_name FROM company_skills WHERE company_id = ?");
    $stmt->execute([$company['id']]);
    $company['skills'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Set default logo if not exists
    if (!isset($company['logo_url'])) {
        $company['logo_url'] = 'assets/img/default-company.png';
    }
}
unset($company);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookmarks | InternConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Copy all CSS styles from std_dashboard.php */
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

        /* Responsive Design */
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
        <!-- Sidebar Navigation - Same as std_dashboard.php -->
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
                    <a href="bookmark.php" class="nav-link active">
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
                <h5 class="mb-0">My Bookmarks</h5>
                <div class="dropdown">
                    <button class="btn btn-outline-sey dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i> <?php echo htmlspecialchars($user_name); ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php">Logout</a></li>
                    </ul>
                </div>
            </div>

            <!-- Success Message -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="container-fluid">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Bookmarked Companies</h2>
                    <div class="text-muted">
                        <?php echo count($bookmarked_companies); ?> saved
                    </div>
                </div>

                <?php if (empty($bookmarked_companies)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <i class="fas fa-bookmark"></i>
                        </div>
                        <h4>No bookmarks yet</h4>
                        <p class="text-muted">You haven't bookmarked any companies. Browse companies to save your favorites.</p>
                        <a href="company.php" class="btn btn-primary">
                            <i class="fas fa-building me-1"></i> Browse Companies
                        </a>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($bookmarked_companies as $company): ?>
                            <div class="col-md-6 mb-4">
                                <div class="company-card card h-100">
                                    <form method="POST" class="remove-bookmark-form">
                                        <input type="hidden" name="company_id" value="<?php echo $company['id']; ?>">
                                        <button type="submit" name="remove_bookmark" class="remove-bookmark-btn" title="Remove bookmark">
                                            <i class="fas fa-bookmark"></i>
                                        </button>
                                    </form>
                                    
                                    <div class="card-body">
                                        <div class="d-flex align-items-start">
                                            <img src="<?php echo !empty($company['logo_url']) ? htmlspecialchars($company['logo_url']) : 'assets/img/default-company.png'; ?>" 
                                                 alt="<?php echo htmlspecialchars($company['name']); ?>" 
                                                 class="company-logo me-3">
                                            <div>
                                                <h4 class="h5 mb-1"><?php echo htmlspecialchars($company['name']); ?></h4>
                                                <p class="text-muted mb-2">
                                                    <i class="fas fa-map-marker-alt me-1"></i>
                                                    <?php echo htmlspecialchars($company['location'] ?? 'Location not specified'); ?>
                                                </p>
                                                <p class="mb-2">
                                                    <span class="slot-indicator <?php echo $company['available_slots'] > 0 ? 'slot-available' : 'slot-full'; ?>"></span>
                                                    <?php echo $company['available_slots'] > 0 ? 
                                                        "{$company['available_slots']} slots available" : 
                                                        "Currently full"; ?>
                                                </p>
                                                <div class="mb-2">
                                                    <strong>Industry:</strong> 
                                                    <?php echo htmlspecialchars($company['industry'] ?? 'Not specified'); ?>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <?php if (!empty($company['description'])): ?>
                                            <div class="mt-3">
                                                <p><?php echo htmlspecialchars(substr($company['description'], 0, 150) . (strlen($company['description']) > 150 ? '...' : '')); ?></p>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($company['skills'])): ?>
                                            <div class="mt-2">
                                                <strong>Key Skills:</strong>
                                                <div class="mt-1">
                                                    <?php foreach ($company['skills'] as $skill): ?>
                                                        <span class="badge skill-badge"><?php echo htmlspecialchars($skill); ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-footer bg-transparent">
                                        <div class="d-flex justify-content-between">
                                            <a href="company_detail.php?id=<?php echo $company['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye me-1"></i> View Details
                                            </a>
                                            <?php if ($company['available_slots'] > 0): ?>
                                                <a href="apply.php?company_id=<?php echo $company['id']; ?>" 
                                                   class="btn btn-sm btn-primary">
                                                    <i class="fas fa-edit me-1"></i> Apply Now
                                                </a>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-secondary" disabled>
                                                    <i class="fas fa-times me-1"></i> No Slots
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle bookmark forms with AJAX
    document.querySelectorAll('.bookmark-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const bookmarkBtn = this.querySelector('.bookmark-btn');
            
            fetch('company.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    bookmarkBtn.classList.toggle('bookmarked');
                    const actionInput = this.querySelector('input[name="action"]');
                    actionInput.value = actionInput.value === 'bookmark' ? 'unbookmark' : 'bookmark';
                    
                    // Show notification
                    const notification = document.createElement('div');
                    notification.className = 'alert alert-success position-fixed top-0 end-0 m-3';
                    notification.style.zIndex = '1000';
                    notification.textContent = bookmarkBtn.classList.contains('bookmarked') 
                        ? 'Company bookmarked!' 
                        : 'Bookmark removed!';
                    document.body.appendChild(notification);
                    
                    setTimeout(() => notification.remove(), 3000);
                }
            });
        });
    });
});
</script>
</body>
</html>