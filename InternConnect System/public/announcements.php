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

// Fetch announcements from database
$announcements = [];
try {
    $stmt = $pdo->prepare("
        SELECT a.id, a.title, a.content, a.created_at as date, 
               u.name as author, a.is_pinned
        FROM announcements a
        JOIN users u ON a.posted_by = u.id
        WHERE u.role = 'coordinator'  -- Assuming there's a role column in users table
        ORDER BY a.is_pinned DESC, a.created_at DESC
    ");
    $stmt->execute();
    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching announcements: " . $e->getMessage());
    // If there's an error, we'll just use an empty array
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements | InternConnect</title>
    <!-- Bootstrap CSS -->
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
            --high-priority: #e74c3c;
            --normal-priority: #2ecc71;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            color: #333;
            display: flex;
            min-height: 100vh;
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

        .user-info {
            display: flex;
            align-items: center;
            padding: 0.5rem 1.5rem;
            margin-bottom: 1rem;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--student-color);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 0.75rem;
            font-weight: bold;
            color: white;
        }

        .nav-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .nav-item {
            margin-bottom: 0.25rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.2s;
        }

        .nav-link:hover, .nav-link.active {
            background-color: rgba(255,255,255,0.1);
            color: white;
        }

        .nav-link i {
            margin-right: 0.75rem;
            width: 20px;
            text-align: center;
        }

        /* Main Content Area */
        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        /* Top Bar */
        .top-bar {
            width: 100%;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .top-bar-actions {
            display: flex;
            align-items: center;
        }

        /* Announcements Content */
        .content-container {
            flex: 1;
            padding: 2rem;
            background-color: #f5f7fa;
        }

        .announcements-header {
            padding-bottom: 1.5rem;
            margin-bottom: 2rem;
            border-bottom: 1px solid var(--medium-gray);
        }

        .announcements-header h1 {
            color: var(--secondary-color);
            font-weight: 700;
        }

        .announcements-header p {
            color: var(--dark-gray);
        }

        /* Search and Filter */
        .search-container {
            background-color: white;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }

        /* Announcement Cards */
        .announcement-card {
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s, box-shadow 0.2s;
            margin-bottom: 1.5rem;
        }

        .announcement-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .priority-high {
            border-left: 4px solid var(--high-priority);
            background-color: rgba(231, 76, 60, 0.05);
        }
        .priority-normal {
            border-left: 4px solid var(--normal-priority);
        }

        .announcement-date {
            font-size: 0.9rem;
            color: var(--dark-gray);
        }

        .announcement-author {
            font-weight: 600;
            color: var(--secondary-color);
        }

        .attachment-badge {
            background-color: var(--light-gray);
            color: var(--secondary-color);
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
            font-weight: normal;
        }

        .attachment-icon {
            width: 20px;
            text-align: center;
            margin-right: 0.5rem;
            color: var(--primary-color);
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

        @media (max-width: 768px) {
            .announcements-header h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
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
                    <a href="applications.php" class="nav-link ">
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
                    <a href="announcements.php" class="nav-link active">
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

    <!-- Main Content Area -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="top-bar">
            <div class="top-bar bg-white p-3 mb-4 shadow-sm d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Announcements</h5>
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
        </div>

        <!-- Content Container -->
        <div class="content-container">
            <header class="announcements-header">
                <h1 class="display-5">Announcements</h1>
                <p class="lead">Stay updated with the latest OJT news and important notices</p>
            </header>
            
            <!-- Search and Filter Section -->
            <div class="search-container">
                <div class="row">
                    <div class="col-md-8">
                        <div class="input-group mb-3">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                            <input type="text" class="form-control" id="announcement-search" placeholder="Search announcements...">
                            <button class="btn btn-primary" id="search-btn">Search</button>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select class="form-select" id="priority-filter">
                            <option value="">All Announcements</option>
                            <option value="high">Pinned Announcements</option>
                            <option value="normal">Regular Announcements</option>
                        </select>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-md-6">
                        <input type="date" class="form-control" id="date-filter" placeholder="Filter by date">
                    </div>
                </div>
            </div>
            
            <!-- Announcements List -->
            <div id="announcements-container">
                <?php if (empty($announcements)): ?>
                    <div class="alert alert-info">
                        No announcements available at this time.
                    </div>
                <?php else: ?>
                    <?php foreach ($announcements as $announcement): ?>
                        <div class="announcement-card card mb-4 priority-<?php echo $announcement['is_pinned'] ? 'high' : 'normal'; ?>">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h3 class="card-title mb-0">
                                        <?php if ($announcement['is_pinned']): ?>
                                            <i class="fas fa-thumbtack text-danger me-2" title="Pinned Announcement"></i>
                                        <?php endif; ?>
                                        <?php echo htmlspecialchars($announcement['title']); ?>
                                    </h3>
                                    <span class="announcement-date">
                                        <i class="far fa-calendar-alt me-1"></i>
                                        <?php echo date('F j, Y', strtotime($announcement['date'])); ?>
                                    </span>
                                </div>
                                
                                <p class="announcement-author mb-3">
                                    <i class="fas fa-user-tie me-1"></i>
                                    Posted by: <?php echo htmlspecialchars($announcement['author']); ?>
                                </p>
                                
                                <p class="card-text mb-4"><?php echo nl2br(htmlspecialchars($announcement['content'])); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="no-results alert alert-info mt-4" style="display: none;">
                No announcements match your search criteria. Try adjusting your filters.
            </div>
            
            <!-- Pagination -->
            <nav aria-label="Announcements pagination">
                <ul class="pagination justify-content-center">
                    <li class="page-item disabled">
                        <a class="page-link" href="#" tabindex="-1" aria-disabled="true">Previous</a>
                    </li>
                    <li class="page-item active"><a class="page-link" href="#">1</a></li>
                    <li class="page-item"><a class="page-link" href="#">2</a></li>
                    <li class="page-item"><a class="page-link" href="#">3</a></li>
                    <li class="page-item">
                        <a class="page-link" href="#">Next</a>
                    </li>
                </ul>
            </nav>
        </div>
    </div>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Search and filter functionality
            const announcementSearch = document.getElementById('announcement-search');
            const priorityFilter = document.getElementById('priority-filter');
            const dateFilter = document.getElementById('date-filter');
            const hasAttachments = document.getElementById('has-attachments');
            const searchBtn = document.getElementById('search-btn');
            const noResults = document.querySelector('.no-results');
            
            // Combine all filter elements
            const filterElements = [announcementSearch, priorityFilter, dateFilter, hasAttachments, searchBtn];
            
            // Add event listeners to all filter elements
            filterElements.forEach(element => {
                element.addEventListener('change', filterAnnouncements);
                element.addEventListener('input', filterAnnouncements);
            });
            
            function filterAnnouncements() {
                const searchTerm = announcementSearch.value.toLowerCase();
                const priority = priorityFilter.value.toLowerCase();
                const date = dateFilter.value;
                const attachmentsOnly = hasAttachments.checked;
                
                let visibleAnnouncements = 0;
                
                document.querySelectorAll('.announcement-card').forEach(card => {
                    const title = card.querySelector('.card-title').textContent.toLowerCase();
                    const content = card.querySelector('.card-text').textContent.toLowerCase();
                    const cardPriority = card.classList.contains('priority-high') ? 'high' : 'normal';
                    const cardDate = card.querySelector('.announcement-date').textContent.toLowerCase();
                    const hasAttachment = card.querySelector('.fa-paperclip') !== null;
                    
                    // Check if announcement matches all filters
                    const searchMatch = searchTerm === '' || 
                                     title.includes(searchTerm) || 
                                     content.includes(searchTerm);
                    
                    const priorityMatch = priority === '' || cardPriority.includes(priority);
                    const dateMatch = date === '' || cardDate.includes(date);
                    const attachmentMatch = !attachmentsOnly || hasAttachment;
                    
                    if (searchMatch && priorityMatch && dateMatch && attachmentMatch) {
                        card.style.display = 'block';
                        visibleAnnouncements++;
                    } else {
                        card.style.display = 'none';
                    }
                });
                
                // Show no results message if needed
                if (visibleAnnouncements === 0) {
                    noResults.style.display = 'block';
                } else {
                    noResults.style.display = 'none';
                }
            }
            
            // Initialize filters
            filterAnnouncements();
        });
    </script>
</body>
</html>