<?php
require_once __DIR__ . '/../config/config.php';
secureSessionStart();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];
$errors = [];
$success = false;

// Get current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Get current profile data if exists
$profile_data = [
    'full_name' => '',
    'contact_number' => '',
    'address' => '',
    'course' => '',
    'year_level' => ''
];

$stmt = $pdo->prepare("SELECT * FROM student_profiles WHERE user_id = ?");
$stmt->execute([$user_id]);
$existing_profile = $stmt->fetch(PDO::FETCH_ASSOC);

if ($existing_profile) {
    $profile_data = array_merge($profile_data, $existing_profile);
}

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize input
    $required_fields = [
        'full_name' => 'Full Name',
        'contact_number' => 'Contact Number',
        'address' => 'Address',
        'course' => 'Course',
        'year_level' => 'Year Level'
    ];
    
    foreach ($required_fields as $field => $label) {
        if (empty($_POST[$field])) {
            $errors[$field] = "$label is required";
        } else {
            $profile_data[$field] = trim($_POST[$field]);
        }
    }
    
    // Additional validation
    if (!empty($_POST['contact_number']) && !preg_match('/^[0-9]{10,15}$/', $_POST['contact_number'])) {
        $errors['contact_number'] = "Invalid contact number format";
    }
    
    // If no errors, update profile
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Generate student ID if not exists (format: YEAR-COURSE-USERID)
            $student_id = date('Y') . '-' . substr($profile_data['course'], 0, 4) . '-' . $user_id;
            
            // Insert or update student_profiles table
           $stmt = $pdo->prepare("
                INSERT INTO student_profiles 
                (user_id, student_id, full_name, contact_number, address, 
                course, year_level, program)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                full_name = VALUES(full_name),
                contact_number = VALUES(contact_number),
                address = VALUES(address),
                course = VALUES(course),
                year_level = VALUES(year_level),
                program = VALUES(program)
            ");

            $stmt->execute([
                $user_id,
                $student_id,
                $profile_data['full_name'],
                $profile_data['contact_number'],
                $profile_data['address'],
                $profile_data['course'],
                $profile_data['year_level'],
                $profile_data['course'] // Using course as program
            ]);
            
            // Mark profile as complete in users table
            $stmt = $pdo->prepare("UPDATE users SET profile_complete = 1 WHERE id = ?");
            $stmt->execute([$user_id]);
            
            $pdo->commit();
            $success = true;
            
            // Update session data
            $_SESSION['name'] = $profile_data['full_name'];
            $_SESSION['profile_complete'] = true;
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors['database'] = "Error updating profile: " . $e->getMessage();
            error_log("Profile update error: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile | InternConnect</title>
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
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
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

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 2rem;
        }

        /* Profile Header */
        .profile-header {
            margin-bottom: 2rem;
            border-bottom: 1px solid var(--medium-gray);
            padding-bottom: 1rem;
        }

        /* Profile Card */
        .profile-card {
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 1.5rem;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .progress-circle {
            width: 100px;
            height: 100px;
            position: relative;
        }

        .progress-circle svg {
            width: 100%;
            height: 100%;
        }

        .progress-circle circle {
            fill: none;
            stroke-width: 8;
            stroke-linecap: round;
            transform: rotate(-90deg);
            transform-origin: 50% 50%;
        }

        .progress-bg {
            stroke: var(--light-gray);
        }

        .progress-fill {
            stroke: var(--primary-color);
            stroke-dasharray: 283;
            stroke-dashoffset: calc(283 - (283 * <?php echo ($profile['completed_hours'] / 60) * 100 ?>) / 100);
            transition: stroke-dashoffset 0.5s ease;
        }

        .progress-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-weight: bold;
            color: var(--secondary-color);
        }

        .skill-badge {
            background-color: #e3f2fd;
            color: #1565c0;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
            font-weight: normal;
        }

        .document-badge {
            background-color: var(--light-gray);
            color: var(--secondary-color);
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
        }

        .edit-icon {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(255,255,255,0.9);
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            cursor: pointer;
            opacity: 0;
            transition: opacity 0.2s;
        }

        .profile-section:hover .edit-icon {
            opacity: 1;
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .main-nav {
                width: 80px;
            }
        }

        @media (max-width: 768px) {
            .profile-avatar {
                width: 80px;
                height: 80px;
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
                    <a href="profile.php" class="nav-link active">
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
    
    
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="profile-card card">
                        <div class="card-header bg-primary text-white">
                            <h3 class="mb-0">Student Profile</h3>
                        </div>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success m-3">
                                <i class="fas fa-check-circle me-2"></i>
                                Profile updated successfully! You can now access all features.
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($errors['database'])): ?>
                            <div class="alert alert-danger m-3">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                <?php echo htmlspecialchars($errors['database']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="card-body">
                            <form method="POST" novalidate>
                                <div class="mb-3">
                                    <label for="full_name" class="form-label required-field">Full Name</label>
                                    <input type="text" class="form-control <?php echo isset($errors['full_name']) ? 'is-invalid' : ''; ?>" 
                                        id="full_name" name="full_name" 
                                        value="<?php echo htmlspecialchars($profile_data['full_name']); ?>">
                                    <?php if (isset($errors['full_name'])): ?>
                                        <div class="invalid-feedback">
                                            <?php echo htmlspecialchars($errors['full_name']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="contact_number" class="form-label required-field">Contact Number</label>
                                    <input type="tel" class="form-control <?php echo isset($errors['contact_number']) ? 'is-invalid' : ''; ?>" 
                                        id="contact_number" name="contact_number" 
                                        value="<?php echo htmlspecialchars($profile_data['contact_number']); ?>">
                                    <?php if (isset($errors['contact_number'])): ?>
                                        <div class="invalid-feedback">
                                            <?php echo htmlspecialchars($errors['contact_number']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="address" class="form-label required-field">Address</label>
                                    <textarea class="form-control <?php echo isset($errors['address']) ? 'is-invalid' : ''; ?>" 
                                            id="address" name="address" rows="3"><?php echo htmlspecialchars($profile_data['address']); ?></textarea>
                                    <?php if (isset($errors['address'])): ?>
                                        <div class="invalid-feedback">
                                            <?php echo htmlspecialchars($errors['address']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="course" class="form-label required-field">Course</label>
                                        <select class="form-select <?php echo isset($errors['course']) ? 'is-invalid' : ''; ?>" 
                                                id="course" name="course">
                                            <option value="">Select Course</option>
                                            <option value="BSIT" <?php echo ($profile_data['course'] === 'BSIT') ? 'selected' : ''; ?>>BS Information Technology</option>
                                            <option value="BSCS" <?php echo ($profile_data['course'] === 'BSCS') ? 'selected' : ''; ?>>BS Computer Science</option>
                                            <option value="BSIS" <?php echo ($profile_data['course'] === 'BSIS') ? 'selected' : ''; ?>>BS Information Systems</option>
                                        </select>
                                        <?php if (isset($errors['course'])): ?>
                                            <div class="invalid-feedback">
                                                <?php echo htmlspecialchars($errors['course']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="year_level" class="form-label required-field">Year Level</label>
                                        <select class="form-select <?php echo isset($errors['year_level']) ? 'is-invalid' : ''; ?>" 
                                                id="year_level" name="year_level">
                                            <option value="">Select Year Level</option>
                                            <option value="1" <?php echo ($profile_data['year_level'] === '1') ? 'selected' : ''; ?>>1st Year</option>
                                            <option value="2" <?php echo ($profile_data['year_level'] === '2') ? 'selected' : ''; ?>>2nd Year</option>
                                            <option value="3" <?php echo ($profile_data['year_level'] === '3') ? 'selected' : ''; ?>>3rd Year</option>
                                            <option value="4" <?php echo ($profile_data['year_level'] === '4') ? 'selected' : ''; ?>>4th Year</option>
                                        </select>
                                        <?php if (isset($errors['year_level'])): ?>
                                            <div class="invalid-feedback">
                                                <?php echo htmlspecialchars($errors['year_level']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Please complete your profile to access all features including document uploads.
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i> Save Profile
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>                                        
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Client-side validation if needed
        document.querySelector('form').addEventListener('submit', function(e) {
            let isValid = true;
            
            // Check required fields
            document.querySelectorAll('[required]').forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('is-invalid');
                    isValid = false;
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields');
            }
        });
    </script>
</body>
</html>