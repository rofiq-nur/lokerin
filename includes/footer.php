<?php if (!empty($pakaiAppShell)): ?>
    </main>
    <footer class="app-footer">&copy; <?= date('Y') ?> Lokerin &middot; All Rights Reserved.</footer>
  </div>
</div>
<?php else: ?>
</main>
<footer class="footer"><div class="container">&copy; <?= date('Y') ?> Lokerin &middot; Smart Locker</div></footer>
<?php endif; ?>
<script src="<?= BASE_URL ?>/assets/js/main.js?v=<?= filemtime(__DIR__ . '/../assets/js/main.js') ?>"></script>
</body>
</html>
