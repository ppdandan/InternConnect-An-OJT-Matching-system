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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $is_pinned = isset($_POST['is_pinned']) ? 1 : 0;
    
    if (!empty($title) && !empty($content)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO announcements (title, content, posted_by, is_pinned) VALUES (?, ?, ?, ?)");
            $stmt->execute([$title, $content, $user_id, $is_pinned]);
            $_SESSION['success'] = "Announcement posted successfully!";
            header("Location: coordinator-announcements.php");
            exit;
        } catch (PDOException $e) {
            $error = "Error posting announcement: " . $e->getMessage();
        }
    } else {
        $error = "Title and content are required!";
    }
}

// Handle delete request
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM announcements WHERE id = ?");
        $stmt->execute([$delete_id]);
        $_SESSION['success'] = "Announcement deleted successfully!";
        header("Location: coordinator-announcements.php");
        exit;
    } catch (PDOException $e) {
        $error = "Error deleting announcement: " . $e->getMessage();
    }
}

// Get all announcements (pinned first, then newest)
$stmt = $pdo->query("
    SELECT a.*, u.name as author_name 
    FROM announcements a
    JOIN users u ON a.posted_by = u.id
    ORDER BY a.is_pinned DESC, a.created_at DESC
");
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements | InternConnect</title>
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

        .announcement-card {
            border-left: 4px solid var(--primary-color);
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }

        .announcement-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .announcement-card.pinned {
            border-left: 4px solid #ffc107;
            background-color: #fffcf5;
        }

        .pinned-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: #ffc107;
            color: #000;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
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
                    <a href="coordinator-announcements.php" class="nav-link active">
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
                <h5 class="mb-0">Announcements Management</h5>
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

            <!-- Success/Error Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= $_SESSION['success'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= $error ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Create Announcement Form -->
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Create New Announcement</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="coordinator-announcements.php">
                        <div class="mb-3">
                            <label for="title" class="form-label">Title</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        <div class="mb-3">
                            <label for="content" class="form-label">Content</label>
                            <textarea class="form-control" id="content" name="content" rows="5" required></textarea>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="is_pinned" name="is_pinned">
                            <label class="form-check-label" for="is_pinned">Pin this announcement (will appear at the top)</label>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-1"></i> Post Announcement
                        </button>
                    </form>
                </div>
            </div>

            <!-- Announcements List -->
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-bullhorn me-2"></i>All Announcements</h5>
                    <span class="badge bg-primary"><?= count($announcements) ?> total</span>
                </div>
                <div class="card-body">
                    <?php if (!empty($announcements)): ?>
                        <?php foreach ($announcements as $announcement): ?>
                            <div class="announcement-card card mb-3 <?= $announcement['is_pinned'] ? 'pinned' : '' ?>">
                                <?php if ($announcement['is_pinned']): ?>
                                    <span class="pinned-badge"><i class="fas fa-thumbtack me-1"></i> Pinned</span>
                                <?php endif; ?>
                                <div class="card-body">
                                    <h5 class="card-title"><?= htmlspecialchars($announcement['title']) ?></h5>
                                    <p class="card-text"><?= nl2br(htmlspecialchars($announcement['content'])) ?></p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            Posted by <?= htmlspecialchars($announcement['author_name']) ?> 
                                            on <?= date('M j, Y \a\t g:i a', strtotime($announcement['created_at'])) ?>
                                        </small>
                                        <div>
                                            <a href="coordinator-announcements.php?delete=<?= $announcement['id'] ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Are you sure you want to delete this announcement?')">
                                                <i class="fas fa-trash-alt"></i> Delete
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-bullhorn fa-3x text-muted mb-3"></i>
                            <h5>No announcements yet</h5>
                            <p class="text-muted">Create your first announcement using the form above</p>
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