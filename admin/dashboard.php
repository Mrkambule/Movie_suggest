<?php
require_once '../config.php';
if(empty($_SESSION['admin_id'])){ header('Location: login.php'); exit; }
$pdo = getPDO();
$totalMovies = $pdo->query("SELECT COUNT(*) as c FROM movies")->fetch()['c'];
$totalReviews = $pdo->query("SELECT COUNT(*) as c FROM reviews")->fetch()['c'];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Admin Dashboard</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        :root {
            --primary-color: #4A90E2;
            --secondary-color: #5C6773;
            --background-color: #F4F7F9;
            --panel-background: #FFFFFF;
            --text-color: #333333;
            --border-color: #E1E8EE;
            --input-bg: #F9FBFC;
            --accent-color: #2ECC71; /* A nice green for accent */
            --muted-text: #95A5A6;
            --font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            --shadow-light: 0 4px 6px rgba(0, 0, 0, 0.05);
            --shadow-medium: 0 8px 15px rgba(0, 0, 0, 0.1);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: var(--font-family);
            background-color: var(--background-color);
            color: var(--text-color);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            padding-top: 60px; /* Space for the fixed header */
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .header {
            background-color: var(--panel-background);
            box-shadow: var(--shadow-light);
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
        }

        .header .inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 20px;
            max-width: 900px;
            margin: 0 auto;
        }
        
        .header .brand {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .header .brand .logo {
            background-color: var(--primary-color);
            color: white;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            font-weight: bold;
        }

        .header .brand .site-title {
            font-size: 1.25rem;
            font-weight: 600;
        }

        .header nav a {
            color: var(--secondary-color);
            text-decoration: none;
            padding: 8px 12px;
            border-radius: 6px;
            transition: background-color 0.2s ease;
        }

        .header nav a:hover {
            background-color: var(--border-color);
        }
        
        .panel {
            background-color: var(--panel-background);
            padding: 30px;
            border-radius: 12px;
            box-shadow: var(--shadow-medium);
            margin-top: 24px;
        }
        
        .dashboard-grid {
            display: flex;
            gap: 24px;
            flex-wrap: wrap;
            justify-content: center;
            margin-top: 24px;
        }
        
        .stat-card {
            flex: 1;
            min-width: 250px;
            background-color: var(--panel-background);
            padding: 30px;
            border-radius: 12px;
            box-shadow: var(--shadow-medium);
            text-align: center;
        }

        .stat-card h3 {
            font-size: 1.25rem;
            margin-top: 0;
            margin-bottom: 10px;
            color: var(--secondary-color);
        }

        .stat-card .value {
            font-size: 3rem;
            font-weight: 700;
            color: var(--accent-color);
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .header .inner {
                flex-direction: column;
                gap: 15px;
            }
            .header nav {
                width: 100%;
                display: flex;
                justify-content: center;
                flex-wrap: wrap;
            }
            .dashboard-grid {
                flex-direction: column;
                gap: 16px;
            }
            .stat-card {
                min-width: unset;
                width: 100%;
            }
        }
    </style>
</head>
<body>

<header class="header">
    <div class="inner">
        <div class="brand">
            <div class="logo">MS</div>
            <div>
                <div class="site-title">Admin</div>
            </div>
        </div>
        <nav>
            <a href="manage_movies.php">Manage Movies</a>
            <a href="manage_reviews.php">Manage Reviews</a>
            <a href="logout.php">Logout</a>
        </nav>
    </div>
</header>
<main class="container">
    <div class="dashboard-grid">
        <div class="stat-card">
            <h3>Total Movies</h3>
            <div class="value"><?= e($totalMovies) ?></div>
        </div>
        <div class="stat-card">
            <h3>Total Reviews</h3>
            <div class="value"><?= e($totalReviews) ?></div>
        </div>
    </div>
</main>
</body>
</html>