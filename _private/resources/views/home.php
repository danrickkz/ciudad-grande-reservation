<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
<title>Ciudad Grande · Court Reservations</title>
<link rel="icon" type="image/png" href="<?= url('/assets/logo/ciudad-logo.png') ?>" />
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=Outfit:wght@500;600&display=swap" rel="stylesheet" />
<style>
:root{
  --sage:#9CAF88; --off:#F7F5EF; --terra:#C47A55; --terra-d:#A85F40;
  --forest:#26372A; --deep:#718568; --light:#DCE4D5; --pale:#EEF1E9;
  --sand:#E9E3D6; --muted:#806A59; --body:#4F5C4C; --input:#D9DFD2;
  --shadow-sm:0 1px 2px rgba(38,55,42,.06);
  --shadow-md:0 4px 12px rgba(38,55,42,.08);
  --shadow-lg:0 18px 48px rgba(38,55,42,.14);
  --ease:cubic-bezier(.22,1,.36,1);
  --sans:"Geist",-apple-system,BlinkMacSystemFont,"Segoe UI",system-ui,sans-serif;
  --display:"Outfit",ui-sans-serif,system-ui,sans-serif;
}
*,*::before,*::after{box-sizing:border-box}
html{scroll-behavior:smooth}
body{margin:0;font-family:var(--sans);background:var(--off);color:var(--body);-webkit-font-smoothing:antialiased}
button{font:inherit;cursor:pointer}
a{color:inherit;text-decoration:none}
:focus-visible{outline:3px solid var(--deep);outline-offset:3px}

/* ---------- Hero ---------- */
.hero{position:relative;isolation:isolate;overflow:hidden;min-height:100svh;display:flex;flex-direction:column;
  background:linear-gradient(160deg,var(--off) 0%,var(--pale) 45%,var(--light) 100%);
  padding-top:env(safe-area-inset-top,0)}
.blob{position:absolute;z-index:-2;border-radius:50%;filter:blur(70px);will-change:transform;opacity:.75}
.blob.a{width:60vmax;height:60vmax;right:-15vmax;bottom:-20vmax;background:var(--sage);animation:drift 18s ease-in-out infinite alternate}
.blob.b{width:40vmax;height:40vmax;left:-12vmax;top:-12vmax;background:var(--light);animation:drift 22s ease-in-out infinite alternate-reverse}
@keyframes drift{from{transform:translate3d(0,0,0) scale(1)}to{transform:translate3d(-4vmax,3vmax,0) scale(1.12)}}
.grain{position:absolute;inset:0;z-index:-1;width:100%;height:100%;opacity:.28;mix-blend-mode:multiply;pointer-events:none}
.hero.is-off .blob{animation-play-state:paused}

nav{display:flex;align-items:center;justify-content:space-between;padding:1.75rem clamp(1.25rem,4vw,3.5rem)}
.logo{display:flex;align-items:center;gap:.6rem;font-size:1.25rem;font-weight:600;letter-spacing:-.02em;color:var(--forest)}
.logo img{width:2.5rem;height:auto}
.pill-link{display:inline-flex;align-items:center;gap:.5rem;border:1px solid rgba(38,55,42,.25);border-radius:999px;
  padding:.55rem 1.1rem;font-size:.9rem;color:var(--forest);transition:background .3s var(--ease),color .3s var(--ease),transform .3s var(--ease)}
.pill-link:hover{background:var(--forest);color:var(--off);transform:translateY(-1px)}
.pill-link svg{width:1rem;height:1rem;transition:transform .6s var(--ease)}
.pill-link:hover svg{transform:rotate(90deg)}

.hero-grid{flex:1;width:100%;max-width:80rem;margin:0 auto;display:grid;align-items:center;gap:clamp(2.5rem,6vw,5rem);
  padding:clamp(1rem,4vw,3rem) clamp(1.25rem,4vw,3.5rem) clamp(3rem,8vw,6rem)}
@media(min-width:1024px){.hero-grid{grid-template-columns:1.1fr 1fr}}
h1{margin:0;font-size:clamp(3.25rem,8vw,7rem);line-height:.98;font-weight:600;letter-spacing:-.045em;color:var(--forest)}
h1 em{font-style:normal;color:var(--terra)}
.lead{margin:1.75rem 0 0;max-width:34rem;font-size:clamp(1.1rem,1.6vw,1.35rem);line-height:1.7;color:var(--body)}

/* Entrance on load */
.rise{opacity:0;transform:translateY(28px);animation:rise .9s var(--ease) forwards;animation-delay:calc(var(--d,0) * 110ms)}
@keyframes rise{to{opacity:1;transform:none}}

.cue{margin:0 auto 2rem;display:flex;flex-direction:column;align-items:center;gap:.25rem;font-size:.9rem;color:var(--forest);opacity:.8;transition:opacity .3s}
.cue:hover{opacity:1}
.cue svg{width:1.3rem;height:1.3rem;animation:bob 1.8s ease-in-out infinite}
@keyframes bob{50%{transform:translateY(6px)}}

/* ---------- About + contact ---------- */
#contact-us{position:relative;isolation:isolate;overflow:hidden;background:var(--forest);color:rgba(247,245,239,.82);
  padding:clamp(4.5rem,11vw,9rem) clamp(1.25rem,4vw,3.5rem) 2rem}
#contact-us::before{content:"";position:absolute;z-index:-1;width:55vmax;height:55vmax;right:-18vmax;top:-22vmax;border-radius:50%;
  background:radial-gradient(closest-side,rgba(156,175,136,.35),transparent);pointer-events:none}
.about{max-width:80rem;margin:0 auto;display:grid;gap:clamp(3rem,6vw,5rem);align-items:center}
@media(min-width:900px){.about{grid-template-columns:1.15fr 1fr}}
.eyebrow{margin:0;font-size:.8rem;font-weight:600;letter-spacing:.16em;text-transform:uppercase;color:var(--sage)}
h2{margin:1rem 0 0;font-family:var(--display);font-size:clamp(2.75rem,6.5vw,5.25rem);line-height:1;font-weight:600;letter-spacing:-.035em;color:var(--off)}
h2 em{font-style:normal;color:#E0A07D}
.about-copy>p:not(.eyebrow){margin:1.5rem 0 0;max-width:32rem;font-size:clamp(1.05rem,1.5vw,1.25rem);line-height:1.7}
.about-copy .btn{width:auto;gap:.6rem;padding:0 1.75rem;height:3.25rem;border-radius:999px}
.about-copy .btn svg{width:1.1rem;height:1.1rem;transition:transform .4s var(--ease)}
.about-copy .btn:hover svg{transform:translateX(4px)}
.contact{border:1px solid rgba(247,245,239,.12);border-radius:1.5rem;background:rgba(247,245,239,.05);padding:clamp(1.5rem,3vw,2.25rem);backdrop-filter:blur(6px)}
.contact h3{margin:0 0 1rem;font-family:var(--display);font-size:1.5rem;font-weight:600;color:var(--off)}
.contact-row{display:flex;align-items:center;gap:1rem;padding:1rem;margin:0 -1rem;border-radius:1rem;transition:background .3s var(--ease),transform .3s var(--ease)}
.contact-row+.contact-row{border-top:1px solid rgba(247,245,239,.08)}
.contact-row:hover{background:rgba(247,245,239,.07);transform:translateX(4px)}
.contact-row .ico{flex:none;display:grid;place-items:center;width:2.75rem;height:2.75rem;border-radius:.85rem;background:rgba(156,175,136,.18);color:var(--sage)}
.contact-row .ico svg{width:1.3rem;height:1.3rem}
.contact-row small{display:block;font-size:.75rem;font-weight:600;letter-spacing:.04em;color:rgba(247,245,239,.6)}
.contact-row span:last-child{min-width:0;overflow-wrap:anywhere;font-size:1.05rem;line-height:1.4;color:var(--off)}
.foot{max-width:80rem;margin:clamp(4rem,9vw,7rem) auto 0;padding-top:1.5rem;border-top:1px solid rgba(247,245,239,.1);
  display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;font-size:.85rem;color:rgba(247,245,239,.55)}
.foot span{display:flex;align-items:center;gap:.6rem}
.foot img{width:1.75rem;height:auto}
.qr-logo{width:3.5rem;height:auto;margin-bottom:.75rem}

.qr-card{width:100%;max-width:26rem;justify-self:center;display:flex;flex-direction:column;align-items:center;text-align:center;background:#fff;border-radius:1rem;padding:clamp(1.5rem,4vw,2.25rem);
  color:var(--forest);box-shadow:var(--shadow-lg)}
.qr-card h3{margin:0;font-family:var(--display);font-size:1.5rem;font-weight:600;letter-spacing:-.01em}
.qr-card p{margin:.25rem 0 0;font-size:.9rem;color:var(--muted)}
#book-qr{margin-top:1.5rem;width:min(14rem,100%);aspect-ratio:1;opacity:0;transform:scale(.92);transition:opacity .7s var(--ease),transform .7s var(--ease)}
#book-qr.ready{opacity:1;transform:none}
#book-qr svg{width:100%;height:100%;display:block}
.logo-short{display:none}
@media(max-width:639px){
  .logo-full{display:none}.logo-short{display:inline}
}
.btn{margin-top:2rem;display:inline-flex;align-items:center;justify-content:center;width:100%;height:3rem;border-radius:.75rem;background:var(--terra);
  color:#fff;font-size:.95rem;font-weight:600;transition:background .3s var(--ease),transform .3s var(--ease),box-shadow .3s var(--ease)}
.btn:hover{background:var(--terra-d);box-shadow:0 10px 24px rgba(196,122,85,.35);transform:translateY(-2px)}
.btn:active{transform:scale(.96)}

/* ---------- Scroll reveal ---------- */
.reveal{opacity:0;transform:translateY(32px);transition:opacity .9s var(--ease),transform .9s var(--ease);transition-delay:calc(var(--d,0) * 110ms)}
.reveal.in-view{opacity:1;transform:none}

@media(prefers-reduced-motion:reduce){
  html{scroll-behavior:auto}
  *,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important}
  .rise,.reveal{opacity:1;transform:none}
}
</style>
</head>
<body>

<header class="hero" id="hero">
  <div class="blob a" aria-hidden="true"></div>
  <div class="blob b" aria-hidden="true"></div>
  <svg class="grain" aria-hidden="true">
    <filter id="g" x="0" y="0" width="100%" height="100%"><feTurbulence type="fractalNoise" baseFrequency=".85" numOctaves="2" stitchTiles="stitch"/><feColorMatrix type="saturate" values="0"/></filter>
    <rect width="100%" height="100%" filter="url(#g)"/>
  </svg>

  <nav class="rise" style="--d:0">
    <a href="#" class="logo"><img src="<?= url('/assets/logo/ciudad-logo.png') ?>" alt="" width="40" height="38" /><span class="logo-full">Ciudad Grande Executive Village, Pasig City</span><span class="logo-short">Ciudad Grande</span></a>
    <a href="<?= url('/admin/login') ?>" class="pill-link">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
      Settings
    </a>
  </nav>

  <section class="hero-grid">
    <div>
      <h1 class="rise" style="--d:1">Courts made for <em>every game</em></h1>
      <p class="lead rise" style="--d:2">Reserve your CGEV court. Play your game. Enjoy the moment.</p>
    </div>

    <div class="qr-card rise" style="--d:3">
      <img class="qr-logo" src="<?= url('/assets/logo/ciudad-logo.png') ?>" alt="Ciudad Grande logo" width="56" height="53" />
      <p>Scan the QR code or click “Book Now” to make your reservation.</p>
      <div id="book-qr" role="img" aria-label="QR code linking to the reservation form"></div>
      <a id="book-now" class="btn" href="<?= url('/reserve') ?>">Book now</a>
    </div>
  </section>

  <a href="#contact-us" class="cue rise" style="--d:5">
    Contact us
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
  </a>
</header>

<main id="contact-us">
  <div class="about">
    <div class="about-copy reveal">
      <p class="eyebrow">Ciudad Grande Executive Village</p>
      <h2>Courts made for <em>every game</em></h2>
      <p>Reserve your CGEV court. Play your game. Enjoy the moment.</p>
      <a class="btn" href="<?= url('/reserve') ?>">Book now
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
    </div>

    <aside class="contact reveal" style="--d:2" aria-labelledby="contact-title">
      <h3 id="contact-title">Contact us</h3>
      <a class="contact-row" href="mailto:ciudadgrandevillage@gmail.com">
        <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-10 6L2 7"/></svg></span>
        <span><small>Email</small>ciudadgrandevillage<wbr>@gmail.com</span>
      </a>
      <a class="contact-row" href="tel:+639171287715">
        <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg></span>
        <span><small>Phone / Viber</small>0917 128 7715</span>
      </a>
      <a class="contact-row" href="https://www.google.com/maps/search/?api=1&amp;query=Ciudad+Grande+Executive+Village+Ortigas+Avenue+Rosario+Pasig" target="_blank" rel="noopener">
        <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg></span>
        <span><small>Address</small>Ciudad Grande Executive Village, Ortigas Avenue, Rosario, Pasig City</span>
      </a>
    </aside>
  </div>

  <footer class="foot">
    <span><img src="<?= url('/assets/logo/ciudad-logo.png') ?>" alt="" width="28" height="27" />Ciudad Grande Executive Village, Pasig City</span>
    <span>© <?= date('Y') ?></span>
  </footer>
</main>

<script>
(() => {
  const $ = id => document.getElementById(id);
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

  // ---------- Scroll reveal ----------
  const io = new IntersectionObserver((entries, o) => entries.forEach(e => {
    if (e.isIntersecting) { e.target.classList.add('in-view'); o.unobserve(e.target); }
  }), { threshold: .15 });
  document.querySelectorAll('.reveal').forEach(el => reduce ? el.classList.add('in-view') : io.observe(el));

  // Pause hero background animation when off-screen
  const hero = $('hero');
  new IntersectionObserver(([e]) => hero.classList.toggle('is-off', !e.isIntersecting)).observe(hero);

  // ---------- Lazy QR code (library loads only when the section nears view) ----------
  const qrBox = $('book-qr');
  const makeQr = () => {
    const qr = qrcode(0, 'M');
    qr.addData(new URL('<?= url('/reserve') ?>', location.href).href);
    qr.make();
    qrBox.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
    qrBox.firstElementChild.setAttribute('aria-hidden', 'true');
    requestAnimationFrame(() => qrBox.classList.add('ready'));
  };
  const qrIo = new IntersectionObserver(([e], o) => {
    if (!e.isIntersecting) return;
    o.disconnect();
    const s = document.createElement('script');
    s.src = 'https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js';
    s.onload = makeQr;
    document.head.appendChild(s);
  }, { rootMargin: '400px' });
  qrIo.observe(qrBox);
})();
</script>
</body>
</html>