<?php
require_once __DIR__.'/../config/config.php';
secureSessionStart();

// Debug: Check what's in session
error_log("Session at start: " . print_r($_SESSION, true));

$pdo = getDBConnection();
$error = '';

// If no pending user, redirect to login
if (!isset($_SESSION['pending_user_id']) || !isset($_SESSION['otp_sent'])) {
    error_log("No pending user or OTP in session - redirecting to login");
    header("Location: login.php");
    exit;
}

// Handle OTP verification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enteredOtp = trim($_POST['otp'] ?? '');

    $stmt = $pdo->prepare("SELECT id, name, email, role, program, otp_code, otp_expiration FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['pending_user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $error = "User not found.";
    } elseif ($enteredOtp !== $user['otp_code']) {
        $error = "Invalid OTP code.";
    } elseif (strtotime($user['otp_expiration']) < time()) {
        $error = "OTP expired. Please login again.";
    } else {
        // OTP valid - log user in
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['role'] = $user['role']; 
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_program'] = $user['program'];

        // Debug: Check session before redirect
        error_log("Session before redirect: " . print_r($_SESSION, true));

        // Clear OTP fields in database
        $stmt = $pdo->prepare("UPDATE users SET otp_code = NULL, otp_expiration = NULL WHERE id = ?");
        $stmt->execute([$user['id']]);

        // Clean up temporary session variables
        unset($_SESSION['pending_user_id'], $_SESSION['otp_sent'], $_SESSION['pre_login_data']);

        // Right before the redirect in verify-otp.php
        error_log("OTP Verification Successful - Session Data:");
        error_log(print_r($_SESSION, true));
        error_log("Attempting redirect to: " . ($user['role'] === 'student' ? 'std_dashboard.php' : 'coordinator-dashboard.php'));

        // Debug: Verify redirect URL
        $redirectUrl = ($user['role'] === 'student') ? 'std_dashboard.php' : 'coordinator-dashboard.php';
        error_log("Attempting redirect to: " . $redirectUrl);

        // Redirect based on role
        header("Location: " . $redirectUrl);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Verify OTP</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #f1f1f1;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
    }
    .otp-container {
      background: white;
      padding: 2rem;
      border-radius: 10px;
      box-shadow: 0 0 15px rgba(0,0,0,0.1);
      width: 100%;
      max-width: 400px;
    }
  </style>
</head>
<body>
  <div class="otp-container">
    <h4 class="mb-3">OTP Verification</h4>
    <p class="text-muted">An OTP has been sent to your registered email.</p>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="mb-3">
        <label for="otp" class="form-label">Enter OTP</label>
        <input type="text" class="form-control" id="otp" name="otp" required maxlength="6">
      </div>
      <button type="submit" class="btn btn-primary w-100">Verify</button>

      <p class="text-muted mt-3 text-center">Check your OTP: <strong><?= $_SESSION['otp_sent'] ?></strong></p>
    </form>
  </div>
</body>
</html>