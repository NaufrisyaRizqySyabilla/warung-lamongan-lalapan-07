</div>

<!-- menampilkan bagian footer -->
<footer class="footer">

    <!-- menampilkan tahun saat ini dan nama warung -->
    © <?= date('Y') ?> Warung Lamongan Lalapan 07

    <!-- menampilkan slogan warung -->
    <span>Nikmat, Lezat, dan Bikin Kenyang!</span>
</footer>

<!-- menutup bagian utama halaman -->
</main>
</div>

<!-- memanggil javascript bootstrap -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- memanggil library sweetalert2 untuk menampilkan notifikasi -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- memanggil file javascript utama -->
<script src="<?= base_url('assets/js/app.js') ?>"></script>

<?php
// menampilkan pesan notifikasi dari session
show_flash();
?>

</body>
</html>