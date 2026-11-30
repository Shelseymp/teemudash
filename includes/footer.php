<?php
/**
 * includes/footer.php — shared page bottom.
 * A page can set $pageScripts = ['file.js'] before including this
 * to load its own JavaScript from the js/ folder.
 */
?>
</main>
<footer class="footer">TeemüDash &middot; CMPS 3420-01 Fall 2026</footer>
<?php foreach ($pageScripts ?? [] as $js): ?>
<script src="<?= BASE_URL . 'js/' . h($js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
