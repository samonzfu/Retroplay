<?php
include __DIR__ . '/../../back/Conexion_BD/sesion.php';
include '../includes/layout.php';

// El contenido del carrito vive en el navegador (localStorage); aquí solo
// necesitamos saber si hay sesión para permitir reservar.
$logged = isset($_SESSION['user_id']);

rp_header('Carrito', 'carrito');
?>

<main id="contenido" class="page">
  <div class="page-head">
    <h1>Tu carrito</h1>
    <p class="muted" id="cart-sub"></p>
  </div>

  <div class="split" id="cart-layout" hidden>
    <div class="cart-items" id="cart-list"></div>

    <aside class="summary">
      <div class="ticket">
        <h2>Resumen</h2>
        <dl>
          <div><dt>Artículos</dt><dd id="s-items">0</dd></div>
          <div><dt>Consolas</dt><dd id="s-consolas">0,00 €</dd></div>
          <div><dt>Videojuegos</dt><dd id="s-juegos">0,00 €</dd></div>
          <div><dt>Devuelve antes del</dt><dd id="s-until"></dd></div>
        </dl>
        <p class="total" id="total">0,00 €</p>
        <p class="muted-ink">Total del alquiler</p>
      </div>

      <?php if ($logged): ?>
        <button class="btn btn-primary btn-block" id="checkout" type="button">Reservar ahora</button>
      <?php else: ?>
        <a class="btn btn-primary btn-block" href="../login/login.php">Inicia sesión para reservar</a>
        <p class="muted">Tu carrito se guarda: podrás continuar después de entrar.</p>
      <?php endif; ?>
      <button class="btn btn-danger" id="clear-cart" type="button">Vaciar carrito</button>
    </aside>
  </div>

  <div class="empty" id="cart-empty" hidden>
    <h2>Tu carrito está vacío</h2>
    <p>La ranura espera un cartucho. Elige consolas y juegos en el catálogo.</p>
    <a class="btn btn-primary" href="../inicio/inicio.php#catalogo">Ir al catálogo</a>
    <?= rp_cartucho('videojuegos/tetris_gb.jpg') ?>
  </div>
</main>

<!-- Confirmación de la reserva -->
<dialog class="small" id="confirm-dialog" aria-labelledby="cd-title" data-lenis-prevent>
  <div class="modal" id="cd-body">
    <h2 id="cd-title">Confirmar reserva</h2>
    <p class="muted" id="cd-text"></p>
    <p class="alert" id="cd-error" role="alert"></p>
    <div class="btn-row">
      <button class="btn btn-primary" type="button" id="cd-ok">Confirmar</button>
      <button class="btn" type="button" id="cd-cancel">Cancelar</button>
    </div>
  </div>
</dialog>

<script>
  window.RP_LOGGED = <?= $logged ? 'true' : 'false' ?>;
</script>
<?php rp_footer(['carrito.js']); ?>
