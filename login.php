<?php

/**
 * Login Page for Simple Journal with Mood Tracker
 */

session_start();

// Include required files
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error_message = '';
$success_message = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_or_email = sanitizeInput($_POST['username_or_email'] ?? '');
    $password = $_POST['password'] ?? '';

    $login_result = loginUser($username_or_email, $password);

    if ($login_result['success']) {
        setFlashMessage($login_result['message'], 'success');
        redirect('dashboard.php');
    } else {
        $error_message = $login_result['error'];
    }
}

// Get flash message if any
$flash = getFlashMessage();
if ($flash) {
    if ($flash['type'] === 'success') {
        $success_message = $flash['message'];
    } else {
        $error_message = $flash['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Journal CMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1>Welcome Back</h1>
                <p>Sign in to your journal</p>
            </div>

            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <?php echo e($error_message); ?>
                </div>
            <?php endif; ?>

            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <?php echo e($success_message); ?>
                </div>
            <?php endif; ?>

            <form method="post" class="auth-form">
                <div class="form-group">
                    <label for="username_or_email">Username or Email</label>
                    <input
                        type="text"
                        id="username_or_email"
                        name="username_or_email"
                        value="<?php echo e($_POST['username_or_email'] ?? ''); ?>"
                        required
                        autofocus
                        placeholder="Enter your username or email">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        placeholder="Enter your password">
                </div>

                <button type="submit" class="btn btn-primary btn-full">Sign In</button>
            </form>

            <div class="auth-footer">
                <p>Don't have an account? <a href="register.php">Create one here</a></p>
            </div>

        </div>
        <!-- Copyright Footer -->
        <div style="text-align: center; margin-top: 20px;">
            <div>
                <span>© 2025 . </span>
                <span class="text- ">Developed by </span>
                <a href="https://rivertheme.com" style="font-weight: 700;" class="text-decoration-none" target="_blank" rel="noopener">RiverTheme</a>
            </div>
        </div>
    </div>



    <script src="assets/js/main.js"></script>
</body>

</html>