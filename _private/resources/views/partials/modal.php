<?php
// Success / danger modal, used by the admin pages (through _menu.php) and the reservation form.
//   JS:   await modal('Text', { type: 'success' | 'danger', title, confirm: 'Reject' })  -> true / false
//         (`confirm` adds a Cancel button; Escape, Cancel or a backdrop click resolve false)
//         `input: 'Label'` adds a required text box and resolves its text instead of true (null when cancelled)
//   HTML: <form data-confirm="Body text" data-confirm-title="Reject this reservation?" data-confirm-label="Reject"> asks first
//         add data-confirm-input="Label" to ask for text too; it is sent as the form field `reason`
//   PHP:  $flash or $_SESSION['flash'] = ['ok' => bool, 'text' => '...'] opens on page load
$flash = $flash ?? $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<dialog id="cg-modal" class="cg-modal" data-type="success" aria-labelledby="cg-modal-title" aria-describedby="cg-modal-text">
  <div class="cg-modal-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></svg></div>
  <h2 id="cg-modal-title"></h2>
  <p id="cg-modal-text"></p>
  <label class="cg-modal-field" hidden><span></span><textarea rows="3" maxlength="255" required></textarea></label>
  <div class="cg-modal-actions">
    <button type="button" class="cg-btn cg-btn-ghost" data-v="cancel">Cancel</button>
    <button type="button" class="cg-btn cg-btn-main" data-v="ok">OK</button>
  </div>
</dialog>
<style>
  .cg-modal{border:0;margin:auto;padding:2rem 1.75rem 1.5rem;width:min(26rem,calc(100% - 2rem));border-radius:1.25rem;background:#fff;color:#4F5C4C;
    box-shadow:0 24px 64px rgba(38,55,42,.28);text-align:center;font-family:inherit}
  .cg-modal::backdrop{background:rgba(38,55,42,.45);backdrop-filter:blur(3px)}
  .cg-modal[open]{animation:cg-pop .4s cubic-bezier(.22,1,.36,1)}
  @keyframes cg-pop{from{opacity:0;transform:translateY(14px) scale(.96)}}
  .cg-modal-icon{margin:0 auto 1rem;width:3.5rem;height:3.5rem;border-radius:50%;display:grid;place-items:center}
  .cg-modal-icon svg{width:1.75rem;height:1.75rem}
  .cg-modal[data-type=success] .cg-modal-icon{background:#E3EEDF;color:#4E7A55}
  .cg-modal[data-type=danger] .cg-modal-icon{background:#F6E1DE;color:#B4443C}
  .cg-modal h2{margin:0;font-size:1.25rem;line-height:1.3;font-weight:600;letter-spacing:-.01em;color:#26372A}
  .cg-modal p{margin:.5rem 0 0;font-size:.95rem;line-height:1.55;white-space:pre-line}
  .cg-modal-field{display:block;margin-top:1rem;text-align:left;font-size:.85rem;font-weight:600;color:#26372A}
  .cg-modal-field[hidden]{display:none}
  .cg-modal-field textarea{display:block;box-sizing:border-box;width:100%;margin-top:.35rem;padding:.6rem .75rem;border:1px solid #D9DFD2;border-radius:.75rem;font:inherit;font-weight:400;color:#26372A;resize:vertical}
  .cg-modal-field textarea:focus{outline:3px solid #718568;outline-offset:1px}
  .cg-modal-actions{margin-top:1.5rem;display:flex;gap:.5rem}
  .cg-btn{flex:1;height:2.75rem;border-radius:.75rem;border:1px solid transparent;font:inherit;font-size:.9rem;font-weight:600;cursor:pointer;transition:background .25s,transform .25s}
  .cg-btn:active{transform:scale(.97)}
  .cg-btn:focus-visible{outline:3px solid #718568;outline-offset:2px}
  .cg-btn-ghost{background:#fff;border-color:#D9DFD2;color:#26372A}
  .cg-btn-ghost:hover{background:#F7F5EF}
  .cg-modal[data-type=success] .cg-btn-main{background:#C47A55;color:#fff}
  .cg-modal[data-type=success] .cg-btn-main:hover{background:#A85F40}
  .cg-modal[data-type=danger] .cg-btn-main{background:#B4443C;color:#fff}
  .cg-modal[data-type=danger] .cg-btn-main:hover{background:#963830}
  @media(prefers-reduced-motion:reduce){.cg-modal[open]{animation:none}}
</style>
<script>
window.modal = (() => {
  const d = document.getElementById('cg-modal');
  const [cancel, ok] = d.querySelectorAll('.cg-btn');
  const ICONS = { success: '<path d="M20 6 9 17l-5-5"/>', danger: '<path d="M12 7v6M12 17h.01"/><circle cx="12" cy="12" r="9.5"/>' };
  const field = d.querySelector('.cg-modal-field'), box = field.querySelector('textarea');
  d.querySelectorAll('.cg-btn').forEach(b => b.addEventListener('click', () => {
    if (b.dataset.v === 'ok' && !field.hidden && (box.value = box.value.trim()) === '') return box.reportValidity();
    d.close(b.dataset.v);
  }));
  d.addEventListener('click', e => { if (e.target === d) d.close('cancel'); });

  return (text, { type = 'success', title, confirm, input } = {}) => new Promise(resolve => {
    d.dataset.type = type;
    d.querySelector('svg').innerHTML = ICONS[type];
    d.querySelector('h2').textContent = title || (type === 'success' ? 'Success' : 'Something went wrong');
    d.querySelector('p').textContent = text;
    cancel.hidden = !confirm;
    ok.textContent = confirm || 'OK';
    field.hidden = !input;
    field.querySelector('span').textContent = input || '';
    box.value = '';
    d.returnValue = 'cancel';
    d.addEventListener('close', () => resolve(input ? (d.returnValue === 'ok' ? box.value : null) : d.returnValue === 'ok'), { once: true });
    if (!d.open) d.showModal();
    if (input) box.focus();
  });
})();

// Forms that need a yes before they submit
document.addEventListener('submit', async e => {
  const f = e.target;
  if (!f.dataset.confirm || f.dataset.confirmed) return;
  e.preventDefault();
  const answer = await modal(f.dataset.confirm, { type: 'danger', title: f.dataset.confirmTitle, confirm: f.dataset.confirmLabel || 'Confirm', input: f.dataset.confirmInput });
  if (answer) {
    if (f.dataset.confirmInput) (f.elements.reason || f.appendChild(Object.assign(document.createElement('input'), { type: 'hidden', name: 'reason' }))).value = answer;
    f.dataset.confirmed = '1';
    f.requestSubmit();
  }
});
<?php if ($flash): ?>
modal(<?= json_encode((string)$flash['text'], JSON_HEX_TAG) ?>, { type: <?= json_encode($flash['ok'] ? 'success' : 'danger') ?> });
<?php endif ?>
</script>
