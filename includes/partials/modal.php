<?php

$modalIconRed = $modalIconRed ?? '!';
$modalIconDefault = $modalIconDefault ?? '?';
$modalConfirmColor = $modalConfirmColor ?? 'navy';
$modalConfirmLabel = $modalConfirmLabel ?? 'Ya, Lanjutkan';
$modalTitle = $modalTitle ?? 'Konfirmasi';
$modalDescription = $modalDescription ?? 'Apakah Anda yakin?';
?>
<div id="customModal"
     data-icon-red="<?php echo e($modalIconRed); ?>"
     data-icon-default="<?php echo e($modalIconDefault); ?>"
     data-confirm-color="<?php echo e($modalConfirmColor); ?>"
     class="modal-backdrop hidden opacity-0"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modalTitle"
     aria-describedby="modalDesc">
    <div id="modalBox" class="modal-panel scale-90">
        <div id="modalIcon" class="modal-icon" aria-hidden="true"><?php echo e($modalIconDefault); ?></div>
        <h3 id="modalTitle" class="text-xl font-extrabold tracking-tight text-navy"><?php echo e($modalTitle); ?></h3>
        <p id="modalDesc" class="mt-2 text-sm leading-relaxed text-muted"><?php echo e($modalDescription); ?></p>

        <div class="modal-actions">
            <button type="button" onclick="closeModal()" class="btn btn-secondary flex-1">Batal</button>
            <button type="button" id="modalConfirmBtn" onclick="submitConfirmedForm()" class="btn btn-primary flex-1">
                <?php echo e($modalConfirmLabel); ?>
            </button>
        </div>
    </div>
</div>
