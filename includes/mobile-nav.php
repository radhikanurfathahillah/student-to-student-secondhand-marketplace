<?php
// Navigasi khusus layar kecil; ditampilkan hanya pada viewport mobile.
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$isAdminUser = (($_SESSION['account_type'] ?? '') === 'admin');
$isSignedIn = !empty($_SESSION['user_id']);
?>
<style>
.mobile-bottom-nav{display:none}
@media(max-width:800px){
  body{padding-bottom:76px!important}
  .mobile-bottom-nav{position:fixed;z-index:99999;left:0;right:0;bottom:0;display:flex;align-items:stretch;justify-content:space-around;gap:4px;padding:8px max(8px,env(safe-area-inset-right)) calc(8px + env(safe-area-inset-bottom)) max(8px,env(safe-area-inset-left));background:#fff;border-top:1px solid #dedede;box-shadow:0 -4px 18px rgba(0,0,0,.07);}
  .mobile-bottom-nav a{flex:1;min-width:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;padding:5px 2px;color:#777;text-decoration:none;font:600 10px/1.2 Arial,sans-serif;white-space:nowrap}
  .mobile-bottom-nav a .mobile-nav-icon{font-size:18px;line-height:1}
  .mobile-bottom-nav a.active{color:#111}
  .mobile-bottom-nav a.active .mobile-nav-label{font-weight:800}
}
</style>
<nav class="mobile-bottom-nav" aria-label="Navigasi mobile">
<?php if ($isAdminUser): ?>
  <a href="admin.php#overview"><span class="mobile-nav-icon">⌂</span><span class="mobile-nav-label">Overview</span></a>
  <a href="admin.php#users"><span class="mobile-nav-icon">♙</span><span class="mobile-nav-label">Verifikasi</span></a>
  <a href="admin.php#products"><span class="mobile-nav-icon">▣</span><span class="mobile-nav-label">Produk</span></a>
  <a href="admin.php#reports"><span class="mobile-nav-icon">⚑</span><span class="mobile-nav-label">Laporan</span></a>
  <a href="admin.php#categories"><span class="mobile-nav-icon">☷</span><span class="mobile-nav-label">Kategori</span></a>
<?php elseif ($isSignedIn): ?>
  <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>"><span class="mobile-nav-icon">⌂</span><span class="mobile-nav-label">Beranda</span></a>
  <a href="my-items.php" class="<?= $currentPage === 'my-items.php' ? 'active' : '' ?>"><span class="mobile-nav-icon">▣</span><span class="mobile-nav-label">Barang Saya</span></a>
  <a href="upload.php" class="<?= $currentPage === 'upload.php' ? 'active' : '' ?>"><span class="mobile-nav-icon">＋</span><span class="mobile-nav-label">Jual</span></a>
  <a href="profile.php" class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>"><span class="mobile-nav-icon">♙</span><span class="mobile-nav-label">Profil</span></a>
<?php else: ?>
  <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>"><span class="mobile-nav-icon">⌂</span><span class="mobile-nav-label">Beranda</span></a>
  <a href="index.php#kategori"><span class="mobile-nav-icon">☷</span><span class="mobile-nav-label">Kategori</span></a>
  <a href="login.php"><span class="mobile-nav-icon">↪</span><span class="mobile-nav-label">Masuk</span></a>
<?php endif; ?>
</nav>
