<?php
/**
 * Advanced Search Page for Simple Journal with Mood Tracker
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

// Get search parameters
$search_query = sanitizeInput($_GET['q'] ?? '');
$mood_filter = (int)($_GET['mood'] ?? 0);
$date_from = sanitizeInput($_GET['date_from'] ?? '');
$date_to = sanitizeInput($_GET['date_to'] ?? '');
$sort_by = sanitizeInput($_GET['sort'] ?? 'date_desc');
$tags_filter = sanitizeInput($_GET['tags'] ?? '');
$word_count_min = (int)($_GET['word_min'] ?? 0);
$word_count_max = (int)($_GET['word_max'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

$results = [];
$total_results = 0;

// Perform search if there are search criteria
if ($search_query || $mood_filter || $date_from || $date_to || $tags_filter || $word_count_min || $word_count_max) {
    $db = getDatabase();
    
    // Build WHERE clause
    $where_conditions = ["je.user_id = ?"];
    $params = [$user_id];
    
    // Text search
    if (!empty($search_query)) {
        $where_conditions[] = "(je.title LIKE ? OR je.content LIKE ?)";
        $search_term = "%{$search_query}%";
        $params[] = $search_term;
        $params[] = $search_term;
    }
    
    // Mood filter
    if ($mood_filter) {
        $where_conditions[] = "je.mood_id = ?";
        $params[] = $mood_filter;
    }
    
    // Date range
    if (!empty($date_from)) {
        $where_conditions[] = "je.entry_date >= ?";
        $params[] = $date_from;
    }
    
    if (!empty($date_to)) {
        $where_conditions[] = "je.entry_date <= ?";
        $params[] = $date_to;
    }
    
    // Tags filter
    if (!empty($tags_filter)) {
        $where_conditions[] = "je.tags LIKE ?";
        $params[] = "%{$tags_filter}%";
    }
    
    // Word count range
    if ($word_count_min > 0) {
        $where_conditions[] = "je.word_count >= ?";
        $params[] = $word_count_min;
    }
    
    if ($word_count_max > 0) {
        $where_conditions[] = "je.word_count <= ?";
        $params[] = $word_count_max;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Build ORDER BY clause
    $order_clause = "ORDER BY ";
    switch ($sort_by) {
        case 'date_asc':
            $order_clause .= "je.entry_date ASC, je.created_at ASC";
            break;
        case 'title_asc':
            $order_clause .= "je.title ASC";
            break;
        case 'title_desc':
            $order_clause .= "je.title DESC";
            break;
        case 'word_count_asc':
            $order_clause .= "je.word_count ASC";
            break;
        case 'word_count_desc':
            $order_clause .= "je.word_count DESC";
            break;
        case 'mood':
            $order_clause .= "m.sort_order ASC, je.entry_date DESC";
            break;
        default: // date_desc
            $order_clause .= "je.entry_date DESC, je.created_at DESC";
    }
    
    // Get results
    $query = "
        SELECT je.*, m.name as mood_name, m.color_code, m.emoji
        FROM journal_entries je
        LEFT JOIN moods m ON je.mood_id = m.id
        WHERE {$where_clause}
        {$order_clause}
        LIMIT ? OFFSET ?
    ";
    
    $params[] = $per_page;
    $params[] = $offset;
    
    $results = $db->query($query, $params);
    
    // Get total count
    $count_query = "
        SELECT COUNT(*) as count
        FROM journal_entries je
        WHERE {$where_clause}
    ";
    
    $count_params = array_slice($params, 0, -2); // Remove LIMIT and OFFSET params
    $total_results = $db->query($count_query, $count_params)[0]['count'];
}

$total_pages = $total_results > 0 ? ceil($total_results / $per_page) : 0;

// Get all moods for filter
$moods = getAllMoods();

// Get user's tags for suggestions
$db = getDatabase();
$user_tags = $db->query(
    "SELECT DISTINCT tags FROM journal_entries WHERE user_id = ? AND tags IS NOT NULL AND tags != ''",
    [$user_id]
);

$all_tags = [];
foreach ($user_tags as $tag_row) {
    $tags = explode(',', $tag_row['tags']);
    foreach ($tags as $tag) {
        $tag = trim($tag);
        if ($tag && !in_array($tag, $all_tags)) {
            $all_tags[] = $tag;
        }
    }
}
sort($all_tags);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Search - Journal CMS</title>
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
                <a href="profile.php" class="nav-link">Profile</a>
                <a href="logout.php" class="nav-link">Logout</a>
            </div>
            <div class="nav-user">
                Welcome, <?php echo e($user['first_name']); ?>!
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>🔍 Advanced Search</h1>
            <a href="dashboard.php" class="btn btn-outline">← Back to Dashboard</a>
        </div>

        <!-- Advanced Search Form -->
        <div class="search-form-container">
            <form method="get" class="advanced-search-form">
                <div class="search-section">
                    <h3>Search Criteria</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="q">Search Text</label>
                            <input 
                                type="text" 
                                id="q" 
                                name="q" 
                                value="<?php echo e($search_query); ?>"
                                placeholder="Search in titles and content..."
                            >
                        </div>
                        
                        <div class="form-group">
                            <label for="tags">Tags</label>
                            <input 
                                type="text" 
                                id="tags" 
                                name="tags" 
                                value="<?php echo e($tags_filter); ?>"
                                placeholder="Search by tags..."
                                list="tags-list"
                            >
                            <datalist id="tags-list">
                                <?php foreach ($all_tags as $tag): ?>
                                    <option value="<?php echo e($tag); ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="mood">Mood</label>
                            <select id="mood" name="mood">
                                <option value="">All Moods</option>
                                <?php foreach ($moods as $mood): ?>
                                    <option value="<?php echo $mood['id']; ?>" <?php echo $mood_filter == $mood['id'] ? 'selected' : ''; ?>>
                                        <?php echo e($mood['emoji'] . ' ' . $mood['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="sort">Sort By</label>
                            <select id="sort" name="sort">
                                <option value="date_desc" <?php echo $sort_by === 'date_desc' ? 'selected' : ''; ?>>Date (Newest First)</option>
                                <option value="date_asc" <?php echo $sort_by === 'date_asc' ? 'selected' : ''; ?>>Date (Oldest First)</option>
                                <option value="title_asc" <?php echo $sort_by === 'title_asc' ? 'selected' : ''; ?>>Title (A-Z)</option>
                                <option value="title_desc" <?php echo $sort_by === 'title_desc' ? 'selected' : ''; ?>>Title (Z-A)</option>
                                <option value="word_count_desc" <?php echo $sort_by === 'word_count_desc' ? 'selected' : ''; ?>>Word Count (High to Low)</option>
                                <option value="word_count_asc" <?php echo $sort_by === 'word_count_asc' ? 'selected' : ''; ?>>Word Count (Low to High)</option>
                                <option value="mood" <?php echo $sort_by === 'mood' ? 'selected' : ''; ?>>Mood</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="search-section">
                    <h3>Date Range</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="date_from">From Date</label>
                            <input 
                                type="date" 
                                id="date_from" 
                                name="date_from" 
                                value="<?php echo e($date_from); ?>"
                            >
                        </div>
                        
                        <div class="form-group">
                            <label for="date_to">To Date</label>
                            <input 
                                type="date" 
                                id="date_to" 
                                name="date_to" 
                                value="<?php echo e($date_to); ?>"
                            >
                        </div>
                    </div>
                </div>
                
                <div class="search-section">
                    <h3>Word Count Range</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="word_min">Minimum Words</label>
                            <input 
                                type="number" 
                                id="word_min" 
                                name="word_min" 
                                value="<?php echo $word_count_min ?: ''; ?>"
                                min="0"
                                placeholder="0"
                            >
                        </div>
                        
                        <div class="form-group">
                            <label for="word_max">Maximum Words</label>
                            <input 
                                type="number" 
                                id="word_max" 
                                name="word_max" 
                                value="<?php echo $word_count_max ?: ''; ?>"
                                min="0"
                                placeholder="No limit"
                            >
                        </div>
                    </div>
                </div>
                
                <div class="search-actions">
                    <button type="submit" class="btn btn-primary">🔍 Search</button>
                    <a href="search.php" class="btn btn-outline">Clear All</a>
                </div>
            </form>
        </div>

        <!-- Search Results -->
        <?php if ($search_query || $mood_filter || $date_from || $date_to || $tags_filter || $word_count_min || $word_count_max): ?>
            <div class="search-results-section">
                <div class="results-header">
                    <h3>Search Results</h3>
                    <p class="results-count">
                        <?php if ($total_results > 0): ?>
                            Found <?php echo $total_results; ?> <?php echo $total_results === 1 ? 'entry' : 'entries'; ?>
                        <?php else: ?>
                            No entries found matching your criteria
                        <?php endif; ?>
                    </p>
                </div>
                
                <?php if (empty($results)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">🔍</div>
                        <h3>No results found</h3>
                        <p>Try adjusting your search criteria or <a href="search.php">start a new search</a>.</p>
                    </div>
                <?php else: ?>
                    <div class="search-results">
                        <?php foreach ($results as $entry): ?>
                            <div class="search-result-item">
                                <div class="result-header">
                                    <div class="result-mood">
                                        <span class="mood-emoji" style="color: <?php echo e($entry['color_code']); ?>">
                                            <?php echo e($entry['emoji']); ?>
                                        </span>
                                        <span class="mood-name"><?php echo e($entry['mood_name']); ?></span>
                                    </div>
                                    <div class="result-date">
                                        <?php echo formatDate($entry['entry_date']); ?>
                                    </div>
                                </div>
                                
                                <div class="result-content">
                                    <h4 class="result-title">
                                        <a href="view_entry.php?id=<?php echo $entry['id']; ?>">
                                            <?php
                                            $title = $entry['title'];
                                            if ($search_query) {
                                                $title = preg_replace('/(' . preg_quote($search_query, '/') . ')/i', '<mark>$1</mark>', $title);
                                            }
                                            echo $title;
                                            ?>
                                        </a>
                                    </h4>
                                    <p class="result-excerpt">
                                        <?php
                                        $excerpt = truncateText($entry['content'], 200);
                                        if ($search_query) {
                                            $excerpt = preg_replace('/(' . preg_quote($search_query, '/') . ')/i', '<mark>$1</mark>', $excerpt);
                                        }
                                        echo $excerpt;
                                        ?>
                                    </p>
                                    
                                    <?php if ($entry['tags']): ?>
                                        <div class="result-tags">
                                            <?php foreach (explode(',', $entry['tags']) as $tag): ?>
                                                <span class="tag"><?php echo e(trim($tag)); ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="result-footer">
                                    <div class="result-meta">
                                        <span class="word-count"><?php echo $entry['word_count']; ?> words</span>
                                        <span class="time-ago"><?php echo timeAgo($entry['created_at']); ?></span>
                                    </div>
                                    <div class="result-actions">
                                        <a href="view_entry.php?id=<?php echo $entry['id']; ?>" class="btn btn-sm btn-outline">View</a>
                                        <a href="edit_entry.php?id=<?php echo $entry['id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination">
                            <?php
                            $query_params = http_build_query([
                                'q' => $search_query,
                                'mood' => $mood_filter,
                                'date_from' => $date_from,
                                'date_to' => $date_to,
                                'tags' => $tags_filter,
                                'word_min' => $word_count_min,
                                'word_max' => $word_count_max,
                                'sort' => $sort_by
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
        <?php endif; ?>
    </div>

    <script src="assets/js/main.js"></script>
    <script>
        // Auto-submit form on sort change
        document.getElementById('sort').addEventListener('change', function() {
            this.form.submit();
        });
        
        // Date range validation
        document.getElementById('date_from').addEventListener('change', function() {
            const dateTo = document.getElementById('date_to');
            if (this.value && dateTo.value && this.value > dateTo.value) {
                dateTo.value = this.value;
            }
        });
        
        document.getElementById('date_to').addEventListener('change', function() {
            const dateFrom = document.getElementById('date_from');
            if (this.value && dateFrom.value && this.value < dateFrom.value) {
                dateFrom.value = this.value;
            }
        });
        
        // Word count validation
        document.getElementById('word_min').addEventListener('change', function() {
            const wordMax = document.getElementById('word_max');
            if (this.value && wordMax.value && parseInt(this.value) > parseInt(wordMax.value)) {
                wordMax.value = this.value;
            }
        });
        
        document.getElementById('word_max').addEventListener('change', function() {
            const wordMin = document.getElementById('word_min');
            if (this.value && wordMin.value && parseInt(this.value) < parseInt(wordMin.value)) {
                wordMin.value = this.value;
            }
        });
    </script>
</body>
</html>

