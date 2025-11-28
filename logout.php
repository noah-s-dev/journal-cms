<?php
/**
 * Logout Script for Simple Journal with Mood Tracker
 */

session_start();

// Include required files
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Logout user
logoutUser();

// Set flash message and redirect
setFlashMessage('You have been logged out successfully.', 'success');
redirect('login.php');
?>

