<?php
/**
 * Utility Functions for Simple Journal with Mood Tracker
 * 
 * This file contains common functions used throughout the application.
 */

/**
 * Sanitize input data
 * @param string $data
 * @return string
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Validate email address
 * @param string $email
 * @return bool
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate password strength
 * @param string $password
 * @return array
 */
function validatePassword($password) {
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long";
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number";
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

/**
 * Hash password securely
 * @param string $password
 * @return string
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify password against hash
 * @param string $password
 * @param string $hash
 * @return bool
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generate secure random token
 * @param int $length
 * @return string
 */
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Format date for display
 * @param string $date
 * @param string $format
 * @return string
 */
function formatDate($date, $format = 'F j, Y') {
    return date($format, strtotime($date));
}

/**
 * Format date for input fields
 * @param string $date
 * @return string
 */
function formatDateForInput($date) {
    return date('Y-m-d', strtotime($date));
}

/**
 * Get time ago string
 * @param string $datetime
 * @return string
 */
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    if ($time < 31536000) return floor($time/2592000) . ' months ago';
    
    return floor($time/31536000) . ' years ago';
}

/**
 * Truncate text to specified length
 * @param string $text
 * @param int $length
 * @param string $suffix
 * @return string
 */
function truncateText($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    
    return substr($text, 0, $length) . $suffix;
}

/**
 * Count words in text
 * @param string $text
 * @return int
 */
function countWords($text) {
    return str_word_count(strip_tags($text));
}

/**
 * Escape HTML output
 * @param string $text
 * @return string
 */
function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to URL
 * @param string $url
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user ID
 * @return int|null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user data
 * @return array|null
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $db = getDatabase();
    $result = $db->query(
        "SELECT id, username, email, first_name, last_name, created_at, last_login FROM users WHERE id = ?",
        [getCurrentUserId()]
    );
    
    return $result ? $result[0] : null;
}

/**
 * Require login (redirect if not logged in)
 * @param string $redirect_url
 */
function requireLogin($redirect_url = 'login.php') {
    if (!isLoggedIn()) {
        redirect($redirect_url);
    }
}

/**
 * Set flash message
 * @param string $message
 * @param string $type
 */
function setFlashMessage($message, $type = 'info') {
    $_SESSION['flash_message'] = [
        'message' => $message,
        'type' => $type
    ];
}

/**
 * Get and clear flash message
 * @return array|null
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

/**
 * Display flash message HTML
 * @return string
 */
function displayFlashMessage() {
    $flash = getFlashMessage();
    if (!$flash) {
        return '';
    }
    
    $type = $flash['type'];
    $message = e($flash['message']);
    
    return "<div class='alert alert-{$type}'>{$message}</div>";
}

/**
 * Get all moods
 * @return array
 */
function getAllMoods() {
    $db = getDatabase();
    return $db->query("SELECT * FROM moods ORDER BY sort_order ASC");
}

/**
 * Get mood by ID
 * @param int $mood_id
 * @return array|null
 */
function getMoodById($mood_id) {
    $db = getDatabase();
    $result = $db->query("SELECT * FROM moods WHERE id = ?", [$mood_id]);
    return $result ? $result[0] : null;
}

/**
 * Get journal entries for user
 * @param int $user_id
 * @param int $limit
 * @param int $offset
 * @param string $search
 * @param int $mood_filter
 * @param string $date_from
 * @param string $date_to
 * @return array
 */
function getJournalEntries($user_id, $limit = 10, $offset = 0, $search = '', $mood_filter = null, $date_from = '', $date_to = '') {
    $db = getDatabase();
    
    $where_conditions = ["je.user_id = ?"];
    $params = [$user_id];
    
    // Search in title and content
    if (!empty($search)) {
        $where_conditions[] = "(je.title LIKE ? OR je.content LIKE ? OR je.tags LIKE ?)";
        $search_term = "%{$search}%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
    }
    
    // Filter by mood
    if ($mood_filter) {
        $where_conditions[] = "je.mood_id = ?";
        $params[] = $mood_filter;
    }
    
    // Date range filter
    if (!empty($date_from)) {
        $where_conditions[] = "je.entry_date >= ?";
        $params[] = $date_from;
    }
    
    if (!empty($date_to)) {
        $where_conditions[] = "je.entry_date <= ?";
        $params[] = $date_to;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    $query = "
        SELECT je.*, m.name as mood_name, m.color_code, m.emoji
        FROM journal_entries je
        LEFT JOIN moods m ON je.mood_id = m.id
        WHERE {$where_clause}
        ORDER BY je.entry_date DESC, je.created_at DESC
        LIMIT ? OFFSET ?
    ";
    
    $params[] = $limit;
    $params[] = $offset;
    
    return $db->query($query, $params);
}

/**
 * Get journal entry by ID
 * @param int $entry_id
 * @param int $user_id
 * @return array|null
 */
function getJournalEntryById($entry_id, $user_id) {
    $db = getDatabase();
    $result = $db->query(
        "SELECT je.*, m.name as mood_name, m.color_code, m.emoji 
         FROM journal_entries je 
         LEFT JOIN moods m ON je.mood_id = m.id 
         WHERE je.id = ? AND je.user_id = ?",
        [$entry_id, $user_id]
    );
    return $result ? $result[0] : null;
}

/**
 * Get mood statistics for user
 * @param int $user_id
 * @param string $period (week, month, year, all)
 * @return array
 */
function getMoodStatistics($user_id, $period = 'month') {
    $db = getDatabase();
    
    $date_condition = '';
    $params = [$user_id];
    
    switch ($period) {
        case 'week':
            $date_condition = 'AND je.entry_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)';
            break;
        case 'month':
            $date_condition = 'AND je.entry_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)';
            break;
        case 'year':
            $date_condition = 'AND je.entry_date >= DATE_SUB(CURDATE(), INTERVAL 365 DAY)';
            break;
    }
    
    $query = "
        SELECT m.name, m.color_code, m.emoji, COUNT(je.id) as count
        FROM moods m
        LEFT JOIN journal_entries je ON m.id = je.mood_id AND je.user_id = ? {$date_condition}
        GROUP BY m.id
        ORDER BY count DESC, m.sort_order ASC
    ";
    
    return $db->query($query, $params);
}

/**
 * Get writing streak for user
 * @param int $user_id
 * @return int
 */
function getWritingStreak($user_id) {
    $db = getDatabase();
    
    $entries = $db->query(
        "SELECT DISTINCT entry_date FROM journal_entries WHERE user_id = ? ORDER BY entry_date DESC",
        [$user_id]
    );
    
    if (empty($entries)) {
        return 0;
    }
    
    $streak = 0;
    $current_date = date('Y-m-d');
    
    foreach ($entries as $entry) {
        if ($entry['entry_date'] === $current_date) {
            $streak++;
            $current_date = date('Y-m-d', strtotime($current_date . ' -1 day'));
        } else {
            break;
        }
    }
    
    return $streak;
}
?>

