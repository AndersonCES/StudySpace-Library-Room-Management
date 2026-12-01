<?php
// Include AFTER page logic (redirects must happen before any output).
require_once 'functions.php';
$page_title = $page_title ?? 'StudySpace';
$body_class = $body_class ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($page_title); ?> | StudySpace</title>
    <meta name="description" content="StudySpace: book discussion rooms at Taylor's University Library.">
    <link rel="icon" href="favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="style.css?v=<?php echo (int) @filemtime(__DIR__ . '/style.css'); ?>">
</head>
<body class="<?php echo e($body_class); ?>">
    <header class="site-header">
        <nav class="navbar container" aria-label="Main navigation">
            <a href="index.php" class="brand" aria-label="StudySpace home">
                <img src="default-white.png" alt="Taylor's University" class="brand-logo">
                <span class="brand-name">Study<strong>Space</strong></span>
            </a>

            <button type="button" class="nav-toggle" id="nav-toggle" aria-expanded="false" aria-controls="nav-links">
                <span class="nav-toggle-bar"></span>
                <span class="nav-toggle-bar"></span>
                <span class="nav-toggle-bar"></span>
                <span class="visually-hidden">Toggle menu</span>
            </button>

            <ul class="nav-links" id="nav-links">
                <?php
                echo nav_link('index.php', 'Home');
                echo nav_link('availability.php', 'Availability');
                if (is_logged_in()) {
                    if (is_admin()) {
                        echo nav_link('admin_dashboard.php', 'Manage Rooms');
                        echo nav_link('admin_bookings.php', 'All Bookings');
                        echo nav_link('summary.php', 'Daily Summary');
                    } else {
                        echo nav_link('book.php', 'Book a Room');
                        echo nav_link('manage.php', 'My Bookings');
                    }
                    echo nav_link('about.php', 'About');
                    echo nav_link('logout.php', 'Log out', 'nav-cta');
                } else {
                    echo nav_link('about.php', 'About');
                    echo nav_link('login.php', 'Log in');
                    echo nav_link('register.php', 'Register', 'nav-cta');
                }
                ?>
            </ul>
        </nav>
    </header>

    <main>
        <?php if (!empty($_SESSION['flash'])): ?>
            <div class="container flash-area" aria-live="polite">
                <?php foreach ($_SESSION['flash'] as $flash_item): ?>
                    <div class="alert alert-<?php echo e($flash_item['type']); ?>" role="alert">
                        <span><?php echo e($flash_item['text']); ?></span>
                        <button type="button" class="alert-close" aria-label="Dismiss message">&times;</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php unset($_SESSION['flash']); ?>
        <?php endif; ?>
