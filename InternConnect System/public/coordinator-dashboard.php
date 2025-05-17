<?php
require_once __DIR__ . '/../config/config.php';
secureSessionStart();

// Redirect if not logged in or not a coordinator
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'coordinator') {
    header("Location: verif");
    exit;
}

// Database connection
$pdo = getDBConnection();

// Get coordinator info
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$coordinator = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$coordinator) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Function to generate dummy data if database fails or for demo purposes
function generateDummyData() {
    // Dummy stats
    $stats = [
        'total_companies' => rand(15, 30),
        'pending_companies' => rand(0, 5),
        'total_students' => rand(50, 100),
        'active_applications' => rand(10, 25)
    ];

    // Dummy pending companies
    $company_names = ['Tech Solutions', 'Digital Innovations', 'Web Creators', 'Data Systems', 'Cloud Services'];
    $industries = ['Technology', 'Finance', 'Healthcare', 'Education', 'Retail'];
    
    $pending_companies = [];
    for ($i = 0; $i < $stats['pending_companies']; $i++) {
        $pending_companies[] = [
            'id' => $i + 1000,
            'name' => $company_names[array_rand($company_names)] . ' ' . ($i + 1),
            'industry' => $industries[array_rand($industries)],
            'contact_email' => 'contact@' . strtolower(str_replace(' ', '', $company_names[array_rand($company_names)])) . '.com',
            'created_at' => date('Y-m-d', strtotime('-' . rand(1, 7) . ' days'))
        ];
    }

    // Dummy recent applications
    $student_names = ['Riven Rivera', 'Nikaela Arcilla', 'James Bonding', 'Jordan Castro', 'Daniel Padilla'];
    $statuses = ['submitted', 'under_review', 'approved'];
    
    $recent_applications = [];
    for ($i = 0; $i < 5; $i++) {
        $recent_applications[] = [
            'id' => $i + 2000,
            'student_name' => $student_names[array_rand($student_names)],
            'company' => $company_names[array_rand($company_names)],
            'status' => $statuses[array_rand($statuses)],
            'date_applied' => date('Y-m-d', strtotime('-' . rand(0, 3) . ' days'))
        ];
    }

    return [
        'stats' => $stats,
        'pending_companies' => $pending_companies,
        'recent_applications' => $recent_applications
    ];
}

// Try to get real data first, fallback to dummy data
try {
    // Get dashboard statistics
    $stats = [
        'total_companies' => $pdo->query("SELECT COUNT(*) FROM companies")->fetchColumn(),
        'pending_companies' => $pdo->query("SELECT COUNT(*) FROM companies WHERE status = 'pending_approval'")->fetchColumn(),
        'total_students' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn(),
        'active_applications' => $pdo->query("SELECT COUNT(*) FROM applications WHERE status IN ('submitted', 'under_review')")->fetchColumn()
    ];

    // Get pending companies
    $stmt = $pdo->prepare("
        SELECT id, name, industry, contact_email, created_at 
        FROM companies 
        WHERE status = 'pending_approval'
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $stmt->execute();
    $pending_companies = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get recent applications
    $stmt = $pdo->prepare("
        SELECT a.id, u.name as student_name, c.name as company, 
               a.status, a.date_applied 
        FROM applications a
        JOIN users u ON a.user_id = u.id
        JOIN companies c ON a.company_id = c.id
        ORDER BY a.date_applied DESC
        LIMIT 5
    ");
    $stmt->execute();
    $recent_applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // If database fails, use dummy data
    error_log("Database error: " . $e->getMessage());
    $dummy_data = generateDummyData();
    $stats = $dummy_data['stats'];
    $pending_companies = $dummy_data['pending_companies'];
    $recent_applications = $dummy_data['recent_applications'];
}

// For demo purposes, you can force dummy data by uncommenting this:
$dummy_data = generateDummyData();
$stats = $dummy_data['stats'];
$pending_companies = $dummy_data['pending_companies'];
$recent_applications = $dummy_data['recent_applications'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coordinator Dashboard | InternConnect</title>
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

        .stat-card {
            text-align: center;
            padding: 15px;
            border-radius: 8px;
            color: white;
            margin-bottom: 15px;
        }

        .stat-card i {
            font-size: 24px;
            margin-bottom: 10px;
        }

        .stat-value {
            font-size: 24px;
            font-weight: bold;
        }

        .stat-label {
            font-size: 14px;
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
            .nav-link i {
                margin-right: 0;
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
                    <a href="coordinator-dashboard.php" class="nav-link active">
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
                <h4>Dashboard Overview</h4>
                <div class="text-muted">Welcome back, <?= htmlspecialchars($coordinator['name']) ?></div>
            </div>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="stat-card" style="background-color: #3498db;">
                        <i class="fas fa-building"></i>
                        <div class="stat-value"><?= $stats['total_companies'] ?></div>
                        <div class="stat-label">Total Companies</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card" style="background-color: #f39c12;">
                        <i class="fas fa-clock"></i>
                        <div class="stat-value"><?= $stats['pending_companies'] ?></div>
                        <div class="stat-label">Pending Approvals</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card" style="background-color: #2ecc71;">
                        <i class="fas fa-users"></i>
                        <div class="stat-value"><?= $stats['total_students'] ?></div>
                        <div class="stat-label">Total Students</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card" style="background-color: #9b59b6;">
                        <i class="fas fa-file-alt"></i>
                        <div class="stat-value"><?= $stats['active_applications'] ?></div>
                        <div class="stat-label">Active Applications</div>
                    </div>
                </div>
            </div>

            <!-- Pending Approvals -->
            <div class="dashboard-card card mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-clock text-warning me-2"></i>Pending Approvals</h5>
                    <a href="coordinator-company.php?filter=pending" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($pending_companies)): ?>
                        <?php foreach ($pending_companies as $company): ?>
                            <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                                <div>
                                    <h6 class="mb-1"><?= htmlspecialchars($company['name']) ?></h6>
                                    <small class="text-muted"><?= htmlspecialchars($company['industry']) ?></small>
                                </div>
                                <a href="coordinator-company.php?action=review&id=<?= $company['id'] ?>" class="btn btn-sm btn-outline-primary">Review</a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-3 text-muted">
                            <i class="fas fa-check-circle fa-2x mb-2"></i>
                            <p>No pending approvals</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Applications -->
            <div class="dashboard-card card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-clipboard-list text-primary me-2"></i>Recent Applications</h5>
                    <a href="coordinator-applications.php" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($recent_applications)): ?>
                        <?php foreach ($recent_applications as $app): ?>
                            <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                                <div>
                                    <h6 class="mb-1"><?= htmlspecialchars($app['student_name']) ?></h6>
                                    <small class="text-muted"><?= htmlspecialchars($app['company']) ?></small>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-<?= 
                                        $app['status'] == 'submitted' ? 'info' : 
                                        ($app['status'] == 'approved' ? 'success' : 'warning')
                                    ?>"><?= ucfirst($app['status']) ?></span>
                                    <div class="mt-1">
                                        <a href="coordinator-applications.php?action=view&id=<?= $app['id'] ?>" class="btn btn-sm btn-outline-primary">View</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-3 text-muted">
                            <i class="fas fa-file-alt fa-2x mb-2"></i>
                            <p>No recent applications</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>