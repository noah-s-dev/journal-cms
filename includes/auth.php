<?php
/**
 * Authentication Functions for Simple Journal with Mood Tracker
 * 
 * This file contains functions for user authentication, registration, and session management.
 */

/**
 * Register a new user
 * @param string $username
 * @param string $email
 * @param string $password
 * @param string $first_name
 * @param string $last_name
 * @return array
 */
function registerUser($username, $email, $password, $first_name, $last_name) {
    $db = getDatabase();
    
    // Validate input
    $errors = [];
    
    if (empty($username) || strlen($username) < 3) {
        $errors[] = "Username must be at least 3 characters long";
    }
    
    if (empty($email) || !validateEmail($email)) {
        $errors[] = "Please enter a valid email address";
    }
    
    if (empty($first_name)) {
        $errors[] = "First name is required";
    }
    
    if (empty($last_name)) {
        $errors[] = "Last name is required";
    }
    
    // Validate password
    $password_validation = validatePassword($password);
    if (!$password_validation['valid']) {
        $errors = array_merge($errors, $password_validation['errors']);
    }
    
    // Check if username already exists
    $existing_user = $db->query("SELECT id FROM users WHERE username = ?", [$username]);
    if ($existing_user) {
        $errors[] = "Username already exists";
    }
    
    // Check if email already exists
    $existing_email = $db->query("SELECT id FROM users WHERE email = ?", [$email]);
    if ($existing_email) {
        $errors[] = "Email address already registered";
    }
    
    if (!empty($errors)) {
        return [
            'success' => false,
            'errors' => $errors
        ];
    }
    
    // Hash password and create user
    $password_hash = hashPassword($password);
    
    try {
        $result = $db->query(
            "INSERT INTO users (username, email, password_hash, first_name, last_name) VALUES (?, ?, ?, ?, ?)",
            [$username, $email, $password_hash, $first_name, $last_name]
        );
        
        if ($result) {
            $user_id = $db->lastInsertId();
            return [
                'success' => true,
                'user_id' => $user_id,
                'message' => 'Account created successfully'
            ];
        } else {
            return [
                'success' => false,
                'errors' => ['Failed to create account. Please try again.']
            ];
        }
        
    } catch (Exception $e) {
        error_log("Registration error: " . $e->getMessage());
        return [
            'success' => false,
            'errors' => ['An error occurred during registration. Please try again.']
        ];
    }
}

/**
 * Authenticate user login
 * @param string $username_or_email
 * @param string $password
 * @return array
 */
function loginUser($username_or_email, $password) {
    $db = getDatabase();
    
    if (empty($username_or_email) || empty($password)) {
        return [
            'success' => false,
            'error' => 'Please enter both username/email and password'
        ];
    }
    
    // Find user by username or email
    $user = $db->query(
        "SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1",
        [$username_or_email, $username_or_email]
    );
    
    if (!$user) {
        return [
            'success' => false,
            'error' => 'Invalid username/email or password'
        ];
    }
    
    $user = $user[0];
    
    // Verify password
    if (!verifyPassword($password, $user['password_hash'])) {
        return [
            'success' => false,
            'error' => 'Invalid username/email or password'
        ];
    }
    
    // Update last login
    $db->query("UPDATE users SET last_login = NOW() WHERE id = ?", [$user['id']]);
    
    // Start session
    startUserSession($user['id']);
    
    return [
        'success' => true,
        'user' => $user,
        'message' => 'Login successful'
    ];
}

/**
 * Start user session
 * @param int $user_id
 */
function startUserSession($user_id) {
    // Regenerate session ID for security
    session_regenerate_id(true);
    
    $_SESSION['user_id'] = $user_id;
    $_SESSION['login_time'] = time();
    
    // Create session record in database
    $db = getDatabase();
    $session_id = session_id();
    $expires_at = date('Y-m-d H:i:s', time() + (24 * 60 * 60)); // 24 hours
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $db->query(
        "INSERT INTO user_sessions (id, user_id, expires_at, ip_address, user_agent) 
         VALUES (?, ?, ?, ?, ?) 
         ON DUPLICATE KEY UPDATE expires_at = ?, ip_address = ?, user_agent = ?, is_active = 1",
        [$session_id, $user_id, $expires_at, $ip_address, $user_agent, $expires_at, $ip_address, $user_agent]
    );
}

/**
 * Logout user
 */
function logoutUser() {
    $db = getDatabase();
    $session_id = session_id();
    
    // Deactivate session in database
    $db->query("UPDATE user_sessions SET is_active = 0 WHERE id = ?", [$session_id]);
    
    // Clear session data
    $_SESSION = [];
    
    // Destroy session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy session
    session_destroy();
}

/**
 * Check if current session is valid
 * @return bool
 */
function isValidSession() {
    if (!isLoggedIn()) {
        return false;
    }
    
    $db = getDatabase();
    $session_id = session_id();
    
    $session = $db->query(
        "SELECT * FROM user_sessions WHERE id = ? AND is_active = 1 AND expires_at > NOW()",
        [$session_id]
    );
    
    return !empty($session);
}

/**
 * Clean up expired sessions
 */
function cleanupExpiredSessions() {
    $db = getDatabase();
    $db->query("DELETE FROM user_sessions WHERE expires_at < NOW()");
}

/**
 * Get user by ID
 * @param int $user_id
 * @return array|null
 */
function getUserById($user_id) {
    $db = getDatabase();
    $result = $db->query(
        "SELECT id, username, email, first_name, last_name, created_at, last_login FROM users WHERE id = ? AND is_active = 1",
        [$user_id]
    );
    return $result ? $result[0] : null;
}

/**
 * Update user profile
 * @param int $user_id
 * @param string $first_name
 * @param string $last_name
 * @param string $email
 * @return array
 */
function updateUserProfile($user_id, $first_name, $last_name, $email) {
    $db = getDatabase();
    
    $errors = [];
    
    if (empty($first_name)) {
        $errors[] = "First name is required";
    }
    
    if (empty($last_name)) {
        $errors[] = "Last name is required";
    }
    
    if (empty($email) || !validateEmail($email)) {
        $errors[] = "Please enter a valid email address";
    }
    
    // Check if email is already used by another user
    $existing_email = $db->query("SELECT id FROM users WHERE email = ? AND id != ?", [$email, $user_id]);
    if ($existing_email) {
        $errors[] = "Email address is already in use";
    }
    
    if (!empty($errors)) {
        return [
            'success' => false,
            'errors' => $errors
        ];
    }
    
    try {
        $result = $db->query(
            "UPDATE users SET first_name = ?, last_name = ?, email = ?, updated_at = NOW() WHERE id = ?",
            [$first_name, $last_name, $email, $user_id]
        );
        
        return [
            'success' => true,
            'message' => 'Profile updated successfully'
        ];
        
    } catch (Exception $e) {
        error_log("Profile update error: " . $e->getMessage());
        return [
            'success' => false,
            'errors' => ['An error occurred while updating profile. Please try again.']
        ];
    }
}

/**
 * Change user password
 * @param int $user_id
 * @param string $current_password
 * @param string $new_password
 * @return array
 */
function changeUserPassword($user_id, $current_password, $new_password) {
    $db = getDatabase();
    
    // Get current user
    $user = $db->query("SELECT password_hash FROM users WHERE id = ?", [$user_id]);
    if (!$user) {
        return [
            'success' => false,
            'errors' => ['User not found']
        ];
    }
    
    $user = $user[0];
    
    // Verify current password
    if (!verifyPassword($current_password, $user['password_hash'])) {
        return [
            'success' => false,
            'errors' => ['Current password is incorrect']
        ];
    }
    
    // Validate new password
    $password_validation = validatePassword($new_password);
    if (!$password_validation['valid']) {
        return [
            'success' => false,
            'errors' => $password_validation['errors']
        ];
    }
    
    // Update password
    $new_password_hash = hashPassword($new_password);
    
    try {
        $result = $db->query(
            "UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?",
            [$new_password_hash, $user_id]
        );
        
        return [
            'success' => true,
            'message' => 'Password changed successfully'
        ];
        
    } catch (Exception $e) {
        error_log("Password change error: " . $e->getMessage());
        return [
            'success' => false,
            'errors' => ['An error occurred while changing password. Please try again.']
        ];
    }
}
?>

