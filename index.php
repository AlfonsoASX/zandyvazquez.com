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

function template_text(string $template, array $vars): string {
  foreach ($vars as $key => $value) {
    $template = str_replace('{' . $key . '}', (string)$value, $template);
  }
  return $template;
}

function root_asset_url(string $path): string {
  $path = trim($path);
  if ($path === '' || preg_match('#^(https?:)?//#', $path)) return $path;
  return '/' . ltrim($path, '/');
}

function edit_attrs(string $path, string $type, string $label, array $extra = []): string {
  $attrs = [
    'data-edit-path' => $path,
    'data-edit-type' => $type,
    'data-edit-label' => $label,
  ];
  foreach ($extra as $key => $value) {
    if ($value !== '') $attrs[$key] = $value;
  }

  $out = '';
  foreach ($attrs as $key => $value) {
    $out .= ' ' . $key . '="' . e($value) . '"';
  }
  return $out;
}

$data = get_json(__DIR__ . '/content/home.json');
$isEditorPreview = isset($_GET['editor']);

$lang  = (string)($data['site']['lang'] ?? 'es');
$title = (string)($data['site']['title'] ?? '');
$siteAssets = $data['site']['assets'] ?? [];
$pageAssets = $data['assets'] ?? [];
$ui = $data['ui'] ?? [];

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
$socBeforeLabel = (string)($soc['before_label'] ?? '');
$socAfterLabel = (string)($soc['after_label'] ?? '');
$socDefaultName = (string)($soc['default_name'] ?? '');
$socDefaultStory = (string)($soc['default_story'] ?? '');
$blankTarget = (string)($ui['blank_target'] ?? '_blank');
$externalRel = (string)($ui['external_link_rel'] ?? 'noopener');

?>
<!doctype html>
<html lang="<?= e($lang) ?>">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= e($title) ?></title>

  <?php if (!empty($siteAssets['bootstrap_css'])): ?>
  <link href="<?= e($siteAssets['bootstrap_css']) ?>" rel="stylesheet">
  <?php endif; ?>
  <?php if (!empty($siteAssets['fontawesome_css'])): ?>
  <link href="<?= e($siteAssets['fontawesome_css']) ?>" rel="stylesheet">
  <?php endif; ?>
  <style>
    :root {
      --portada-bg: url('<?= e(root_asset_url((string)($pageAssets['background_portada'] ?? ''))) ?>');
      --portada-bg-mobile: url('<?= e(root_asset_url((string)($pageAssets['background_portada_mobile'] ?? ''))) ?>');
      --community-bg: url('<?= e(root_asset_url((string)($pageAssets['background_community'] ?? ''))) ?>');
    }
  </style>
  <!-- Estilos propios -->
  <link href="css/styles.css" rel="stylesheet">
</head>

<body>

  <!-- =======================
       CABECERA (sin navbar)
  ======================== -->

  <!-- HERO a pantalla completa -->
  <?php if (!isset($intro['enabled']) || $intro['enabled']): ?>
  <section id="<?= e($intro['section_id'] ?? 'intro-hero') ?>" class="hero-full" role="banner" aria-label="<?= e($intro['aria_label'] ?? '') ?>">
    <?php if (!empty($intro['logo_src'])): ?>
      <img src="<?= e($intro['logo_src']) ?>" alt="<?= e($intro['logo_alt'] ?? '') ?>" class="hero-logo"<?= edit_attrs('intro_hero.logo_src', 'image', 'Logo intro', ['data-edit-alt-path' => 'intro_hero.logo_alt']) ?>>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <!-- =======================
       PORTADA / CARROUSEL
  ======================== -->
  <section id="<?= e($port['section_id'] ?? 'portada-hero') ?>" class="screen-hero portada-hero" aria-label="<?= e($port['aria_label'] ?? '') ?>">
    <div class="portada-content">
      <?php if (!empty($port['logo_src'])): ?>
        <img src="<?= e($port['logo_src']) ?>" alt="<?= e($port['logo_alt'] ?? '') ?>" class="" width="<?= e((string)($port['logo_width_percent'] ?? 50)) ?>%"<?= edit_attrs('portada.logo_src', 'image', 'Logo portada', ['data-edit-alt-path' => 'portada.logo_alt']) ?>> <br><br>
      <?php endif; ?>

      <h1<?= edit_attrs('portada.h1', 'text', 'Título portada') ?>><?= e($port['h1'] ?? '') ?></h1>

      <p<?= edit_attrs('portada.p', 'text', 'Texto portada') ?>>
        <?= nl2br(e($port['p'] ?? '')) ?>
      </p>

      <?php
        $portCta = $port['cta'] ?? [];
        $portCtaUrl = (string)($portCta['url'] ?? wa_url($wa));
      ?>
      <?php if ($portCtaUrl !== '#' && !empty($portCta['text'])): ?>
        <a href="<?= e($portCtaUrl) ?>" target="<?= e($portCta['target'] ?? $blankTarget) ?>" class="cta-btn"<?= edit_attrs('portada.cta.text', 'link', 'Botón portada', ['data-edit-url-path' => 'portada.cta.url']) ?>><?= e($portCta['text']) ?></a>
      <?php endif; ?>
      <p class="note"<?= edit_attrs('portada.note', 'text', 'Nota portada') ?>><?= e($port['note'] ?? '') ?></p>
    </div>
  </section>



  <section class="pqz-section">

    <!-- Contenido -->
    <div class="pqz-content center">
      <span class="pqz-pretitle center"<?= edit_attrs('about.pretitle', 'text', 'Pretítulo about') ?>><b><?= e($about['pretitle'] ?? '') ?></b></span>

      <h2 class="pqz-title center"<?= edit_attrs('about.title', 'text', 'Título about') ?>>
        <?= e($about['title'] ?? '') ?>
      </h2>

      <p class="pqz-description center"<?= edit_attrs('about.description_html', 'html', 'Descripción about') ?>>
        <?= safe_html((string)($about['description_html'] ?? '')) ?>
      </p>

      <!-- Video IG (Prueba social) -->
      <div class="pqz-media">
        <div class="pqz-media-head">
          <h3 class="pqz-media-title"<?= edit_attrs('about.instagram.title', 'text', 'Título Instagram') ?>><?= e($ig['title'] ?? '') ?></h3>
          <p class="pqz-media-sub"<?= edit_attrs('about.instagram.subtitle', 'text', 'Subtítulo Instagram') ?>><?= e($ig['subtitle'] ?? '') ?></p>
        </div>

        <div class="pqz-insta-card">
          <blockquote
            class="instagram-media"
            data-instgrm-permalink="<?= e($ig['permalink'] ?? '') ?>"
            data-instgrm-version="14">
          </blockquote>
        </div>

        <div class="pqz-media-actions">
          <?php if (!empty($ig['permalink']) && !empty($ig['link_text'])): ?>
            <a class="pqz-ig-link" href="<?= e($ig['permalink']) ?>" target="<?= e($blankTarget) ?>" rel="<?= e($externalRel) ?>"<?= edit_attrs('about.instagram.link_text', 'link', 'Link Instagram', ['data-edit-url-path' => 'about.instagram.permalink']) ?>>
              <?= e($ig['link_text']) ?>
            </a>
          <?php endif; ?>
        </div>
      </div>

      <!-- Tarjetas -->
      <div class="pqz-benefits">
        <?php foreach (($benefits ?: []) as $i => $b): ?>
          <div class="pqz-box">
            <h3<?= edit_attrs('about.benefits.' . $i . '.title', 'text', 'Beneficio ' . ($i + 1) . ' título') ?>><?= e($b['title'] ?? '') ?></h3>
            <p<?= edit_attrs('about.benefits.' . $i . '.text', 'text', 'Beneficio ' . ($i + 1) . ' texto') ?>><?= e($b['text'] ?? '') ?></p>
          </div>
        <?php endforeach; ?>
      </div>

      <?php $aboutCta = $about['cta'] ?? []; ?>
      <?php $aboutCtaUrl = (string)($aboutCta['url'] ?? wa_url($wa)); ?>
      <?php if ($aboutCtaUrl !== '#' && !empty($aboutCta['text'])): ?>
        <a href="<?= e($aboutCtaUrl) ?>" target="<?= e($aboutCta['target'] ?? $blankTarget) ?>" class="pqz-main-btn"<?= edit_attrs('about.cta.text', 'link', 'Botón about', ['data-edit-url-path' => 'about.cta.url']) ?>><?= e($aboutCta['text']) ?></a>
      <?php endif; ?>
    </div>

  </section>







  <section id="<?= e($soc['section_id'] ?? 'prueba-social') ?>" class="ps-section" aria-label="<?= e($soc['aria_label'] ?? '') ?>">
    <div class="ps-container">

      <!-- Caso destacado (se alimenta con el primer tile por JS) -->
      <div class="ps-featured">
        <div class="ba-card"
          data-before="<?= e($testimonials[0]['before'] ?? '') ?>"
          data-after="<?= e($testimonials[0]['after'] ?? '') ?>">
          <?php
            $featuredName = (string)($testimonials[0]['name'] ?? $socDefaultName);
            $featuredAlt = template_text((string)($soc['featured_alt_template'] ?? ''), [
              'name' => $featuredName,
              'state' => $socBeforeLabel,
            ]);
          ?>
          <?php if (!empty($testimonials[0]['before'])): ?>
            <img class="ba-img" src="<?= e($testimonials[0]['before']) ?>" alt="<?= e($featuredAlt) ?>"<?= edit_attrs('social_proof.testimonials.0.before', 'image', 'Caso destacado antes', ['data-edit-alt-path' => 'social_proof.featured_alt_template', 'data-edit-after-path' => 'social_proof.testimonials.0.after', 'data-edit-name-path' => 'social_proof.testimonials.0.name', 'data-edit-story-path' => 'social_proof.testimonials.0.story']) ?>>
          <?php endif; ?>
          <span class="ba-flash" aria-hidden="true"></span>
          <span class="ba-badge"><?= e($socBeforeLabel) ?></span>
        </div>

        <div class="ps-copy">
          <h3<?= edit_attrs('social_proof.featured.title', 'text', 'Título testimonios') ?>><?= e($soc['featured']['title'] ?? '') ?></h3>

          <p class="ps-meta" id="psMeta"></p>

          <div class="ps-cta">
            <?php if (!empty($soc['featured']['toggle_button_text'])): ?>
              <button class="btn-outline" data-action="toggle-ba"<?= edit_attrs('social_proof.featured.toggle_button_text', 'text', 'Botón transformación') ?>><?= e($soc['featured']['toggle_button_text']) ?></button>
            <?php endif; ?>
            <?php $socCtaUrl = (string)($soc['featured']['cta_url'] ?? wa_url($wa)); ?>
            <?php if ($socCtaUrl !== '#' && !empty($soc['featured']['cta_text'])): ?>
              <a class="btn-pink" href="<?= e($socCtaUrl) ?>" target="<?= e($soc['featured']['cta_target'] ?? $blankTarget) ?>"<?= edit_attrs('social_proof.featured.cta_text', 'link', 'Botón CTA testimonios', ['data-edit-url-path' => 'social_proof.featured.cta_url']) ?>><?= e($soc['featured']['cta_text']) ?></a>
            <?php endif; ?>
          </div>
        </div>

      </div>

      <!-- Mosaico (mini-casos) -->
      <div id="mas-historias" class="ps-mosaic">
        <?php foreach (($testimonials ?: []) as $i => $t): ?>
          <?php
            $tileName = (string)($t['name'] ?? $socDefaultName);
            $tileAria = template_text((string)($soc['tile_aria_template'] ?? ''), ['name' => $tileName]);
            $tileAlt = template_text((string)($soc['tile_alt_template'] ?? ''), ['name' => $tileName]);
          ?>
          <button
            class="ps-tile"
            data-before="<?= e($t['before'] ?? '') ?>"
            data-after="<?= e($t['after'] ?? '') ?>"
            aria-label="<?= e($tileAria) ?>"
            data-name="<?= e($tileName) ?>"
            data-story="<?= e($t['story'] ?? '') ?>">
            <?php if (!empty($t['before'])): ?>
              <img src="<?= e($t['before']) ?>" alt="<?= e($tileAlt) ?>"<?= edit_attrs('social_proof.testimonials.' . $i . '.before', 'image', 'Testimonio ' . ($i + 1) . ' antes', ['data-edit-after-path' => 'social_proof.testimonials.' . $i . '.after', 'data-edit-name-path' => 'social_proof.testimonials.' . $i . '.name', 'data-edit-story-path' => 'social_proof.testimonials.' . $i . '.story']) ?>>
            <?php endif; ?>
            <span class="ps-tag"<?= edit_attrs('social_proof.before_label', 'text', 'Etiqueta antes') ?>><?= e($socBeforeLabel) ?></span>
          </button>
        <?php endforeach; ?>
      </div>

    </div>
  </section>





  <section id="<?= e($comm['section_id'] ?? 'comunidad') ?>" class="comunidad-section" aria-label="<?= e($comm['aria_label'] ?? '') ?>">
    <div class="comunidad-wrap">
      <header class="comunidad-head">
        <h2<?= edit_attrs('community.headline_html', 'html', 'Titular comunidad') ?>><?= safe_html((string)($comm['headline_html'] ?? '')) ?></h2>

        <?php foreach (($comm['leads_html'] ?? []) as $i => $lead): ?>
          <p class="lead"<?= edit_attrs('community.leads_html.' . $i, 'html', 'Texto comunidad ' . ($i + 1)) ?>><?= safe_html((string)$lead) ?></p>
        <?php endforeach; ?>

        <div class="com-actions">
          <!-- Botones opcionales -->
        </div>
      </header>

      <?php $videos = $comm['videos'] ?? []; ?>
      <section class="videos-section" aria-label="<?= e($videos['aria_label'] ?? '') ?>">
        <div class="videos-wrap">

          <header class="videos-head">
            <h2 class="videos-title"<?= edit_attrs('community.videos.title', 'text', 'Título videos') ?>><?= e($videos['title'] ?? '') ?></h2>
            <p class="videos-sub"<?= edit_attrs('community.videos.subtitle', 'text', 'Subtítulo videos') ?>><?= e($videos['subtitle'] ?? '') ?></p>
          </header>

          <div class="videos-grid">

            <?php foreach (($locs ?: []) as $i => $loc):
              $card = $loc['card'] ?? [];
            ?>
              <article class="video-card">
                <div class="video-badge"<?= edit_attrs('locations.' . $i . '.card.video_badge', 'text', 'Badge sucursal ' . ($i + 1)) ?>><?= e($card['video_badge'] ?? '') ?></div>
                <div class="video-frame">
                  <?php if (!empty($card['video_src'])): ?>
                  <video
                    src="<?= e($card['video_src']) ?>"
                    poster="<?= e($card['video_poster'] ?? '') ?>"
                    playsinline
                    muted
                    loop
                    controls
                    preload="metadata"<?= edit_attrs('locations.' . $i . '.card.video_src', 'video', 'Video sucursal ' . ($i + 1), ['data-edit-poster-path' => 'locations.' . $i . '.card.video_poster']) ?>></video>
                  <?php endif; ?>
                </div>
                <div class="video-body">
                  <h3 class="com-title"<?= edit_attrs('locations.' . $i . '.card.title', 'text', 'Título sucursal ' . ($i + 1)) ?>><?= e($card['title'] ?? '') ?></h3>

                  <ul class="com-meta">
                    <li<?= edit_attrs('locations.' . $i . '.card.schedule_html', 'html', 'Horario sucursal ' . ($i + 1)) ?>><?= safe_html((string)($card['schedule_html'] ?? '')) ?></li>
                  </ul>

                  <br>

                  <p class="com-address"<?= edit_attrs('locations.' . $i . '.card.address', 'text', 'Dirección sucursal ' . ($i + 1)) ?>><?= e($card['address'] ?? '') ?></p>

                  <div class="com-actions">
                    <?php if (!empty($card['maps_url']) && !empty($card['maps_text'])): ?>
                      <a href="<?= e($card['maps_url']) ?>"
                        target="<?= e($blankTarget) ?>" rel="<?= e($externalRel) ?>"
                        class="com-btn com-btn-primary"<?= edit_attrs('locations.' . $i . '.card.maps_text', 'link', 'Botón maps sucursal ' . ($i + 1), ['data-edit-url-path' => 'locations.' . $i . '.card.maps_url']) ?>>
                        <?= e($card['maps_text']) ?>
                      </a>
                    <?php endif; ?>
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
  <?php foreach (($locs ?: []) as $i => $loc):
    $modal = $loc['modal'] ?? [];
    if (!($modal['id'] ?? null)) continue;
  ?>
    <div id="<?= e($modal['id']) ?>" class="com-modal" aria-hidden="true">
      <div class="com-modal-backdrop" data-close-modal></div>
      <div class="com-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="<?= e($modal['id']) ?>-title">
        <button class="com-modal-close" type="button" data-close-modal aria-label="<?= e($ui['close_modal_label'] ?? '') ?>"><?= safe_html((string)($ui['close_modal_text'] ?? ''), ['span']) ?></button>
        <h3 id="<?= e($modal['id']) ?>-title"<?= edit_attrs('locations.' . $i . '.modal.title', 'text', 'Título modal sucursal ' . ($i + 1)) ?>><?= e($modal['title'] ?? '') ?></h3>
        <p<?= edit_attrs('locations.' . $i . '.modal.p', 'text', 'Texto modal sucursal ' . ($i + 1)) ?>><?= e($modal['p'] ?? '') ?></p>
        <ul class="com-modal-list">
          <?php foreach (($modal['list'] ?? []) as $j => $li): ?>
            <li<?= edit_attrs('locations.' . $i . '.modal.list.' . $j, 'text', 'Lista modal sucursal ' . ($i + 1) . '.' . ($j + 1)) ?>><?= e($li) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  <?php endforeach; ?>







  <!-- ===== Programas / Servicios ===== -->
  <section id="<?= e($progs['section_id'] ?? 'programas') ?>" class="programas-section" aria-label="<?= e($progs['aria_label'] ?? '') ?>">
    <div class="programas-wrap">

      <header class="programas-head">
        <span class="programas-kicker"<?= edit_attrs('programs.kicker', 'text', 'Kicker programas') ?>><?= e($progs['kicker'] ?? '') ?></span>
        <h2<?= edit_attrs('programs.title', 'text', 'Título programas') ?>><?= e($progs['title'] ?? '') ?></h2>
        <p<?= edit_attrs('programs.intro', 'text', 'Intro programas') ?>><?= nl2br(e($progs['intro'] ?? '')) ?></p>
      </header>

      <div class="programas-grid">

        <?php foreach (($progs['items'] ?? []) as $i => $p):
          $badge = $p['badge'] ?? [];
          $img = is_array($p['image'] ?? null) ? $p['image'] : [];
          $cta = $p['cta'] ?? [];
          $badgeStyle = (string)($badge['style'] ?? '');
          $imgSrc = (string)($img['src'] ?? '');
          $imgAlt = (string)($img['alt'] ?? '');

          // Clases existentes en tu HTML:
          // .prog-badge-online, .prog-badge-presencial, .prog-badge-nutri
          $badgeClass = 'prog-badge';
          if ($badgeStyle === 'online') $badgeClass .= ' prog-badge-online';
          if ($badgeStyle === 'presencial') $badgeClass .= ' prog-badge-presencial';
          if ($badgeStyle === 'nutri') $badgeClass .= ' prog-badge-nutri';
        ?>
          <article class="prog-card">
            <?php if (!empty($badge['text'])): ?>
              <div class="<?= e($badgeClass) ?>"<?= edit_attrs('programs.items.' . $i . '.badge.text', 'text', 'Badge programa ' . ($i + 1), ['data-edit-style-path' => 'programs.items.' . $i . '.badge.style']) ?>><?= e($badge['text']) ?></div>
            <?php endif; ?>

            <?php if (!empty($p['tag'])): ?>
              <div class="prog-tag"<?= edit_attrs('programs.items.' . $i . '.tag', 'text', 'Tag programa ' . ($i + 1)) ?>><?= e($p['tag']) ?></div>
            <?php endif; ?>

            <?php if ($imgSrc !== ''): ?>
              <div class="prog-media">
                <img src="<?= e($imgSrc) ?>" alt="<?= e($imgAlt) ?>" decoding="async"<?= edit_attrs('programs.items.' . $i . '.image.src', 'image', 'Imagen programa ' . ($i + 1), ['data-edit-alt-path' => 'programs.items.' . $i . '.image.alt']) ?>>
              </div>
            <?php endif; ?>

            <h3 class="prog-title"<?= edit_attrs('programs.items.' . $i . '.title_html', 'html', 'Título programa ' . ($i + 1)) ?>><?= safe_html((string)($p['title_html'] ?? ''), ['br','strong','b','em','i']) ?></h3>
            <p class="prog-subtitle"<?= edit_attrs('programs.items.' . $i . '.subtitle', 'text', 'Subtítulo programa ' . ($i + 1)) ?>><?= e($p['subtitle'] ?? '') ?></p>

            <ul class="prog-list">
              <?php foreach (($p['bullets'] ?? []) as $j => $li): ?>
                <li<?= edit_attrs('programs.items.' . $i . '.bullets.' . $j, 'text', 'Bullet programa ' . ($i + 1) . '.' . ($j + 1)) ?>><?= e($li) ?></li>
              <?php endforeach; ?>
            </ul>

            <div class="prog-result"<?= edit_attrs('programs.items.' . $i . '.result_html', 'html', 'Resultado programa ' . ($i + 1)) ?>>
              <?= safe_html((string)($p['result_html'] ?? ''), ['strong','b','em','i','br']) ?>
            </div>

            <?php $progCtaUrl = (string)($cta['url'] ?? wa_url($wa)); ?>
            <?php if ($progCtaUrl !== '#' && !empty($cta['text'])): ?>
              <a href="<?= e($progCtaUrl) ?>" target="<?= e($cta['target'] ?? $blankTarget) ?>" class="prog-btn"<?= edit_attrs('programs.items.' . $i . '.cta.text', 'link', 'Botón programa ' . ($i + 1), ['data-edit-url-path' => 'programs.items.' . $i . '.cta.url']) ?>><?= e($cta['text']) ?></a>
            <?php endif; ?>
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
    window.EDITOR_PREVIEW = <?= $isEditorPreview ? 'true' : 'false' ?>;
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
  <?php if (!empty($siteAssets['bootstrap_js'])): ?>
  <script src="<?= e($siteAssets['bootstrap_js']) ?>"></script>
  <?php endif; ?>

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
      if (window.EDITOR_PREVIEW) return;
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
      if (!featured) return;
      const card = featured.querySelector('.ba-card');
      if (!card) return;
      const img = card.querySelector('.ba-img');
      const flash = card.querySelector('.ba-flash');
      const badge = card.querySelector('.ba-badge');
      const btnToggle = featured.querySelector('[data-action="toggle-ba"]');

      const meta = root.querySelector('#psMeta');

      if (!featured || !card || !img || !flash || !badge) return;

      let showingAfter = false;

      function setFeaturedFromData({ beforeSrc, afterSrc, name, story }) {
        card.dataset.before = beforeSrc;
        card.dataset.after = afterSrc;

        showingAfter = false;
        img.src = beforeSrc;
        img.alt = templateText(<?= json_encode($soc['featured_alt_template'] ?? '') ?>, {
          name,
          state: <?= json_encode($socBeforeLabel) ?>
        });
        badge.textContent = <?= json_encode($socBeforeLabel) ?>;
        if (btnToggle) btnToggle.textContent = <?= json_encode($soc['featured']['toggle_button_text'] ?? '') ?>;

        if (meta) {
          meta.dataset.name = name;
          meta.innerHTML = `${name} — ${escapeHtml(story)}`;
        }
      }

      btnToggle?.addEventListener('click', () => {
        const beforeSrc = card.dataset.before;
        const afterSrc = card.dataset.after;

        flash.classList.remove('do-flash');
        void flash.offsetWidth;
        flash.classList.add('do-flash');

        showingAfter = !showingAfter;
        img.src = showingAfter ? afterSrc : beforeSrc;
        img.alt = templateText(<?= json_encode($soc['featured_alt_template'] ?? '') ?>, {
          name: meta?.dataset.name || <?= json_encode($socDefaultName) ?>,
          state: showingAfter ? <?= json_encode($socAfterLabel) ?> : <?= json_encode($socBeforeLabel) ?>
        });
        badge.textContent = showingAfter ? <?= json_encode($socAfterLabel) ?> : <?= json_encode($socBeforeLabel) ?>;
        if (btnToggle) btnToggle.textContent = showingAfter ? <?= json_encode($soc['featured']['toggle_button_text_alt'] ?? '') ?> : <?= json_encode($soc['featured']['toggle_button_text'] ?? '') ?>;
      });

      root.querySelectorAll('.ps-tile').forEach(tile => {
        tile.addEventListener('click', () => {
          const beforeSrc = tile.dataset.before;
          const afterSrc = tile.dataset.after;
          const name = tile.dataset.name || <?= json_encode($socDefaultName) ?>;
          const story = tile.dataset.story || <?= json_encode($socDefaultStory) ?>;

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
          name: firstTile.dataset.name || <?= json_encode($socDefaultName) ?>,
          story: firstTile.dataset.story || <?= json_encode($socDefaultStory) ?>
        });
      }

      function templateText(template, vars) {
        return String(template).replace(/\{([^}]+)\}/g, (_, key) => vars[key] ?? '');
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
      const embedSrc = <?= json_encode($siteAssets['instagram_embed_js'] ?? '') ?>;
      if (window.EDITOR_PREVIEW) return;
      if (!embedSrc) return;
      if (document.querySelector('script[data-ig-embed]')) return;

      const s = document.createElement('script');
      s.async = true;
      s.defer = true;
      s.src = embedSrc;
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

  <?php if ($isEditorPreview): ?>
  <script>
    (function editorBridge() {
      const editableSelector = '[data-edit-path]';
      const style = document.createElement('style');
      style.textContent = `
        ${editableSelector}{ outline:1px dashed rgba(236,72,153,.55); outline-offset:4px; cursor:pointer; transition:outline-color .15s ease, box-shadow .15s ease; }
        ${editableSelector}:hover{ outline:2px solid #ec4899; box-shadow:0 0 0 6px rgba(236,72,153,.16); }
        [data-editor-selected]{ outline:3px solid #22c55e !important; box-shadow:0 0 0 8px rgba(34,197,94,.2) !important; }
        [contenteditable="true"]{ cursor:text; }
      `;
      document.head.appendChild(style);

      let selected = null;
      const parentWindow = window.parent;

      const metaFrom = el => ({
        path: el.dataset.editPath || '',
        type: el.dataset.editType || 'text',
        label: el.dataset.editLabel || el.dataset.editPath || '',
        urlPath: el.dataset.editUrlPath || '',
        altPath: el.dataset.editAltPath || '',
        afterPath: el.dataset.editAfterPath || '',
        posterPath: el.dataset.editPosterPath || '',
        namePath: el.dataset.editNamePath || '',
        storyPath: el.dataset.editStoryPath || '',
        stylePath: el.dataset.editStylePath || ''
      });

      const valueFrom = el => {
        const type = el.dataset.editType || 'text';
        if (type === 'html') return el.innerHTML.trim();
        if (type === 'image' || type === 'video') return el.getAttribute('src') || '';
        return el.innerText.trim();
      };

      const select = el => {
        selected?.removeAttribute('data-editor-selected');
        selected = el;
        selected.setAttribute('data-editor-selected', '1');
        parentWindow.postMessage({ source: 'zandy-editor', type: 'selected', meta: metaFrom(el) }, '*');
      };

      document.querySelectorAll('a').forEach(a => {
        a.addEventListener('click', e => e.preventDefault(), true);
      });

      document.querySelectorAll(editableSelector).forEach(el => {
        const type = el.dataset.editType || 'text';
        if (type === 'text' || type === 'html') {
          el.contentEditable = 'true';
          el.spellcheck = true;
          el.addEventListener('input', () => {
            parentWindow.postMessage({
              source: 'zandy-editor',
              type: 'changed',
              path: el.dataset.editPath,
              value: valueFrom(el)
            }, '*');
          });
        }
        el.addEventListener('click', event => {
          event.preventDefault();
          event.stopPropagation();
          select(el);
        }, true);
      });

      const setElementValue = (el, value) => {
        const type = el.dataset.editType || 'text';
        if (type === 'html') el.innerHTML = value;
        else if (type === 'image' || type === 'video') el.setAttribute('src', value);
        else el.innerText = value;
      };

      window.addEventListener('message', event => {
        const msg = event.data || {};
        if (msg.source !== 'zandy-parent') return;

        if (msg.type === 'apply') {
          document.querySelectorAll(editableSelector).forEach(el => {
            if (el.dataset.editPath === msg.path) setElementValue(el, msg.value);
            if (el.dataset.editUrlPath === msg.path) el.setAttribute('href', msg.value);
            if (el.dataset.editAltPath === msg.path) el.setAttribute('alt', msg.value);
            if (el.dataset.editPosterPath === msg.path) el.setAttribute('poster', msg.value);
          });
        }

        if (msg.type === 'setting') {
          if (msg.path === 'assets.background_portada') document.documentElement.style.setProperty('--portada-bg', `url('${msg.value}')`);
          if (msg.path === 'assets.background_portada_mobile') document.documentElement.style.setProperty('--portada-bg-mobile', `url('${msg.value}')`);
          if (msg.path === 'assets.background_community') document.documentElement.style.setProperty('--community-bg', `url('${msg.value}')`);
          if (msg.path === 'site.title') document.title = msg.value;
        }

        if (msg.type === 'scroll') {
          document.querySelector(msg.selector)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });

      const postReady = () => {
        parentWindow.postMessage({
          source: 'zandy-editor',
          type: 'ready',
          count: document.querySelectorAll(editableSelector).length
        }, '*');
      };

      postReady();
      window.addEventListener('load', () => setTimeout(postReady, 80), { once: true });
      setTimeout(postReady, 350);
    })();
  </script>
  <?php endif; ?>

</body>
</html>
