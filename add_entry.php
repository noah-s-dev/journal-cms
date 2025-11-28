<?php
/**
 * Add Entry Page for Simple Journal with Mood Tracker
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
    
    // Check if entry already exists for this date
    $db = getDatabase();
    $existing_entry = $db->query(
        "SELECT id FROM journal_entries WHERE user_id = ? AND entry_date = ?",
        [$user_id, $entry_date]
    );
    
    if ($existing_entry) {
        $errors[] = "You already have an entry for this date. Please choose a different date or edit the existing entry.";
    }
    
    if (empty($errors)) {
        // Calculate word count
        $word_count = countWords($content);
        
        try {
            $result = $db->query(
                "INSERT INTO journal_entries (user_id, title, content, mood_id, entry_date, tags, is_private, word_count) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [$user_id, $title, $content, $mood_id, $entry_date, $tags, $is_private, $word_count]
            );
            
            if ($result) {
                setFlashMessage('Journal entry created successfully!', 'success');
                redirect('dashboard.php');
            } else {
                $errors[] = "Failed to create entry. Please try again.";
            }
            
        } catch (Exception $e) {
            error_log("Entry creation error: " . $e->getMessage());
            $errors[] = "An error occurred while creating the entry. Please try again.";
        }
    }
}

// Get all moods
$moods = getAllMoods();

// Set default date to today
$default_date = $_POST['entry_date'] ?? date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Entry - Journal CMS</title>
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
                <a href="add_entry.php" class="nav-link active">New Entry</a>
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
            <h1>✏️ New Journal Entry</h1>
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

        <div class="entry-form-container">
            <form method="post" class="entry-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="entry_date">Date</label>
                        <input 
                            type="date" 
                            id="entry_date" 
                            name="entry_date" 
                            value="<?php echo e($default_date); ?>"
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
                                    <?php echo ($_POST['mood_id'] ?? '') == $mood['id'] ? 'selected' : ''; ?>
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
                        value="<?php echo e($_POST['title'] ?? ''); ?>"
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
                    ><?php echo e($_POST['content'] ?? ''); ?></textarea>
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
                        value="<?php echo e($_POST['tags'] ?? ''); ?>"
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
                            <?php echo isset($_POST['is_private']) ? 'checked' : ''; ?>
                        >
                        <span class="checkmark"></span>
                        Mark as private
                    </label>
                    <small class="form-help">Private entries are only visible to you.</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">💾 Save Entry</button>
                    <a href="dashboard.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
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
        
        // Auto-save draft (optional enhancement)
        let saveTimeout;
        function saveDraft() {
            clearTimeout(saveTimeout);
            saveTimeout = setTimeout(() => {
                const formData = {
                    title: document.getElementById('title').value,
                    content: document.getElementById('content').value,
                    mood_id: document.getElementById('mood_id').value,
                    entry_date: document.getElementById('entry_date').value,
                    tags: document.getElementById('tags').value
                };
                localStorage.setItem('journal_draft', JSON.stringify(formData));
            }, 1000);
        }
        
        // Load draft on page load
        window.addEventListener('load', function() {
            const draft = localStorage.getItem('journal_draft');
            if (draft && !document.getElementById('title').value) {
                const data = JSON.parse(draft);
                if (data.title) document.getElementById('title').value = data.title;
                if (data.content) document.getElementById('content').value = data.content;
                if (data.mood_id) document.getElementById('mood_id').value = data.mood_id;
                if (data.entry_date) document.getElementById('entry_date').value = data.entry_date;
                if (data.tags) document.getElementById('tags').value = data.tags;
                updateWordCount();
            }
        });
        
        // Save draft on input
        ['title', 'content', 'mood_id', 'entry_date', 'tags'].forEach(id => {
            document.getElementById(id).addEventListener('input', saveDraft);
        });
        
        // Clear draft on successful submission
        document.querySelector('.entry-form').addEventListener('submit', function() {
            localStorage.removeItem('journal_draft');
        });
    </script>
</body>
</html>

