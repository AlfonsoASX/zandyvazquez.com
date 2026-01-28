<?php
/**
 * index.php
 * Landing renderizada desde /content/home.json (sin BD)
 *
 * Requisitos:
 * - PHP 7.4+ (ideal 8.x)
 * - Archivo: /content/home.json
 * - Assets según rutas del JSON (assets/*)
 */

declare(strict_types=1);

function e($v): string {
  return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function get_json(string $path): array {
  if (!is_file($path)) {
    http_response_code(500);
    echo "Missing content file: " . e($path);
    exit;
  }
  $raw = file_get_contents($path);
  $data = json_decode($raw, true);
  if (!is_array($data)) {
    http_response_code(500);
    echo "Invalid JSON in: " . e($path);
    exit;
  }
  return $data;
}

function safe_html(string $html, array $allow = ['br','strong','em','b','i','u','small','span']): string {
  // Sanitizado simple: elimina tags no permitidas. (Para algo más robusto usa HTML Purifier.)
  $allowStr = '<' . implode('><', $allow) . '>';
  return strip_tags($html, $allowStr);
}

function wa_url(array $wa, string $message = ''): string {
  $base = (string)($wa['base_url'] ?? '');
  $msg  = $message !== '' ? $message : (string)($wa['message_default'] ?? '');
  if ($base === '') return '#';
  return $base . '?text=' . rawurlencode($msg);
}

$data = get_json(__DIR__ . '/content/home.json');

$lang  = (string)($data['site']['lang'] ?? 'es');
$title = (string)($data['site']['title'] ?? '');

$wa = $data['whatsapp'] ?? [];

$intro = $data['intro_hero'] ?? [];
$port  = $data['portada'] ?? [];
$about = $data['about'] ?? [];
$soc   = $data['social_proof'] ?? [];
$comm  = $data['community'] ?? [];
$locs  = $data['locations'] ?? [];
$progs = $data['programs'] ?? [];

$ig = $about['instagram'] ?? [];
$benefits = $about['benefits'] ?? [];
$testimonials = $soc['testimonials'] ?? [];

$counter = $comm['counter'] ?? [];
$counterTarget = (int)($counter['target'] ?? 1000);
$counterDuration = (int)($counter['duration_ms'] ?? 12600);
$counterThreshold = (float)($counter['threshold'] ?? 0.35);

?>
<!doctype html>
<html lang="<?= e($lang) ?>">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= e($title) ?></title>

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Icons opcionales -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <!-- Estilos propios -->
  <link href="css/styles.css" rel="stylesheet">
</head>

<body>

  <!-- =======================
       CABECERA (sin navbar)
  ======================== -->

  <!-- HERO a pantalla completa -->
  <?php if (!isset($intro['enabled']) || $intro['enabled']): ?>
  <section id="<?= e($intro['section_id'] ?? 'intro-hero') ?>" class="hero-full" role="banner" aria-label="Portada con logotipo centrado">
    <img src="<?= e($intro['logo_src'] ?? 'assets/logo.png') ?>" alt="<?= e($intro['logo_alt'] ?? 'Logotipo de la marca') ?>" class="hero-logo">
  </section>
  <?php endif; ?>

  <!-- =======================
       PORTADA / CARROUSEL
  ======================== -->
  <section id="<?= e($port['section_id'] ?? 'portada-hero') ?>" class="screen-hero portada-hero" aria-label="Portada Zandy">
    <div class="portada-content">
      <img src="<?= e($port['logo_src'] ?? 'assets/logo2.png') ?>" alt="<?= e($port['logo_alt'] ?? 'Logotipo de la marca') ?>" class="" width="<?= e((string)($port['logo_width_percent'] ?? 50)) ?>%"> <br><br>

      <h1><?= e($port['h1'] ?? '') ?></h1>

      <p>
        <?= nl2br(e($port['p'] ?? '')) ?>
      </p>

      <?php
        $portCta = $port['cta'] ?? [];
        $portCtaUrl = (string)($portCta['url'] ?? wa_url($wa));
      ?>
      <a href="<?= e($portCtaUrl) ?>" target="<?= e($portCta['target'] ?? '_blank') ?>" class="cta-btn"><?= e($portCta['text'] ?? '¡Empieza tu cambio ahora!') ?></a>
      <p class="note"><?= e($port['note'] ?? '') ?></p>
    </div>
  </section>



  <section class="pqz-section">

    <!-- Contenido -->
    <div class="pqz-content center">
      <span class="pqz-pretitle center"><b><?= e($about['pretitle'] ?? '') ?></b></span>

      <h2 class="pqz-title center">
        <?= e($about['title'] ?? '') ?>
      </h2>

      <p class="pqz-description center">
        <?= safe_html((string)($about['description_html'] ?? '')) ?>
      </p>

      <!-- Video IG (Prueba social) -->
      <div class="pqz-media">
        <div class="pqz-media-head">
          <h3 class="pqz-media-title"><?= e($ig['title'] ?? 'Mira cómo entrenamos (1 min)') ?></h3>
          <p class="pqz-media-sub"><?= e($ig['subtitle'] ?? '') ?></p>
        </div>

        <div class="pqz-insta-card">
          <blockquote
            class="instagram-media"
            data-instgrm-permalink="<?= e($ig['permalink'] ?? '') ?>"
            data-instgrm-version="14">
          </blockquote>
        </div>

        <div class="pqz-media-actions">
          <a class="pqz-ig-link" href="<?= e($ig['permalink'] ?? '#') ?>" target="_blank" rel="noopener">
            <?= e($ig['link_text'] ?? 'Ver en Instagram') ?>
          </a>
        </div>
      </div>

      <!-- Tarjetas -->
      <div class="pqz-benefits">
        <?php foreach (($benefits ?: []) as $b): ?>
          <div class="pqz-box">
            <h3><?= e($b['title'] ?? '') ?></h3>
            <p><?= e($b['text'] ?? '') ?></p>
          </div>
        <?php endforeach; ?>
      </div>

      <?php $aboutCta = $about['cta'] ?? []; ?>
      <a href="<?= e($aboutCta['url'] ?? wa_url($wa)) ?>" target="<?= e($aboutCta['target'] ?? '_blank') ?>" class="pqz-main-btn"><?= e($aboutCta['text'] ?? 'Quiero que Zandy sea mi coach') ?></a>
    </div>

  </section>







  <section id="<?= e($soc['section_id'] ?? 'prueba-social') ?>" class="ps-section" aria-label="Historias de éxito">
    <div class="ps-container">

      <!-- Caso destacado (se alimenta con el primer tile por JS) -->
      <div class="ps-featured">
        <div class="ba-card"
          data-before="<?= e($testimonials[0]['before'] ?? 'assets/casos/araceli_antes.png') ?>"
          data-after="<?= e($testimonials[0]['after'] ?? 'assets/casos/araceli_despues.png') ?>">
          <img class="ba-img" src="<?= e($testimonials[0]['before'] ?? 'assets/casos/araceli_antes.png') ?>" alt="Transformación - Antes">
          <span class="ba-flash" aria-hidden="true"></span>
          <span class="ba-badge">Antes</span>
        </div>

        <div class="ps-copy">
          <h3><?= e($soc['featured']['title'] ?? 'Historias reales, resultados increíbles') ?></h3>

          <p class="ps-meta" id="psMeta"></p>

          <div class="ps-cta">
            <button class="btn-outline" data-action="toggle-ba"><?= e($soc['featured']['toggle_button_text'] ?? 'Ver transformación') ?></button>
            <a class="btn-pink" href="<?= e($soc['featured']['cta_url'] ?? wa_url($wa)) ?>" target="<?= e($soc['featured']['cta_target'] ?? '_blank') ?>"><?= e($soc['featured']['cta_text'] ?? 'Iniciar mi transformación') ?></a>
          </div>
        </div>

      </div>

      <!-- Mosaico (mini-casos) -->
      <div id="mas-historias" class="ps-mosaic">
        <?php foreach (($testimonials ?: []) as $t): ?>
          <button
            class="ps-tile"
            data-before="<?= e($t['before'] ?? '') ?>"
            data-after="<?= e($t['after'] ?? '') ?>"
            aria-label="Transformación de <?= e($t['name'] ?? 'Historia') ?> (tocar para ver después)"
            data-name="<?= e($t['name'] ?? 'Historia') ?>"
            data-story="<?= e($t['story'] ?? '') ?>">
            <img src="<?= e($t['before'] ?? '') ?>" alt="<?= e(($t['name'] ?? 'testimonio') . '_antes') ?>">
            <span class="ps-tag">Antes</span>
          </button>
        <?php endforeach; ?>
      </div>

    </div>
  </section>





  <section id="<?= e($comm['section_id'] ?? 'comunidad') ?>" class="comunidad-section" aria-label="Comunidad Zandy">
    <div class="comunidad-wrap">
      <header class="comunidad-head">
        <h2><?= safe_html((string)($comm['headline_html'] ?? '')) ?></h2>

        <?php foreach (($comm['leads_html'] ?? []) as $lead): ?>
          <p class="lead"><?= safe_html((string)$lead) ?></p>
        <?php endforeach; ?>

        <div class="com-actions">
          <!-- Botones opcionales -->
        </div>
      </header>

      <section class="videos-section" aria-label="Videos de entrenamiento">
        <div class="videos-wrap">

          <header class="videos-head">
            <h2 class="videos-title">Así se vive el entrenamiento</h2>
            <p class="videos-sub">Rutinas reales, técnica segura y ambiente exclusivo para mujeres.</p>
          </header>

          <div class="videos-grid">

            <?php foreach (($locs ?: []) as $loc):
              $card = $loc['card'] ?? [];
            ?>
              <article class="video-card">
                <div class="video-badge"><?= e($card['video_badge'] ?? '') ?></div>
                <div class="video-frame">
                  <video
                    src="<?= e($card['video_src'] ?? '') ?>"
                    poster="<?= e($card['video_poster'] ?? '') ?>"
                    playsinline
                    muted
                    loop
                    controls
                    preload="metadata"></video>
                </div>
                <div class="video-body">
                  <h3 class="com-title"><?= e($card['title'] ?? '') ?></h3>

                  <ul class="com-meta">
                    <li><?= safe_html((string)($card['schedule_html'] ?? '')) ?></li>
                  </ul>

                  <br>

                  <p class="com-address"><?= e($card['address'] ?? '') ?></p>

                  <div class="com-actions">
                    <a href="<?= e($card['maps_url'] ?? '#') ?>"
                      target="_blank" rel="noopener"
                      class="com-btn com-btn-primary">
                      <?= e($card['maps_text'] ?? 'Ver en Maps') ?>
                    </a>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>

          </div>
        </div>
      </section>

    </div>
  </section>



  <!-- ===== Modales de detalle de sucursales ===== -->
  <?php foreach (($locs ?: []) as $loc):
    $modal = $loc['modal'] ?? [];
    if (!($modal['id'] ?? null)) continue;
  ?>
    <div id="<?= e($modal['id']) ?>" class="com-modal" aria-hidden="true">
      <div class="com-modal-backdrop" data-close-modal></div>
      <div class="com-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="<?= e($modal['id']) ?>-title">
        <button class="com-modal-close" type="button" data-close-modal>&times;</button>
        <h3 id="<?= e($modal['id']) ?>-title"><?= e($modal['title'] ?? '') ?></h3>
        <p><?= e($modal['p'] ?? '') ?></p>
        <ul class="com-modal-list">
          <?php foreach (($modal['list'] ?? []) as $li): ?>
            <li><?= e($li) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  <?php endforeach; ?>







  <!-- ===== Programas / Servicios ===== -->
  <section id="<?= e($progs['section_id'] ?? 'programas') ?>" class="programas-section" aria-label="Programas de Zandy">
    <div class="programas-wrap">

      <header class="programas-head">
        <span class="programas-kicker"><?= e($progs['kicker'] ?? '') ?></span>
        <h2><?= e($progs['title'] ?? '') ?></h2>
        <p><?= nl2br(e($progs['intro'] ?? '')) ?></p>
      </header>

      <div class="programas-grid">

        <?php foreach (($progs['items'] ?? []) as $p):
          $badge = $p['badge'] ?? [];
          $img = $p['image'] ?? [];
          $cta = $p['cta'] ?? [];
          $badgeStyle = (string)($badge['style'] ?? '');

          // Clases existentes en tu HTML:
          // .prog-badge-online, .prog-badge-presencial, .prog-badge-nutri
          $badgeClass = 'prog-badge';
          if ($badgeStyle === 'online') $badgeClass .= ' prog-badge-online';
          if ($badgeStyle === 'presencial') $badgeClass .= ' prog-badge-presencial';
          if ($badgeStyle === 'nutri') $badgeClass .= ' prog-badge-nutri';
        ?>
          <article class="prog-card">
            <div class="<?= e($badgeClass) ?>"><?= e($badge['text'] ?? '') ?></div>

            <?php if (!empty($p['tag'])): ?>
              <div class="prog-tag"><?= e($p['tag']) ?></div>
            <?php endif; ?>

            <div class="prog-media">
              <img src="<?= e($img['src'] ?? '') ?>" alt="<?= e($img['alt'] ?? '') ?>" loading="lazy">
            </div>

            <h3 class="prog-title"><?= safe_html((string)($p['title_html'] ?? ''), ['br','strong','b','em','i']) ?></h3>
            <p class="prog-subtitle"><?= e($p['subtitle'] ?? '') ?></p>

            <ul class="prog-list">
              <?php foreach (($p['bullets'] ?? []) as $li): ?>
                <li><?= e($li) ?></li>
              <?php endforeach; ?>
            </ul>

            <div class="prog-result">
              <?= safe_html((string)($p['result_html'] ?? ''), ['strong','b','em','i','br']) ?>
            </div>

            <a href="<?= e($cta['url'] ?? wa_url($wa)) ?>" target="<?= e($cta['target'] ?? '_blank') ?>" class="prog-btn"><?= e($cta['text'] ?? '') ?></a>
          </article>
        <?php endforeach; ?>

      </div>
    </div>
  </section>







  <script>
    // Modales de sucursales
    (function() {
      const openButtons = document.querySelectorAll('[data-modal]');
      const modals = document.querySelectorAll('.com-modal');

      const openModal = (id) => {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
      };

      const closeModal = (modal) => {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
      };

      openButtons.forEach(btn => {
        btn.addEventListener('click', () => {
          const id = btn.getAttribute('data-modal');
          openModal(id);
        });
      });

      modals.forEach(modal => {
        modal.addEventListener('click', (e) => {
          if (e.target.matches('[data-close-modal]') || e.target === modal) {
            closeModal(modal);
          }
        });

        // Escape para cerrar
        document.addEventListener('keydown', (e) => {
          if (e.key === 'Escape' && modal.classList.contains('is-open')) {
            closeModal(modal);
          }
        });
      });
    })();
  </script>


  <script>
    (function contadorComunidad() {
      const target = document.querySelector('#<?= e($comm['section_id'] ?? 'comunidad') ?>');
      const el = document.getElementById('counter');
      if (!target || !el) return;

      const endValue = <?= (int)$counterTarget ?>; // meta del contador
      const duration = <?= (int)$counterDuration ?>; // ms
      let started = false;

      const easeOutQuad = t => 1 - (1 - t) * (1 - t);

      const animate = () => {
        const start = performance.now();
        const tick = now => {
          let p = Math.min((now - start) / duration, 1);
          const eased = easeOutQuad(p);
          const value = Math.floor(eased * endValue);
          el.textContent = value.toLocaleString('es-MX');
          if (p < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
      };

      const io = new IntersectionObserver(entries => {
        entries.forEach(e => {
          if (e.isIntersecting && !started) {
            started = true;
            animate();
            io.disconnect();
          }
        });
      }, {
        threshold: <?= (float)$counterThreshold ?>
      });

      io.observe(target);
    })();
  </script>


  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  <!-- Script opcional: pause flip al pasar el mouse -->
  <script>
    document.querySelectorAll('.flip-card').forEach(card => {
      card.addEventListener('mouseenter', () => card.classList.add('paused'));
      card.addEventListener('mouseleave', () => card.classList.remove('paused'));
    });
  </script>

  <script>
    (function setRealVH() {
      const setVH = () => {
        document.documentElement.style.setProperty('--vh', `${window.innerHeight}px`);
      };
      setVH();
      window.addEventListener('resize', setVH);
      window.addEventListener('orientationchange', setVH);
    })();
  </script>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const hero = document.getElementById('<?= e($intro['section_id'] ?? 'intro-hero') ?>');
      const logo = hero?.querySelector('.hero-logo');

      // 1) Mostrar logo con fade-in
      requestAnimationFrame(() => {
        logo?.classList.add('is-visible');
      });
    });
  </script>

  <script>
    /* ===== Autoscroll 1 viewport (delay 3s, duración 1600ms, con easing configurable) ===== */
    (function() {
      const root = document.documentElement;
      root.style.scrollBehavior = 'auto';
      root.style.overflowAnchor = 'none';

      const Easings = {
        linear: t => t,
        easeInQuad: t => t * t,
        easeInCubic: t => t * t * t,
        easeInQuart: t => t * t * t * t,
        easeInQuint: t => t * t * t * t * t,
        easeOutQuad: t => 1 - (1 - t) * (1 - t),
        easeInOutCubic: t => (t < .5) ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2,
      };

      const EASING = Easings.easeInQuad;

      function scrollDownOneViewport(delayMs = 3000, durationMs = 1600, easingFn = EASING) {
        const scroller = document.scrollingElement || document.documentElement;

        const getVH = () =>
          (window.visualViewport && window.visualViewport.height) ?
          Math.round(window.visualViewport.height) :
          Math.max(window.innerHeight, document.documentElement.clientHeight);

        const run = () => {
          const startY = scroller.scrollTop;
          const vh = getVH();
          const maxY = scroller.scrollHeight - vh;
          const targetY = Math.min(startY + vh, maxY);
          const dist = targetY - startY;

          const startT = performance.now();

          const step = (now) => {
            const t = Math.min(1, (now - startT) / durationMs);
            const eased = easingFn(t);
            const y = startY + dist * eased;
            scroller.scrollTo(0, y);
            if (t < 1) requestAnimationFrame(step);
          };

          requestAnimationFrame(step);
        };

        setTimeout(run, delayMs);
      }

      scrollDownOneViewport(3000, 1600, EASING);
    })();
  </script>


  <!-- CODIGO MOSAICOS TESTIMONIO -->
  <script>
    (function() {
      const root = document.querySelector('#<?= e($soc['section_id'] ?? 'prueba-social') ?>');
      if (!root) return;

      const featured = root.querySelector('.ps-featured');
      const card = featured.querySelector('.ba-card');
      const img = card.querySelector('.ba-img');
      const flash = card.querySelector('.ba-flash');
      const badge = card.querySelector('.ba-badge');
      const btnToggle = featured.querySelector('[data-action="toggle-ba"]');

      const meta = root.querySelector('#psMeta');

      let showingAfter = false;

      function setFeaturedFromData({ beforeSrc, afterSrc, name, story }) {
        card.dataset.before = beforeSrc;
        card.dataset.after = afterSrc;

        showingAfter = false;
        img.src = beforeSrc;
        img.alt = `Transformación de ${name} - Antes`;
        badge.textContent = 'Antes';
        btnToggle.textContent = <?= json_encode($soc['featured']['toggle_button_text'] ?? 'Ver transformación') ?>;

        if (meta) {
          meta.innerHTML = `${name} — ${escapeHtml(story)}`;
        }
      }

      btnToggle.addEventListener('click', () => {
        const beforeSrc = card.dataset.before;
        const afterSrc = card.dataset.after;

        flash.classList.remove('do-flash');
        void flash.offsetWidth;
        flash.classList.add('do-flash');

        showingAfter = !showingAfter;
        img.src = showingAfter ? afterSrc : beforeSrc;
        badge.textContent = showingAfter ? 'Después' : 'Antes';
        btnToggle.textContent = showingAfter ? <?= json_encode($soc['featured']['toggle_button_text_alt'] ?? 'Ver antes') ?> : <?= json_encode($soc['featured']['toggle_button_text'] ?? 'Ver transformación') ?>;
      });

      root.querySelectorAll('.ps-tile').forEach(tile => {
        tile.addEventListener('click', () => {
          const beforeSrc = tile.dataset.before;
          const afterSrc = tile.dataset.after;
          const name = tile.dataset.name || 'Historia';
          const story = tile.dataset.story || 'Transformación real con acompañamiento.';

          flash.classList.remove('do-flash');
          void flash.offsetWidth;
          flash.classList.add('do-flash');

          setFeaturedFromData({ beforeSrc, afterSrc, name, story });
        });

        tile.addEventListener('keypress', (e) => {
          if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            tile.click();
          }
        });
      });

      const firstTile = root.querySelector('.ps-tile');
      if (firstTile) {
        setFeaturedFromData({
          beforeSrc: firstTile.dataset.before,
          afterSrc: firstTile.dataset.after,
          name: firstTile.dataset.name || 'Historia',
          story: firstTile.dataset.story || 'Transformación real con acompañamiento.'
        });
      }

      function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, (m) => ({
          '&': '&amp;',
          '<': '&lt;',
          '>': '&gt;',
          '"': '&quot;',
          "'": '&#039;'
        }[m]));
      }
    })();
  </script>


  <script>
    (function loadInstagramEmbedOnce() {
      if (document.querySelector('script[data-ig-embed]')) return;

      const s = document.createElement('script');
      s.async = true;
      s.defer = true;
      s.src = 'https://www.instagram.com/embed.js';
      s.setAttribute('data-ig-embed', '1');
      document.body.appendChild(s);

      s.onload = () => {
        if (window.instgrm && window.instgrm.Embeds) {
          window.instgrm.Embeds.process();
        }
      };
    })();
  </script>


  <script>
    document.querySelectorAll('.video-frame video').forEach(v => {
      v.addEventListener('mouseenter', () => v.play().catch(() => {}));
      v.addEventListener('mouseleave', () => {
        v.pause();
        v.currentTime = 0;
      });
    });
  </script>

</body>
</html>
