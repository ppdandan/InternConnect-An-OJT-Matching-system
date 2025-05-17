<?php
require_once __DIR__.'/../config/config.php';
secureSessionStart();

$pdo = getDBConnection();

$error = '';
$success = '';
$studentActive = 'active';
$coordinatorActive = '';
$mode = $_POST['mode'] ?? 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = $_POST['mode'] ?? 'login';

    if ($mode === 'login') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'student';

        if (empty($email) || empty($password)) {
            $error = "Email and password are required";
        } else {
            $stmt = $pdo->prepare("SELECT id, name, password, program, role FROM users WHERE email = ? AND role = ?");
            $stmt->execute([$email, $role]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
                $expiration = date("Y-m-d H:i:s", strtotime("+5 minutes"));

                $stmt = $pdo->prepare("UPDATE users SET otp_code = ?, otp_expiration = ? WHERE id = ?");
                $stmt->execute([$otp, $expiration, $user['id']]);

                $_SESSION['pending_user_id'] = $user['id'];
                $_SESSION['otp_sent'] = $otp;
                $_SESSION['pre_login_data'] = [
                    'name' => $user['name'],
                    'role' => $user['role'],
                    'email' => $email,
                    'program' => $user['program']
                ];

                header("Location: verify-otp.php");
                exit;
            } else {
                $error = "Invalid email or password";
            }
        }
    } elseif ($mode === 'register') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $role = $_POST['role'] ?? 'student';
        $program = $_POST['program'] ?? '';

        if (empty($name) || empty($email) || empty($password) || empty($confirm_password) || empty($program)) {
            $error = "All fields are required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match";
        } elseif (strlen($password) < 8) {
            $error = "Password must be at least 8 characters";
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);

            if ($stmt->fetch()) {
                $error = "Email already registered";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, program) VALUES (?, ?, ?, ?, ?)");

                if ($stmt->execute([$name, $email, $hashed_password, $role, $program])) {
                    $success = "Registration successful! Please login.";
                    $mode = 'login';
                    $_POST = [];
                } else {
                    $error = "Registration failed. Please try again.";
                }
            }
        }
    }


    if (isset($_POST['role']) && $_POST['role'] === 'coordinator') {
        $studentActive = '';
        $coordinatorActive = 'active';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>InternConnect - Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #f8f9fa;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
    }
    .auth-container {
      width: 100%;
      max-width: 500px;
      background: white;
      border-radius: 10px;
      box-shadow: 0 0 20px rgba(0,0,0,0.1);
      padding: 2rem;
    }
    .auth-header {
      text-align: center;
      margin-bottom: 2rem;
    }
    .auth-header img {
      max-width: 150px;
      margin-bottom: 1rem;
    }
    .role-tabs {
      display: flex;
      margin-bottom: 1.5rem;
      border-bottom: 1px solid #dee2e6;
    }
    .role-tab {
      flex: 1;
      text-align: center;
      padding: 0.75rem;
      cursor: pointer;
      border-bottom: 3px solid transparent;
    }
    .role-tab.active {
      border-bottom-color: #0d6efd;
      font-weight: 500;
    }
  </style>
</head>
<body>
  <div class="auth-container">
    <div class="auth-header">
      <img src="img/IC-logo1.png" alt="InternConnect Logo">
      <h2><?= $mode === 'register' ? 'Create Account' : 'Welcome Back' ?></h2>
      <p class="text-muted"><?= $mode === 'register' ? 'Register as ICSLIS student or coordinator' : 'Login to your account' ?></p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="role-tabs">
      <div class="role-tab <?= $studentActive ?>" onclick="setRole('student')">Student</div>
      <div class="role-tab <?= $coordinatorActive ?>" onclick="setRole('coordinator')">Coordinator</div>
    </div>

    <form method="POST">
      <input type="hidden" name="role" id="role-input" value="<?= $_POST['role'] ?? 'student' ?>">
      <input type="hidden" name="mode" id="mode-input" value="<?= $mode ?>">

      <?php if ($mode === 'register'): ?>
        <div class="mb-3">
          <label for="name" class="form-label">Full Name</label>
          <input type="text" class="form-control" id="name" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
        </div>
      <?php endif; ?>

      <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
      </div>

      <?php if ($mode === 'register'): ?>
        <div class="mb-3">
          <label for="program" class="form-label">Program</label>
          <select class="form-select" name="program" required>
            <option value="">Select Program</option>
            <option value="BSCS" <?= ($_POST['program'] ?? '') === 'BSCS' ? 'selected' : '' ?>>BSCS</option>
            <option value="BSIS" <?= ($_POST['program'] ?? '') === 'BSIS' ? 'selected' : '' ?>>BSIS</option>
            <option value="ACT" <?= ($_POST['program'] ?? '') === 'ACT' ? 'selected' : '' ?>>ACT</option>
            <option value="BSLIS" <?= ($_POST['program'] ?? '') === 'BSLIS' ? 'selected' : '' ?>>BSLIS</option>
          </select>
        </div>
      <?php endif; ?>

      <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input type="password" class="form-control" name="password" required>
      </div>

      <?php if ($mode === 'register'): ?>
        <div class="mb-3">
          <label for="confirm_password" class="form-label">Confirm Password</label>
          <input type="password" class="form-control" name="confirm_password" required>
        </div>
      <?php endif; ?>

      <?php if (isset($_SESSION['otp_sent'])): ?>
        <p class="text-muted">Debug OTP: <?= $_SESSION['otp_sent'] ?></p>
      <?php endif; ?>

      <button type="submit" name="<?= $mode ?>" class="btn btn-primary w-100">
        <?= $mode === 'register' ? 'Register' : 'Login' ?>
      </button>

      <div class="text-center mt-3">
        <button type="button" class="btn btn-link" onclick="toggleMode()">
          <?= $mode === 'register' ? 'Already have an account? Login' : "Don't have an account? Register" ?>
        </button>
      </div>
    </form>
  </div>

  <script>
    function setRole(role) {
      document.getElementById('role-input').value = role;
      document.querySelectorAll('.role-tab').forEach(tab => tab.classList.remove('active'));
      event.target.classList.add('active');
    }

    function toggleMode() {
      const modeInput = document.getElementById('mode-input');
      const currentMode = modeInput.value;
      modeInput.value = currentMode === 'register' ? 'login' : 'register';
      document.forms[0].submit();
    }
  </script>
</body>
</html>
