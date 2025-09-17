<?php
require_once 'config.php';
$pdo = getPDO();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare("SELECT m.*, p.name as platform FROM movies m LEFT JOIN platforms p ON m.platform_id=p.id WHERE m.id = ?");
$stmt->execute([$id]);
$movie = $stmt->fetch();
if(!$movie){ header('Location: index.php'); exit; }

$genres = $pdo->prepare("SELECT g.* FROM genres g JOIN movie_genres mg ON g.id=mg.genre_id WHERE mg.movie_id = ?");
$genres->execute([$id]);
$movie_genres = $genres->fetchAll();

$reviews = $pdo->prepare("SELECT * FROM reviews WHERE movie_id = ? ORDER BY created_at DESC");
$reviews->execute([$id]);
$all_reviews = $reviews->fetchAll();

$err = '';
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_submit'])){
    $name = trim($_POST['name'] ?? 'Guest');
    $rating = (int)($_POST['rating'] ?? 8);
    $comment = trim($_POST['comment'] ?? '');
    if($rating < 1 || $rating > 10) $err = 'Rating must be between 1 and 10.';
    else {
        $ins = $pdo->prepare("INSERT INTO reviews (movie_id,name,rating,comment) VALUES (?,?,?,?)");
        $ins->execute([$id, $name, $rating, $comment]);
        header('Location: view.php?id='.$id); exit;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?= e($movie['title']) ?></title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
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
        
        .single {
            display: flex;
            gap: 40px;
            margin-top: 24px;
            background-color: var(--panel-background);
            padding: 30px;
            border-radius: 12px;
            box-shadow: var(--shadow-medium);
        }
        
        .single .left {
            flex-shrink: 0;
            width: 300px;
        }

        .single .left .large {
            width: 100%;
            height: auto;
            border-radius: 12px;
            box-shadow: var(--shadow-light);
        }
        
        .single .content {
            flex-grow: 1;
        }
        
        h2 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        h3 {
            font-size: 1.5rem;
            margin-top: 20px;
            margin-bottom: 12px;
        }

        h4 {
            font-size: 1.2rem;
            margin-top: 24px;
            margin-bottom: 12px;
        }
        
        hr {
            border: none;
            border-top: 1px solid var(--border-color);
            margin: 24px 0;
        }
        
        .review {
            padding: 16px;
            background-color: var(--input-bg);
            border-radius: 8px;
            border: 1px solid var(--border-color);
            margin-bottom: 12px;
        }
        
        .review strong {
            font-size: 1.1rem;
        }
        
        form {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        label {
            display: flex;
            flex-direction: column;
            gap: 6px;
            font-weight: 500;
            color: var(--secondary-color);
        }
        
        input[type="text"],
        input[type="number"],
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background-color: var(--panel-background);
            font-size: 1rem;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        input[type="text"]:focus,
        input[type="number"]:focus,
        textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.2);
        }
        
        button {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            background-color: var(--primary-color);
            color: white;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s ease;
            align-self: flex-start;
            margin-top: 8px;
        }
        
        button:hover {
            background-color: #3A78C2;
        }
        
        .flash {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .flash.error {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--error-color);
            border: 1px solid var(--error-color);
        }

        .footer {
            text-align: center;
            padding: 24px 0;
            font-size: 0.8rem;
            color: var(--muted-text);
        }
        
        /* SweetAlert2 Specific Styling */
        .swal2-styled.swal2-confirm {
            background-color: var(--primary-color) !important;
            border: none !important;
        }
        .swal2-styled.swal2-cancel {
            background-color: var(--secondary-color) !important;
            border: none !important;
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
            .single {
                flex-direction: column;
                padding: 20px;
            }
            .single .left {
                width: 100%;
            }
            .single .left .large {
                height: auto;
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
    <div class="single">
        <div class="left">
            <img src="<?= e($movie['poster']) ?>" alt="<?= e($movie['title']) ?>" class="large">
            <?php if($movie['trailer']): ?>
                <div style="margin-top:12px">
                    <video controls width="100%" style="border-radius:8px;border:1px solid var(--border-color)">
                        <source src="<?= e($movie['trailer']) ?>" type="video/mp4">
                    </video>
                </div>
            <?php endif; ?>
        </div>

        <div class="content">
            <h2><?= e($movie['title']) ?> <small style="color:var(--muted-text)">(<?= e($movie['year']) ?>)</small></h2>
            <p style="color:var(--muted-text);margin-top:6px">
                <strong>Platform:</strong> <?= e($movie['platform'] ?: 'Unknown') ?> • 
                <strong>Genres:</strong>
                <?php foreach($movie_genres as $g) echo e($g['name']).' '; ?>
            </p>

            <p style="line-height:1.6"><?= nl2br(e($movie['description'])) ?></p>

            <hr>

            <h3>Reviews</h3>
            <?php if (empty($all_reviews)): ?>
                <p style="color:var(--muted-text)">No reviews yet. Be the first to add one!</p>
            <?php endif; ?>
            <?php foreach($all_reviews as $r): ?>
                <div class="review">
                    <div style="display:flex;justify-content:space-between;align-items:center">
                        <strong><?= e($r['name']) ?></strong>
                        <div style="color:var(--muted-text);font-size:1.1rem;font-weight:600"><?= e($r['rating']) ?>/10</div>
                    </div>
                    <div style="color:var(--muted-text);font-size:12px;margin-bottom:8px"><?= date('F j, Y', strtotime($r['created_at'])) ?></div>
                    <div><?= nl2br(e($r['comment'])) ?></div>
                </div>
            <?php endforeach; ?>

            <h4 style="margin-top:8px">Leave a review</h4>
            <?php if($err): ?><div class="flash error"><?= e($err) ?></div><?php endif; ?>
            <form method="post" id="reviewForm">
                <label>Your name<input type="text" name="name" placeholder="Your name"></label>
                <label>Rating (1-10)<input type="number" name="rating" min="1" max="10" value="8" required></label>
                <label>Comment<textarea name="comment" rows="4" required></textarea></label>
                <button type="submit" name="review_submit">Submit Review</button>
            </form>
        </div>
    </div>

    <footer class="footer">
        &copy; <?= date('Y') ?> Movie Suggestion — Clean theme
    </footer>
</main>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    document.getElementById('reviewForm').addEventListener('submit', function(event) {
        event.preventDefault(); // Stop the form from submitting immediately

        const form = this;
        const name = form.querySelector('input[name="name"]').value;
        const rating = form.querySelector('input[name="rating"]').value;
        const comment = form.querySelector('textarea[name="comment"]').value;

        // Basic form validation
        if (!rating || rating < 1 || rating > 10 || !comment) {
            Swal.fire({
                title: 'Validation Error',
                text: 'Please provide a rating between 1 and 10 and a comment.',
                icon: 'error',
                confirmButtonColor: '#E74C3C'
            });
            return;
        }

        Swal.fire({
            title: 'Submit your review?',
            text: `You are about to submit a rating of ${rating}/10.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: 'var(--primary-color)',
            cancelButtonColor: 'var(--secondary-color)',
            confirmButtonText: 'Yes, submit it!'
        }).then((result) => {
            if (result.isConfirmed) {
                // If confirmed, submit the form
                form.submit();
            }
        });
    });
</script>

</body>
</html>