<?php
require_once __DIR__ . '/../config/config.php';
secureSessionStart();

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Get database connection
$pdo = getDBConnection();

// Get current user data
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'student'; // 'coordinator' or 'student'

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

// Initialize variables
$resources = [];
$error_message = '';
$success_message = '';

// Get all resources based on user role
$resources_query = "
    SELECT * FROM resources 
    WHERE access_level IN ('all', ?) OR ?='coordinator'
    ORDER BY created_at DESC
";

$stmt = $pdo->prepare($resources_query);
$stmt->execute([$role,$role]);
$resources = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submissions (for coordinators)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'coordinator') {
    $action = $_POST['action'] ?? '';
    if (in_array($action,['add_resource','update_resource'],true)) {
        $editing = $action === 'update_resource';
        try {
            $title = trim($_POST['title']);
            $description = trim($_POST['description']);
            $access_level = $_POST['access_level'];
            
            // Validate input
            if (empty($title) || empty($description)) {
                throw new Exception("Title and description are required.");
            }
            
            if ($editing && empty($_FILES['resource_file']['name'])) {
                $pdo->prepare('UPDATE resources SET title=?,description=?,access_level=? WHERE id=?')
                    ->execute([$title,$description,$access_level,$_POST['resource_id']]);
                header('Location: resources.php');
                exit;
            }
            // Handle file upload
            if (empty($_FILES['resource_file']['name'])) {
                throw new Exception("Please select a file to upload.");
            }
            
            $file_name = $_FILES['resource_file']['name'];
            $file_tmp = $_FILES['resource_file']['tmp_name'];
            $file_type = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            // Validate file type against enum values
            $allowed_types = ['docx', 'pdf', 'xlsx', 'pptx'];
            if (!in_array($file_type, $allowed_types)) {
                throw new Exception("Only PDF, Word (docx), Excel (xlsx), and PowerPoint (pptx) files are allowed.");
            }
            
            // Create upload directory if it doesn't exist
            $upload_dir = __DIR__ . '/../uploads/resources/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Generate unique filename
            $unique_name = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9\.]/', '_', $file_name);
            $target_path = $upload_dir . $unique_name;
            
            if (!move_uploaded_file($file_tmp, $target_path)) {
                throw new Exception("Failed to upload file. Please try again.");
            }
            
            $values = [$title,$description,'uploads/resources/'.$unique_name,$file_type,$access_level];
            if ($editing) {
                $values[] = $_POST['resource_id'];
                $sql = 'UPDATE resources SET title=?, description=?, file_path=?, file_type=?, access_level=? WHERE id=?';
            } else {
                $sql = 'INSERT INTO resources (title,description,file_path,file_type,access_level) VALUES (?,?,?,?,?)';
            }
            $pdo->prepare($sql)->execute($values);
            $_SESSION['success_message'] = 'Resource saved.';
            header("Location: resources.php");
            exit;
            
        } catch (Exception $e) {
            $_SESSION['error_message'] = $e->getMessage();
            header("Location: resources.php");
            exit;
        }
    }
    
    // Handle resource deletion
    if (isset($_POST['delete_resource'])) {
        try {
            $resource_id = $_POST['resource_id'];
            
            // Get file path
            $stmt = $pdo->prepare("SELECT file_path FROM resources WHERE id = ?");
            $stmt->execute([$resource_id]);
            $resource = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($resource) {
                // Delete physical file
                $file_path = __DIR__ . '/../' . $resource['file_path'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
                
                // Delete from database
                $stmt = $pdo->prepare("DELETE FROM resources WHERE id = ?");
                $stmt->execute([$resource_id]);
                
                $_SESSION['success_message'] = "Resource deleted successfully!";
                header("Location: resources.php");
                exit;
            }
        } catch (Exception $e) {
            $_SESSION['error_message'] = "Error deleting resource: " . $e->getMessage();
            header("Location: resources.php");
            exit;
        }
    }
}

// Display messages
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resources | InternConnect</title>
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
            --coordinator-color: #8e44ad;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
        }

        /* Main Navigation - matches other modules */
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

        /* Main Content - matches other modules */
        .main-content {
            flex: 1;
            padding: 2rem;
        }

        /* Dashboard Header */
        .dashboard-header {
            margin-bottom: 2rem;
        }

        /* Dashboard Card - matches other modules */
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

        /* Resource-specific styles */
        .resource-card {
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            height: 100%;
            margin-bottom: 1.5rem;
        }

        .resource-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .file-icon {
            font-size: 2rem;
            margin-bottom: 1rem;
        }

        .pdf-icon {
            color: #e74c3c;
        }

        .word-icon {
            color: #2b579a;
        }

        .excel-icon {
            color: #217346;
        }

        .powerpoint-icon {
            color: #d24726;
        }

        .other-icon {
            color: var(--dark-gray);
        }

        .coordinator-only {
            position: relative;
            border-left: 4px solid var(--coordinator-color);
        }

        .coordinator-only-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: var(--coordinator-color);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: bold;
        }

        .resource-type-badge {
            background-color: var(--light-gray);
            color: var(--secondary-color);
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
        }

        /* Status Badges - matches other modules */
        .status-badge {
            font-size: 0.75rem;
            padding: 0.3rem 0.6rem;
            border-radius: 20px;
            font-weight: 500;
        }

        /* Mobile responsiveness - matches other modules */
        @media (max-width: 992px) {
            .main-nav {
                width: 80px;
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
            .dashboard-header h1 {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar Navigation - matches other modules -->
        <nav class="main-nav">
            <div class="nav-header text-center py-3">
                <img src="img/IC-logo.png" alt="InternConnect Logo" width="80%">
            </div>
            <ul class="nav-menu px-3">
                <?php if ($role === 'coordinator'): ?>
                <li><a class="nav-link" href="coordinator-dashboard.php">Dashboard</a></li>
                <li><a class="nav-link active" href="resources.php">Resources</a></li>
                <?php else: ?>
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
                    <a href="resources.php" class="nav-link active">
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
                <?php endif; ?>
                <li class="nav-item mt-3">
                    <a href="logout.php" class="nav-link logout-link">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar - matches other modules -->
            <div class="top-bar bg-white p-3 mb-4 shadow-sm d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Resource Hub</h5>
                <div class="dropdown">
                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i> <?php echo htmlspecialchars($user_name); ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?= $role === 'coordinator' ? 'coordinator-profile.php' : 'profile.php' ?>">Profile</a></li>
                        <li><a class="dropdown-item" href="#">Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php">Logout</a></li>
                    </ul>
                </div>
            </div>

            <!-- Display messages - matches other modules -->
            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($success_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Resource Header -->
            <div class="dashboard-header">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h1 class="display-5 mb-2">Resource Hub</h1>
                        <p class="text-muted">Essential tools and guides for your internship journey</p>
                    </div>
                    <?php if ($role === 'coordinator'): ?>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addResourceModal">
                        <i class="fas fa-plus me-2"></i> Add Resource
                    </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Resource Filter -->
            <div class="dashboard-card card mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="resourceSearch" class="form-label">Search Resources</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" class="form-control" id="resourceSearch" placeholder="Search by title or description...">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label for="resourceTypeFilter" class="form-label">Filter by Type</label>
                            <select class="form-select" id="resourceTypeFilter">
                                <option value="all">All Types</option>
                                <option value="pdf">PDF Documents</option>
                                <option value="docx">Word Documents</option>
                                <option value="xlsx">Excel Files</option>
                                <option value="pptx">PowerPoint Files</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Resource Content -->
            <div class="row" id="resourcesContainer">
                <?php if (empty($resources)): ?>
                    <div class="col-12">
                        <div class="alert alert-info">
                            No resources available yet.
                            <?php if ($role === 'coordinator'): ?>
                            Click "Add Resource" to get started.
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($resources as $resource): ?>
                        <div class="col-md-6 col-lg-4 resource-item" 
                             data-type="<?php echo htmlspecialchars($resource['file_type']); ?>"
                             data-search="<?php echo htmlspecialchars(strtolower($resource['title'] . ' ' . $resource['description'])); ?>">
                            <div class="resource-card card h-100 <?php echo $resource['access_level'] === 'coordinator' ? 'coordinator-only' : ''; ?>">
                                <div class="card-body">
                                    <?php if ($resource['access_level'] === 'coordinator'): ?>
                                        <span class="coordinator-only-badge">Coordinator Only</span>
                                    <?php endif; ?>
                                    
                                    <div class="text-center mb-3">
                                        <?php 
                                        $icon_class = 'file-icon ';
                                        switch ($resource['file_type']) {
                                            case 'pdf':
                                                $icon_class .= 'pdf-icon';
                                                break;
                                            case 'docx':
                                                $icon_class .= 'word-icon';
                                                break;
                                            case 'xlsx':
                                                $icon_class .= 'excel-icon';
                                                break;
                                            case 'pptx':
                                                $icon_class .= 'powerpoint-icon';
                                                break;
                                            default:
                                                $icon_class .= 'other-icon';
                                        }
                                        ?>
                                        <i class="fas fa-file-<?php echo $resource['file_type'] === 'pdf' ? 'pdf' : 'word'; ?> <?php echo $icon_class; ?>"></i>
                                        <span class="badge resource-type-badge">
                                            <?php echo strtoupper($resource['file_type']); ?>
                                        </span>
                                    </div>
                                    
                                    <h5 class="card-title"><?php echo htmlspecialchars($resource['title']); ?></h5>
                                    <p class="card-text text-muted"><?php echo htmlspecialchars($resource['description']); ?></p>
                                </div>
                                <div class="card-footer bg-transparent">
                                    <a href="attachment.php?kind=resource&id=<?= (int)$resource['id'] ?>" class="btn btn-outline-primary w-100 mb-2" download>
                                        <i class="fas fa-download me-2"></i> Download
                                    </a>
                                    <?php if ($role === 'coordinator'): ?>
                                        <div class="d-flex justify-content-between">
                                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" 
                                                    data-bs-target="#editResourceModal" 
                                                    data-id="<?php echo $resource['id']; ?>"
                                                    data-title="<?php echo htmlspecialchars($resource['title']); ?>"
                                                    data-description="<?php echo htmlspecialchars($resource['description']); ?>"
                                                    data-access-level="<?php echo $resource['access_level']; ?>">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <form method="post" class="d-inline">
                                                <input type="hidden" name="resource_id" value="<?php echo $resource['id']; ?>">
                                                <button type="submit" name="delete_resource" class="btn btn-sm btn-outline-danger" 
                                                        onclick="return confirm('Are you sure you want to delete this resource?')">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="no-results alert alert-info mt-4" style="display: none;">
                No resources match your search criteria. Try adjusting your filters.
            </div>
        </div>
    </div>

    <!-- Add Resource Modal (for coordinators) -->
    <?php if ($role === 'coordinator'): ?>
    <div class="modal fade" id="addResourceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Resource</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_resource">
                        
                        <div class="mb-3">
                            <label class="form-label">Title *</label>
                            <input type="text" class="form-control" name="title" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description *</label>
                            <textarea class="form-control" name="description" rows="3" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Access Level *</label>
                                <select class="form-select" name="access_level" required>
                                    <option value="all">All Users</option>
                                    <option value="student">Students Only</option>
                                    <option value="coordinator">Coordinators Only</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Resource File *</label>
                                <input type="file" class="form-control" name="resource_file" 
                                       accept=".pdf,.docx,.xlsx,.pptx" required>
                                <small class="text-muted">Allowed types: PDF, Word (DOCX), Excel (XLSX), PowerPoint (PPTX)</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Resource</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Resource Modal (for coordinators) -->
    <div class="modal fade" id="editResourceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Resource</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_resource">
                        <input type="hidden" name="resource_id" id="editResourceId">
                        
                        <div class="mb-3">
                            <label class="form-label">Title *</label>
                            <input type="text" class="form-control" name="title" id="editResourceTitle" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description *</label>
                            <textarea class="form-control" name="description" id="editResourceDescription" rows="3" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Access Level *</label>
                                <select class="form-select" name="access_level" id="editResourceAccessLevel" required>
                                    <option value="all">All Users</option>
                                    <option value="student">Students Only</option>
                                    <option value="coordinator">Coordinators Only</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Replace File (Optional)</label>
                                <input type="file" class="form-control" name="resource_file" 
                                       accept=".pdf,.docx,.xlsx,.pptx">
                                <small class="text-muted">Leave blank to keep current file</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Resource</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize edit modal
            var editResourceModal = document.getElementById('editResourceModal');
            if (editResourceModal) {
                editResourceModal.addEventListener('show.bs.modal', function(event) {
                    var button = event.relatedTarget;
                    var resourceId = button.getAttribute('data-id');
                    var title = button.getAttribute('data-title');
                    var description = button.getAttribute('data-description');
                    var accessLevel = button.getAttribute('data-access-level');
                    
                    document.getElementById('editResourceId').value = resourceId;
                    document.getElementById('editResourceTitle').value = title;
                    document.getElementById('editResourceDescription').value = description;
                    document.getElementById('editResourceAccessLevel').value = accessLevel;
                });
            }
            
            // Resource filtering functionality
            const resourceSearch = document.getElementById('resourceSearch');
            const resourceTypeFilter = document.getElementById('resourceTypeFilter');
            const resourceItems = document.querySelectorAll('.resource-item');
            const noResultsMessage = document.querySelector('.no-results');
            
            function filterResources() {
                const searchTerm = resourceSearch.value.toLowerCase();
                const typeFilter = resourceTypeFilter.value;
                
                let visibleItems = 0;
                
                resourceItems.forEach(item => {
                    const itemType = item.getAttribute('data-type');
                    const itemSearch = item.getAttribute('data-search');
                    
                    const matchesSearch = searchTerm === '' || itemSearch.includes(searchTerm);
                    const matchesType = typeFilter === 'all' || itemType === typeFilter;
                    
                    if (matchesSearch && matchesType) {
                        item.style.display = 'block';
                        visibleItems++;
                    } else {
                        item.style.display = 'none';
                    }
                });
                
                // Show/hide no results message
                if (visibleItems === 0) {
                    noResultsMessage.style.display = 'block';
                } else {
                    noResultsMessage.style.display = 'none';
                }
            }
            
            // Add event listeners for filtering
            resourceSearch.addEventListener('input', filterResources);
            resourceTypeFilter.addEventListener('change', filterResources);
            
            // Initialize filters
            filterResources();
        });
    </script>
</body>
</html>
