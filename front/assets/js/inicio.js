/* Portada: cartucho y ranura, y catálogo (búsqueda, filtros, orden, favoritos, ficha y carrito) */
(function () {
  'use strict';

  var FAV_KEY = 'retroplay_favs';
  var IMG = '../assets/img/';
  var grid = document.getElementById('grid');
  var cards = Array.prototype.slice.call(grid.querySelectorAll('.item'));
  var search = document.getElementById('q');
  var sortSel = document.getElementById('sort');
  var filters = document.querySelectorAll('.filter');
  var empty = document.getElementById('empty');
  var counter = document.getElementById('result-count');
  var dialog = document.getElementById('product-dialog');
  var weeksSel = document.getElementById('pd-weeks');
  var gsap = window.gsap, ScrollTrigger = window.ScrollTrigger;

  /* ==========================================================
     Escenario: estado que lee la escena 3D (cartucho.js)
     p = lo metido que está el cartucho (0 fuera, 1 dentro)
     ========================================================== */
  var set = document.getElementById('set');
  var flat = set.querySelector('.flat');
  var stage = RP.stage = { p: 0, scroll: 0, forced: 0, blow: false, src: set.dataset.cover };

  function paintStage() {
    stage.p = Math.max(stage.scroll, stage.forced);
    flat.style.setProperty('--p', stage.p);
    set.classList.toggle('on', stage.p > 0.96);
  }

  if (gsap && ScrollTrigger && !RP.reducedMotion) {
    gsap.registerPlugin(ScrollTrigger);
    var narrow = window.matchMedia('(max-width: 860px)');
    ScrollTrigger.create({
      trigger: '#stage',
      start: 'top top+=' + (narrow.matches ? 60 : 72),
      end: narrow.matches ? '+=220' : 'bottom bottom',
      onUpdate: function (st) {
        stage.scroll = Math.min(1, st.progress / (narrow.matches ? 1 : 0.8));
        // al volver hacia arriba, el cartucho sale de la ranura
        if (st.direction < 0 && stage.forced) gsap.to(stage, { forced: 0, duration: 0.5, onUpdate: paintStage });
        paintStage();
      }
    });

    gsap.from('.hero h1 span', { yPercent: 60, opacity: 0, duration: 0.8, stagger: 0.18, ease: 'back.out(1.6)' });
    gsap.from('.hero p, .hero .btn-row', { y: 28, opacity: 0, duration: 0.6, delay: 0.45, stagger: 0.1, clearProps: 'all' });
    gsap.from('.ticket h3, .ticket li, .ticket-total', {
      x: -24, opacity: 0, duration: 0.4, stagger: 0.07, clearProps: 'all',
      scrollTrigger: { trigger: '.ticket', start: 'top 75%', once: true }
    });
  }

  /* La tele se enciende al llegar al catálogo */
  var tvDone = false;
  function powerOn() {
    var off = document.querySelector('.tv-off');
    if (!off || tvDone) return;
    tvDone = true;
    gsap.timeline({ onComplete: function () { off.remove(); } })
      .fromTo(off.querySelector('b'), { scaleX: 0 }, { scaleX: 1, duration: 0.18, ease: 'power2.in' })
      .to(off.querySelectorAll('i'), { scaleY: 0, duration: 0.45, ease: 'power3.inOut' })
      .to(off.querySelector('b'), { opacity: 0, scaleY: 0, duration: 0.25 }, '<0.1');
  }
  if (gsap && ScrollTrigger && !RP.reducedMotion && !location.hash && !location.search) {
    var tv = document.getElementById('catalogo');
    var off = document.createElement('div');
    off.className = 'tv-off';
    off.setAttribute('aria-hidden', 'true');
    off.innerHTML = '<i></i><i></i><b></b>';
    tv.appendChild(off);
    gsap.set(off.querySelector('b'), { scaleX: 0 });
    ScrollTrigger.create({ trigger: tv, start: 'top 70%', once: true, onEnter: powerOn });
  }

  document.getElementById('insert').addEventListener('click', function () {
    var go = function () { RP.scrollTo(document.getElementById('catalogo')); };
    if (!gsap || RP.reducedMotion) { stage.forced = 1; paintStage(); go(); return; }
    gsap.to(stage, { forced: 1, duration: 0.9, ease: 'power2.in', onUpdate: paintStage, onComplete: function () { gsap.delayedCall(0.35, go); } });
  });

  /* Soplar: mantener pulsado (ratón, dedo o teclado) */
  var blowBtn = document.getElementById('blow');
  var blowStart = 0;
  function blow(on) {
    if (stage.blow === on) return;
    stage.blow = on;
    if (on) { blowStart = Date.now(); stage.forced = 0; paintStage(); }
    else if (Date.now() - blowStart > 600) RP.toast('Contactos limpios. Ya puedes insertarlo.', 'ok');
  }
  blowBtn.addEventListener('pointerdown', function (e) { blowBtn.setPointerCapture(e.pointerId); blow(true); });
  ['pointerup', 'pointercancel', 'blur'].forEach(function (ev) { blowBtn.addEventListener(ev, function () { blow(false); }); });
  blowBtn.addEventListener('keydown', function (e) { if (e.key === ' ' || e.key === 'Enter') { e.preventDefault(); blow(true); } });
  blowBtn.addEventListener('keyup', function (e) { if (e.key === ' ' || e.key === 'Enter') blow(false); });
  blowBtn.addEventListener('contextmenu', function (e) { e.preventDefault(); });

  function loadCartridge(p) {
    stage.src = IMG + p.img;
    stage.forced = 0;
    paintStage();
    document.getElementById('set-title').textContent = p.title;
    flat.querySelector('.kart-label').src = stage.src;
  }

  /* ==========================================================
     Catálogo
     ========================================================== */
  var state = { q: '', filter: 'todo', sort: 'default' };
  var favs = [];
  try { favs = JSON.parse(localStorage.getItem(FAV_KEY) || '[]'); } catch (e) { favs = []; }

  function saveFavs() {
    try { localStorage.setItem(FAV_KEY, JSON.stringify(favs)); } catch (e) { /* sin almacenamiento */ }
  }

  function productOf(card) {
    return {
      id: card.dataset.id,
      title: card.dataset.title,
      price: parseFloat(card.dataset.price) || 0,
      img: card.dataset.img,
      cat: card.dataset.cat,
      desc: card.dataset.desc
    };
  }

  /* ---------- Filtrado y orden ---------- */
  function apply() {
    var q = state.q.trim().toLowerCase();
    var shown = 0;

    cards.forEach(function (card) {
      var p = productOf(card);
      var okText = !q || (p.title + ' ' + p.desc).toLowerCase().indexOf(q) !== -1;
      var okCat = state.filter === 'todo' ||
        (state.filter === 'fav' ? favs.indexOf(p.id) !== -1 : p.cat === state.filter);
      var visible = okText && okCat;
      card.hidden = !visible;
      if (visible) shown++;
    });

    cards.slice().sort(function (a, b) {
      var pa = productOf(a), pb = productOf(b);
      if (state.sort === 'price-asc') return pa.price - pb.price || a.dataset.order - b.dataset.order;
      if (state.sort === 'price-desc') return pb.price - pa.price || a.dataset.order - b.dataset.order;
      if (state.sort === 'name') return pa.title.localeCompare(pb.title, 'es');
      return a.dataset.order - b.dataset.order;
    }).forEach(function (c) { grid.appendChild(c); });

    empty.hidden = shown !== 0;
    grid.hidden = shown === 0;
    counter.textContent = shown + (shown === 1 ? ' producto' : ' productos');
    if (ScrollTrigger) ScrollTrigger.refresh();
  }

  function setFilter(name) {
    state.filter = name;
    filters.forEach(function (c) {
      c.classList.toggle('active', c.dataset.filter === name);
      c.setAttribute('aria-pressed', c.dataset.filter === name);
    });
  }

  search.addEventListener('input', function () { state.q = search.value; apply(); });
  sortSel.addEventListener('change', function () { state.sort = sortSel.value; apply(); });
  filters.forEach(function (btn) {
    btn.addEventListener('click', function () { setFilter(btn.dataset.filter); apply(); });
  });
  document.getElementById('reset-filters').addEventListener('click', function () {
    state = { q: '', filter: 'todo', sort: 'default' };
    search.value = '';
    sortSel.value = 'default';
    setFilter('todo');
    apply();
  });

  /* ---------- Favoritos ---------- */
  function paintFav(card) {
    var on = favs.indexOf(card.dataset.id) !== -1;
    var btn = card.querySelector('.fav');
    btn.classList.toggle('on', on);
    btn.setAttribute('aria-pressed', on);
  }
  cards.forEach(paintFav);

  /* ---------- Añadir al carrito ---------- */
  function addToCart(p, fromEl, weeks) {
    if (!RP.cart.add({ id: p.id, title: p.title, price: p.price, img: p.img, cat: p.cat, weeks: weeks })) return false;
    if (weeks) RP.cart.update(p.id, { weeks: weeks });
    RP.fly(fromEl, IMG + p.img);
    RP.toast(p.title + ' añadido al carrito', 'ok');
    return true;
  }

  /* ---------- Ficha (modal), con enlace directo ?juego=ID ---------- */
  var current = null;

  function paintTotal() {
    var weeks = parseInt(weeksSel.value, 10);
    document.getElementById('pd-total').textContent = RP.money(current.price * weeks);
    document.getElementById('pd-until').textContent = 'Lo devuelves antes del ' + RP.until(weeks) + '.';
  }

  function openDetails(card) {
    current = productOf(card);
    var img = document.getElementById('pd-img');
    img.src = IMG + current.img;
    img.alt = current.title;
    document.getElementById('pd-title').textContent = current.title;
    document.getElementById('pd-desc').textContent = current.desc;
    document.getElementById('pd-price').textContent = RP.money(current.price) + ' / semana';
    document.getElementById('pd-try').hidden = current.cat !== 'videojuego';
    weeksSel.value = '1';
    paintTotal();
    history.replaceState(null, '', '?juego=' + encodeURIComponent(current.id) + location.hash);
    dialog.showModal();
  }

  weeksSel.addEventListener('change', paintTotal);
  dialog.addEventListener('close', function () { history.replaceState(null, '', location.pathname + location.hash); });
  dialog.addEventListener('click', function (e) {
    // clic en el fondo o en un botón de cerrar
    if (e.target === dialog || e.target.closest('[data-close]')) dialog.close();
  });
  document.getElementById('pd-add').addEventListener('click', function () {
    var from = document.querySelector('.item[data-id="' + current.id + '"] .plate');
    dialog.close();
    addToCart(current, from, parseInt(weeksSel.value, 10));
  });
  document.getElementById('pd-try').addEventListener('click', function () {
    dialog.close();
    loadCartridge(current);
    RP.scrollTo(document.getElementById('stage'));
  });

  /* ---------- Eventos de las fichas del catálogo ---------- */
  grid.addEventListener('click', function (e) {
    var card = e.target.closest('.item');
    if (!card) return;

    var fav = e.target.closest('.fav');
    if (fav) {
      var id = card.dataset.id;
      var i = favs.indexOf(id);
      if (i === -1) { favs.push(id); RP.toast('Añadido a favoritos'); } else { favs.splice(i, 1); }
      saveFavs();
      paintFav(card);
      if (fav.animate && !RP.reducedMotion) fav.animate([{ scale: 0.6 }, { scale: 1.35 }, { scale: 1 }], { duration: 350 });
      if (state.filter === 'fav') apply();
      return;
    }

    var add = e.target.closest('[data-action="add"]');
    if (add) {
      if (addToCart(productOf(card), card.querySelector('.plate'))) {
        add.textContent = 'Añadido';
        add.disabled = true;
        setTimeout(function () { add.textContent = 'Añadir'; add.disabled = false; }, 1100);
      }
      return;
    }

    if (e.target.closest('[data-action="details"]')) openDetails(card);
  });

  /* Las carátulas se inclinan hacia el ratón */
  if (!RP.reducedMotion && window.matchMedia('(pointer: fine)').matches) {
    grid.addEventListener('pointermove', function (e) {
      var plate = e.target.closest('.plate');
      if (!plate) return;
      var r = plate.getBoundingClientRect();
      plate.style.setProperty('--ry', ((e.clientX - r.left) / r.width - 0.5) * 14 + 'deg');
      plate.style.setProperty('--rx', (0.5 - (e.clientY - r.top) / r.height) * 14 + 'deg');
    });
    grid.addEventListener('pointerout', function (e) {
      var plate = e.target.closest('.plate');
      if (!plate || plate.contains(e.relatedTarget)) return;
      plate.style.removeProperty('--rx');
      plate.style.removeProperty('--ry');
    });
  }

  apply();
  RP.reveal(document);

  var wanted = new URLSearchParams(location.search).get('juego');
  if (wanted) {
    var target = cards.filter(function (c) { return c.dataset.id === wanted; })[0];
    if (target) openDetails(target);
  }
})();
