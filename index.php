<?php require_once 'config.php';
$page = max(1, intval($_GET['page'] ?? 1));
$offset = ($page - 1) * POSTS_PER_PAGE;
$cat = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';

$where = "WHERE p.status = 'published'";
$params = [];
if ($cat) { $where .= " AND c.slug = ?"; $params[] = $cat; }
if ($search) { $where .= " AND (p.title LIKE ? OR p.content LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }

$stmt = $pdo->prepare("SELECT p.*, u.full_name as author, c.name as category_name, c.slug as category_slug FROM posts p LEFT JOIN users u ON p.author_id = u.id LEFT JOIN categories c ON p.category_id = c.id $where ORDER BY p.created_at DESC LIMIT " . POSTS_PER_PAGE . " OFFSET $offset");
$params ? $stmt->execute($params) : $stmt->execute();
$posts = $stmt->fetchAll();

$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM posts p LEFT JOIN categories c ON p.category_id = c.id $where");
$params ? $totalStmt->execute($params) : $totalStmt->execute();
$total = $totalStmt->fetchColumn();
$totalPages = ceil($total / POSTS_PER_PAGE);
$categories = getCategories();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root{--bg:#0f172a;--card:rgba(255,255,255,0.03)}
        body{background:var(--bg);color:#fff;font-family:'Segoe UI',sans-serif}
        .navbar{background:rgba(15,23,42,0.95)!important;backdrop-filter:blur(10px);border-bottom:1px solid rgba(255,255,255,0.06)}
        .post-card{background:var(--card);border:1px solid rgba(255,255,255,0.06);border-radius:16px;overflow:hidden;transition:all 0.3s}
        .post-card:hover{transform:translateY(-4px);border-color:rgba(139,92,246,0.3)}
        .post-image{height:180px;background:linear-gradient(135deg,#667eea,#764ba2);display:flex;align-items:center;justify-content:center;font-size:48px}
        .post-body{padding:20px}
        .post-title{color:#fff;font-size:18px;font-weight:600;margin-bottom:8px;text-decoration:none}
        .post-title:hover{color:#8b5cf6}
        .post-excerpt{color:rgba(255,255,255,0.5);font-size:14px;line-height:1.6;margin-bottom:12px}
        .post-meta{display:flex;justify-content:space-between;color:rgba(255,255,255,0.3);font-size:12px}
        .category-badge{background:rgba(139,92,246,0.15);color:#c4b5fd;padding:4px 10px;border-radius:20px;font-size:11px;text-decoration:none}
        .search-box{max-width:400px;margin:0 auto 30px}
        .search-box input{width:100%;padding:12px 16px;background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.15);border-radius:12px;color:#fff;outline:none}
        .search-box input:focus{border-color:#8b5cf6}
        .pagination .page-link{background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#fff}
        .pagination .page-item.active .page-link{background:#8b5cf6;border-color:#8b5cf6}
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php"><i class="bi bi-journal-richtext"></i> Blog</a>
            <div class="navbar-nav ms-auto">
                <?php if(isLoggedIn()): ?>
                    <a class="nav-link" href="admin.php"><i class="bi bi-speedometer2"></i> Panel</a>
                    <a class="nav-link" href="logout.php"><i class="bi bi-box-arrow-right"></i> Çıkış</a>
                <?php else: ?>
                    <a class="nav-link" href="login.php"><i class="bi bi-box-arrow-in-right"></i> Giriş</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <?php if($flash): ?><div class="alert alert-<?=$flash[0]==='success'?'success':'danger'?> alert-dismissible fade show" style="border-radius:10px;"><?=$flash[1]?><button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button></div><?php endif; ?>

        <div class="text-center mb-4">
            <h1 style="font-size:36px">Blog Yazıları</h1>
            <p style="color:rgba(255,255,255,0.4)">Teknoloji, yazılım ve tasarım hakkında yazılar</p>
        </div>

        <div class="search-box">
            <form method="GET">
                <input type="text" name="search" placeholder="Yazı ara..." value="<?= sanitize($search) ?>">
            </form>
        </div>

        <div class="d-flex gap-2 justify-content-center mb-4 flex-wrap">
            <a href="index.php" class="category-badge <?= !$cat ? 'bg-primary' : '' ?>">Tümü</a>
            <?php foreach($categories as $c): ?>
                <a href="?category=<?=$c['slug']?>" class="category-badge <?= $cat===$c['slug'] ? 'bg-primary' : '' ?>"><?= $c['name'] ?></a>
            <?php endforeach; ?>
        </div>

        <div class="row g-4">
            <?php foreach($posts as $post): ?>
            <div class="col-md-4">
                <div class="post-card">
                    <div class="post-image"><i class="bi bi-file-text"></i></div>
                    <div class="post-body">
                        <a href="post.php?slug=<?=$post['slug']?>" class="post-title"><?= sanitize($post['title']) ?></a>
                        <p class="post-excerpt"><?= sanitize($post['excerpt'] ?? mb_substr($post['content'], 0, 100)) ?></p>
                        <div class="post-meta">
                            <span><i class="bi bi-person"></i> <?= sanitize($post['author'] ?? 'Yazar') ?></span>
                            <span><i class="bi bi-eye"></i> <?= $post['views'] ?></span>
                            <span><?= timeAgo($post['created_at']) ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if($totalPages > 1): ?>
        <nav class="mt-5"><ul class="pagination justify-content-center">
            <?php for($i=1; $i<=$totalPages; $i++): ?>
            <li class="page-item <?= $i==$page?'active':'' ?>"><a class="page-link" href="?page=<?=$i?><?= $cat ? "&category=$cat" : '' ?><?= $search ? "&search=$search" : '' ?>"><?= $i ?></a></li>
            <?php endfor; ?>
        </ul></nav>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
