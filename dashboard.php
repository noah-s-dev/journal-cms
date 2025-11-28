<?php

/**
 * Dashboard Page for Simple Journal with Mood Tracker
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

// Get search and filter parameters
$search = sanitizeInput($_GET['search'] ?? '');
$mood_filter = (int)($_GET['mood'] ?? 0);
$date_from = sanitizeInput($_GET['date_from'] ?? '');
$date_to = sanitizeInput($_GET['date_to'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get journal entries
$entries = getJournalEntries($user_id, $per_page, $offset, $search, $mood_filter, $date_from, $date_to);

// Get total count for pagination
$db = getDatabase();
$where_conditions = ["user_id = ?"];
$params = [$user_id];

if (!empty($search)) {
    $where_conditions[] = "(title LIKE ? OR content LIKE ? OR tags LIKE ?)";
    $search_term = "%{$search}%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if ($mood_filter) {
    $where_conditions[] = "mood_id = ?";
    $params[] = $mood_filter;
}

if (!empty($date_from)) {
    $where_conditions[] = "entry_date >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where_conditions[] = "entry_date <= ?";
    $params[] = $date_to;
}

$where_clause = implode(' AND ', $where_conditions);
$total_entries_result = $db->query("SELECT COUNT(*) as count FROM journal_entries WHERE {$where_clause}", $params);
$total_entries = $total_entries_result ? $total_entries_result[0]['count'] : 0;
$total_pages = ceil($total_entries / $per_page);

// Get all moods for filter
$moods = getAllMoods();

// Get user statistics
$total_user_entries_result = $db->query("SELECT COUNT(*) as count FROM journal_entries WHERE user_id = ?", [$user_id]);
$total_user_entries = $total_user_entries_result ? $total_user_entries_result[0]['count'] : 0;
$writing_streak = getWritingStreak($user_id);
$mood_stats = getMoodStatistics($user_id, 'month');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Journal CMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <h2>📖 Journal CMS</h2>
            </div>
            <div class="nav-menu">
                <a href="dashboard.php" class="nav-link active">Dashboard</a>
                <a href="add_entry.php" class="nav-link">New Entry</a>
                <a href="mood_tracker.php" class="nav-link">Mood Tracker</a>
                <a href="profile.php" class="nav-link">Profile</a>
                <a href="logout.php" class="nav-link">Logout</a>
            </div>
            <div class="nav-user">
                Welcome, <?php echo e($user['first_name']); ?>!
            </div>
        </div>
    </nav>

    <div class="container">
        <?php echo displayFlashMessage(); ?>

        <div class="dashboard-header">
            <h1>Your Journal</h1>
            <a href="add_entry.php" class="btn btn-primary">✏️ New Entry</a>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📝</div>
                <div class="stat-content">
                    <h3><?php echo $total_user_entries; ?></h3>
                    <p>Total Entries</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🔥</div>
                <div class="stat-content">
                    <h3><?php echo $writing_streak; ?></h3>
                    <p>Day Streak</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-content">
                    <h3><?php echo is_array($mood_stats) ? count($mood_stats) : 0; ?></h3>
                    <p>Moods This Month</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📅</div>
                <div class="stat-content">
                    <h3><?php echo date('M j'); ?></h3>
                    <p>Today</p>
                </div>
            </div>
        </div>

        <!-- Search and Filter -->
        <div class="search-filter-section">
            <form method="get" class="search-form">
                <div class="search-row">
                    <div class="search-group">
                        <input
                            type="text"
                            name="search"
                            placeholder="Search entries..."
                            value="<?php echo e($search); ?>"
                            class="search-input">
                    </div>
                    <div class="filter-group">
                        <select name="mood" class="filter-select">
                            <option value="">All Moods</option>
                            <?php if (is_array($moods)): ?>
                                <?php foreach ($moods as $mood): ?>
                                    <option value="<?php echo $mood['id']; ?>" <?php echo $mood_filter == $mood['id'] ? 'selected' : ''; ?>>
                                        <?php echo e($mood['emoji'] . ' ' . $mood['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="date-group">
                        <input
                            type="date"
                            name="date_from"
                            value="<?php echo e($date_from); ?>"
                            class="date-input"
                            placeholder="From date">
                        <input
                            type="date"
                            name="date_to"
                            value="<?php echo e($date_to); ?>"
                            class="date-input"
                            placeholder="To date">
                    </div>
                    <button type="submit" class="btn btn-secondary">Search</button>
                    <?php if ($search || $mood_filter || $date_from || $date_to): ?>
                        <a href="dashboard.php" class="btn btn-outline">Clear</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Journal Entries -->
        <div class="entries-section">
            <?php if (empty($entries)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📝</div>
                    <h3>No entries found</h3>
                    <?php if ($search || $mood_filter || $date_from || $date_to): ?>
                        <p>Try adjusting your search criteria or <a href="dashboard.php">view all entries</a>.</p>
                    <?php else: ?>
                        <p>Start your journaling journey by <a href="add_entry.php">creating your first entry</a>.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="entries-grid">
                    <?php if (is_array($entries)): ?>
                        <?php foreach ($entries as $entry): ?>
                            <div class="entry-card">
                                <div class="entry-header">
                                    <div class="entry-mood">
                                        <span class="mood-emoji" style="color: <?php echo e($entry['color_code']); ?>">
                                            <?php echo e($entry['emoji']); ?>
                                        </span>
                                        <span class="mood-name"><?php echo e($entry['mood_name']); ?></span>
                                    </div>
                                    <div class="entry-date">
                                        <?php echo formatDate($entry['entry_date']); ?>
                                    </div>
                                </div>

                                <div class="entry-content">
                                    <h3 class="entry-title">
                                        <a href="view_entry.php?id=<?php echo $entry['id']; ?>">
                                            <?php echo e($entry['title']); ?>
                                        </a>
                                    </h3>
                                    <p class="entry-excerpt">
                                        <?php echo e(truncateText($entry['content'], 150)); ?>
                                    </p>

                                    <?php if ($entry['tags']): ?>
                                        <div class="entry-tags">
                                            <?php foreach (explode(',', $entry['tags']) as $tag): ?>
                                                <span class="tag"><?php echo e(trim($tag)); ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="entry-footer">
                                    <div class="entry-meta">
                                        <span class="word-count"><?php echo $entry['word_count']; ?> words</span>
                                        <span class="time-ago"><?php echo timeAgo($entry['created_at']); ?></span>
                                    </div>
                                    <div class="entry-actions">
                                        <a href="view_entry.php?id=<?php echo $entry['id']; ?>" class="btn btn-sm btn-outline">View</a>
                                        <a href="edit_entry.php?id=<?php echo $entry['id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php
                        $query_params = http_build_query([
                            'search' => $search,
                            'mood' => $mood_filter,
                            'date_from' => $date_from,
                            'date_to' => $date_to
                        ]);
                        ?>

                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>&<?php echo $query_params; ?>" class="btn btn-outline">← Previous</a>
                        <?php endif; ?>

                        <span class="pagination-info">
                            Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                        </span>

                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&<?php echo $query_params; ?>" class="btn btn-outline">Next →</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Copyright Footer -->
    <div style="text-align: center; margin-top: 100px;">
        <div>
            <span>© 2025 . </span>
            <span class=" text- ">Developed by </span>
            <a href=" https://rivertheme.com" class="fw-bold text-decoration-none" target="_blank" rel="noopener">RiverTheme</a>
    </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>

</html>