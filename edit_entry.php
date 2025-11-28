<?php
/**
 * Edit Entry Page for Simple Journal with Mood Tracker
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
    setFlashMessage('Entry not found or you do not have permission to edit it.', 'error');
    redirect('dashboard.php');
}

$errors = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title'] ?? '');
    $content = sanitizeInput($_POST['content'] ?? '');
    $mood_id = (int)($_POST['mood_id'] ?? 0);
    $entry_date = sanitizeInput($_POST['entry_date'] ?? '');
    $tags = sanitizeInput($_POST['tags'] ?? '');
    $is_private = isset($_POST['is_private']) ? 1 : 0;
    
    // Validate input
    if (empty($title)) {
        $errors[] = "Title is required";
    }
    
    if (empty($content)) {
        $errors[] = "Content is required";
    }
    
    if (empty($mood_id)) {
        $errors[] = "Please select a mood";
    }
    
    if (empty($entry_date)) {
        $errors[] = "Entry date is required";
    }
    
    // Check if entry already exists for this date (excluding current entry)
    $db = getDatabase();
    $existing_entry = $db->query(
        "SELECT id FROM journal_entries WHERE user_id = ? AND entry_date = ? AND id != ?",
        [$user_id, $entry_date, $entry_id]
    );
    
    if ($existing_entry) {
        $errors[] = "You already have an entry for this date. Please choose a different date.";
    }
    
    if (empty($errors)) {
        // Calculate word count
        $word_count = countWords($content);
        
        try {
            $result = $db->query(
                "UPDATE journal_entries 
                 SET title = ?, content = ?, mood_id = ?, entry_date = ?, tags = ?, is_private = ?, word_count = ?, updated_at = NOW()
                 WHERE id = ? AND user_id = ?",
                [$title, $content, $mood_id, $entry_date, $tags, $is_private, $word_count, $entry_id, $user_id]
            );
            
            if ($result) {
                setFlashMessage('Journal entry updated successfully!', 'success');
                redirect('view_entry.php?id=' . $entry_id);
            } else {
                $errors[] = "Failed to update entry. Please try again.";
            }
            
        } catch (Exception $e) {
            error_log("Entry update error: " . $e->getMessage());
            $errors[] = "An error occurred while updating the entry. Please try again.";
        }
    }
}

// Get all moods
$moods = getAllMoods();

// Use form data if available, otherwise use entry data
$form_data = [
    'title' => $_POST['title'] ?? $entry['title'],
    'content' => $_POST['content'] ?? $entry['content'],
    'mood_id' => $_POST['mood_id'] ?? $entry['mood_id'],
    'entry_date' => $_POST['entry_date'] ?? $entry['entry_date'],
    'tags' => $_POST['tags'] ?? $entry['tags'],
    'is_private' => isset($_POST['is_private']) ? $_POST['is_private'] : $entry['is_private']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Entry - Journal CMS</title>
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
            <h1>✏️ Edit Journal Entry</h1>
            <div class="page-actions">
                <a href="view_entry.php?id=<?php echo $entry['id']; ?>" class="btn btn-outline">← Back to Entry</a>
                <a href="dashboard.php" class="btn btn-outline">Dashboard</a>
            </div>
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

        <div class="entry-form-container">
            <form method="post" class="entry-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="entry_date">Date</label>
                        <input 
                            type="date" 
                            id="entry_date" 
                            name="entry_date" 
                            value="<?php echo e($form_data['entry_date']); ?>"
                            required
                            max="<?php echo date('Y-m-d'); ?>"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="mood_id">How are you feeling?</label>
                        <select id="mood_id" name="mood_id" required class="mood-select">
                            <option value="">Select your mood</option>
                            <?php foreach ($moods as $mood): ?>
                                <option 
                                    value="<?php echo $mood['id']; ?>" 
                                    data-color="<?php echo e($mood['color_code']); ?>"
                                    data-emoji="<?php echo e($mood['emoji']); ?>"
                                    <?php echo $form_data['mood_id'] == $mood['id'] ? 'selected' : ''; ?>
                                >
                                    <?php echo e($mood['emoji'] . ' ' . $mood['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="title">Title</label>
                    <input 
                        type="text" 
                        id="title" 
                        name="title" 
                        value="<?php echo e($form_data['title']); ?>"
                        required
                        placeholder="Give your entry a title..."
                        maxlength="200"
                    >
                </div>

                <div class="form-group">
                    <label for="content">Your thoughts</label>
                    <textarea 
                        id="content" 
                        name="content" 
                        required
                        placeholder="What's on your mind today? Write about your experiences, feelings, thoughts, or anything you'd like to remember..."
                        rows="12"
                    ><?php echo e($form_data['content']); ?></textarea>
                    <div class="word-counter">
                        <span id="word-count">0</span> words
                    </div>
                </div>

                <div class="form-group">
                    <label for="tags">Tags (optional)</label>
                    <input 
                        type="text" 
                        id="tags" 
                        name="tags" 
                        value="<?php echo e($form_data['tags']); ?>"
                        placeholder="Add tags separated by commas (e.g., work, family, travel)"
                        maxlength="500"
                    >
                    <small class="form-help">Tags help you organize and find your entries later.</small>
                </div>

                <div class="form-group">
                    <label class="checkbox-label">
                        <input 
                            type="checkbox" 
                            name="is_private" 
                            <?php echo $form_data['is_private'] ? 'checked' : ''; ?>
                        >
                        <span class="checkmark"></span>
                        Mark as private
                    </label>
                    <small class="form-help">Private entries are only visible to you.</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">💾 Update Entry</button>
                    <a href="view_entry.php?id=<?php echo $entry['id']; ?>" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>

        <!-- Entry History -->
        <div class="entry-history">
            <h3>Entry Information</h3>
            <div class="history-info">
                <p><strong>Created:</strong> <?php echo formatDate($entry['created_at'], 'F j, Y \a\t g:i A'); ?></p>
                <?php if ($entry['updated_at'] !== $entry['created_at']): ?>
                    <p><strong>Last Updated:</strong> <?php echo formatDate($entry['updated_at'], 'F j, Y \a\t g:i A'); ?></p>
                <?php endif; ?>
                <p><strong>Original Word Count:</strong> <?php echo $entry['word_count']; ?> words</p>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
    <script>
        // Word counter
        const contentTextarea = document.getElementById('content');
        const wordCountSpan = document.getElementById('word-count');
        
        function updateWordCount() {
            const text = contentTextarea.value.trim();
            const words = text ? text.split(/\s+/).length : 0;
            wordCountSpan.textContent = words;
        }
        
        contentTextarea.addEventListener('input', updateWordCount);
        updateWordCount(); // Initial count
        
        // Mood select styling
        const moodSelect = document.getElementById('mood_id');
        moodSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const color = selectedOption.dataset.color;
            if (color) {
                this.style.borderColor = color;
            }
        });
        
        // Trigger initial mood styling
        if (moodSelect.value) {
            moodSelect.dispatchEvent(new Event('change'));
        }
        
        // Warn about unsaved changes
        let formChanged = false;
        const formElements = document.querySelectorAll('#title, #content, #mood_id, #entry_date, #tags, input[name="is_private"]');
        
        formElements.forEach(element => {
            element.addEventListener('change', () => {
                formChanged = true;
            });
        });
        
        window.addEventListener('beforeunload', function(e) {
            if (formChanged) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
        
        // Clear warning on form submit
        document.querySelector('.entry-form').addEventListener('submit', function() {
            formChanged = false;
        });
    </script>
</body>
</html>

