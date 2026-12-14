<nav>
<?php if (Auth::check()): ?>
    <a href="<?= BASE_URL ?>dashboard/index">Dashboard</a>
    <a href="<?= BASE_URL ?>dashboard/profil">Profil</a>
    <a href="<?= BASE_URL ?>barang/index">Data Barang</a>
    <a href="<?= BASE_URL ?>barang/tambah">Tambah Barang</a>
    <a href="<?= BASE_URL ?>artikel/index">Daftar Artikel</a>
        <a href="<?= BASE_URL ?>artikel/api-demo">Artikel (API)</a>
    <a href="<?= BASE_URL ?>artikel/tambah">Tambah Artikel</a>
    <?php if ((Auth::user()["role"] ?? "") === "admin"): ?>
        <a href="<?= BASE_URL ?>admin/kelola">Kelola Pengguna</a>
    <?php endif; ?>
    <form method="post" action="<?= BASE_URL ?>auth/logout" class="inline">
        <input type="hidden" name="csrf_token" value="<?= Helper::e(Helper::csrfToken()) ?>">
        <button type="submit" class="nav-btn">Logout</button>
    </form>
<?php else: ?>
    <a href="<?= BASE_URL ?>barang/index">Data Barang</a>
    <a href="<?= BASE_URL ?>artikel/index">Daftar Artikel</a>
     <a href="<?= BASE_URL ?>artikel/api-demo">Artikel (API)</a>
    <a href="<?= BASE_URL ?>auth/login">Login</a>
    <a href="<?= BASE_URL ?>auth/register">Registrasi</a>
<?php endif; ?>
</nav>