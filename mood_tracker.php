<?php
/**
 * Mood Tracker Page for Simple Journal with Mood Tracker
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

// Get period filter
$period = sanitizeInput($_GET['period'] ?? 'month');
$valid_periods = ['week', 'month', 'year', 'all'];
if (!in_array($period, $valid_periods)) {
    $period = 'month';
}

// Get mood statistics
$mood_stats = getMoodStatistics($user_id, $period);

// Get calendar data for current month
$current_month = date('Y-m');
$calendar_month = sanitizeInput($_GET['calendar'] ?? $current_month);

$db = getDatabase();

// Get entries for calendar month
$calendar_entries = $db->query(
    "SELECT je.entry_date, m.name as mood_name, m.color_code, m.emoji 
     FROM journal_entries je 
     LEFT JOIN moods m ON je.mood_id = m.id 
     WHERE je.user_id = ? AND DATE_FORMAT(je.entry_date, '%Y-%m') = ?
     ORDER BY je.entry_date",
    [$user_id, $calendar_month]
);

// Organize calendar data by date
$calendar_data = [];
foreach ($calendar_entries as $entry) {
    $calendar_data[$entry['entry_date']] = $entry;
}

// Get mood trends over time
$trend_data = $db->query(
    "SELECT 
        DATE_FORMAT(je.entry_date, '%Y-%m') as month,
        m.name as mood_name,
        m.color_code,
        m.emoji,
        COUNT(*) as count
     FROM journal_entries je
     LEFT JOIN moods m ON je.mood_id = m.id
     WHERE je.user_id = ? AND je.entry_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY month, m.id
     ORDER BY month, m.sort_order",
    [$user_id]
);

// Organize trend data
$trend_months = [];
$trend_moods = [];
foreach ($trend_data as $trend) {
    $trend_months[$trend['month']] = $trend['month'];
    $trend_moods[$trend['mood_name']] = [
        'name' => $trend['mood_name'],
        'color' => $trend['color_code'],
        'emoji' => $trend['emoji']
    ];
}

// Get writing streak and total entries
$writing_streak = getWritingStreak($user_id);
$total_entries_result = $db->query("SELECT COUNT(*) as count FROM journal_entries WHERE user_id = ?", [$user_id]);
$total_entries = $total_entries_result ? $total_entries_result[0]['count'] : 0;

// Get most common mood
$most_common_mood = null;
if (!empty($mood_stats)) {
    $most_common_mood = $mood_stats[0];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mood Tracker - Journal CMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                <a href="mood_tracker.php" class="nav-link active">Mood Tracker</a>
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
            <h1>📊 Mood Tracker</h1>
            <div class="period-filter">
                <a href="?period=week" class="btn <?php echo $period === 'week' ? 'btn-primary' : 'btn-outline'; ?>">Week</a>
                <a href="?period=month" class="btn <?php echo $period === 'month' ? 'btn-primary' : 'btn-outline'; ?>">Month</a>
                <a href="?period=year" class="btn <?php echo $period === 'year' ? 'btn-primary' : 'btn-outline'; ?>">Year</a>
                <a href="?period=all" class="btn <?php echo $period === 'all' ? 'btn-primary' : 'btn-outline'; ?>">All Time</a>
            </div>
        </div>

        <!-- Mood Statistics Overview -->
        <div class="mood-overview">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">📝</div>
                    <div class="stat-content">
                        <h3><?php echo $total_entries; ?></h3>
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
                    <div class="stat-icon">
                        <?php echo $most_common_mood ? $most_common_mood['emoji'] : '😐'; ?>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $most_common_mood ? $most_common_mood['name'] : 'No data'; ?></h3>
                        <p>Most Common Mood</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">📅</div>
                    <div class="stat-content">
                        <h3><?php echo ucfirst($period); ?></h3>
                        <p>Current Period</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mood Distribution Chart -->
        <div class="chart-section">
            <div class="chart-container">
                <h3>Mood Distribution (<?php echo ucfirst($period); ?>)</h3>
                <?php if (empty($mood_stats)): ?>
                    <div class="empty-chart">
                        <p>No mood data available for this period.</p>
                        <a href="add_entry.php" class="btn btn-primary">Add Your First Entry</a>
                    </div>
                <?php else: ?>
                    <canvas id="moodChart" width="400" height="200"></canvas>
                <?php endif; ?>
            </div>
        </div>

        <!-- Mood Calendar -->
        <div class="calendar-section">
            <div class="calendar-header">
                <h3>Mood Calendar</h3>
                <div class="calendar-nav">
                    <?php
                    $prev_month = date('Y-m', strtotime($calendar_month . '-01 -1 month'));
                    $next_month = date('Y-m', strtotime($calendar_month . '-01 +1 month'));
                    $current_month_name = date('F Y', strtotime($calendar_month . '-01'));
                    ?>
                    <a href="?period=<?php echo $period; ?>&calendar=<?php echo $prev_month; ?>" class="btn btn-sm btn-outline">←</a>
                    <span class="calendar-title"><?php echo $current_month_name; ?></span>
                    <a href="?period=<?php echo $period; ?>&calendar=<?php echo $next_month; ?>" class="btn btn-sm btn-outline">→</a>
                </div>
            </div>
            
            <div class="mood-calendar">
                <?php
                $first_day = date('Y-m-01', strtotime($calendar_month . '-01'));
                $last_day = date('Y-m-t', strtotime($calendar_month . '-01'));
                $start_day = date('w', strtotime($first_day)); // 0 = Sunday
                $days_in_month = date('t', strtotime($calendar_month . '-01'));
                ?>
                
                <div class="calendar-grid">
                    <div class="calendar-header-row">
                        <div class="calendar-day-header">Sun</div>
                        <div class="calendar-day-header">Mon</div>
                        <div class="calendar-day-header">Tue</div>
                        <div class="calendar-day-header">Wed</div>
                        <div class="calendar-day-header">Thu</div>
                        <div class="calendar-day-header">Fri</div>
                        <div class="calendar-day-header">Sat</div>
                    </div>
                    
                    <?php
                    $current_date = 1;
                    for ($week = 0; $week < 6; $week++):
                        if ($current_date > $days_in_month) break;
                    ?>
                        <div class="calendar-week">
                            <?php for ($day = 0; $day < 7; $day++): ?>
                                <div class="calendar-day">
                                    <?php
                                    if (($week == 0 && $day < $start_day) || $current_date > $days_in_month) {
                                        echo '<div class="calendar-day-empty"></div>';
                                    } else {
                                        $date_str = sprintf('%s-%02d', $calendar_month, $current_date);
                                        $entry = $calendar_data[$date_str] ?? null;
                                        $is_today = $date_str === date('Y-m-d');
                                        $day_class = $is_today ? 'calendar-day-today' : 'calendar-day-normal';
                                        
                                        echo '<div class="' . $day_class . '">';
                                        echo '<div class="calendar-day-number">' . $current_date . '</div>';
                                        
                                        if ($entry) {
                                            echo '<div class="calendar-mood" style="background-color: ' . e($entry['color_code']) . '20; border-color: ' . e($entry['color_code']) . ';">';
                                            echo '<span class="calendar-mood-emoji">' . e($entry['emoji']) . '</span>';
                                            echo '</div>';
                                        }
                                        
                                        echo '</div>';
                                        $current_date++;
                                    }
                                    ?>
                                </div>
                            <?php endfor; ?>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
            
            <div class="calendar-legend">
                <h4>Mood Legend</h4>
                <div class="legend-items">
                    <?php
                    $all_moods = getAllMoods();
                    foreach ($all_moods as $mood):
                    ?>
                        <div class="legend-item">
                            <span class="legend-color" style="background-color: <?php echo e($mood['color_code']); ?>20; border-color: <?php echo e($mood['color_code']); ?>;"></span>
                            <span class="legend-emoji"><?php echo e($mood['emoji']); ?></span>
                            <span class="legend-name"><?php echo e($mood['name']); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Mood Trends -->
        <?php if (!empty($trend_data)): ?>
        <div class="trends-section">
            <h3>Mood Trends (Last 6 Months)</h3>
            <div class="trends-chart">
                <canvas id="trendsChart" width="400" height="200"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <!-- Insights -->
        <div class="insights-section">
            <h3>Insights</h3>
            <div class="insights-grid">
                <?php if (!empty($mood_stats) && is_array($mood_stats)): ?>
                    <div class="insight-card">
                        <h4>Most Frequent Mood</h4>
                        <div class="insight-content">
                            <span class="insight-emoji"><?php echo e($mood_stats[0]['emoji'] ?? '😐'); ?></span>
                            <div class="insight-text">
                                <strong><?php echo e($mood_stats[0]['name'] ?? 'Unknown'); ?></strong>
                                <p><?php echo $mood_stats[0]['count'] ?? 0; ?> entries this <?php echo $period; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (is_array($mood_stats) && count($mood_stats) > 1): ?>
                    <div class="insight-card">
                        <h4>Second Most Common</h4>
                        <div class="insight-content">
                            <span class="insight-emoji"><?php echo e($mood_stats[1]['emoji'] ?? '😐'); ?></span>
                            <div class="insight-text">
                                <strong><?php echo e($mood_stats[1]['name'] ?? 'Unknown'); ?></strong>
                                <p><?php echo $mood_stats[1]['count'] ?? 0; ?> entries this <?php echo $period; ?></p>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="insight-card">
                        <h4>Writing Consistency</h4>
                        <div class="insight-content">
                            <span class="insight-emoji">📝</span>
                            <div class="insight-text">
                                <strong><?php echo $writing_streak; ?> Day Streak</strong>
                                <p><?php echo $writing_streak > 0 ? 'Keep it up!' : 'Start your streak today!'; ?></p>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="insight-card">
                        <h4>Get Started</h4>
                        <div class="insight-content">
                            <span class="insight-emoji">🌟</span>
                            <div class="insight-text">
                                <strong>Begin Your Journey</strong>
                                <p>Start tracking your moods by creating your first journal entry!</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
    <script>
        // Mood Distribution Chart
        <?php if (!empty($mood_stats) && is_array($mood_stats)): ?>
        const moodCtx = document.getElementById('moodChart').getContext('2d');
        const moodChart = new Chart(moodCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php echo implode(',', array_map(function($stat) { return '"' . addslashes($stat['name']) . '"'; }, $mood_stats)); ?>],
                datasets: [{
                    data: [<?php echo implode(',', array_column($mood_stats, 'count')); ?>],
                    backgroundColor: [<?php echo implode(',', array_map(function($stat) { return '"' . $stat['color_code'] . '40"'; }, $mood_stats)); ?>],
                    borderColor: [<?php echo implode(',', array_map(function($stat) { return '"' . $stat['color_code'] . '"'; }, $mood_stats)); ?>],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
                    }
                }
            }
        });
        <?php endif; ?>

        // Trends Chart
        <?php if (!empty($trend_data) && is_array($trend_data) && !empty($trend_moods) && is_array($trend_moods)): ?>
        const trendsCtx = document.getElementById('trendsChart').getContext('2d');
        
        // Prepare trends data
        const trendsData = {
            labels: [<?php echo implode(',', array_map(function($month) { return '"' . date('M Y', strtotime($month . '-01')) . '"'; }, array_keys($trend_months))); ?>],
            datasets: [
                <?php
                $dataset_index = 0;
                foreach ($trend_moods as $mood_name => $mood_info):
                    $data_points = [];
                    foreach (array_keys($trend_months) as $month) {
                        $count = 0;
                        foreach ($trend_data as $trend) {
                            if ($trend['month'] === $month && $trend['mood_name'] === $mood_name) {
                                $count = $trend['count'];
                                break;
                            }
                        }
                        $data_points[] = $count;
                    }
                ?>
                {
                    label: '<?php echo addslashes($mood_name); ?>',
                    data: [<?php echo implode(',', $data_points); ?>],
                    borderColor: '<?php echo $mood_info['color']; ?>',
                    backgroundColor: '<?php echo $mood_info['color']; ?>20',
                    tension: 0.4,
                    fill: false
                }<?php echo $dataset_index < count($trend_moods) - 1 ? ',' : ''; ?>
                <?php
                $dataset_index++;
                endforeach;
                ?>
            ]
        };
        
        const trendsChart = new Chart(trendsCtx, {
            type: 'line',
            data: trendsData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
                    }
                }
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>

