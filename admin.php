<?php require_once 'config.php'; if(!isAuthor()) redirect('login.php');
$flash = getFlash();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_post') {
        $s = slug($_POST['title']);
        $stmt = $pdo->prepare("INSERT INTO posts (title, slug, content, excerpt, category_id, author_id, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$_POST['title'], $s, $_POST['content'], $_POST['excerpt'] ?? '', $_POST['category_id'] ?: null, $_SESSION['user_id'], $_POST['status']]);
        flash('success', 'Yazı eklendi.'); redirect('admin.php');
    } elseif ($action === 'delete_post') {
        $pdo->prepare("DELETE FROM posts WHERE id = ?")->execute([$_POST['id']]);
        flash('success', 'Yazı silindi.'); redirect('admin.php');
    } elseif ($action === 'approve_comment') {
        $pdo->prepare("UPDATE comments SET status = 'approved' WHERE id = ?")->execute([$_POST['id']]);
        redirect('admin.php');
    } elseif ($action === 'delete_comment') {
        $pdo->prepare("DELETE FROM comments WHERE id = ?")->execute([$_POST['id']]);
        redirect('admin.php');
    }
}
$posts = $pdo->query("SELECT p.*, c.name as cat_name FROM posts p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC")->fetchAll();
$comments = $pdo->query("SELECT c.*, p.title as post_title FROM comments c JOIN posts p ON c.post_id = p.id ORDER BY c.created_at DESC LIMIT 20")->fetchAll();
$categories = getCategories();
$totalPosts = count($posts);
$totalComments = $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
$totalViews = $pdo->query("SELECT SUM(views) FROM posts")->fetchColumn() ?: 0;
?>
<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Admin - Blog</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
<style>:root{--bg:#0f172a;--card:rgba(255,255,255,0.03)}body{background:var(--bg);color:#fff;font-family:'Segoe UI',sans-serif}
.sidebar{position:fixed;left:0;top:0;bottom:0;width:260px;background:#1e293b;border-right:1px solid rgba(255,255,255,0.06);padding:20px 0}
.sidebar-header{padding:0 20px 20px;border-bottom:1px solid rgba(255,255,255,0.06)}.sidebar-header h2{font-size:18px}
.sidebar-menu a{display:flex;align-items:center;gap:12px;padding:10px 20px;color:rgba(255,255,255,0.5);text-decoration:none;font-size:14px;border-left:3px solid transparent}
.sidebar-menu a:hover,.sidebar-menu a.active{color:#fff;background:rgba(255,255,255,0.05);border-left-color:#8b5cf6}
.sidebar-menu a i{font-size:18px;width:20px;text-align:center}
.main-content{margin-left:260px;padding:30px}
.stat-card{background:var(--card);border:1px solid rgba(255,255,255,0.06);border-radius:14px;padding:20px}
.stat-value{font-size:24px;font-weight:700}
.stat-label{color:rgba(255,255,255,0.4);font-size:12px;text-transform:uppercase}
.card-dark{background:var(--card);border:1px solid rgba(255,255,255,0.06);border-radius:14px;overflow:hidden}
.form-control,.form-select{background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.15);color:#fff;border-radius:10px}
.form-control:focus,.form-select:focus{background:rgba(255,255,255,0.12);border-color:#8b5cf6;color:#fff}
.form-select option{background:#1e293b}
.form-label{color:rgba(255,255,255,0.6);font-size:13px}
.table-dark{--bs-table-bg:transparent;--bs-table-border-color:rgba(255,255,255,0.06)}
.table-dark th{color:rgba(255,255,255,0.4);font-size:11px;text-transform:uppercase}
.badge{font-weight:500;font-size:11px;padding:4px 10px;border-radius:6px}
</style></head><body>
<aside class="sidebar"><div class="sidebar-header"><h2><i class="bi bi-journal-richtext"></i> Blog</h2><small style="color:rgba(255,255,255,0.4)">Admin Panel</small></div>
<nav class="sidebar-menu">
<a href="admin.php" class="active"><i class="bi bi-speedometer2"></i> Dashboard</a>
<a href="index.php"><i class="bi bi-house"></i> Siteye Dön</a>
<a href="logout.php"><i class="bi bi-box-arrow-left"></i> Çıkış</a>
</nav></aside>
<main class="main-content">
<h2 style="margin-bottom:24px;">Dashboard</h2>
<?php if($flash):?><div class="alert alert-success alert-dismissible fade show" style="border-radius:10px;"><?=$flash[1]?><button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button></div><?php endif;?>
<div class="row g-4 mb-4">
<div class="col-md-4"><div class="stat-card"><div class="stat-value" style="color:#8b5cf6"><?=$totalPosts?></div><div class="stat-label">Toplam Yazı</div></div></div>
<div class="col-md-4"><div class="stat-card"><div class="stat-value" style="color:#22c55e"><?=$totalComments?></div><div class="stat-label">Toplam Yorum</div></div></div>
<div class="col-md-4"><div class="stat-card"><div class="stat-value" style="color:#f59e0b"><?=number_format($totalViews)?></div><div class="stat-label">Toplam Görüntülenme</div></div></div>
</div>

<div class="card-dark mb-4"><div style="padding:16px 20px;border-bottom:1px solid rgba(255,255,255,0.06);font-weight:600;">Yeni Yazı Ekle</div>
<div style="padding:20px;"><form method="POST" class="row g-3">
<input type="hidden" name="action" value="add_post">
<div class="col-12"><label class="form-label">Başlık</label><input type="text" class="form-control" name="title" required></div>
<div class="col-12"><label class="form-label">İçerik</label><textarea class="form-control" name="content" rows="5" required></textarea></div>
<div class="col-md-4"><label class="form-label">Özet</label><input type="text" class="form-control" name="excerpt"></div>
<div class="col-md-4"><label class="form-label">Kategori</label><select class="form-select" name="category_id"><option value="">Yok</option><?php foreach($categories as $c):?><option value="<?=$c['id']?>"><?=$c['name']?></option><?php endforeach;?></select></div>
<div class="col-md-4"><label class="form-label">Durum</label><select class="form-select" name="status"><option value="published">Yayınla</option><option value="draft">Taslak</option></select></div>
<div class="col-12"><button type="submit" class="btn btn-primary" style="background:linear-gradient(135deg,#8b5cf6,#7c3aed);border:none;border-radius:10px;">Yayınla</button></div>
</form></div></div>

<div class="row g-4">
<div class="col-md-7">
<div class="card-dark"><div style="padding:16px 20px;border-bottom:1px solid rgba(255,255,255,0.06);font-weight:600;">Yazılar (<?=count($posts)?>)</div>
<div class="card-body p-0"><table class="table table-dark mb-0"><thead><tr><th>Başlık</th><th>Kategori</th><th>Durum</th><th>Görüntülenme</th><th>İşlem</th></tr></thead><tbody>
<?php foreach($posts as $p):?><tr>
<td><strong style="color:#8b5cf6"><?=sanitize($p['title'])?></strong></td>
<td><span class="badge bg-secondary"><?=$p['cat_name'] ?? '-'?></span></td>
<td><span class="badge bg-<?=$p['status']==='published'?'success':'warning'?>"><?=$p['status']?></span></td>
<td><?=$p['views']?></td>
<td><form method="POST" style="display:inline;" onsubmit="return confirm('Silmek istediğinize emin misiniz?')"><input type="hidden" name="action" value="delete_post"><input type="hidden" name="id" value="<?=$p['id']?>"><button class="btn btn-sm btn-outline-danger" style="border-radius:6px;"><i class="bi bi-trash"></i></button></form></td>
</tr><?php endforeach;?></tbody></table></div></div>
</div>
<div class="col-md-5">
<div class="card-dark"><div style="padding:16px 20px;border-bottom:1px solid rgba(255,255,255,0.06);font-weight:600;">Son Yorumlar (<?=count($comments)?>)</div>
<div class="card-body p-0">
<?php foreach($comments as $c):?><div style="padding:12px 16px;border-bottom:1px solid rgba(255,255,255,0.04);">
<div class="d-flex justify-content-between"><strong style="color:rgba(255,255,255,0.7);font-size:13px;"><?=sanitize($c['author_name']??'Anonim')?></strong>
<span class="badge bg-<?=$c['status']==='approved'?'success':'warning'?>"><?=$c['status']?></span></div>
<p style="color:rgba(255,255,255,0.4);font-size:12px;margin:4px 0;"><?=sanitize(substr($c['content'],0,50))?>...</p>
<p style="color:rgba(255,255,255,0.3);font-size:11px;"><?=$c['post_title']?></p>
<div class="d-flex gap-2">
<?php if($c['status']!=='approved'):?><form method="POST" style="display:inline;"><input type="hidden" name="action" value="approve_comment"><input type="hidden" name="id" value="<?=$c['id']?>"><button class="btn btn-sm btn-outline-success" style="border-radius:6px;font-size:11px;">Onayla</button></form><?php endif;?>
<form method="POST" style="display:inline;" onsubmit="return confirm('Silmek istediğinize emin misiniz?')"><input type="hidden" name="action" value="delete_comment"><input type="hidden" name="id" value="<?=$c['id']?>"><button class="btn btn-sm btn-outline-danger" style="border-radius:6px;font-size:11px;">Sil</button></form>
</div></div><?php endforeach;?>
</div></div>
</div>
</div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
