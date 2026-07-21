<?php
session_start();
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'blog_system');
define('BASE_URL', 'http://localhost/blog-system');
define('POSTS_PER_PAGE', 6);

try {
    $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4", DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) { die("DB Hatası: ".$e->getMessage()); }

function isLoggedIn() { return isset($_SESSION['user_id']); }
function isAdmin() { return ($_SESSION['user_role'] ?? '') === 'admin'; }
function isAuthor() { return in_array($_SESSION['user_role'] ?? '', ['admin','author']); }
function sanitize($d) { return htmlspecialchars(strip_tags(trim($d))); }
function redirect($url) { header("Location: $url"); exit; }
function slug($text) { return strtolower(trim(preg_replace('/[^a-z0-9-]/', '-', $text), '-')); }
function timeAgo($dt) { $diff=(new DateTime())->diff(new DateTime($dt)); if($diff->y>0) return $diff->y.' yıl önce'; if($diff->m>0) return $diff->m.' ay önce'; if($diff->d>0) return $diff->d.' gün önce'; if($diff->h>0) return $diff->h.' saat önce'; if($diff->i>0) return $diff->i.' dakika önce'; return 'Az önce'; }
function flash($type,$msg) { $_SESSION['flash']=[$type,$msg]; }
function getFlash() { if(isset($_SESSION['flash'])){$f=$_SESSION['flash'];unset($_SESSION['flash']);return $f;} return null; }
function getCategories() { global $pdo; return $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll(); }
function getPostCount() { global $pdo; return $pdo->query("SELECT COUNT(*) FROM posts WHERE status='published'")->fetchColumn(); }
