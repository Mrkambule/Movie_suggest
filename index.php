<?php
require_once 'config.php';
$pdo = getPDO();
$genres = $pdo->query("SELECT * FROM genres ORDER BY name")->fetchAll();
$genre_id = isset($_GET['genre']) ? (int)$_GET['genre'] : 0;
if($genre_id){
    $stmt = $pdo->prepare("SELECT m.* FROM movies m JOIN movie_genres mg ON m.id=mg.movie_id WHERE mg.genre_id = ? ORDER BY m.created_at DESC");
    $stmt->execute([$genre_id]);
    $movies = $stmt->fetchAll();
} else {
    $movies = $pdo->query("SELECT * FROM movies ORDER BY created_at DESC")->fetchAll();
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Movie Suggestion</title>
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

        .searchbar {
            margin-top: 24px;
            display: flex;
            gap: 10px;
        }

        .searchbar input[type="search"] {
            flex: 1;
            padding: 12px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background-color: var(--input-bg);
            font-size: 1rem;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .searchbar input[type="search"]:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.2);
        }

        .searchbar button {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            background-color: var(--primary-color);
            color: white;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }

        .searchbar button:hover {
            background-color: #3A78C2;
        }

        .layout {
            display: flex;
            gap: 20px;
            margin-top: 24px;
        }
        
        .sidebar {
            width: 250px;
            flex-shrink: 0;
        }
        
        .panel {
            background-color: var(--panel-background);
            padding: 20px;
            border-radius: 12px;
            box-shadow: var(--shadow-light);
        }

        .genres {
            list-style: none;
        }

        .genres li a {
            display: block;
            padding: 8px 12px;
            color: var(--secondary-color);
            text-decoration: none;
            border-radius: 6px;
            transition: background-color 0.2s ease;
        }

        .genres li a:hover {
            background-color: var(--border-color);
            color: var(--text-color);
        }

        .grid {
            flex-grow: 1;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .card {
            background-color: var(--panel-background);
            border-radius: 12px;
            box-shadow: var(--shadow-light);
            overflow: hidden;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-medium);
        }
        
        .card .poster {
            width: 100%;
            height: 300px;
            object-fit: cover;
            display: block;
        }
        
        .card .body {
            padding: 16px;
        }
        
        .card h3 {
            font-size: 1.1rem;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .card p {
            font-size: 0.9rem;
            color: var(--secondary-color);
            margin-bottom: 12px;
        }
        
        .card .meta {
            font-size: 0.8rem;
            color: var(--muted-text);
        }

        .footer {
            text-align: center;
            padding: 24px 0;
            font-size: 0.8rem;
            color: var(--muted-text);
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
            .layout {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
            }
            .grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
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
                <div class="site-title">Movie Suggestion</div>
                <div style="font-size:12px;color:var(--muted-text)">Clean · Minimal · Elegant</div>
            </div>
        </div>
        <nav>
            <a href="index.php">Home</a>
            <a href="search.php">Search</a>
            <a href="admin/login.php">Admin</a>
        </nav>
    </div>
</header>

<main class="container">
    <div class="searchbar">
        <form method="get" action="search.php" style="display:flex;flex:1">
            <input type="search" name="q" placeholder="Search movies, actors, descriptions..." aria-label="Search">
            <button type="submit">Search</button>
        </form>
    </div>

    <div class="layout">
        <aside class="sidebar">
            <div class="panel">
                <h4 style="margin:0 0 8px 0">Genres</h4>
                <ul class="genres">
                    <li><a href="index.php">All</a></li>
                    <?php foreach($genres as $g): ?>
                        <li><a href="index.php?genre=<?= $g['id'] ?>"><?= e($g['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </aside>

        <section class="grid">
            <?php foreach($movies as $m): ?>
                <article class="card">
                    <a href="view.php?id=<?= $m['id'] ?>" style="text-decoration:none;color:inherit">
                        <img class="poster" src="<?= e($m['poster']) ?>" alt="<?= e($m['title']) ?>">
                        <div class="body">
                            <h3><?= e($m['title']) ?> <small style="color:var(--muted-text);font-weight:500"> (<?= e($m['year']) ?>)</small></h3>
                            <p><?= e(substr($m['description'],0,110)) ?>...</p>
                            <div class="meta">
                                <div>Rating: <?= e($m['rating']) ?: 'N/A' ?></div>
                            </div>
                        </div>
                    </a>
                </article>
            <?php endforeach; ?>
        </section>
    </div>

    <footer class="footer">
        &copy; <?= date('Y') ?> Movie Suggestion — Clean theme
    </footer>
</main>
</body>
</html>