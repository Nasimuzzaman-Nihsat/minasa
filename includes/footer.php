  <footer class="site-footer">
    Minasa &middot; <a href="<?= BASE_URL ?>/admin/login.php">Admin login</a>
  </footer>
  <div class="toast" id="toast"></div>
  <script>window.MINASA = { base: <?= json_encode(BASE_URL) ?>, csrf: <?= json_encode(csrf_token()) ?> };</script>
  <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
