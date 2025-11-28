<?php
/**
 * Database Setup Script for Simple Journal with Mood Tracker
 * 
 * This script initializes the database and loads sample data.
 * Run this once to set up the application.
 */

require_once 'config/database.php';

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journal CMS - Database Setup</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .success {
            color: #4CAF50;
            background: #e8f5e8;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
        }
        .error {
            color: #f44336;
            background: #ffeaea;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
        }
        .info {
            color: #2196F3;
            background: #e3f2fd;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
        }
        .btn {
            background: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 10px 5px;
        }
        .btn:hover {
            background: #45a049;
        }
        .btn-secondary {
            background: #2196F3;
        }
        .btn-secondary:hover {
            background: #1976D2;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Journal CMS - Database Setup</h1>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            
            if ($action === 'initialize') {
                echo "<h2>Initializing Database...</h2>";
                
                try {
                    // Test connection first
                    $db = getDatabase();
                    if (!$db->testConnection()) {
                        throw new Exception("Cannot connect to database. Please check your database configuration.");
                    }
                    
                    echo "<div class='success'>✓ Database connection successful</div>";
                    
                    // Initialize database
                    if (initializeDatabase()) {
                        echo "<div class='success'>✓ Database tables created successfully</div>";
                    } else {
                        throw new Exception("Failed to create database tables");
                    }
                    
                    echo "<div class='success'><strong>Database initialization completed!</strong></div>";
                    echo "<p>You can now load sample data or proceed to use the application.</p>";
                    
                } catch (Exception $e) {
                    echo "<div class='error'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
                }
            }
            
            if ($action === 'sample_data') {
                echo "<h2>Loading Sample Data...</h2>";
                
                try {
                    if (loadSampleData()) {
                        echo "<div class='success'>✓ Sample data loaded successfully</div>";
                        echo "<div class='info'>
                            <strong>Sample Users Created:</strong><br>
                            • Username: demo_user, Password: password123<br>
                            • Username: jane_doe, Password: password123<br>
                            • Username: john_smith, Password: password123
                        </div>";
                    } else {
                        throw new Exception("Failed to load sample data");
                    }
                    
                } catch (Exception $e) {
                    echo "<div class='error'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
                }
            }
            
            if ($action === 'test') {
                echo "<h2>Testing Database Connection...</h2>";
                
                try {
                    $db = getDatabase();
                    if ($db->testConnection()) {
                        echo "<div class='success'>✓ Database connection is working</div>";
                        
                        // Test if tables exist
                        $result = $db->query("SHOW TABLES LIKE 'users'");
                        if ($result && is_array($result) && count($result) > 0) {
                            echo "<div class='success'>✓ Database tables exist</div>";
                            
                            // Count records - use separate queries for each count
                            $userResult = $db->query("SELECT COUNT(*) as count FROM users");
                            $entryResult = $db->query("SELECT COUNT(*) as count FROM journal_entries");
                            $moodResult = $db->query("SELECT COUNT(*) as count FROM moods");
                            
                            $userCount = $userResult ? $userResult[0]['count'] : 0;
                            $entryCount = $entryResult ? $entryResult[0]['count'] : 0;
                            $moodCount = $moodResult ? $moodResult[0]['count'] : 0;
                            
                            echo "<div class='info'>
                                <strong>Database Statistics:</strong><br>
                                • Users: {$userCount}<br>
                                • Journal Entries: {$entryCount}<br>
                                • Moods: {$moodCount}
                            </div>";
                        } else {
                            echo "<div class='error'>✗ Database tables do not exist. Please initialize the database first.</div>";
                        }
                    } else {
                        echo "<div class='error'>✗ Cannot connect to database</div>";
                    }
                    
                } catch (Exception $e) {
                    echo "<div class='error'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
                }
            }
        }
        ?>
        
        <h2>Setup Options</h2>
        <p>Choose an action to perform:</p>
        
        <form method="post" style="display: inline;">
            <input type="hidden" name="action" value="test">
            <button type="submit" class="btn btn-secondary">Test Connection</button>
        </form>
        
        <form method="post" style="display: inline;">
            <input type="hidden" name="action" value="initialize">
            <button type="submit" class="btn">Initialize Database</button>
        </form>
        
        <form method="post" style="display: inline;">
            <input type="hidden" name="action" value="sample_data">
            <button type="submit" class="btn">Load Sample Data</button>
        </form>
        
        <h2>Next Steps</h2>
        <p>After setting up the database:</p>
        <ol>
            <li>Make sure your web server (Apache/Nginx) is running</li>
            <li>Ensure PHP and MySQL are properly configured</li>
            <li>Navigate to <a href="index.php">index.php</a> to start using the application</li>
        </ol>
        
        <h2>Configuration</h2>
        <p>If you need to change database settings, edit <code>config/database.php</code></p>
        <div class="info">
            <strong>Current Settings:</strong><br>
            • Host: <?php echo DB_HOST; ?><br>
            • Database: <?php echo DB_NAME; ?><br>
            • Username: <?php echo DB_USER; ?><br>
            • Charset: <?php echo DB_CHARSET; ?>
        </div>
    </div>
    
    <!-- Copyright Footer -->
    <div class="text-center my-2">
        <div>
            <span>© 2025 . </span>
            <span class="text- ">Developed by </span>
            <a href="https://rivertheme.com" class="fw-bold text-decoration-none" target="_blank" rel="noopener">RiverTheme</a>
        </div>
    </div>
</body>
</html>

