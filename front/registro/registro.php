<?php
include __DIR__ . '/../../back/Conexion_BD/sesion.php';
include '../includes/layout.php';

rp_header('Crear una cuenta', '', 'Crea tu cuenta de RetroPlay y alquila consolas y juegos retro.');
?>

<main id="contenido" class="auth">
  <div class="auth-form">
    <h1>Jugador nuevo</h1>
    <p class="muted">Crea tu cuenta para reservar consolas y juegos.</p>

    <p class="alert" id="msg-error" role="alert"></p>

    <form class="form" method="post" action="../../back/Procesar/procesar.php" id="form">
      <label class="field">
        <span>Usuario</span>
        <input class="input" type="text" name="nickname" autocomplete="username" required autofocus>
      </label>
      <label class="field">
        <span>Correo</span>
        <input class="input" type="email" name="correo" autocomplete="email" required>
      </label>
      <label class="field">
        <span>Teléfono</span>
        <input class="input" type="tel" name="telefono" autocomplete="tel" required>
      </label>
      <div class="field">
        <label for="contrasena">Contraseña</label>
        <div class="pw-wrap">
          <input class="input" type="password" id="contrasena" name="contrasena" autocomplete="new-password" aria-describedby="requisitos" required>
          <button type="button" data-toggle-pw="contrasena" aria-label="Mostrar u ocultar contraseña"><span class="i-show"><?= rp_icon('eye') ?></span><span class="i-hide" hidden><?= rp_icon('eye-off') ?></span></button>
        </div>
        <ul class="reqs" id="requisitos">
          <li id="req-longitud">Mínimo 8 caracteres</li>
          <li id="req-mayuscula">Una mayúscula</li>
          <li id="req-minuscula">Una minúscula</li>
          <li id="req-numero">Un número</li>
          <li id="req-especial">Un símbolo (!@#$%^&amp;*)</li>
        </ul>
      </div>
      <input type="hidden" name="accion" value="registro">
      <button class="btn btn-primary btn-block" type="submit" id="submit" disabled>Crear cuenta</button>
    </form>

    <p>¿Ya tienes cuenta? <a href="../login/login.php">Iniciar sesión</a></p>
  </div>

  <div class="auth-set">
    <?= rp_cartucho('videojuegos/zelda_gb.jpg') ?>
    <p>Consolas y juegos por semanas, de 1 a 8.</p>
  </div>
</main>

<script>
  var params = new URLSearchParams(location.search);
  if (params.get('error')) {
    var e = document.getElementById('msg-error');
    e.textContent = params.get('error');
    e.classList.add('show');
  }

  // Los requisitos se marcan en verde a medida que se cumplen.
  var input = document.getElementById('contrasena');
  var submit = document.getElementById('submit');
  input.addEventListener('input', function () {
    var v = input.value;
    var checks = {
      'req-longitud': v.length >= 8,
      'req-mayuscula': /[A-Z]/.test(v),
      'req-minuscula': /[a-z]/.test(v),
      'req-numero': /[0-9]/.test(v),
      'req-especial': /[!@#$%^&*\-_=+\[\]{};:'",.<>?\/\\|`~]/.test(v)
    };
    Object.keys(checks).forEach(function (id) {
      document.getElementById(id).classList.toggle('ok', checks[id]);
    });
    submit.disabled = !Object.keys(checks).every(function (id) { return checks[id]; });
  });

  document.getElementById('form').addEventListener('submit', function () {
    submit.classList.add('loading');
  });
</script>
<?php rp_footer(['password.js']); ?>
