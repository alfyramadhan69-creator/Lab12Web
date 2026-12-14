<h2>Daftar Artikel dari API</h2>
<div id="daftar-artikel" data-api="<?= BASE_URL ?>api/artikel.php" aria-live="polite">
    Data akan dimuat...
</div>

<h3>Tambah Artikel</h3>
<form id="form-artikel" data-csrf="<?= Helper::e(Helper::csrfToken()) ?>">
    <label>Judul</label>
    <input type="text" id="judul" maxlength="150" required>
    <label>Isi</label>
    <textarea id="isi" required></textarea>
    <button type="submit">Simpan Artikel</button>
</form>
<p id="pesan-api" aria-live="polite"></p>

<script src="<?= BASE_URL ?>assets/js/artikel-api.js" defer></script>