<?php
require_once __DIR__ . '/../config/config.php';
secureSessionStart();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'coordinator') {
    header("Location: login.php");
    exit;
}

$pdo = getDBConnection();
$_SESSION['company_token'] ??= bin2hex(random_bytes(24));

function saveListing(PDO $pdo, int $company) {
    $pdo->prepare("UPDATE companies SET location=?,deadline=? WHERE id=?")
        ->execute([trim($_POST['location'] ?? ''),($_POST['deadline'] ?? '') ?: null,$company]);
    $pdo->prepare('DELETE FROM company_skills WHERE company_id=?')->execute([$company]);
    $save = $pdo->prepare('INSERT IGNORE INTO company_skills(company_id,skill_name) VALUES (?,?)');
    foreach (array_filter(array_map('trim',explode(',',$_POST['skills'] ?? ''))) as $skill) {
        $save->execute([$company,substr($skill,0,120)]);
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_company'])) {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO companies 
            (name, industry, description, slots_available, contact_email, status) 
            VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_POST['name'],
            $_POST['industry'],
            $_POST['description'],
            $_POST['slots_available'],
            $_POST['contact_email'],
            $_POST['status'] ?? 'active'
        ]);
        $companyId = $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO positions(company_id,title,description) VALUES (?,?,?)")
            ->execute([$companyId, $_POST['industry'].' internship', $_POST['description']]);
        saveListing($pdo,$companyId);
        $pdo->commit();
    } elseif (isset($_POST['update_company'])) {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("UPDATE companies SET 
            name=?, industry=?, description=?, slots_available=?, 
            contact_email=?, status=? 
            WHERE id=?");
        $stmt->execute([
            $_POST['name'],
            $_POST['industry'],
            $_POST['description'],
            $_POST['slots_available'],
            $_POST['contact_email'],
            $_POST['status'],
            $_POST['company_id']
        ]);
        saveListing($pdo,(int)$_POST['company_id']);
        $pdo->prepare('UPDATE positions SET title=?,description=? WHERE company_id=? AND title LIKE ?')
            ->execute([$_POST['industry'].' internship',$_POST['description'],$_POST['company_id'],'% internship']);
        $pdo->commit();
    } elseif (isset($_POST['deactivate']) && hash_equals($_SESSION['company_token'],$_POST['token'] ?? '')) {
        $pdo->prepare("UPDATE companies SET status='inactive' WHERE id=?")->execute([$_POST['deactivate']]);
    }
    header('Location: coordinator-company.php',true,303);
    exit;
}

// Fetch all companies
$companies = $pdo->query("SELECT c.*,(SELECT GROUP_CONCAT(skill_name) FROM company_skills WHERE company_id=c.id) AS skills FROM companies c")->fetchAll(PDO::FETCH_ASSOC);

// Get user data for sidebar
$user = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
$user->execute([$_SESSION['user_id']]);
$userData = $user->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Companies | InternConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --purple: #6f42c1;
            --light-purple: #e2d9f3;
        }
        body {
            display: flex;
            min-height: 100vh;
            background-color: #f8f9fa;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        /* Sidebar Styles */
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

        /* Main Content Styles */
        .main-content {
            flex: 1;
            padding: 20px;
            background-color: #f8f9fa;
        }

        .header {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        .company-card {
            border-left: 4px solid var(--purple);
            transition: transform 0.2s;
            height: 100%;
        }

        .company-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .btn-purple, .bg-purple {
            background-color: var(--purple);
            color: white;
            border: none;
        }

        .btn-purple:hover {
            background-color: #5a32a3;
            color: white;
        }

        .btn-outline-purple {
            color: var(--purple);
            border-color: var(--purple);
        }

        .btn-outline-purple:hover {
            background-color: var(--purple);
            color: white;
        }

        .text-purple {
            color: var(--purple) !important;
        }

        .badge-available {
            background-color: #28a745;
        }

        .badge-full {
            background-color: #dc3545;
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
                    <a href="coordinator-company.php" class="nav-link active">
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
                    <a href="logout.php" class="nav-link logout-link">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <div class="d-flex justify-content-between align-items-center">
                    <h1 class="text-purple mb-0"><i class="bi bi-building me-2"></i>Manage Companies</h1>
                    <button class="btn btn-purple" data-bs-toggle="modal" data-bs-target="#addCompanyModal">
                        <i class="bi bi-plus-lg me-1"></i> Add Company
                    </button>
                </div>
            </div>

            <!-- Company List -->
            <div class="row g-4">
                <?php foreach ($companies as $company): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card company-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h5 class="card-title"><?= htmlspecialchars($company['name']) ?></h5>
                                    <span class="badge bg-secondary mb-2"><?= htmlspecialchars($company['industry']) ?></span>
                                    <span class="badge <?= $company['slots_available'] > 0 ? 'badge-available' : 'badge-full' ?>">
                                        Slots: <?= htmlspecialchars($company['slots_available']) ?>
                                    </span>
                                </div>
                                <div class="action-btns">
                                    <button class="btn btn-sm btn-outline-purple edit-btn" 
                                            data-id="<?= $company['id'] ?>"
                                            data-name="<?= htmlspecialchars($company['name']) ?>"
                                            data-location="<?= htmlspecialchars($company['location'] ?? '') ?>"
                                            data-deadline="<?= htmlspecialchars($company['deadline'] ?? '') ?>"
                                            data-skills="<?= htmlspecialchars($company['skills'] ?? '') ?>"
                                            data-industry="<?= htmlspecialchars($company['industry']) ?>"
                                            data-description="<?= htmlspecialchars($company['description']) ?>"
                                            data-slots="<?= htmlspecialchars($company['slots_available']) ?>"
                                            data-email="<?= htmlspecialchars($company['contact_email']) ?>"
                                            data-status="<?= htmlspecialchars($company['status']) ?>">
                                        Edit
                                    </button>
                                    <?php if ($company['status']==='active'): ?>
                                    <form method="post" onsubmit="return confirm('Deactivate this listing?')">
                                        <input type="hidden" name="token" value="<?= $_SESSION['company_token'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" name="deactivate" value="<?= $company['id'] ?>">Deactivate</button>
                                    </form>
                                    <?php else: ?><span class="badge bg-secondary">Inactive</span><?php endif; ?>
                                </div>
                            </div>
                            <p class="card-text mt-2"><?= htmlspecialchars($company['description']) ?></p>
                            <div class="contact-info mt-3">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-envelope me-2"></i>
                                    <small><?= htmlspecialchars($company['contact_email']) ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Add Company Modal -->
            <div class="modal fade" id="addCompanyModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="POST">
                            <div class="px-3 pt-2">
                                <label>Location <input class="form-control" name="location" maxlength="200"></label>
                                <label>Apply by <input class="form-control" name="deadline" type="date"></label>
                                <label>Skills, separated by commas <input class="form-control" name="skills"></label>
                            </div>
                            <div class="modal-header bg-purple text-white">
                                <h5 class="modal-title">Add New Company</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">Company Name*</label>
                                    <input type="text" class="form-control" name="name" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Industry*</label>
                                    <input type="text" class="form-control" name="industry" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea class="form-control" name="description" rows="3"></textarea>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Available Slots*</label>
                                        <input type="number" class="form-control" name="slots_available" min="0" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Status</label>
                                        <select class="form-select" name="status">
                                            <option value="active">Active</option>
                                            <option value="inactive">Inactive</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Contact Email*</label>
                                    <input type="email" class="form-control" name="contact_email" required>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" name="add_company" class="btn btn-purple">Add Company</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Edit Company Modal -->
            <div class="modal fade" id="editCompanyModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="POST">
                            <div class="px-3 pt-2">
                                <label>Location <input class="form-control" name="location" maxlength="200"></label>
                                <label>Apply by <input class="form-control" name="deadline" type="date"></label>
                                <label>Skills, separated by commas <input class="form-control" name="skills"></label>
                            </div>
                            <input type="hidden" name="company_id" id="editCompanyId">
                            <div class="modal-header bg-purple text-white">
                                <h5 class="modal-title">Edit Company</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">Company Name*</label>
                                    <input type="text" class="form-control" name="name" id="editCompanyName" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Industry*</label>
                                    <input type="text" class="form-control" name="industry" id="editCompanyIndustry" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea class="form-control" name="description" id="editCompanyDescription" rows="3"></textarea>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Available Slots*</label>
                                        <input type="number" class="form-control" name="slots_available" id="editCompanySlots" min="0" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Status</label>
                                        <select class="form-select" name="status" id="editCompanyStatus">
                                            <option value="active">Active</option>
                                            <option value="inactive">Inactive</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Contact Email*</label>
                                    <input type="email" class="form-control" name="contact_email" id="editCompanyEmail" required>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" name="update_company" class="btn btn-purple">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Handle edit button clicks
        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const modal = new bootstrap.Modal(document.getElementById('editCompanyModal'));
                document.getElementById('editCompanyId').value = btn.dataset.id;
                document.getElementById('editCompanyName').value = btn.dataset.name;
                document.getElementById('editCompanyIndustry').value = btn.dataset.industry;
                document.getElementById('editCompanyDescription').value = btn.dataset.description;
                document.getElementById('editCompanySlots').value = btn.dataset.slots;
                document.getElementById('editCompanyEmail').value = btn.dataset.email;
                document.getElementById('editCompanyStatus').value = btn.dataset.status;
                for (const field of ['location','deadline','skills']) {
                    document.querySelector('#editCompanyModal [name='+field+']').value = btn.dataset[field];
                }
                modal.show();
            });
        });
    </script>
</body>
</html>
