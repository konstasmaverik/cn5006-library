<?php
/**
 * Translated messages and the shared scripts, printed before </body>.
 */
defined('APP_ROOT') || exit;
?>
<script>
    // Translated validation messages for assets/js/validation.js
    window.I18N = <?= json_encode([
        'val' => Lang::group('val.'),
        'pw'  => ['show' => __('pw.show'), 'hide' => __('pw.hide')],
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
</script>
<script src="<?= asset('assets/js/main.js') ?>" defer></script>
<script src="<?= asset('assets/js/validation.js') ?>" defer></script>
