<?php
require_once '../config.php';
if(empty($_SESSION['admin_id'])){ header('Location: login.php'); exit; }
$pdo = getPDO();
if(isset($_GET['delete'])){
    $id = (int)$_GET['delete'];
    $row = $pdo->prepare("SELECT poster,trailer FROM movies WHERE id = ?"); $row->execute([$id]); $r = $row->fetch();
    if($r){
        if($r['poster'] && file_exists('../'.$r['poster'])) @unlink('../'.$r['poster']);
        if($r['trailer'] && file_exists('../'.$r['trailer'])) @unlink('../'.$r['trailer']);
    }
    $pdo->prepare("DELETE FROM movies WHERE id = ?")->execute([$id]);
    header('Location: manage_movies.php'); exit;
}
$movies = $pdo->query("SELECT m.*, p.name as platform FROM movies m LEFT JOIN platforms p ON m.platform_id=p.id ORDER BY created_at DESC")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Manage Movies</title>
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
            --error-color: #E74C3C;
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

        h3 {
            font-size: 1.75rem;
            font-weight: 600;
            margin-bottom: 24px;
            color: var(--text-color);
        }
        
        table.striped {
            width: 100%;
            border-collapse: collapse;
        }
        
        table.striped th, table.striped td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        
        table.striped th {
            background-color: var(--input-bg);
            font-weight: 600;
            color: var(--secondary-color);
            font-size: 0.9rem;
            text-transform: uppercase;
        }
        
        table.striped tr:nth-child(even) {
            background-color: var(--input-bg);
        }
        
        table.striped tr:hover {
            background-color: #EBF2F7;
        }
        
        table.striped td img {
            display: block;
            width: 60px;
            height: auto;
            border-radius: 6px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        a {
            color: var(--primary-color);
            text-decoration: none;
            transition: color 0.2s ease;
        }

        a:hover {
            color: #3A78C2;
            text-decoration: underline;
        }
        
        td a + a {
            margin-left: 8px;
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
            .panel {
                padding: 20px;
            }
            table.striped, table.striped thead, table.striped tbody, table.striped th, table.striped td, table.striped tr { 
                display: block; 
            }
            table.striped thead tr {
                position: absolute;
                top: -9999px;
                left: -9999px;
            }
            table.striped tr {
                border: 1px solid var(--border-color);
                border-radius: 8px;
                margin-bottom: 15px;
            }
            table.striped td {
                border: none;
                position: relative;
                padding-left: 50%;
                text-align: right;
                font-size: 0.9rem;
            }
            table.striped td:before {
                content: attr(data-label);
                position: absolute;
                left: 10px;
                width: 45%;
                padding-right: 10px;
                white-space: nowrap;
                text-align: left;
                font-weight: 600;
                color: var(--secondary-color);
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
            <a href="dashboard.php">Dashboard</a>
            <a href="movie_edit.php">Add Movie</a>
            <a href="manage_reviews.php">Reports</a>
            <a href="logout.php">Logout</a>
        </nav>
    </div>
</header>

<main class="container">
    <div class="panel">
        <h3>Movies</h3>
        <table class="striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Poster</th>
                    <th>Title</th>
                    <th>Year</th>
                    <th>Platform</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($movies as $m): ?>
                <tr>
                    <td data-label="ID"><?= e($m['id']) ?></td>
                    <td data-label="Poster">
                        <?php if($m['poster']): ?>
                            <img src="../<?= e($m['poster']) ?>" alt="Poster for <?= e($m['title']) ?>">
                        <?php endif; ?>
                    </td>
                    <td data-label="Title"><?= e($m['title']) ?></td>
                    <td data-label="Year"><?= e($m['year']) ?></td>
                    <td data-label="Platform"><?= e($m['platform']) ?></td>
                    <td data-label="Actions">
                        <a href="movie_edit.php?id=<?= $m['id'] ?>">Edit</a> | 
                        <a href="manage_movies.php?delete=<?= $m['id'] ?>" onclick="return confirm('Are you sure you want to delete this movie?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
</body>
</html>