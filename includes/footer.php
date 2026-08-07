</main>
<?php if (is_photo_enabled()): ?>
<div class="photo-lightbox" id="photo-lightbox" role="dialog" aria-modal="true" aria-hidden="true">
    <button type="button" class="photo-lightbox-close" id="photo-lightbox-close" aria-label="×">&times;</button>
    <div class="photo-lightbox-backdrop" data-lightbox-close></div>
    <div class="photo-lightbox-stage">
        <img src="" alt="" class="photo-lightbox-img" id="photo-lightbox-img">
    </div>
</div>
<?php endif; ?>
<footer class="site-footer">
    <div class="container-fluid">
        <div><?= e(t('footer_text')) ?></div>
        <div class="site-footer-copy">Copyright &copy; 2026 Desmond Liew. All Rights Reserved.</div>
    </div>
</footer>
<script>window.APP_I18N = <?= json_encode(client_i18n_keys(), JSON_UNESCAPED_UNICODE) ?>;</script>
<script>window.APP_BASE = <?= json_encode(app_base_path()) ?>;</script>
<script>window.APP_CSRF = <?= json_encode(csrf_token()) ?>;</script>
<script>window.APP_FEATURES = <?= json_encode(app_feature_flags(), JSON_UNESCAPED_UNICODE) ?>;</script>
<?php if (!empty($pageScripts) && is_array($pageScripts)): ?>
    <?php foreach ($pageScripts as $src): ?>
<script src="<?= e($src) ?>"<?= str_contains((string) $src, 'JsBarcode') ? ' data-jsbarcode-local="1"' : '' ?>></script>
    <?php endforeach; ?>
<?php endif; ?>
<script src="<?= e(asset_url('assets/js/app.js')) ?>"></script>
<script>
(function () {
    if (typeof JsBarcode !== 'undefined' || !document.querySelector('script[data-jsbarcode-local]')) return;
    var cdn = 'https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js';
    var s = document.createElement('script');
    s.src = cdn;
    s.onload = function () { document.dispatchEvent(new Event('pi-jsbarcode-ready')); };
    document.head.appendChild(s);
})();
</script>
</body>
</html>
