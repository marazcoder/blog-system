<?php require_once 'config.php';
$slug = $_GET['slug'] ?? '';
$stmt = $pdo->prepare("SELECT p.*, u.full_name as author, c.name as category_name FROM posts p LEFT JOIN users u ON p.author_id = u.id LEFT JOIN categories c ON p.category_id = c.id WHERE p.slug = ? AND p.status = 'published'");
$stmt->execute([$slug]);
$post = $stmt->fetch();
if (!$post) { redirect('index.php'); }

$pdo->prepare("UPDATE posts SET views = views + 1 WHERE id = ?")->execute([$post['id']]);

$comments = $pdo->prepare("SELECT * FROM comments WHERE post_id = ? AND status = 'approved' ORDER BY created_at DESC");
$comments->execute([$post['id']]);
$comments = $comments->fetchAll();

$tags = $pdo->prepare("SELECT t.* FROM tags t JOIN post_tags pt ON t.id = pt.tag_id WHERE pt.post_id = ?");
$tags->execute([$post['id']]);
$tags = $tags->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment'])) {
    $content = sanitize($_POST['content']);
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    if ($content) {
        $stmt = $pdo->prepare("INSERT INTO comments (post_id, user_id, author_name, author_email, content) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$post['id'], $_SESSION['user_id'] ?? null, $name, $email, $content]);
        flash('success', 'Yorumunuz onay bekliyor.');
        redirect("post.php?slug=$slug");
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($post['title']) ?> - Blog</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root{--bg:#0f172a}
        body{background:var(--bg);color:#fff;font-family:'Segoe UI',sans-serif}
        .navbar{background:rgba(15,23,42,0.95)!important;backdrop-filter:blur(10px);border-bottom:1px solid rgba(255,255,255,0.06)}
        .post-content{background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.06);border-radius:16px;padding:40px}
        .post-content h1{font-size:32px;margin-bottom:16px}
        .post-meta{display:flex;gap:20px;color:rgba(255,255,255,0.4);font-size:14px;margin-bottom:24px;flex-wrap:wrap}
        .post-body{color:rgba(255,255,255,0.8);font-size:16px;line-height:1.8;white-space:pre-line}
        .tag-badge{background:rgba(139,92,246,0.15);color:#c4b5fd;padding:4px 12px;border-radius:20px;font-size:12px;text-decoration:none}
        .comment{background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.06);border-radius:12px;padding:16px;margin-bottom:12px}
        .comment-author{font-weight:600;color:#8b5cf6}
        .comment-date{color:rgba(255,255,255,0.3);font-size:12px}
        .form-control,.form-select{background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.15);color:#fff;border-radius:10px}
        .form-control:focus{background:rgba(255,255,255,0.12);border-color:#8b5cf6;color:#fff}
        textarea.form-control{min-height:120px}
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container"><a class="navbar-brand fw-bold" href="index.php"><i class="bi bi-journal-richtext"></i> Blog</a></div>
    </nav>
    <div class="container py-5">
        <a href="index.php" style="color:rgba(255,255,255,0.5);text-decoration:none;font-size:14px;"><i class="bi bi-arrow-left"></i> Yazı Listesine Dön</a>
        <?php $flash = getFlash(); if($flash): ?><div class="alert alert-<?=$flash[0]==='success'?'success':'danger'?> mt-3" style="border-radius:10px;"><?=$flash[1]?></div><?php endif; ?>
        <div class="post-content mt-4">
            <h1><?= sanitize($post['title']) ?></h1>
            <div class="post-meta">
                <span><i class="bi bi-person"></i> <?= sanitize($post['author'] ?? 'Yazar') ?></span>
                <span><i class="bi bi-calendar"></i> <?= date('d.m.Y', strtotime($post['created_at'])) ?></span>
                <span><i class="bi bi-eye"></i> <?= $post['views'] ?> görüntülenme</span>
                <?php if($post['category_name']): ?><span><i class="bi bi-tag"></i> <?= $post['category_name'] ?></span><?php endif; ?>
            </div>
            <div class="post-body"><?= nl2br(sanitize($post['content'])) ?></div>
            <?php if($tags): ?>
            <div class="mt-4"><strong style="color:rgba(255,255,255,0.5);font-size:13px;">Etiketler: </strong><?php foreach($tags as $t): ?><a href="#" class="tag-badge"><?= $t['name'] ?></a> <?php endforeach; ?></div>
            <?php endif; ?>
        </div>

        <div class="mt-5">
            <h3 style="margin-bottom:20px;"><i class="bi bi-chat-dots"></i> Yorumlar (<?= count($comments) ?>)</h3>
            <?php foreach($comments as $c): ?>
            <div class="comment">
                <div class="d-flex justify-content-between">
                    <span class="comment-author"><?= sanitize($c['author_name'] ?? 'Anonim') ?></span>
                    <span class="comment-date"><?= timeAgo($c['created_at']) ?></span>
                </div>
                <p style="color:rgba(255,255,255,0.7);margin:8px 0 0;"><?= nl2br(sanitize($c['content'])) ?></p>
            </div>
            <?php endforeach; ?>

            <div class="mt-4">
                <h4 style="margin-bottom:16px;">Yorum Yap</h4>
                <form method="POST">
                    <input type="hidden" name="comment" value="1">
                    <div class="row g-3">
                        <div class="col-md-6"><input type="text" class="form-control" name="name" placeholder="Adınız" required></div>
                        <div class="col-md-6"><input type="email" class="form-control" name="email" placeholder="E-posta" required></div>
                        <div class="col-12"><textarea class="form-control" name="content" placeholder="Yorumunuz..." required></textarea></div>
                        <div class="col-12"><button type="submit" class="btn btn-primary" style="background:linear-gradient(135deg,#8b5cf6,#7c3aed);border:none;border-radius:10px;">Gönder</button></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
