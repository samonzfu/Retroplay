<?php
include __DIR__ . '/../../back/Conexion_BD/sesion.php';
include '../../back/Conexion_BD/conexion.php';
include '../includes/layout.php';

if (!isset($_SESSION['user_id'])) {
  header('Location: ../login/login.php');
  exit;
}

$uid = intval($_SESSION['user_id']);
$ahora = time();

// Precio guardado como texto ("15€") -> número
function precio_num($precio)
{
  return (float) str_replace(',', '.', preg_replace('/[^0-9,.]/', '', $precio));
}

// Reservas del usuario con sus líneas, calculando cuándo termina cada alquiler.
$reservas = [];
$stmt = $conexion->prepare("SELECT id, fecha, total FROM reservas WHERE usuario_id = ? ORDER BY fecha DESC, id DESC");
$stmt->bind_param("i", $uid);
$stmt->execute();
$res = $stmt->get_result();

$stmt2 = $conexion->prepare("SELECT p.id, p.titulo, p.precio, p.imagen, p.categoria, lr.cantidad, lr.semanas
                             FROM lineareservas lr JOIN producto p ON lr.producto_id = p.id
                             WHERE lr.reservas_id = ?");
while ($r = $res->fetch_assoc()) {
  $inicio = strtotime($r['fecha']);
  $fin_max = $inicio;
  $suma = 0;
  $lineas = [];

  $rid = intval($r['id']);
  $stmt2->bind_param("i", $rid);
  $stmt2->execute();
  $res2 = $stmt2->get_result();
  while ($p = $res2->fetch_assoc()) {
    $cat = strtolower(trim($p['categoria'])) === 'consola' ? 'consola' : 'videojuego';
    $folder = $cat === 'consola' ? 'consolas' : 'videojuegos';
    $file = trim($p['imagen']) !== '' ? basename($p['imagen']) : '';
    if ($file === '' || !file_exists(__DIR__ . "/../assets/img/$folder/$file")) {
      $folder = 'videojuegos';
      $file = 'nintendogs.jpg';
    }
    $p['cat'] = $cat;
    $p['img'] = "$folder/$file";
    $p['num'] = precio_num($p['precio']);
    $p['sub'] = $p['num'] * $p['cantidad'] * $p['semanas'];
    $suma += $p['sub'];
    $fin_max = max($fin_max, strtotime("+{$p['semanas']} weeks", $inicio));
    $lineas[] = $p;
  }

  $r['lineas'] = $lineas;
  // Las reservas anteriores a la columna "total" se calculan con las líneas.
  $r['total_calc'] = $r['total'] > 0 ? (float) $r['total'] : $suma;
  $r['fin'] = $fin_max;
  $r['activa'] = $fin_max > $ahora;
  // Barra de energía: parte del alquiler que aún queda (de 0 a 10 bloques) y días restantes.
  $r['dias'] = $r['activa'] ? (int) ceil(($fin_max - $ahora) / 86400) : 0;
  $r['energia'] = $r['activa'] && $fin_max > $inicio ? (int) ceil(10 * ($fin_max - $ahora) / ($fin_max - $inicio)) : 0;
  $reservas[] = $r;
}
$stmt2->close();
$stmt->close();

$activas = count(array_filter($reservas, function ($r) { return $r['activa']; }));

rp_header('Mis reservas', 'reservas');
?>

<main id="contenido" class="page">
  <div class="page-head">
    <h1>Mis reservas</h1>
    <p class="muted"><?= count($reservas) ?> en total, <?= $activas ?> <?= $activas === 1 ? 'activa' : 'activas' ?></p>
  </div>

  <?php if (isset($_GET['reserved'])): ?>
    <p class="alert success show" role="status">¡Reserva confirmada! Aquí tienes los detalles.</p>
  <?php endif; ?>

  <?php if (count($reservas) === 0): ?>
    <div class="empty">
      <h2>Aún no tienes reservas</h2>
      <p>Cuando reserves algo aparecerá aquí.</p>
      <a class="btn btn-primary" href="../inicio/inicio.php#catalogo">Explorar el catálogo</a>
      <?= rp_cartucho('videojuegos/tetris_gb.jpg') ?>
    </div>
  <?php else: ?>
    <div class="reservas">
      <?php foreach ($reservas as $i => $r): ?>
        <details class="reserva" data-reveal <?= $i === 0 ? 'open' : '' ?>>
          <summary>
            <div>
              <h2>Reserva #<?= (int) $r['id'] ?></h2>
              <span class="muted"><?= date('d/m/Y H:i', strtotime($r['fecha'])) ?></span>
            </div>
            <div>
              <div class="energy" aria-hidden="true">
                <?php for ($b = 0; $b < 10; $b++): ?><i<?= $b < $r['energia'] ? ' class="on"' : '' ?>></i><?php endfor; ?>
              </div>
              <span><?= $r['activa'] ? 'Activa: ' . ($r['dias'] === 1 ? 'queda 1 día' : 'quedan ' . $r['dias'] . ' días') : 'Finalizada' ?></span>
            </div>
            <span class="reserva-total"><?= number_format($r['total_calc'], 2, ',', '.') ?> €</span>
          </summary>
          <div class="reserva-body">
            <div class="lines">
              <?php foreach ($r['lineas'] as $l): ?>
                <div class="line">
                  <img src="../assets/img/<?= htmlspecialchars($l['img'], ENT_QUOTES) ?>" alt="" loading="lazy" width="72" height="90">
                  <div>
                    <strong><?= htmlspecialchars($l['titulo']) ?></strong>
                    <span class="muted"><?= (int) $l['cantidad'] ?> ud. durante <?= (int) $l['semanas'] ?> <?= $l['semanas'] == 1 ? 'semana' : 'semanas' ?></span>
                    <span><?= number_format($l['sub'], 2, ',', '.') ?> €</span>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="btn-row">
              <button class="btn repeat" type="button"
                data-items="<?= htmlspecialchars(json_encode(array_map(function ($l) {
                  return ['id' => (string) $l['id'], 'title' => $l['titulo'], 'price' => $l['num'], 'img' => $l['img'], 'cat' => $l['cat'], 'qty' => (int) $l['cantidad'], 'weeks' => (int) $l['semanas']];
                }, $r['lineas'])), ENT_QUOTES) ?>">Repetir reserva</button>
              <p><?= $r['activa'] ? 'Devuelve antes del ' : 'Terminó el ' ?><strong><?= date('d/m/Y', $r['fin']) ?></strong></p>
            </div>
          </div>
        </details>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<script>
  // "Repetir reserva": vuelve a añadir sus artículos al carrito.
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.repeat');
    if (!btn) return;
    JSON.parse(btn.dataset.items).forEach(function (it) {
      var cur = RP.cart.items().filter(function (x) { return x.id === it.id; })[0];
      if (cur) RP.cart.update(it.id, { qty: cur.qty + it.qty, weeks: it.weeks }); else RP.cart.add(it);
    });
    RP.toast('Artículos añadidos al carrito', 'ok');
    setTimeout(function () { window.location.href = '../carrito/carrito.php'; }, 700);
  });
</script>

<?php rp_footer(); ?>
