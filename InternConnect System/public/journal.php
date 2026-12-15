<?php
require_once __DIR__ . '/../config/config.php';
secureSessionStart();

// Redirect if not logged in or not a student
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit;
}

// Get database connection
$pdo = getDBConnection();

// Get current user data
$user_id = $_SESSION['user_id'];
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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        try {
            if ($_POST['action'] !== 'create') {
                $owner = $pdo->prepare('SELECT id FROM journal_entries WHERE id=? AND user_id=?');
                $owner->execute([$_POST['entry_id'] ?? 0,$user_id]);
                if (!$owner->fetchColumn()) { http_response_code(404); exit; }
            }
            if (in_array($_POST['action'],['create','update'],true)) {
                $hours = filter_var($_POST['hours'] ?? 0, FILTER_VALIDATE_FLOAT);
                $start = DateTimeImmutable::createFromFormat('!Y-m-d',$_POST['start_date'] ?? '');
                $end = DateTimeImmutable::createFromFormat('!Y-m-d',$_POST['end_date'] ?? '');
                if (!$start || !$end || $start>$end || $hours===false || $hours<0 ||
                    $hours>min(99999,24*($start->diff($end)->days+1)) ||
                    !in_array($_POST['status'] ?? '',['draft','submitted'],true)) {
                    $_SESSION['error_message'] = 'Check the entry dates, hours and status.';
                    header('Location: journal.php');
                    exit;
                }
            }
            switch ($_POST['action']) {
                case 'create':
                    $stmt = $pdo->prepare("
                        INSERT INTO journal_entries 
                        (user_id, title, start_date, end_date, content, hours, status, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, 'draft', NOW())
                    ");
                    $stmt->execute([
                        $user_id,
                        $_POST['title'],
                        $_POST['start_date'],
                        $_POST['end_date'],
                        $_POST['content'], $hours
                    ]);
                    $entry_id = $pdo->lastInsertId();
                    
                    // Handle file uploads
                    if (!empty($_FILES['attachments']['name'][0])) {
                        $upload_dir = __DIR__ . '/../uploads/journals/';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        
                        foreach ($_FILES['attachments']['tmp_name'] as $key => $tmp_name) {
                            $file_name = basename($_FILES['attachments']['name'][$key]);
                            $target_path = $upload_dir . $entry_id . '_' . $file_name;
                            
                            if (move_uploaded_file($tmp_name, $target_path)) {
                                $stmt = $pdo->prepare("
                                    INSERT INTO journal_attachments 
                                    (entry_id, file_name, file_path, uploaded_at) 
                                    VALUES (?, ?, ?, NOW())
                                ");
                                $stmt->execute([
                                    $entry_id,
                                    $file_name,
                                    'uploads/journals/' . $entry_id . '_' . $file_name
                                ]);
                            }
                        }
                    }
                    
                    if ($_POST['status'] === 'submitted') {
                        $stmt = $pdo->prepare("
                            UPDATE journal_entries 
                            SET status = 'submitted', submitted_at = NOW() 
                            WHERE id = ?
                        ");
                        $stmt->execute([$entry_id]);
                    }
                    
                    $_SESSION['success_message'] = "Journal entry saved successfully!";
                    break;
                    
                case 'update':
                    $stmt = $pdo->prepare("
                        UPDATE journal_entries 
                        SET title = ?, start_date = ?, end_date = ?, content = ?, hours = ?, submitted_at=IF(?='submitted',NOW(),NULL), status = ?
                        WHERE id = ? AND user_id = ?
                    ");
                    $stmt->execute([
                        $_POST['title'],
                        $_POST['start_date'],
                        $_POST['end_date'],
                        $_POST['content'], $hours, $_POST['status'],
                        $_POST['status'],
                        $_POST['entry_id'],
                        $user_id
                    ]);
                    
                    // Handle file uploads
                    if (!empty($_FILES['attachments']['name'][0])) {
                        $upload_dir = __DIR__ . '/../uploads/journals/';
                        
                        foreach ($_FILES['attachments']['tmp_name'] as $key => $tmp_name) {
                            $file_name = basename($_FILES['attachments']['name'][$key]);
                            $target_path = $upload_dir . $_POST['entry_id'] . '_' . $file_name;
                            
                            if (move_uploaded_file($tmp_name, $target_path)) {
                                $stmt = $pdo->prepare("
                                    INSERT INTO journal_attachments 
                                    (entry_id, file_name, file_path, uploaded_at) 
                                    VALUES (?, ?, ?, NOW())
                                ");
                                $stmt->execute([
                                    $_POST['entry_id'],
                                    $file_name,
                                    'uploads/journals/' . $_POST['entry_id'] . '_' . $file_name
                                ]);
                            }
                        }
                    }
                    
                    $_SESSION['success_message'] = "Journal entry updated successfully!";
                    break;
                    
                case 'delete':
                    // First delete attachments
                    $stmt = $pdo->prepare("SELECT file_path FROM journal_attachments WHERE entry_id = ?");
                    $stmt->execute([$_POST['entry_id']]);
                    $attachments = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($attachments as $attachment) {
                        $file_path = __DIR__ . '/../' . $attachment['file_path'];
                        if (file_exists($file_path)) {
                            unlink($file_path);
                        }
                    }
                    
                    // Then delete the entry
                    $stmt = $pdo->prepare("DELETE FROM journal_entries WHERE id = ? AND user_id = ?");
                    $stmt->execute([$_POST['entry_id'], $user_id]);
                    
                    $_SESSION['success_message'] = "Journal entry deleted successfully!";
                    break;
            }
            
            header("Location: journal.php");
            exit;
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Database error: " . $e->getMessage();
        }
    }
}

// Get journal entries for this user
$entries = [];
$stmt = $pdo->prepare("
    SELECT id, hours, title, start_date, end_date, content, status, created_at, submitted_at 
    FROM journal_entries 
    WHERE user_id = ? 
    ORDER BY COALESCE(submitted_at, created_at) DESC
");
$stmt->execute([$user_id]);
$entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get attachments for each entry
foreach ($entries as &$entry) {
    $stmt = $pdo->prepare("
        SELECT id, file_name, file_path 
        FROM journal_attachments 
        WHERE entry_id = ?
    ");
    $stmt->execute([$entry['id']]);
    $entry['attachments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
unset($entry); // Break the reference
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OJT Journal | InternConnect</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --light-gray: #f8f9fa;
            --medium-gray: #e9ecef;
            --dark-gray: #6c757d;
            --success-color: #28a745;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
        }

        .main-nav {
            width: 250px;
            background-color: var(--secondary-color);
            color: white;
            padding: 1rem 0;
            position: sticky;
            top: 0;
            height: 100vh;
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
        

        .main-content {
            flex: 1;
            padding: 2rem;
        }

        /* Journal Header */
        .journal-header {
            margin-bottom: 2rem;
            border-bottom: 1px solid var(--medium-gray);
            padding-bottom: 1rem;
        }

        /* Journal Card */
        .journal-card {
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 1.5rem;
            transition: transform 0.2s;
        }

        .journal-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .journal-card.submitted {
            border-left: 4px solid var(--success-color);
        }

        .journal-card.draft {
            border-left: 4px solid var(--primary-color);
        }

        /* Attachment Badges */
        .attachment-badge {
            background-color: var(--light-gray);
            color: var(--secondary-color);
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
        }

        /* Status Badges */
        .status-badge {
            font-size: 0.8rem;
            padding: 0.3rem 0.6rem;
            border-radius: 20px;
        }

        .status-submitted {
            background-color: var(--success-color);
            color: white;
        }

        .status-draft {
            background-color: var(--primary-color);
            color: white;
        }

        /* Editor Styles */
        #journalContent {
            min-height: 200px;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 10px;
        }

        /* Mobile Responsiveness */
        @media (max-width: 768px) {
            .main-nav {
                width: 70px;
            }
            .journal-header h1 {
                font-size: 1.8rem;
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
                    <a href="journal.php" class="nav-link active">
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
                    <a href="logout.php" class="nav-link logout-link">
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
                <h5 class="mb-0">OJT Journal</h5>
                <div class="dropdown">
                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i> <?php echo htmlspecialchars($user_name); ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                        <li><a class="dropdown-item" href="#">Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php">Logout</a></li>
                    </ul>
                </div>
            </div>

            <!-- Display messages -->
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['success_message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['success_message']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['error_message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['error_message']); ?>
            <?php endif; ?>

            <!-- Journal Header -->
            <div class="journal-header">
                <h1 class="display-5">My OJT Journal</h1>
                <p class="text-muted">Record your daily activities, reflections, and progress.</p>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newJournalModal">
                    <i class="fas fa-plus me-2"></i> New Entry
                </button>
            </div>

            <!-- Journal Entries List -->
            <div class="journal-entries">
                <?php if (empty($entries)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i> You haven't created any journal entries yet.
                    </div>
                <?php else: ?>
                    <?php foreach ($entries as $entry): ?>
                        <div class="journal-card <?php echo $entry['status'] === 'submitted' ? 'submitted' : 'draft'; ?> p-4 mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h3 class="h5 mb-0"><?php echo htmlspecialchars($entry['title']); ?></h3>
                                <span class="status-badge status-<?php echo $entry['status']; ?>">
                                    <?php echo ucfirst($entry['status']); ?>
                                </span>
                            </div>
                            <p class="text-muted mb-3">
                                <i class="far fa-calendar-alt me-1"></i> 
                                <?php 
                                    echo date('M j, Y', strtotime($entry['start_date'])); 
                                    echo ' - '; 
                                    echo date('M j, Y', strtotime($entry['end_date'])).' · '.$entry['hours'].' hours'; 
                                ?>
                            </p>
                            <div class="journal-content mb-3">
                                <?php echo nl2br(htmlspecialchars($entry['content'])); ?>
                            </div>
                            
                            <?php if (!empty($entry['attachments'])): ?>
                                <div class="attachments mb-3">
                                    <h6 class="h6"><i class="fas fa-paperclip me-1"></i> Attachments:</h6>
                                    <?php foreach ($entry['attachments'] as $attachment): ?>
                                        <a href="attachment.php?kind=journal&id=<?= (int)$attachment['id'] ?>" class="badge attachment-badge" target="_blank">
                                            <i class="fas fa-file-pdf me-1"></i> <?php echo htmlspecialchars($attachment['file_name']); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="d-flex justify-content-end">
                                <?php if ($entry['status'] === 'draft'): ?>
                                    <form method="post" style="display: inline;" class="me-2">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="entry_id" value="<?php echo $entry['id']; ?>">
                                        <input type="hidden" name="title" value="<?php echo htmlspecialchars($entry['title']); ?>">
                                        <input type="hidden" name="start_date" value="<?php echo $entry['start_date']; ?>">
                                        <input type="hidden" name="end_date" value="<?php echo $entry['end_date']; ?>">
                                        <input type="hidden" name="content" value="<?php echo htmlspecialchars($entry['content']); ?>">
                                        <input type="hidden" name="hours" value="<?= $entry['hours'] ?>"><input type="hidden" name="status" value="submitted">
                                        <button type="submit" class="btn btn-sm btn-primary">
                                            <i class="fas fa-check me-1"></i> Submit
                                        </button>
                                    </form>
                                <?php endif; ?>
                                
                                <button class="btn btn-sm btn-outline-secondary me-2" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editJournalModal"
                                        data-hours="<?= $entry['hours'] ?>" data-entry-id="<?php echo $entry['id']; ?>"
                                        data-title="<?php echo htmlspecialchars($entry['title']); ?>"
                                        data-start-date="<?php echo $entry['start_date']; ?>"
                                        data-end-date="<?php echo $entry['end_date']; ?>"
                                        data-content="<?php echo htmlspecialchars($entry['content']); ?>"
                                        data-status="<?php echo $entry['status']; ?>">
                                    <i class="fas fa-edit me-1"></i> Edit
                                </button>
                                
                                <form method="post" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this journal entry?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="entry_id" value="<?php echo $entry['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">
                                        <i class="fas fa-trash me-1"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <nav aria-label="Journal pagination">
                <ul class="pagination justify-content-center">
                    <li class="page-item disabled">
                        <a class="page-link" href="#" tabindex="-1">Previous</a>
                    </li>
                    <li class="page-item active"><a class="page-link" href="#">1</a></li>
                    <li class="page-item"><a class="page-link" href="#">2</a></li>
                    <li class="page-item">
                        <a class="page-link" href="#">Next</a>
                    </li>
                </ul>
            </nav>
        </div>
    </div>

    <!-- New Journal Entry Modal -->
    <div class="modal fade" id="newJournalModal" tabindex="-1" aria-labelledby="newJournalModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="newJournalModalLabel">New Journal Entry</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create">
                        <label>Hours worked<input type="number" name="hours" id="newHours" min="0" step="0.01" value="0" class="form-control" required></label>
                        <div class="mb-3">
                            <label for="journalTitle" class="form-label">Title</label>
                            <input type="text" class="form-control" id="journalTitle" name="title" placeholder="E.g., Week 1: Orientation" required>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="startDate" class="form-label">Start Date</label>
                                <input type="date" class="form-control" id="startDate" name="start_date" required>
                            </div>
                            <div class="col-md-6">
                                <label for="endDate" class="form-label">End Date</label>
                                <input type="date" class="form-control" id="endDate" name="end_date" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="journalContent" class="form-label">Content</label>
                            <textarea class="form-control" id="journalContent" name="content" rows="10" required></textarea>
                            <small class="text-muted">Minimum 500 words required for submission.</small>
                        </div>
                        <div class="mb-3">
                            <label for="journalAttachments" class="form-label">Attachments (Optional)</label>
                            <input type="file" class="form-control" id="journalAttachments" name="attachments[]" multiple>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" name="status" value="draft">
                            <i class="fas fa-save me-1"></i> Save as Draft
                        </button>
                        <button type="submit" class="btn btn-success" name="status" value="submitted">
                            <i class="fas fa-check me-1"></i> Submit Journal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Journal Entry Modal -->
    <div class="modal fade" id="editJournalModal" tabindex="-1" aria-labelledby="editJournalModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editJournalModalLabel">Edit Journal Entry</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <label>Hours worked<input type="number" name="hours" id="editHours" min="0" step="0.01" value="0" class="form-control" required></label>
                        <input type="hidden" name="entry_id" id="editEntryId">
                        <div class="mb-3">
                            <label for="editJournalTitle" class="form-label">Title</label>
                            <input type="text" class="form-control" id="editJournalTitle" name="title" required>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="editStartDate" class="form-label">Start Date</label>
                                <input type="date" class="form-control" id="editStartDate" name="start_date" required>
                            </div>
                            <div class="col-md-6">
                                <label for="editEndDate" class="form-label">End Date</label>
                                <input type="date" class="form-control" id="editEndDate" name="end_date" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="editJournalContent" class="form-label">Content</label>
                            <textarea class="form-control" id="editJournalContent" name="content" rows="10" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="editJournalAttachments" class="form-label">Add More Attachments (Optional)</label>
                            <input type="file" class="form-control" id="editJournalAttachments" name="attachments[]" multiple>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" name="status" value="draft">
                            <i class="fas fa-save me-1"></i> Save as Draft
                        </button>
                        <button type="submit" class="btn btn-success" name="status" value="submitted">
                            <i class="fas fa-check me-1"></i> Submit Journal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize edit modal with data
            var editModal = document.getElementById('editJournalModal');
            editModal.addEventListener('show.bs.modal', function(event) {
                var button = event.relatedTarget;
                document.getElementById('editHours').value = button.dataset.hours;
                var entryId = button.getAttribute('data-entry-id');
                var title = button.getAttribute('data-title');
                var startDate = button.getAttribute('data-start-date');
                var endDate = button.getAttribute('data-end-date');
                var content = button.getAttribute('data-content');
                var status = button.getAttribute('data-status');
                
                document.getElementById('editEntryId').value = entryId;
                document.getElementById('editJournalTitle').value = title;
                document.getElementById('editStartDate').value = startDate;
                document.getElementById('editEndDate').value = endDate;
                document.getElementById('editJournalContent').value = content;
            });
            
            // Word count validation
            document.getElementById('journalContent').addEventListener('input', function() {
                var wordCount = this.value.trim().split(/\s+/).length;
                if (wordCount < 500) {
                    this.setCustomValidity(`Minimum 500 words required. Current: ${wordCount}`);
                } else {
                    this.setCustomValidity('');
                }
            });
            
            document.getElementById('editJournalContent').addEventListener('input', function() {
                var wordCount = this.value.trim().split(/\s+/).length;
                if (wordCount < 500) {
                    this.setCustomValidity(`Minimum 500 words required. Current: ${wordCount}`);
                } else {
                    this.setCustomValidity('');
                }
            });
        });
    </script>
</body>
</html>
