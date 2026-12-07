<?php
// Proof-of-payment upload (ui-dropzone), shared by the reservation page (Add proof of payment, Official receipt) and the Edit page (Payment).
// Set $proofRequired (bool) and optionally $proofLabel and $proofName before including. Posts the file as $proofName (default "proof"),
// which is also the prefix of the element ids, so two dropzones can share a page.
// The dropzone checks type and size for a quick message; the server checks the file again (app/payment-proof.php). A screenshot can also be pasted (Ctrl+V).
$dz = $proofName ?? 'proof';
?>
        <div class="flex flex-col gap-3">
          <ui-dropzone id="<?= $dz ?>-drop" name="<?= $dz ?>" <?= $proofRequired ? 'required' : '' ?> accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" max-size="5242880"
            heading="<?= e($proofLabel ?? 'Proof of payment') ?>: drop it here, click to choose, or paste a screenshot (Ctrl+V)" hint="Receipt or screenshot: JPG, PNG or PDF, up to 5 MB"></ui-dropzone>
          <img id="<?= $dz ?>-preview" alt="Preview of the chosen file" class="max-h-56 max-w-full self-center rounded-xl border border-[var(--ui-border)] object-contain" hidden>
        </div>
<script type="module"> // module: runs after ui.js has defined ui-dropzone
      (() => {
        const drop = document.getElementById(<?= json_encode("$dz-drop") ?>), preview = document.getElementById(<?= json_encode("$dz-preview") ?>);
        let url = null;
        // Preview the chosen image, so the amount and reference can be checked before uploading
        drop.addEventListener('change', (e) => {
          const f = e.detail.files[0];
          if (url) { URL.revokeObjectURL(url); url = null; }
          preview.hidden = !f || !f.type.startsWith('image/');
          if (!preview.hidden) preview.src = url = URL.createObjectURL(f);
        });
        // Paste a screenshot from the clipboard anywhere on the page (but not while typing in a text field)
        document.addEventListener('paste', (e) => {
          if (e.composedPath()[0].matches?.('input:not([type=file]), textarea')) return;
          // With two dropzones on the page, only the one whose form has focus takes the paste
          if (document.querySelectorAll('ui-dropzone').length > 1 && !drop.closest('form').contains(document.activeElement)) return;
          const f = [...(e.clipboardData?.items || [])].find(i => i.kind === 'file')?.getAsFile();
          if (!f) return;
          e.preventDefault();
          const ext = { 'image/png': 'png', 'image/jpeg': 'jpg', 'application/pdf': 'pdf' }[f.type] ?? 'png';
          const dt = new DataTransfer();
          dt.items.add(new File([f], f.name && f.name !== 'image.png' ? f.name : `pasted-receipt.${ext}`, { type: f.type }));
          // shortcut: ui-dropzone has no public way to add a file, so this drops it on its zone (same type and size checks); add an add() method to the library if this breaks
          drop.shadowRoot.querySelector('[part=zone]').dispatchEvent(new DragEvent('drop', { dataTransfer: dt, cancelable: true }));
          drop.scrollIntoView({ block: 'center', behavior: 'smooth' });
        });
      })();
</script>
