<?php
require_once __DIR__ . '/../config/config.php';
secureSessionStart();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get current user info
$user_stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch(PDO::FETCH_ASSOC);
$user_name = $user ? $user['name'] : 'Student';

// Initialize filters
$specialization = $_GET['specialization'] ?? '';
$location = $_GET['location'] ?? '';
$required_skill = $_GET['required_skill'] ?? '';
$slot_available = isset($_GET['slot_available']) ? 1 : 0;
$bookmarked = isset($_GET['bookmarked']) ? 1 : 0;

// Main query with slot tracking
$query = "SELECT c.*,
          COALESCE(SUM(CASE WHEN s.available = 1 THEN s.total_slots ELSE 0 END), 0) AS available_slots,
          COALESCE(SUM(s.total_slots), 0) AS total_slots,
          (SELECT COUNT(*) FROM bookmarks WHERE company_id = c.id AND user_id = :user_id) AS is_bookmarked
          FROM companies c
          LEFT JOIN internship_slots s ON c.id = s.company_id
          WHERE c.status = 'active'";

$params = [':user_id' => $user_id];

// Add filters
if (!empty($specialization)) {
    $query .= " AND c.specialization = :specialization";
    $params[':specialization'] = $specialization;
}

if (!empty($location)) {
    $query .= " AND c.location LIKE :location";
    $params[':location'] = "%$location%";
}

if (!empty($required_skill)) {
    $query .= " AND EXISTS (
        SELECT 1 FROM company_skills cs 
        WHERE cs.company_id = c.id 
        AND cs.skill_name LIKE :skill
    )";
    $params[':skill'] = "%$required_skill%";
}

if ($bookmarked) {
    $query .= " AND EXISTS (
        SELECT 1 FROM bookmarks 
        WHERE company_id = c.id 
        AND user_id = :bookmark_user_id
    )";
    $params[':bookmark_user_id'] = $user_id;
}

// Always group by company ID
$query .= " GROUP BY c.id";

// Add HAVING clause only if filtering by available slots
if ($slot_available) {
    $query .= " HAVING available_slots > 0";
}

// Final ordering
$query .= " ORDER BY c.name";

// Execute query
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$companies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle bookmark actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $company_id = $_POST['company_id'] ?? null;
    
    if ($company_id) {
        if ($_POST['action'] === 'bookmark') {
            $check = $pdo->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND company_id = ?");
            $check->execute([$user_id, $company_id]);
            
            if (!$check->fetch()) {
                $stmt = $pdo->prepare("INSERT INTO bookmarks (user_id, company_id, created_at) VALUES (?, ?, NOW())");
                $stmt->execute([$user_id, $company_id]);
            }
        } elseif ($_POST['action'] === 'unbookmark') {
            $stmt = $pdo->prepare("DELETE FROM bookmarks WHERE user_id = ? AND company_id = ?");
            $stmt->execute([$user_id, $company_id]);
        }
        
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
            exit;
        }
        
        header("Location: company.php");
        exit;
    }
}
$specializations = $pdo->query("
    SELECT DISTINCT specialization 
    FROM companies 
    WHERE specialization IS NOT NULL 
    AND specialization != ''
    AND status = 'active'
    ORDER BY specialization
")->fetchAll(PDO::FETCH_COLUMN);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Directory | InternConnect</title>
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
            overflow-x: hidden;
        }

        .company-card {
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-color);
            margin-bottom: 20px;
        }
        
        .company-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .company-logo {
            width: 80px;
            height: 80px;
            object-fit: contain;
            border: 1px solid #eee;
            border-radius: 4px;
            padding: 5px;
            background: white;
        }
        
        .slot-indicator {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 5px;
        }
        
        .slot-available {
            background-color: #28a745;
        }
        
        .slot-full {
            background-color: #dc3545;
        }
        
        .filter-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .skill-badge {
            background-color: #e3f2fd;
            color: #1565c0;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
            font-weight: normal;
        }

        .main-nav {
            width: 280px;
            min-width: 280px;
            background: linear-gradient(180deg, #2c3e50 0%, #1a252f 100%);
            color: white;
            padding: 0;
            position: sticky;
            top: 0;
            height: 100vh;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            overflow-y: auto;
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .main-content {
            flex: 1;
            min-width: 0; /* Prevent flex item from overflowing */
            overflow-x: hidden;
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

        .bookmark-btn {
            position: absolute;
            top: 15px;
            right: 15px;
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #adb5bd;
            transition: all 0.2s;
            z-index: 1;
        }
        
        .bookmark-btn:hover {
            color: #ffc107;
        }
        
        .bookmark-btn.bookmarked {
            color: #ffc107;
        }
        
        .company-card {
            position: relative;
        }
        
        .filter-tags {
            margin-bottom: 15px;
        }
        
        .filter-tag {
            display: inline-flex;
            align-items: center;
            background-color: #e9ecef;
            padding: 3px 10px;
            border-radius: 20px;
            margin-right: 8px;
            margin-bottom: 8px;
            font-size: 0.85rem;
        }
        
        .filter-tag .close {
            margin-left: 5px;
            font-size: 1rem;
        }

        /* Mobile responsiveness */
        @media (max-width: 992px) {
            .main-nav {
                width: 70px;
                min-width: 70px;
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
            .d-flex {
                flex-direction: column;
            }
            
            .main-nav {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .nav-menu {
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .nav-item {
                margin: 0.15rem;
            }
            
            .nav-link {
                padding: 0.5rem;
            }
            
            .main-content {
                padding-top: 20px;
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
                    <a href="std_dashboard.php" class="nav-link">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="company.php" class="nav-link active">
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
                        <i class="fas fa-file-alt"></i>
                        <span>Documents</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="journal.php" class="nav-link">
                        <i class="fas fa-journal-whills"></i>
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
            <!-- Top Bar -->
            <div class="top-bar bg-white p-3 mb-4 shadow-sm d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Company Directory</h5>
                <div class="dropdown">
                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i> <?php echo htmlspecialchars($user_name); ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="login.php">Logout</a></li>
                    </ul>
                </div>
            </div>

        <div class="container-fluid">
            <div class="row">
                <!-- Filters Column -->
                <div class="col-lg-3">
                    <div class="filter-card">
                        <h5 class="mb-3"><i class="fas fa-filter me-2"></i>Filters</h5>
                        
                        <form method="GET" action="company.php">
                            <div class="mb-3">
                                <label class="form-label">Specialization</label>
                                <select class="form-select" name="specialization">
                                    <option value="">All Specializations</option>
                                    <?php foreach ($specializations as $spec): ?>
                                        <option value="<?= htmlspecialchars($spec) ?>" 
                                            <?= $specialization === $spec ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($spec) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Location</label>
                                <select class="form-select" name="location">
                                    <option value="">All Locations</option>
                                    <?php foreach ($locations as $loc): ?>
                                        <option value="<?php echo htmlspecialchars($loc); ?>" <?php echo $location === $loc ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($loc); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Required Skill</label>
                                <input type="text" class="form-control" name="required_skill" 
                                    value="<?php echo htmlspecialchars($required_skill); ?>" 
                                    placeholder="e.g. PHP, Graphic Design">
                            </div>
                            
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="slot_available" 
                                    name="slot_available" <?php echo $slot_available ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="slot_available">Show only companies with available slots</label>
                            </div>
                            
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="bookmarked" 
                                    name="bookmarked" <?php echo $bookmarked ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="bookmarked">Show only bookmarked companies</label>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100 mb-2">
                                <i class="fas fa-search me-1"></i> Apply Filters
                            </button>
                            <a href="company.php" class="btn btn-outline-secondary w-100">
                                <i class="fas fa-times me-1"></i> Reset
                            </a>
                        </form>
                    </div>
                </div>
            
            <div class="col-lg-9">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h2>Verified Companies</h2>
                            <div class="text-muted">
                                Showing <?= count($companies) ?> companies
                            </div>
                        </div>

                        <?php if (empty($companies)): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                No companies found matching your criteria.
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($companies as $company): ?>
                                    <div class="col-md-6 mb-4">
                                        <div class="company-card card h-100">
                                            <!-- Bookmark Button -->
                                            <form method="post" class="bookmark-form">
                                                <input type="hidden" name="company_id" value="<?= $company['id'] ?>">
                                                <input type="hidden" name="action" value="<?= $company['is_bookmarked'] ? 'unbookmark' : 'bookmark' ?>">
                                                <button type="submit" class="bookmark-btn <?= $company['is_bookmarked'] ? 'bookmarked' : '' ?>">
                                                    <i class="fas fa-bookmark"></i>
                                                </button>
                                            </form>
                                            
                                            <div class="card-body">
                                                <div class="d-flex align-items-start">
                                                    <div class="d-flex align-items-start">
                                                    <?php
                                                    $baseDir = '/assets/company_logos/'; // Adjust if needed
                                                    $logoFile = !empty($company['logo']) ? $company['logo'] : 'assets/company_logos/default-company.png';
                                                    $logoPath = $baseDir . $logoFile;
                                                    ?>
                                                    
                                                    <img src="<?= $logoPath ?>"
                                                        alt="<?= htmlspecialchars($company['name']) ?>"
                                                        class="company-logo me-3"
                                                        onerror="this.src='<?= $baseDir ?>'assets/company_logos/default-company.png'">
                                                    </div>
                                                    <div>
                                                        <h4 class="h5 mb-1"><?= htmlspecialchars($company['name']) ?></h4>
                                                        <p class="text-muted mb-2">
                                                            <i class="fas fa-map-marker-alt me-1"></i>
                                                            <?= htmlspecialchars($company['location'] ?? 'Location not specified') ?>
                                                        </p>
                                                        <div class="mb-2">
                                                            <strong>Specialization:</strong> 
                                                            <?= htmlspecialchars($company['specialization'] ?? 'Not specified') ?>
                                                        </div>
                                                        <div class="slots-info mb-2">
                                                            <?php if ($company['total_slots'] > 0): ?>
                                                                <span class="badge slot-badge <?= $company['available_slots'] > 0 ? 'bg-success' : 'bg-secondary' ?>">
                                                                    <?php if ($company['available_slots'] > 0): ?>
                                                                        <?= $company['available_slots'] ?> of <?= $company['total_slots'] ?> slots available
                                                                    <?php else: ?>
                                                                        All positions filled
                                                                    <?php endif; ?>
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="badge slot-badge bg-warning">No positions listed</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <?php if (!empty($company['description'])): ?>
                                                    <div class="mt-3">
                                                        <p><?= htmlspecialchars(substr($company['description'], 0, 150)) ?><?= strlen($company['description']) > 150 ? '...' : '' ?></p>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="card-footer bg-transparent">
                                                <div class="d-flex justify-content-between">
                                                    <a href="company_detail.php?id=<?= $company['id'] ?>" 
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye me-1"></i> View Details
                                                    </a>
                                                    <?php if ($company['available_slots'] > 0): ?>
                                                        <a href="apply.php?company_id=<?= $company['id'] ?>" 
                                                           class="btn btn-sm btn-primary">
                                                            <i class="fas fa-edit me-1"></i> Apply Now
                                                        </a>
                                                    <?php else: ?>
                                                        <button class="btn btn-sm btn-secondary" disabled>
                                                            <i class="fas fa-times me-1"></i> No Openings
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
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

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
                            // Toggle bookmark state visually
                            bookmarkBtn.classList.toggle('bookmarked');
                            
                            // Update the action for next click
                            const actionInput = this.querySelector('input[name="action"]');
                            actionInput.value = actionInput.value === 'bookmark' ? 'unbookmark' : 'bookmark';
                        }
                    })
                    .catch(error => console.error('Error:', error));
                });
            });
        });

        // Helper function to remove a filter from URL
        function removeFilterFromUrl(filterName) {
            const url = new URL(window.location.href);
            url.searchParams.delete(filterName);
            return url.toString();
        }
    </script>
</body>
</html>

<?php
// Helper function to generate URLs without specific filters
function remove_filter_from_url($filter_name) {
    $params = $_GET;
    unset($params[$filter_name]);
    return 'company.php?' . http_build_query($params);
}
?>