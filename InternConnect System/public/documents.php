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

if (!isset($_SESSION['profile_complete']) || !$_SESSION['profile_complete']) {
    $_SESSION['redirect_message'] = "Please complete your profile first";
    header("Location: profile.php");
    exit;
}

// Handle file uploads
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $upload_dir = __DIR__ . '/../uploads/documents/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    // Process resume upload
    if (isset($_FILES['resume'])) {
        $resume = handleDocumentUpload('resume', $upload_dir, $user_id, 'resume');
        if ($resume) {
            $_SESSION['success'] = "Resume uploaded successfully";
        }
    }

    // Process portfolio upload
    if (isset($_FILES['portfolio'])) {
        $portfolio = handleDocumentUpload('portfolio', $upload_dir, $user_id, 'portfolio');
        if ($portfolio) {
            $_SESSION['success'] = isset($_SESSION['success']) 
                ? $_SESSION['success'] . " and portfolio uploaded successfully" 
                : "Portfolio uploaded successfully";
        }
    }
}

// Get current documents
$documents = [];
$stmt = $pdo->prepare("SELECT * FROM documents WHERE student_id = ?");
$stmt->execute([$user_id]);
$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Function to handle document upload
function handleDocumentUpload($field, $upload_dir, $user_id, $type) {
    global $pdo;
    
    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error'] = "Error uploading file";
        return false;
    }

    // Validate file type
    $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    if (!in_array($_FILES[$field]['type'], $allowed_types)) {
        $_SESSION['error'] = "Only PDF and Word documents are allowed";
        return false;
    }

    // Validate file size (5MB max)
    if ($_FILES[$field]['size'] > 5242880) {
        $_SESSION['error'] = "File size must be less than 5MB";
        return false;
    }

    // Generate unique filename
    $ext = pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION);
    $filename = "{$type}_{$user_id}_" . time() . ".$ext";
    $target_path = $upload_dir . $filename;

    if (move_uploaded_file($_FILES[$field]['tmp_name'], $target_path)) {
        // Check if document already exists
        $stmt = $pdo->prepare("SELECT id FROM documents WHERE student_id = ? AND document_type = ?");
        $stmt->execute([$user_id, $type]);
        
        if ($stmt->fetch()) {
            // Update existing record
            $stmt = $pdo->prepare("UPDATE documents SET file_path = ?, upload_date = NOW() WHERE student_id = ? AND document_type = ?");
        } else {
            // Insert new record
            $stmt = $pdo->prepare("INSERT INTO documents (student_id, document_type, file_path) VALUES (?, ?, ?)");
        }
        
        return $stmt->execute([$filename, $user_id, $type]);
    }
    
    $_SESSION['error'] = "Error saving file";
    return false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Documents | InternConnect</title>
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
            margin: 0;
            padding: 0;
        }

        .main-container {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        .main-nav {
            width: 280px;
            background: linear-gradient(180deg, #2c3e50 0%, #1a252f 100%);
            color: white;
            position: sticky;
            top: 0;
            height: 100vh;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            overflow-y: auto;
        }

        .main-content {
            flex: 1;
            padding: 0;
            overflow-x: hidden;
            width: calc(100% - 280px);
        }

        .content-container {
            padding: 20px;
            max-width: 100%;
            margin: 0;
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

        .document-card {
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-color);
        }
        
        .document-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .document-icon {
            font-size: 2.5rem;
            color: var(--primary-color);
        }
        
        .upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .upload-area:hover {
            border-color: var(--primary-color);
            background-color: rgba(52, 152, 219, 0.05);
        }
        .dashboard-card {
            margin-bottom: 20px;
            border-radius: 8px;
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .card-header {
            background-color: white;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            font-weight: 600;
            padding: 1rem 1.5rem;
        }

        .card-body {
            padding: 1.5rem;
        }

        .top-bar {
            width: 100%;
            position: sticky;
            top: 0;
            z-index: 1000;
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
                    <a href="documents.php" class="nav-link active">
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
                <h5 class="mb-0">My Documents</h5>
                <div class="dropdown">
                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i> <?php echo htmlspecialchars($user_name); ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                        <li><a class="dropdown-item" href="#">Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="login.php">Logout</a></li>
                    </ul>
                </div>
            </div>

            <!-- Success/Error Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Upload Section -->
            <div class="dashboard-card card mb-4">
                <div class="card-header">
                    <i class="fas fa-cloud-upload-alt me-2 text-primary"></i> Upload Documents
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="row">
                            <!-- Resume Upload -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Resume (PDF or Word)</label>
                                <div class="upload-area p-4" onclick="document.getElementById('resume').click()">
                                    <i class="fas fa-file-alt document-icon mb-3"></i>
                                    <p class="mb-2">Drag & drop your resume here or click to browse</p>
                                    <small class="text-muted">Max file size: 5MB</small>
                                    <input type="file" id="resume" name="resume" accept=".pdf,.doc,.docx" class="d-none" onchange="previewFile(this, 'resume-preview')">
                                </div>
                                <div id="resume-preview" class="mt-2"></div>
                            </div>
                            
                            <!-- Portfolio Upload -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Portfolio (PDF or Word)</label>
                                <div class="upload-area p-4" onclick="document.getElementById('portfolio').click()">
                                    <i class="fas fa-briefcase document-icon mb-3"></i>
                                    <p class="mb-2">Drag & drop your portfolio here or click to browse</p>
                                    <small class="text-muted">Max file size: 5MB</small>
                                    <input type="file" id="portfolio" name="portfolio" accept=".pdf,.doc,.docx" class="d-none" onchange="previewFile(this, 'portfolio-preview')">
                                </div>
                                <div id="portfolio-preview" class="mt-2"></div>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload me-2"></i> Upload Documents
                        </button>
                    </form>
                </div>
            </div>

            <!-- Current Documents -->
            <div class="dashboard-card card">
                <div class="card-header">
                    <i class="fas fa-folder-open me-2 text-primary"></i> My Submitted Documents
                </div>
                <div class="card-body">
                    <?php if (count($documents) > 0): ?>
                        <div class="row">
                            <?php foreach ($documents as $doc): ?>
                                <div class="col-md-6 mb-3">
                                    <div class="document-card card p-3">
                                        <div class="d-flex align-items-center">
                                            <div class="me-3">
                                                <i class="<?= $doc['document_type'] === 'resume' ? 'fas fa-file-alt' : 'fas fa-briefcase' ?> document-icon"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h5 class="h6 mb-1 text-capitalize"><?= htmlspecialchars($doc['document_type']) ?></h5>
                                                <p class="small text-muted mb-1">
                                                    Uploaded: <?= date('M j, Y', strtotime($doc['upload_date'])) ?>
                                                </p>
                                                <span class="badge bg-light text-dark">
                                                    <i class="fas fa-file me-1"></i>
                                                    <?= pathinfo($doc['file_path'], PATHINFO_EXTENSION) ?>
                                                </span>
                                            </div>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <li>
                                                        <a class="dropdown-item" href="download.php?file=<?= urlencode($doc['file_path']) ?>&type=<?= $doc['document_type'] ?>" download>
                                                            <i class="fas fa-download me-2"></i> Download
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item" href="view.php?file=<?= urlencode($doc['file_path']) ?>" target="_blank">
                                                            <i class="fas fa-eye me-2"></i> View
                                                        </a>
                                                    </li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <a class="dropdown-item text-danger" href="delete_document.php?id=<?= $doc['id'] ?>" onclick="return confirm('Are you sure you want to delete this document?')">
                                                            <i class="fas fa-trash me-2"></i> Delete
                                                        </a>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-folder-open fa-2x text-muted mb-3"></i>
                            <p class="text-muted">You haven't uploaded any documents yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // File preview and drag-drop functionality
        function previewFile(input, previewId) {
            const preview = document.getElementById(previewId);
            const file = input.files[0];
            
            if (file) {
                preview.innerHTML = `
                    <div class="alert alert-info p-2">
                        <i class="fas fa-file me-2"></i>
                        ${file.name} (${(file.size/1024/1024).toFixed(2)}MB)
                    </div>
                `;
            }
        }

        // Drag and drop functionality
        document.addEventListener('DOMContentLoaded', function() {
            const uploadAreas = document.querySelectorAll('.upload-area');
            
            uploadAreas.forEach(area => {
                area.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    area.style.borderColor = 'var(--primary-color)';
                    area.style.backgroundColor = 'rgba(52, 152, 219, 0.1)';
                });
                
                area.addEventListener('dragleave', () => {
                    area.style.borderColor = '#dee2e6';
                    area.style.backgroundColor = '';
                });
                
                area.addEventListener('drop', (e) => {
                    e.preventDefault();
                    area.style.borderColor = '#dee2e6';
                    area.style.backgroundColor = '';
                    
                    const input = area.nextElementSibling;
                    input.files = e.dataTransfer.files;
                    
                    // Trigger change event
                    const event = new Event('change');
                    input.dispatchEvent(event);
                });
            });
        });
    </script>
</body>
</html>