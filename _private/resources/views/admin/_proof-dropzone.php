<?php
// Proof-of-payment dropzone, shared by the reservation page (Add proof of payment) and the Edit page (Payment).
// Sets $proofRequired (bool) and optionally $proofLabel and $proofName before including. Posts the file as $proofName (default "proof"),
// which is also the prefix of the element ids, so two dropzones can share a page (view.php: proof of payment + official receipt).
// Click, keyboard and drag-and-drop reach the real file input, which covers the box; a screenshot can also be pasted (Ctrl+V).
// Type and size are checked here for a quick message; the server checks the file again (app/payment-proof.php).
$dz = $proofName ?? 'proof';
?>
        <div class="flex flex-col gap-1">
          <span id="<?= $dz ?>-label" class="text-xs font-medium text-neutral-400"><?= e($proofLabel ?? 'Proof of payment') ?> <span class="font-normal text-neutral-500">(receipt or screenshot: JPG, PNG or PDF, up to 5 MB)</span></span>
          <!-- Dropzone: the real file input covers the box, so click, keyboard and drag-and-drop all reach it; paste (Ctrl+V) is handled by the script below -->
          <div id="<?= $dz ?>-drop" class="group relative grid min-h-40 place-items-center rounded-2xl border-2 border-dashed border-white/15 bg-white/[.03] p-5 text-center transition-colors hover:border-blue-400/60 hover:bg-blue-500/5 focus-within:border-blue-400 focus-within:ring-4 focus-within:ring-blue-400/15 [&.over]:border-blue-400 [&.over]:bg-blue-500/10 [&.bad]:border-red-400/70">
            <input type="file" name="<?= $dz ?>" id="<?= $dz ?>" <?= $proofRequired ? 'required' : '' ?> aria-labelledby="<?= $dz ?>-label" aria-describedby="<?= $dz ?>-text <?= $dz ?>-error"
                   accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" class="absolute inset-0 size-full cursor-pointer opacity-0">
            <div id="<?= $dz ?>-empty" class="pointer-events-none flex flex-col items-center gap-2">
              <svg class="size-9 text-neutral-500 transition-colors group-hover:text-blue-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m0 0-4 4m4-4 4 4"/><path d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
              <p id="<?= $dz ?>-text" class="text-sm text-neutral-300"><b class="font-semibold text-white">Drop the receipt here</b>, click to choose, or paste a screenshot (Ctrl+V)</p>
            </div>
            <div id="<?= $dz ?>-chosen" class="pointer-events-none flex flex-col items-center gap-3" hidden>
              <img id="<?= $dz ?>-preview" alt="Preview of the chosen receipt" class="max-h-56 max-w-full rounded-xl border border-white/10 object-contain" hidden>
              <svg id="<?= $dz ?>-pdf" class="size-12 text-red-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 14h6M9 17h4"/></svg>
              <p class="text-sm text-neutral-300"><b id="<?= $dz ?>-name" class="font-semibold text-white"></b> <span id="<?= $dz ?>-size" class="text-neutral-500"></span><span class="block text-xs text-neutral-500">Click or drop another file to replace it</span></p>
            </div>
            <button type="button" id="<?= $dz ?>-clear" class="absolute right-2 top-2 z-10 rounded-lg bg-black/40 px-2.5 py-1 text-xs font-semibold text-neutral-200 hover:bg-black/60" hidden>Remove</button>
          </div>
          <p id="<?= $dz ?>-error" class="text-xs text-red-300" role="alert"></p>
        </div>
<script>
      (() => {
        // Manual proof dropzone: checks type and size before upload, previews images, and takes pasted screenshots
        const MAX = 5 * 1024 * 1024, TYPES = ['image/jpeg', 'image/png', 'application/pdf'];
        const P = <?= json_encode($dz) ?>, $ = (id) => document.getElementById(id === '' ? P : P + '-' + id);
        const drop = $('drop'), input = $(''), error = $('error');
        let url = null;
        const show = () => {
          const f = input.files[0];
          if (url) { URL.revokeObjectURL(url); url = null; }
          error.textContent = '';
          drop.classList.remove('bad');
          if (f && (!TYPES.includes(f.type) || f.size > MAX)) {
            error.textContent = f.size > MAX ? 'That file is larger than 5 MB.' : 'Only JPG, PNG or PDF files are accepted.';
            drop.classList.add('bad');
            input.value = '';
            return show2(null);
          }
          show2(f);
        };
        const show2 = (f) => {
          $('empty').hidden = !!f; $('chosen').hidden = !f; $('clear').hidden = !f;
          if (!f) return;
          $('name').textContent = f.name;
          $('size').textContent = '· ' + (f.size < 1048576 ? Math.max(1, Math.round(f.size / 1024)) + ' KB' : (f.size / 1048576).toFixed(1) + ' MB');
          const isImage = f.type.startsWith('image/');
          $('pdf').hidden = isImage;
          $('preview').hidden = !isImage;
          if (isImage) $('preview').src = url = URL.createObjectURL(f);
        };
        const use = (file) => { const dt = new DataTransfer(); dt.items.add(file); input.files = dt.files; show(); };
        input.addEventListener('change', show);
        ['dragenter', 'dragover'].forEach(t => drop.addEventListener(t, () => drop.classList.add('over')));
        ['dragleave', 'drop'].forEach(t => drop.addEventListener(t, () => drop.classList.remove('over')));
        $('clear').addEventListener('click', () => { input.value = ''; show(); input.focus(); });
        // Paste a screenshot from the clipboard anywhere on the page (but not while typing in a text field)
        document.addEventListener('paste', (e) => {
          if (e.target.matches('input:not([type=file]), textarea')) return;
          // With two dropzones on the page, only the one whose form has focus takes the paste
          if (document.querySelectorAll('input[type=file][aria-labelledby$="-label"]').length > 1 && !drop.closest('form').contains(document.activeElement)) return;
          const item = [...(e.clipboardData?.items || [])].find(i => i.kind === 'file' && TYPES.includes(i.type));
          if (!item) return;
          e.preventDefault();
          const f = item.getAsFile(), ext = { 'image/png': 'png', 'image/jpeg': 'jpg', 'application/pdf': 'pdf' }[f.type];
          use(new File([f], f.name && f.name !== 'image.png' ? f.name : `pasted-receipt.${ext}`, { type: f.type }));
          drop.scrollIntoView({ block: 'center', behavior: 'smooth' });
        });
      })();
</script>
