<?php
/**
 * View Entry Page for Simple Journal with Mood Tracker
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

// Get entry ID from URL
$entry_id = (int)($_GET['id'] ?? 0);

if (!$entry_id) {
    setFlashMessage('Entry not found.', 'error');
    redirect('dashboard.php');
}

// Get the entry
$entry = getJournalEntryById($entry_id, $user_id);

if (!$entry) {
    setFlashMessage('Entry not found or you do not have permission to view it.', 'error');
    redirect('dashboard.php');
}

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_entry'])) {
    $db = getDatabase();
    
    try {
        $result = $db->query("DELETE FROM journal_entries WHERE id = ? AND user_id = ?", [$entry_id, $user_id]);
        
        if ($result) {
            setFlashMessage('Journal entry deleted successfully.', 'success');
            redirect('dashboard.php');
        } else {
            setFlashMessage('Failed to delete entry. Please try again.', 'error');
        }
        
    } catch (Exception $e) {
        error_log("Entry deletion error: " . $e->getMessage());
        setFlashMessage('An error occurred while deleting the entry.', 'error');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($entry['title']); ?> - Journal CMS</title>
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
        <?php echo displayFlashMessage(); ?>
        
        <div class="page-header">
            <div class="page-title">
                <h1>📖 Journal Entry</h1>
            </div>
            <div class="page-actions">
                <a href="dashboard.php" class="btn btn-outline">← Back to Dashboard</a>
                <a href="edit_entry.php?id=<?php echo $entry['id']; ?>" class="btn btn-secondary">✏️ Edit</a>
                <button onclick="showDeleteModal()" class="btn btn-danger">🗑️ Delete</button>
            </div>
        </div>

        <div class="entry-view-container">
            <article class="entry-view">
                <header class="entry-header">
                    <div class="entry-meta-row">
                        <div class="entry-date">
                            <span class="date-label">Date:</span>
                            <span class="date-value"><?php echo formatDate($entry['entry_date'], 'l, F j, Y'); ?></span>
                        </div>
                        <div class="entry-mood">
                            <span class="mood-emoji" style="color: <?php echo e($entry['color_code']); ?>; font-size: 1.5em;">
                                <?php echo e($entry['emoji']); ?>
                            </span>
                            <span class="mood-name"><?php echo e($entry['mood_name']); ?></span>
                        </div>
                    </div>
                    
                    <h1 class="entry-title"><?php echo e($entry['title']); ?></h1>
                    
                    <div class="entry-info">
                        <span class="word-count"><?php echo $entry['word_count']; ?> words</span>
                        <span class="separator">•</span>
                        <span class="created-time">Created <?php echo timeAgo($entry['created_at']); ?></span>
                        <?php if ($entry['updated_at'] !== $entry['created_at']): ?>
                            <span class="separator">•</span>
                            <span class="updated-time">Updated <?php echo timeAgo($entry['updated_at']); ?></span>
                        <?php endif; ?>
                        <?php if ($entry['is_private']): ?>
                            <span class="separator">•</span>
                            <span class="private-badge">🔒 Private</span>
                        <?php endif; ?>
                    </div>
                </header>

                <div class="entry-content">
                    <?php echo nl2br(e($entry['content'])); ?>
                </div>

                <?php if ($entry['tags']): ?>
                    <footer class="entry-footer">
                        <div class="entry-tags">
                            <span class="tags-label">Tags:</span>
                            <?php foreach (explode(',', $entry['tags']) as $tag): ?>
                                <span class="tag"><?php echo e(trim($tag)); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </footer>
                <?php endif; ?>
            </article>
        </div>

        <!-- Navigation to adjacent entries -->
        <?php
        $db = getDatabase();
        
        // Get previous entry
        $prev_entry = $db->query(
            "SELECT id, title, entry_date FROM journal_entries 
             WHERE user_id = ? AND entry_date < ? 
             ORDER BY entry_date DESC, created_at DESC LIMIT 1",
            [$user_id, $entry['entry_date']]
        );
        
        // Get next entry
        $next_entry = $db->query(
            "SELECT id, title, entry_date FROM journal_entries 
             WHERE user_id = ? AND entry_date > ? 
             ORDER BY entry_date ASC, created_at ASC LIMIT 1",
            [$user_id, $entry['entry_date']]
        );
        ?>
        
        <?php if ($prev_entry || $next_entry): ?>
            <div class="entry-navigation">
                <div class="nav-prev">
                    <?php if ($prev_entry): ?>
                        <a href="view_entry.php?id=<?php echo $prev_entry[0]['id']; ?>" class="nav-link">
                            <span class="nav-direction">← Previous</span>
                            <span class="nav-title"><?php echo e(truncateText($prev_entry[0]['title'], 50)); ?></span>
                            <span class="nav-date"><?php echo formatDate($prev_entry[0]['entry_date'], 'M j, Y'); ?></span>
                        </a>
                    <?php endif; ?>
                </div>
                
                <div class="nav-next">
                    <?php if ($next_entry): ?>
                        <a href="view_entry.php?id=<?php echo $next_entry[0]['id']; ?>" class="nav-link">
                            <span class="nav-direction">Next →</span>
                            <span class="nav-title"><?php echo e(truncateText($next_entry[0]['title'], 50)); ?></span>
                            <span class="nav-date"><?php echo formatDate($next_entry[0]['entry_date'], 'M j, Y'); ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Delete Entry</h3>
                <span class="modal-close" onclick="hideDeleteModal()">&times;</span>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this journal entry? This action cannot be undone.</p>
                <p><strong>"<?php echo e($entry['title']); ?>"</strong></p>
            </div>
            <div class="modal-footer">
                <form method="post" style="display: inline;">
                    <input type="hidden" name="delete_entry" value="1">
                    <button type="submit" class="btn btn-danger">Delete Entry</button>
                </form>
                <button onclick="hideDeleteModal()" class="btn btn-outline">Cancel</button>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
    <script>
        function showDeleteModal() {
            document.getElementById('deleteModal').style.display = 'block';
        }
        
        function hideDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('deleteModal');
            if (event.target === modal) {
                hideDeleteModal();
            }
        }
        
        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                hideDeleteModal();
            }
        });
    </script>
</body>
</html>

