<?php

declare(strict_types=1);

$successFlash = flash('success');
$errorFlash = flash('error');
$infoFlash = flash('info');
?>
<?php if ($successFlash !== null): ?>
    <div class="alert alert-success" role="status"><?= e($successFlash) ?></div>
<?php endif; ?>

<?php if ($errorFlash !== null): ?>
    <div class="alert alert-error" role="alert"><?= e($errorFlash) ?></div>
<?php endif; ?>

<?php if ($infoFlash !== null): ?>
    <div class="alert alert-info" role="status"><?= e($infoFlash) ?></div>
<?php endif; ?>
