<?php
include __DIR__ . '/../../back/Conexion_BD/sesion.php';
// Incluir el archivo de conexión a la base de datos.
include '../../back/Conexion_BD/conexion.php';
include '../includes/layout.php';

// Capturar mensaje flash (si existe) y eliminarlo de la sesión.
$flash = '';
if (isset($_SESSION['flash'])) {
  $flash = $_SESSION['flash'];
  unset($_SESSION['flash']);
}

// Todos los productos: primero consolas, luego videojuegos (orden del catálogo).
$productos = [];
$res = mysqli_query($conexion, "SELECT id, categoria, titulo, descripcion, precio, imagen FROM producto ORDER BY LOWER(categoria) = 'videojuego', id");
if ($res) {
  while ($p = mysqli_fetch_assoc($res)) {
    $cat = strtolower(trim($p['categoria'])) === 'consola' ? 'consola' : 'videojuego';
    $folder = $cat === 'consola' ? 'consolas' : 'videojuegos';
    $file = trim($p['imagen']) !== '' ? basename($p['imagen']) : '';
    // Imagen por defecto si no existe el archivo.
    if ($file === '' || !file_exists(__DIR__ . "/../assets/img/$folder/$file")) {
      $folder = 'videojuegos';
      $file = 'nintendogs.jpg';
    }
    $p['cat'] = $cat;
    $p['img'] = "$folder/$file";
    // El precio se guarda como texto ("15€"): lo pasamos a número.
    $p['num'] = (float) str_replace(',', '.', preg_replace('/[^0-9,.]/', '', $p['precio']));
    $productos[] = $p;
  }
}

$juegos = array_values(array_filter($productos, function ($p) { return $p['cat'] === 'videojuego'; }));
$consolas = array_values(array_filter($productos, function ($p) { return $p['cat'] === 'consola'; }));
$desde = function ($lista) { return $lista ? number_format(min(array_column($lista, 'num')), 0, ',', '.') . ' €' : ''; };
// El cartucho de la portada lleva un juego distinto en cada visita.
$portada = $juegos ? $juegos[array_rand($juegos)] : ['titulo' => 'RetroPlay', 'img' => 'videojuegos/nintendogs.jpg'];

rp_header('Consolas y juegos retro en alquiler', 'inicio');
?>

<main id="contenido">
  <div class="stage" id="stage">
    <div class="stage-copy">
      <section class="stage-screen hero">
        <h1><span>Sopla.</span> <span>Inserta.</span> <span>Juega.</span></h1>
        <p>Alquila consolas y juegos retro por semanas<?= $juegos ? ', desde ' . $desde($juegos) : '' ?>.</p>
        <div class="btn-row">
          <button class="btn btn-primary" type="button" id="insert">Insertar cartucho</button>
          <a class="btn" href="#catalogo">Ver catálogo</a>
        </div>
      </section>

      <section class="stage-screen how">
        <h2 data-reveal>Cómo se alquila</h2>
        <div class="ticket" data-reveal>
          <h3>Hoy</h3>
          <ul>
            <li>Eliges consolas y juegos<b><?= count($consolas) + count($juegos) ?> a elegir</b></li>
            <li>Marcas la duración<b>1 a 8 semanas</b></li>
            <li>Unidades por producto<b>hasta 10</b></li>
          </ul>
          <h3>Al reservar</h3>
          <ul>
            <li>Entras con tu cuenta<b>1 minuto</b></li>
            <li>Ves la fecha de devolución<b>al momento</b></li>
          </ul>
          <h3>Al terminar</h3>
          <ul>
            <li>Devuelves antes de la fecha<b>fecha a la vista</b></li>
            <li>¿A medias? Repites la reserva<b>1 clic</b></li>
          </ul>
          <p class="ticket-total"><span>Consola <?= $desde($consolas) ?></span><span>Juego <?= $desde($juegos) ?> / semana</span></p>
        </div>
      </section>
    </div>

    <div class="stage-set" id="set" data-cover="../assets/img/<?= htmlspecialchars($portada['img'], ENT_QUOTES) ?>">
      <div class="flat" aria-hidden="true">
        <?= rp_cartucho($portada['img']) ?>
        <div class="slot"><i></i></div>
      </div>
      <canvas id="scene" aria-hidden="true"></canvas>
      <p class="set-title" aria-live="polite"><span class="sr-only">En el cartucho: </span><span id="set-title"><?= htmlspecialchars($portada['titulo']) ?></span></p>
      <div class="set-bar">
        <button class="btn" type="button" id="blow" hidden>Mantén para soplar</button>
      </div>
    </div>
  </div>

  <section class="tv" id="catalogo">
    <div class="tv-head">
      <h2>Catálogo</h2>
      <p class="muted">Toca una imagen para ver la ficha y calcular el precio.</p>
    </div>

    <div class="toolbar">
      <label class="search">
        <span class="sr-only">Buscar productos</span>
        <input class="input" type="search" id="q" placeholder="Buscar Mario, Game Boy, PlayStation..." autocomplete="off">
      </label>
      <div class="filters" role="group" aria-label="Filtrar por categoría">
        <button class="filter active" type="button" data-filter="todo" aria-pressed="true">Todo</button>
        <button class="filter" type="button" data-filter="consola" aria-pressed="false">Consolas</button>
        <button class="filter" type="button" data-filter="videojuego" aria-pressed="false">Juegos</button>
        <button class="filter" type="button" data-filter="fav" aria-pressed="false">Favoritos</button>
      </div>
      <label>
        <span class="sr-only">Ordenar por</span>
        <select id="sort">
          <option value="default">Destacados</option>
          <option value="price-asc">Precio: menor a mayor</option>
          <option value="price-desc">Precio: mayor a menor</option>
          <option value="name">Nombre A-Z</option>
        </select>
      </label>
    </div>

    <p class="muted" id="result-count" aria-live="polite"></p>

    <div class="grid" id="grid">
      <?php foreach ($productos as $i => $p): ?>
        <article class="item" data-reveal data-id="<?= (int) $p['id'] ?>" data-cat="<?= $p['cat'] ?>"
          data-title="<?= htmlspecialchars($p['titulo'], ENT_QUOTES) ?>" data-price="<?= $p['num'] ?>"
          data-img="<?= htmlspecialchars($p['img'], ENT_QUOTES) ?>"
          data-desc="<?= htmlspecialchars($p['descripcion'], ENT_QUOTES) ?>" data-order="<?= $i ?>">
          <button class="fav" type="button" aria-label="Favorito: <?= htmlspecialchars($p['titulo'], ENT_QUOTES) ?>" aria-pressed="false"><?= rp_icon('heart') ?></button>
          <button class="plate" type="button" data-action="details" aria-label="Ver ficha de <?= htmlspecialchars($p['titulo'], ENT_QUOTES) ?>">
            <img src="../assets/img/<?= htmlspecialchars($p['img'], ENT_QUOTES) ?>" alt="<?= htmlspecialchars($p['titulo'], ENT_QUOTES) ?>" loading="lazy">
          </button>
          <div class="item-text">
            <h3><?= htmlspecialchars($p['titulo']) ?></h3>
            <p><?= htmlspecialchars($p['descripcion']) ?></p>
          </div>
          <div class="item-foot">
            <span class="price"><?= number_format($p['num'], 0, ',', '.') ?> € <small>/ semana</small></span>
            <button class="btn btn-sm" type="button" data-action="add">Añadir</button>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <div class="empty" id="empty" hidden>
      <h3>Sin resultados</h3>
      <p>Prueba con otra búsqueda o cambia el filtro.</p>
      <button class="btn" type="button" id="reset-filters">Quitar filtros</button>
    </div>
  </section>
</main>

<dialog id="product-dialog" aria-labelledby="pd-title" data-lenis-prevent>
  <button class="modal-close" type="button" data-close aria-label="Cerrar"><?= rp_icon('x') ?></button>
  <div class="sheet">
    <div class="sheet-img"><img id="pd-img" alt=""></div>
    <div class="sheet-body">
      <h2 id="pd-title"></h2>
      <p class="muted" id="pd-desc"></p>
      <label class="weeks">
        <span id="pd-price" class="price"></span>
        <select id="pd-weeks" aria-label="Semanas de alquiler">
          <?php for ($w = 1; $w <= 8; $w++): ?>
            <option value="<?= $w ?>"><?= $w ?> <?= $w === 1 ? 'semana' : 'semanas' ?></option>
          <?php endfor; ?>
        </select>
      </label>
      <div aria-live="polite">
        <p class="sheet-total" id="pd-total"></p>
        <p class="muted" id="pd-until"></p>
      </div>
      <button class="btn btn-primary" type="button" id="pd-add">Añadir al carrito</button>
      <button class="btn" type="button" id="pd-try">Probar en la consola</button>
    </div>
  </div>
</dialog>

<?php if ($flash !== ''): ?>
  <script>window.addEventListener('DOMContentLoaded', function () { RP.toast(<?= json_encode($flash, JSON_HEX_TAG) ?>, 'ok'); });</script>
<?php endif; ?>

<?php rp_footer(['inicio.js', 'cartucho.js'], array_column($juegos, 'img')); ?>
