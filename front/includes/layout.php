<?php
// Plantilla común: cabecera con navegación y pie de página.
// Cada página llama a rp_header() al principio y a rp_footer() al final.

// Iconos SVG (trazo, 24x24). Se usan en la navegación móvil y en algunos botones.
function rp_icon($name)
{
  $paths = [
    'home' => '<path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/>',
    'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    'calendar' => '<path d="M3 4h18v18H3zM16 2v4M8 2v4M3 10h18"/>',
    'cart' => '<circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/><path d="M2 3h3l2.7 12.4a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.6L21 8H6"/>',
    'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
    'moon' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
    'heart' => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
    'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    'eye-off' => '<path d="M17.9 17.9A10.1 10.1 0 0 1 12 19c-6.5 0-10-7-10-7a18 18 0 0 1 5.1-5.9M9.9 5.2A9.7 9.7 0 0 1 12 5c6.5 0 10 7 10 7a18 18 0 0 1-2.2 3.2M1 1l22 22"/>',
    'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
  ];
  $p = isset($paths[$name]) ? $paths[$name] : '';
  return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square" aria-hidden="true">' . $p . '</svg>';
}

// Cartucho dibujado en CSS, con la carátula como etiqueta.
function rp_cartucho($img, $alt = '')
{
  return '<div class="kart"><span class="kart-grip"><i></i><i></i><i></i></span>'
    . '<img class="kart-label" src="../assets/img/' . htmlspecialchars($img, ENT_QUOTES) . '" alt="' . htmlspecialchars($alt, ENT_QUOTES) . '">'
    . '</div>';
}

// URL de un recurso con la fecha de modificación, para que el navegador no use una copia vieja.
function rp_asset($path)
{
  $file = __DIR__ . '/../assets/' . $path;
  return '../assets/' . $path . (file_exists($file) ? '?v=' . filemtime($file) : '');
}

// Cabecera HTML + barra de navegación.
// $active: 'inicio' | 'carrito' | 'reservas' | 'cuenta'
function rp_header($title, $active = '', $description = 'Alquila consolas y videojuegos retro por semanas.')
{
  $logged = isset($_SESSION['user_id']);
  $links = [
    'inicio' => ['../inicio/inicio.php', 'home', 'Catálogo'],
    'reservas' => ['../mis_reservas/reservas.php', 'calendar', 'Reservas'],
    'cuenta' => [$logged ? '../mi_cuenta/mi_cuenta.php' : '../login/login.php', 'user', $logged ? 'Mi cuenta' : 'Entrar'],
  ];
  ?>
<!DOCTYPE html>
<html lang="es" data-theme="dark">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($title) ?> | RetroPlay</title>
  <meta name="description" content="<?= htmlspecialchars($description) ?>">
  <meta name="color-scheme" content="dark light">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'><path fill='%23b01f62' d='M2 1h12v11h-1v3H3v-3H2z'/><path fill='%23eae8e2' d='M4 4h8v6H4z'/></svg>">
  <script>
    // Aplicar el tema guardado antes de pintar para evitar parpadeos.
    try { document.documentElement.setAttribute('data-theme', localStorage.getItem('retroplay_theme') || 'dark'); } catch (e) { }
    // Si el navegador cancela la transición entre páginas, no es un error.
    ['pageswap', 'pagereveal'].forEach(function (name) {
      addEventListener(name, function (e) {
        var t = e.viewTransition;
        if (t) [t.ready, t.finished, t.updateCallbackDone].forEach(function (p) { if (p) p.catch(function () { }); });
      });
    });
  </script>
  <style>@view-transition { navigation: auto; } @media (prefers-reduced-motion: reduce) { @view-transition { navigation: none; } }</style>
  <link rel="preload" href="../assets/fonts/archivo-latin.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= rp_asset('css/retroplay.css') ?>">
</head>

<body class="page-<?= htmlspecialchars($active ?: 'auth') ?>">
  <a class="skip" href="#contenido">Saltar al contenido</a>
  <header class="topbar">
    <a class="brand" href="../inicio/inicio.php" aria-label="RetroPlay, ir al catálogo">Retro<b>Play</b></a>
    <nav class="nav" aria-label="Principal">
      <?php foreach ($links as $key => $l): ?>
        <a href="<?= $l[0] ?>" <?= $active === $key ? 'aria-current="page"' : '' ?>>
          <?= rp_icon($l[1]) ?><span><?= $l[2] ?></span>
        </a>
      <?php endforeach; ?>
      <button class="theme" id="theme-toggle" type="button" aria-label="Cambiar entre tema claro y oscuro">
        <span class="i-sun"><?= rp_icon('sun') ?></span><span class="i-moon"><?= rp_icon('moon') ?></span>
      </button>
      <a id="cart-link" class="nav-cart" href="../carrito/carrito.php" <?= $active === 'carrito' ? 'aria-current="page"' : '' ?>>
        <?= rp_icon('cart') ?><span>Carrito</span>
        <b id="cart-badge" class="badge" aria-label="Artículos en el carrito">0</b>
      </a>
    </nav>
  </header>
  <?php
}

// Pie de página y scripts comunes.
// $scripts: ficheros JS de la página. $covers: imágenes para la tira de carátulas.
function rp_footer($scripts = [], $covers = [])
{
  ?>
  <footer class="footer">
    <?php if ($covers): ?>
      <div class="marquee" aria-hidden="true">
        <div class="marquee-track">
          <?php foreach (array_merge($covers, $covers) as $c): ?>
            <img src="../assets/img/<?= htmlspecialchars($c, ENT_QUOTES) ?>" alt="" loading="lazy" width="160" height="200">
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
    <div class="footer-row">
      <p>Alquiler de consolas y videojuegos clásicos, por semanas.</p>
      <nav aria-label="Pie">
        <a href="../inicio/inicio.php">Catálogo</a>
        <a href="../carrito/carrito.php">Carrito</a>
        <a href="../mis_reservas/reservas.php">Mis reservas</a>
      </nav>
    </div>
    <p class="footer-name" aria-hidden="true">RetroPlay</p>
  </footer>
  <div id="toasts" class="toasts" aria-live="polite"></div>
  <script src="../assets/vendor/gsap.min.js"></script>
  <script src="../assets/vendor/ScrollTrigger.min.js"></script>
  <script src="../assets/vendor/lenis.min.js"></script>
  <script src="<?= rp_asset('js/app.js') ?>"></script>
  <?php foreach ($scripts as $s): ?>
    <script <?= $s === 'cartucho.js' ? 'type="module" ' : '' ?>src="<?= rp_asset('js/' . $s) ?>"></script>
  <?php endforeach; ?>
</body>

</html>
  <?php
}
