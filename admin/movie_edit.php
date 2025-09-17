<?php
require_once '../config.php';
if(empty($_SESSION['admin_id'])){ header('Location: login.php'); exit; }
$pdo = getPDO();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$genres = $pdo->query("SELECT * FROM genres ORDER BY name")->fetchAll();
$platforms = $pdo->query("SELECT * FROM platforms ORDER BY name")->fetchAll();

if($id){
    $stmt = $pdo->prepare("SELECT * FROM movies WHERE id = ?"); $stmt->execute([$id]); $movie = $stmt->fetch();
    if(!$movie){ header('Location: manage_movies.php'); exit; }
} else { $movie = null; }

$err = '';
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $title = $_POST['title'] ?? '';
    $desc = $_POST['description'] ?? '';
    $year = (int)($_POST['year'] ?? 0);
    $rating = floatval($_POST['rating'] ?? 0);
    $platform = (int)($_POST['platform'] ?? 0);

    $posterPath = $movie['poster'] ?? '';
    if(!empty($_FILES['poster']['name'])){
        $file = $_FILES['poster'];
        $allowed = ['image/jpeg','image/png','image/gif'];
        if($file['size'] <= 6*1024*1024 && in_array($file['type'],$allowed)){
            $fname = 'uploads/'.time().'_'.preg_replace('/[^a-z0-9.\-_]/i','_',$file['name']);
            if(move_uploaded_file($file['tmp_name'],'../'.$fname)){
                if($posterPath && file_exists('../'.$posterPath)) @unlink('../'.$posterPath);
                $posterPath = $fname;
            }
        } else $err = 'Invalid poster file.';
    }

    $trailerPath = $movie['trailer'] ?? '';
    if(!empty($_FILES['trailer']['name'])){
        $file = $_FILES['trailer'];
        $allowed = ['video/mp4','video/quicktime'];
        if($file['size'] <= 50*1024*1024 && in_array($file['type'],$allowed)){
            $fname = 'uploads/'.time().'_'.preg_replace('/[^a-z0-9.\-_]/i','_',$file['name']);
            if(move_uploaded_file($file['tmp_name'],'../'.$fname)){
                if($trailerPath && file_exists('../'.$trailerPath)) @unlink('../'.$trailerPath);
                $trailerPath = $fname;
            }
        } else $err = 'Invalid trailer file.';
    }

    if(!$err){
        if($id){
            $upd = $pdo->prepare("UPDATE movies SET title=?,description=?,poster=?,trailer=?,year=?,rating=?,platform_id=? WHERE id=?");
            $upd->execute([$title,$desc,$posterPath,$trailerPath,$year,$rating,$platform,$id]);
            $pdo->prepare("DELETE FROM movie_genres WHERE movie_id = ?")->execute([$id]);
        } else {
            $ins = $pdo->prepare("INSERT INTO movies (title,description,poster,trailer,year,rating,platform_id) VALUES (?,?,?,?,?,?,?)");
            $ins->execute([$title,$desc,$posterPath,$trailerPath,$year,$rating,$platform]);
            $id = $pdo->lastInsertId();
        }
        $sel = $_POST['genres'] ?? [];
        $stmt = $pdo->prepare("INSERT INTO movie_genres (movie_id,genre_id) VALUES (?,?)");
        foreach($sel as $g){
            $stmt->execute([$id,(int)$g]);
        }
        header('Location: manage_movies.php'); exit;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?= $movie ? 'Edit' : 'Add' ?> Movie</title>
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

        form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        label {
            font-weight: 500;
            color: var(--secondary-color);
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 0.95rem;
        }
        
        label.inline {
            flex-direction: row;
            align-items: center;
        }

        input[type="text"],
        input[type="number"],
        input[type="file"],
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background-color: var(--input-bg);
            font-size: 1rem;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
            color: var(--text-color);
        }

        input[type="file"] {
            padding: 0;
            border: none;
            background: transparent;
        }

        input[type="file"]::-webkit-file-upload-button {
            padding: 8px 16px;
            border: none;
            background: var(--primary-color);
            color: white;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: background-color 0.2s ease;
        }
        
        input[type="file"]::-webkit-file-upload-button:hover {
            background: #3A78C2;
        }

        input[type="text"]:focus,
        input[type="number"]:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.2);
        }

        textarea {
            resize: vertical;
            min-height: 120px;
        }

        input[type="checkbox"] {
            margin-right: 6px;
            accent-color: var(--primary-color);
        }
        
        .checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }
        
        .checkbox-group label {
            display: inline-flex;
            align-items: center;
            font-weight: normal;
        }

        button, .btn, a.btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.1s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        button[type="submit"] {
            background-color: var(--primary-color);
            color: white;
        }

        button[type="submit"]:hover {
            background-color: #3A78C2;
        }
        
        .button-group {
            display: flex;
            gap: 12px;
            margin-top: 12px;
        }
        
        a.btn {
            background-color: var(--secondary-color);
            color: white;
        }
        
        a.btn:hover {
            background-color: #4C5761;
        }

        a.btn.ghost {
            background-color: transparent;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
        }

        a.btn.ghost:hover {
            background-color: rgba(74, 144, 226, 0.1);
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

        /* Specific SweetAlert2 styling */
        .swal2-styled.swal2-confirm {
            background-color: var(--primary-color) !important;
            border-color: var(--primary-color) !important;
        }
        .swal2-styled.swal2-cancel {
            background-color: var(--secondary-color) !important;
            border-color: var(--secondary-color) !important;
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
            <a href="manage_movies.php">Movies</a>
            <a href="logout.php">Logout</a>
        </nav>
    </div>
</header>

<main class="container">
    <div class="panel">
        <h3><?= $movie ? 'Edit' : 'Add' ?> Movie</h3>
        <?php if($err): ?><div class="flash error"><?= e($err) ?></div><?php endif; ?>
        <form method="post" enctype="multipart/form-data" id="movieForm">
            <label>Title
                <input type="text" name="title" required value="<?= e($movie['title'] ?? '') ?>">
            </label>
            <label>Year
                <input type="number" name="year" value="<?= e($movie['year'] ?? '') ?>">
            </label>
            <label>Rating
                <input type="number" step="0.1" name="rating" value="<?= e($movie['rating'] ?? '') ?>">
            </label>
            <label>Platform
                <select name="platform">
                    <option value="">-- Select --</option>
                    <?php foreach($platforms as $p): ?>
                        <option value="<?= $p['id'] ?>" <?= isset($movie['platform_id']) && $movie['platform_id']==$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Genres
                <div class="checkbox-group">
                    <?php 
                        $selected_genres = $movie ? array_column($pdo->query("SELECT genre_id FROM movie_genres WHERE movie_id={$id}")->fetchAll(), 'genre_id') : [];
                        foreach($genres as $g): 
                    ?>
                        <label>
                            <input type="checkbox" name="genres[]" value="<?= $g['id'] ?>" <?= in_array($g['id'], $selected_genres) ? 'checked' : '' ?>>
                            <?= e($g['name']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </label>
            <label>Description
                <textarea name="description" rows="6"><?= e($movie['description'] ?? '') ?></textarea>
            </label>
            <label>Poster (jpg/png)
                <input type="file" name="poster" accept="image/*">
            </label>
            <label>Trailer (mp4)
                <input type="file" name="trailer" accept="video/mp4">
            </label>
            <div class="button-group">
                <button type="submit">Save</button>
                <a href="manage_movies.php" class="btn">Cancel</a>
            </div>
        </form>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    document.getElementById('movieForm').addEventListener('submit', function(event) {
        event.preventDefault(); // Stop the form from submitting immediately
        
        const form = this;
        const submitBtn = form.querySelector('button[type="submit"]');
        const isEditing = <?= $id ? 'true' : 'false' ?>;
        
        Swal.fire({
            title: isEditing ? 'Confirm Update' : 'Confirm Add',
            text: isEditing ? "Are you sure you want to save these changes?" : "Are you sure you want to add this new movie?",
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, save it!',
            cancelButtonText: 'No, cancel',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                // If confirmed, change the button text and submit the form
                submitBtn.textContent = isEditing ? 'Saving...' : 'Adding...';
                form.submit();
            }
        });
    });
</script>

</body>
</html>