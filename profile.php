<?php
/**
 * User Profile Page for Simple Journal with Mood Tracker
 */

session_start();

// Include required files
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Require login
requireLogin();

$user = getCurrentUser();
$user_id = getCurrentUserId();

$errors = [];
$success_message = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $first_name = sanitizeInput($_POST['first_name'] ?? '');
        $last_name = sanitizeInput($_POST['last_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        
        $result = updateUserProfile($user_id, $first_name, $last_name, $email);
        
        if ($result['success']) {
            $success_message = $result['message'];
            // Refresh user data
            $user = getCurrentUser();
        } else {
            $errors = $result['errors'];
        }
    }
    
    if ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if ($new_password !== $confirm_password) {
            $errors[] = "New passwords do not match";
        } else {
            $result = changeUserPassword($user_id, $current_password, $new_password);
            
            if ($result['success']) {
                $success_message = $result['message'];
            } else {
                $errors = $result['errors'];
            }
        }
    }
}

// Get user statistics
$db = getDatabase();

$stats = $db->query(
    "SELECT 
        COUNT(*) as total_entries,
        MIN(entry_date) as first_entry_date,
        MAX(entry_date) as last_entry_date,
        AVG(word_count) as avg_word_count,
        SUM(word_count) as total_words
     FROM journal_entries 
     WHERE user_id = ?",
    [$user_id]
)[0];

$writing_streak = getWritingStreak($user_id);

// Get mood distribution
$mood_distribution = $db->query(
    "SELECT m.name, m.emoji, m.color_code, COUNT(je.id) as count
     FROM moods m
     LEFT JOIN journal_entries je ON m.id = je.mood_id AND je.user_id = ?
     GROUP BY m.id
     HAVING count > 0
     ORDER BY count DESC
     LIMIT 5",
    [$user_id]
);

// Get recent activity
$recent_entries = $db->query(
    "SELECT je.id, je.title, je.entry_date, je.created_at, m.emoji, m.color_code
     FROM journal_entries je
     LEFT JOIN moods m ON je.mood_id = m.id
     WHERE je.user_id = ?
     ORDER BY je.created_at DESC
     LIMIT 5",
    [$user_id]
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Journal CMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <h2>📖 Journal CMS</h2>
            </div>
            <div class="nav-menu">
                <a href="dashboard.php" class="nav-link">Dashboard</a>
                <a href="add_entry.php" class="nav-link">New Entry</a>
                <a href="mood_tracker.php" class="nav-link">Mood Tracker</a>
                <a href="profile.php" class="nav-link active">Profile</a>
                <a href="logout.php" class="nav-link">Logout</a>
            </div>
            <div class="nav-user">
                Welcome, <?php echo e($user['first_name']); ?>!
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>👤 My Profile</h1>
            <a href="dashboard.php" class="btn btn-outline">← Back to Dashboard</a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo e($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <?php echo e($success_message); ?>
            </div>
        <?php endif; ?>

        <div class="profile-container">
            <!-- Profile Information -->
            <div class="profile-section">
                <div class="section-header">
                    <h2>Profile Information</h2>
                </div>
                
                <form method="post" class="profile-form">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="first_name">First Name</label>
                            <input 
                                type="text" 
                                id="first_name" 
                                name="first_name" 
                                value="<?php echo e($user['first_name']); ?>"
                                required
                            >
                        </div>
                        
                        <div class="form-group">
                            <label for="last_name">Last Name</label>
                            <input 
                                type="text" 
                                id="last_name" 
                                name="last_name" 
                                value="<?php echo e($user['last_name']); ?>"
                                required
                            >
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            value="<?php echo e($user['email']); ?>"
                            required
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input 
                            type="text" 
                            id="username" 
                            value="<?php echo e($user['username']); ?>"
                            disabled
                            class="disabled-input"
                        >
                        <small class="form-help">Username cannot be changed</small>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Update Profile</button>
                    </div>
                </form>
            </div>

            <!-- Change Password -->
            <div class="profile-section">
                <div class="section-header">
                    <h2>Change Password</h2>
                </div>
                
                <form method="post" class="profile-form">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input 
                            type="password" 
                            id="current_password" 
                            name="current_password" 
                            required
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input 
                            type="password" 
                            id="new_password" 
                            name="new_password" 
                            required
                            minlength="8"
                        >
                        <small class="form-help">
                            Password must be at least 8 characters and contain uppercase, lowercase, and numbers.
                        </small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            required
                            minlength="8"
                        >
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Change Password</button>
                    </div>
                </form>
            </div>

            <!-- Account Statistics -->
            <div class="profile-section">
                <div class="section-header">
                    <h2>Account Statistics</h2>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="stat-label">Total Entries</div>
                        <div class="stat-value"><?php echo $stats['total_entries']; ?></div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-label">Writing Streak</div>
                        <div class="stat-value"><?php echo $writing_streak; ?> days</div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-label">Total Words</div>
                        <div class="stat-value"><?php echo number_format($stats['total_words']); ?></div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-label">Average Words</div>
                        <div class="stat-value"><?php echo round($stats['avg_word_count']); ?></div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-label">Member Since</div>
                        <div class="stat-value"><?php echo formatDate($user['created_at'], 'M Y'); ?></div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-label">Last Login</div>
                        <div class="stat-value">
                            <?php echo isset($user['last_login']) && $user['last_login'] ? timeAgo($user['last_login']) : 'Never'; ?>
                        </div>
                    </div>
                </div>
                
                <?php if ($stats['first_entry_date']): ?>
                    <div class="journey-info">
                        <h3>Your Journaling Journey</h3>
                        <p>
                            You started journaling on <strong><?php echo formatDate($stats['first_entry_date']); ?></strong>
                            and your most recent entry was on <strong><?php echo formatDate($stats['last_entry_date']); ?></strong>.
                        </p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Mood Distribution -->
            <?php if (!empty($mood_distribution)): ?>
            <div class="profile-section">
                <div class="section-header">
                    <h2>Your Top Moods</h2>
                </div>
                
                <div class="mood-distribution">
                    <?php foreach ($mood_distribution as $mood): ?>
                        <div class="mood-item">
                            <div class="mood-info">
                                <span class="mood-emoji" style="color: <?php echo e($mood['color_code']); ?>">
                                    <?php echo e($mood['emoji']); ?>
                                </span>
                                <span class="mood-name"><?php echo e($mood['name']); ?></span>
                            </div>
                            <div class="mood-count">
                                <?php echo $mood['count']; ?> entries
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Recent Activity -->
            <?php if (!empty($recent_entries)): ?>
            <div class="profile-section">
                <div class="section-header">
                    <h2>Recent Entries</h2>
                </div>
                
                <div class="recent-entries">
                    <?php foreach ($recent_entries as $entry): ?>
                        <div class="recent-entry">
                            <div class="entry-mood">
                                <span class="mood-emoji" style="color: <?php echo e($entry['color_code']); ?>">
                                    <?php echo e($entry['emoji']); ?>
                                </span>
                            </div>
                            <div class="entry-info">
                                <h4>
                                    <a href="view_entry.php?id=<?php echo $entry['id']; ?>">
                                        <?php echo e($entry['title']); ?>
                                    </a>
                                </h4>
                                <div class="entry-meta">
                                    <span class="entry-date"><?php echo formatDate($entry['entry_date']); ?></span>
                                    <span class="separator">•</span>
                                    <span class="entry-time"><?php echo timeAgo($entry['created_at']); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="section-footer">
                    <a href="dashboard.php" class="btn btn-outline">View All Entries</a>
                </div>
            </div>
            <?php endif; ?>

            <!-- Account Actions -->
            <div class="profile-section">
                <div class="section-header">
                    <h2>Account Actions</h2>
                </div>
                
                <div class="account-actions">
                    <a href="search.php" class="btn btn-outline">🔍 Advanced Search</a>
                    <a href="mood_tracker.php" class="btn btn-outline">📊 View Mood Tracker</a>
                    <a href="add_entry.php" class="btn btn-primary">✏️ Write New Entry</a>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
    <script>
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (newPassword !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
        
        // Form change detection
        const forms = document.querySelectorAll('.profile-form');
        forms.forEach(form => {
            let formChanged = false;
            const inputs = form.querySelectorAll('input:not([type="hidden"])');
            
            inputs.forEach(input => {
                input.addEventListener('change', () => {
                    formChanged = true;
                });
            });
            
            window.addEventListener('beforeunload', function(e) {
                if (formChanged) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
            
            form.addEventListener('submit', function() {
                formChanged = false;
            });
        });
    </script>
</body>
</html>

