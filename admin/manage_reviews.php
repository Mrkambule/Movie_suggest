<?php
require_once '../config.php';
if(empty($_SESSION['admin_id'])){ header('Location: login.php'); exit; }
$pdo = getPDO();
if(isset($_GET['delete'])){
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$id]);
    header('Location: manage_reviews.php'); exit;
}
$reviews = $pdo->query("SELECT r.*, m.title FROM reviews r LEFT JOIN movies m ON m.id=r.movie_id ORDER BY r.created_at DESC")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Manage Reviews</title>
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

        a {
            color: var(--primary-color);
            text-decoration: none;
            transition: color 0.2s ease;
        }

        a:hover {
            color: #3A78C2;
            text-decoration: underline;
        }
        
        /* SweetAlert2 specific styles */
        .swal2-styled.swal2-confirm {
            background-color: var(--error-color) !important;
            border-color: var(--error-color) !important;
            box-shadow: none !important;
        }
        .swal2-styled.swal2-cancel {
            background-color: var(--secondary-color) !important;
            border-color: var(--secondary-color) !important;
            box-shadow: none !important;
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
            <a href="manage_movies.php">Movies</a>
            <a href="logout.php">Logout</a>
        </nav>
    </div>
</header>

<main class="container">
    <div class="panel">
        <h3>Reviews</h3>
        <table class="striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Movie</th>
                    <th>Name</th>
                    <th>Rating</th>
                    <th>Comment</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($reviews as $r): ?>
                <tr>
                    <td data-label="ID"><?= e($r['id']) ?></td>
                    <td data-label="Movie"><?= e($r['title']) ?></td>
                    <td data-label="Name"><?= e($r['name']) ?></td>
                    <td data-label="Rating"><?= e($r['rating']) ?></td>
                    <td data-label="Comment"><?= e(substr($r['comment'],0,80)) ?>...</td>
                    <td data-label="Action"><a href="manage_reviews.php?delete=<?= $r['id'] ?>" class="delete-review">Delete</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    document.querySelectorAll('.delete-review').forEach(link => {
        link.addEventListener('click', function(event) {
            event.preventDefault(); // Prevent the default link action
            
            const deleteUrl = this.href;

            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#E74C3C',
                cancelButtonColor: '#5C6773',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = deleteUrl;
                }
            });
        });
    });
</script>

</body>
</html>