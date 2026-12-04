<?php // Shared look for the guest pages (cancel.php, pay.php). ?>
<style>
:root{--sage:#9CAF88;--off:#F7F5EF;--terra:#C47A55;--terra-d:#A85F40;--forest:#26372A;--deep:#718568;--light:#DCE4D5;--pale:#EEF1E9;
  --sand:#E9E3D6;--muted:#806A59;--body:#4F5C4C;--input:#D9DFD2;--red:#B4443C;--ease:cubic-bezier(.22,1,.36,1)}
*,*::before,*::after{box-sizing:border-box}
body{margin:0;min-height:100vh;font-family:"Geist",system-ui,sans-serif;color:var(--body);-webkit-font-smoothing:antialiased;
  background:linear-gradient(180deg,var(--off),var(--pale) 60%,var(--light)) fixed}
a{color:inherit}
:focus-visible{outline:3px solid var(--deep);outline-offset:3px}
header{display:flex;align-items:center;justify-content:space-between;gap:1rem;max-width:44rem;margin:0 auto;padding:1.5rem 1rem}
.logo{display:flex;align-items:center;gap:.6rem;font-weight:600;color:var(--forest);text-decoration:none}
.logo img{width:2.25rem;height:auto}
header>a:last-child{font-size:.9rem;color:var(--muted)}
main{max-width:44rem;margin:0 auto;padding:1rem 1rem 4rem}
h1{margin:0;font-family:"Outfit",sans-serif;font-size:clamp(2rem,6vw,2.75rem);line-height:1.1;letter-spacing:-.03em;font-weight:600;color:var(--forest)}
.lead{margin:.75rem 0 0;font-size:1.05rem;line-height:1.6}
.card{margin-top:1.75rem;background:#fff;border:1px solid var(--sand);border-radius:1.25rem;padding:clamp(1.25rem,4vw,2rem);box-shadow:0 18px 48px rgba(38,55,42,.1)}
dl{margin:0}
dl div{display:flex;justify-content:space-between;gap:1rem;padding:.7rem 0;border-bottom:1px solid var(--pale)}
dl div:last-child{border:0}
dt{color:var(--muted)}
dd{margin:0;text-align:right;font-weight:600;color:var(--forest)}
.pill{display:inline-block;padding:.15rem .65rem;border-radius:999px;font-size:.8rem;font-weight:600;background:var(--pale);color:var(--forest)}
.pill.pending,.pill.requested{background:#F7EBD7;color:#8A5A17}
.pill.approved{background:#E3EEDF;color:#4E7A55}
.pill.closed{background:#F6E1DE;color:var(--red)}
label{display:block;margin-top:1.5rem;font-size:.9rem;font-weight:600;color:var(--forest)}
label small{font-weight:400;color:var(--muted)}
input,textarea{display:block;width:100%;margin-top:.45rem;padding:.75rem .9rem;border:1px solid var(--input);border-radius:.75rem;background:#fff;
  font:inherit;color:var(--forest);transition:border-color .25s,box-shadow .25s}
input:focus,textarea:focus{outline:0;border-color:var(--terra);box-shadow:0 0 0 4px rgba(196,122,85,.15)}
textarea{min-height:5.5rem;resize:vertical}
.btn{margin-top:1.5rem;width:100%;height:3.1rem;border:0;border-radius:.85rem;font:inherit;font-weight:600;color:#fff;cursor:pointer;
  background:var(--forest);transition:background .25s,transform .25s}
.btn:hover{background:#1b281e}
.btn:active{transform:scale(.98)}
.btn.danger{background:var(--red)}
.btn.danger:hover{background:#963830}
.note{margin:1rem 0 0;padding:.9rem 1rem;border-radius:.85rem;background:var(--pale);font-size:.92rem;line-height:1.55}
.note.warn{background:#F7EBD7;color:#6E4812}
.muted{font-size:.85rem;color:var(--muted);margin:1rem 0 0}
</style>
