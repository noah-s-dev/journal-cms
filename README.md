# 📖 Journal CMS - Simple Journal with Mood Tracker

A modern, user-friendly journaling application that combines traditional journaling with mood tracking capabilities. Built with PHP and MySQL, this application provides a secure and intuitive platform for users to document their daily experiences and monitor their emotional well-being.

## 🚀 Technologies Used

- **Backend:** PHP 7.4+
- **Database:** MySQL 8.0+
- **Frontend:** HTML5, CSS3, JavaScript
- **Styling:** Custom CSS with responsive design
- **Charts:** Chart.js for mood analytics
- **Security:** Bcrypt password hashing, session management
- **Server:** Apache/Nginx compatible

## 📋 Project Overview

Journal CMS is a comprehensive journaling platform designed to help users maintain personal diaries while tracking their emotional states over time. The application features a clean, intuitive interface that makes daily journaling a simple and rewarding habit.

### Core Concepts
- **Daily Journaling:** Create, edit, and manage personal journal entries
- **Mood Tracking:** Monitor emotional patterns with visual analytics
- **User Management:** Secure authentication and profile management
- **Data Analytics:** Insights into writing habits and mood trends

## ✨ Key Features

### 📝 Journal Management
- Create, edit, and delete journal entries
- Rich text content with automatic word counting
- Tag-based organization system
- Date-based entry management
- Private entry support

### 😊 Mood Tracking
- 10 predefined mood categories with emojis
- Color-coded mood visualization
- Monthly mood statistics and trends
- Mood distribution charts
- Writing streak tracking

### 🔍 Search & Filter
- Full-text search across entries
- Filter by mood, date range, and tags
- Advanced search capabilities
- Quick access to recent entries

### 👤 User Experience
- Responsive design for all devices
- Intuitive navigation and interface
- Real-time form validation
- Flash message notifications
- Session management and security

## 👥 User Roles

### Regular User
- Create and manage personal journal entries
- Track daily moods and emotions
- View personal statistics and insights
- Manage profile information
- Search and filter personal entries

### System Administrator
- Database setup and configuration
- Sample data management
- System maintenance and updates

## 📁 Project Structure

```
journal-cms/
├── config/
│   └── database.php          # Database configuration
├── includes/
│   ├── auth.php             # Authentication functions
│   └── functions.php        # Utility functions
├── sql/
│   ├── schema.sql           # Database structure
│   └── sample_data.sql      # Sample data
├── assets/
│   ├── css/
│   │   └── style.css        # Application styling
│   └── js/
│       └── main.js          # JavaScript functionality
├── dashboard.php            # Main dashboard
├── login.php               # User authentication
├── register.php            # User registration
├── add_entry.php           # Create journal entries
├── edit_entry.php          # Edit journal entries
├── view_entry.php          # View journal entries
├── search.php              # Search functionality
├── mood_tracker.php        # Mood tracking and analytics
├── profile.php             # User profile management
├── logout.php              # User logout
├── setup.php               # Database setup
└── README.md               # Project documentation
```

## ⚙️ Setup Instructions

### Prerequisites
- PHP 7.4 or higher
- MySQL 8.0 or higher
- Web server (Apache/Nginx)
- Modern web browser

### Installation Steps

1. **Clone or Download the Project**
   ```bash
   # Place the project in your web server directory
   # Example: C:\xampp\htdocs\journal-cms
   ```

2. **Configure Database**
   - Open `config/database.php`
   - Update database credentials:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_NAME', 'journal_cms');
     define('DB_USER', 'your_username');
     define('DB_PASS', 'your_password');
     ```

3. **Run Setup Script**
   - Navigate to `http://localhost/journal-cms/setup.php`
   - Click "Test Connection" to verify database access
   - Click "Initialize Database" to create tables
   - Click "Load Sample Data" to insert sample users

4. **Access the Application**
   - Go to `http://localhost/journal-cms/login.php`
   - Use demo credentials:
     - Username: `demo_user`
     - Password: `password123`

### Database Setup
The application will automatically create the following tables:
- `users` - User accounts and profiles
- `moods` - Predefined mood categories
- `journal_entries` - Journal entries and content
- `user_sessions` - Session management

## 📱 Usage

### Getting Started
1. **Register an Account** or use the demo account
2. **Create Your First Entry** using the "New Entry" button
3. **Select a Mood** for each entry to track emotions
4. **Add Tags** to organize and categorize entries
5. **View Analytics** in the mood tracker section

### Daily Journaling
- Write entries about your day, thoughts, or experiences
- Choose the mood that best represents your emotional state
- Add relevant tags for easy searching later
- Review your writing streak and progress

### Mood Tracking
- Monitor emotional patterns over time
- View monthly mood distributions
- Track writing consistency and habits
- Analyze trends and insights

## 🎯 Intended Use

### Personal Development
- **Self-reflection:** Regular journaling for personal growth
- **Emotional awareness:** Understanding mood patterns and triggers
- **Habit building:** Developing consistent writing practices
- **Memory preservation:** Documenting life experiences and milestones

### Educational Purposes
- **Learning PHP/MySQL:** Study modern web development practices
- **Database design:** Understand relational database concepts
- **Security implementation:** Learn authentication and session management
- **Responsive design:** Study modern CSS and JavaScript techniques

### Professional Development
- **Portfolio projects:** Demonstrate full-stack development skills
- **Code review:** Practice clean, maintainable code writing
- **Documentation:** Learn proper project documentation
- **Testing:** Practice debugging and error handling

## 🔒 Security Features

- **Password Security:** Bcrypt hashing with salt
- **Session Management:** Secure session handling
- **SQL Injection Protection:** Prepared statements
- **XSS Prevention:** Input sanitization and output escaping
- **CSRF Protection:** Form token validation

## 🚀 Performance Features

- **Database Optimization:** Proper indexing and queries
- **Responsive Design:** Mobile-first approach
- **Efficient Queries:** Optimized database operations
- **Caching:** Session-based data management


## 📄 License

**License for RiverTheme**

RiverTheme makes this project available for demo, instructional, and personal use. You can ask for or buy a license from [RiverTheme.com](https://RiverTheme.com) if you want a pro website, sophisticated features, or expert setup and assistance. A Pro license is needed for production deployments, customizations, and commercial use.

**Disclaimer**

The free version is offered "as is" with no warranty and might not function on all devices or browsers. It might also have some coding or security flaws. For additional information or to get a Pro license, please get in touch with [RiverTheme.com](https://RiverTheme.com).

---

**Developed by RiverTheme**

*Journal CMS - Making personal reflection and mood tracking simple and beautiful.*