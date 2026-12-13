<?php

$pageScripts = $pageScripts ?? [];

foreach ($pageScripts as $script) {
    if (!is_string($script) || $script === '') {
        continue;
    }
    ?>
    <script src="<?php echo e(asset_url($script)); ?>" defer></script>
    <?php
}
?>
</body>
</html>
