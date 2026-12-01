<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>GreenCycle</title>
@verbatim
<style>
  :root {
    --bg: #f5f7f2; --surface: #ffffff; --text: #1b1f1a; --muted: #4a5247;
    --border: #c9d1c4; --primary: #1b5e20; --primary-text: #ffffff;
    --danger: #a4161a; --warn-bg: #fff4d6; --ok-bg: #e3f3e1; --err-bg: #fde5e5;
  }
  * { box-sizing: border-box; }
  body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: var(--bg); color: var(--text); line-height: 1.45; }
  .skip { position: absolute; left: -999px; top: 0; background: #000; color: #fff; padding: 8px 12px; z-index: 10; }
  .skip:focus { left: 8px; top: 8px; }
  header { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; padding: 12px 20px; background: var(--primary); color: var(--primary-text); }
  header h1 { margin: 0; font-size: 1.4rem; }
  #session-bar { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; }
  main { max-width: 1100px; margin: 0 auto; padding: 16px 20px 48px; }
  h2 { margin: 28px 0 8px; font-size: 1.25rem; }
  h3 { margin: 0 0 6px; font-size: 1.05rem; }
  .card { background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 14px 16px; }
  .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px; margin-top: 10px; }
  .row { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-top: 10px; }
  label { display: block; font-weight: 600; margin: 8px 0 4px; }
  input, select { font: inherit; padding: 8px 10px; border: 1px solid #7a8576; border-radius: 6px; background: #fff; color: var(--text); max-width: 100%; }
  button { font: inherit; padding: 8px 14px; border: 2px solid var(--primary); border-radius: 6px; background: var(--primary); color: var(--primary-text); cursor: pointer; }
  button.secondary { background: #fff; color: var(--primary); }
  button.danger { background: var(--danger); border-color: var(--danger); }
  button:disabled { background: #e4e8e1; border-color: #aab3a5; color: #5b6558; cursor: not-allowed; }
  :focus-visible { outline: 3px solid #0b57d0; outline-offset: 2px; }
  .badge { display: inline-block; padding: 2px 10px; border: 1px solid currentColor; border-radius: 999px; font-size: .85rem; font-weight: 600; }
  .badge.ACTIVE { color: #1b5e20; } .badge.MATURE { color: #7a4a00; } .badge.DEAD { color: #a4161a; } .badge.HARVESTED { color: #3c4a63; }
  dl { display: grid; grid-template-columns: auto 1fr; gap: 4px 10px; margin: 8px 0; }
  dt { font-weight: 600; } dd { margin: 0; }
  progress { width: 100%; height: 14px; }
  .muted { color: var(--muted); }
  .effects { margin: 6px 0 0; padding-left: 18px; }
  #notice { margin: 12px 20px 0; max-width: 1100px; }
  #notice:not(:empty) { padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border); }
  #notice.success { background: var(--ok-bg); } #notice.error { background: var(--err-bg); } #notice.info { background: var(--warn-bg); }
  .error-text { color: var(--danger); font-weight: 600; }
  .tabs { display: flex; gap: 8px; margin-bottom: 8px; }
  pre { white-space: pre-wrap; margin: 0; }
  [hidden] { display: none !important; }
  @media (prefers-reduced-motion: reduce) { * { transition: none !important; animation: none !important; } }
</style>
@endverbatim
</head>
<body>
@verbatim
<a class="skip" href="#main">Saltar al contenido</a>

<header>
  <h1>🌱 GreenCycle</h1>
  <div id="session-bar" hidden>
    <span id="user-info"></span>
    <strong id="coins-badge" aria-label="Saldo de monedas"></strong>
    <button id="logout-btn" type="button" class="secondary">Cerrar sesión</button>
  </div>
</header>

<div id="notice" role="status" aria-live="polite"></div>

<main id="main">

  <!-- Autenticación -->
  <section id="auth-section" class="card" aria-labelledby="auth-title">
    <h2 id="auth-title" style="margin-top:0">Ingresar</h2>
    <div class="tabs">
      <button id="tab-login" type="button">Iniciar sesión</button>
      <button id="tab-register" type="button" class="secondary">Registrarme</button>
    </div>

    <form id="login-form">
      <label for="login-email">Correo</label>
      <input type="email" id="login-email" autocomplete="username" required>
      <label for="login-password">Contraseña</label>
      <input type="password" id="login-password" autocomplete="current-password" required>
      <div class="row"><button type="submit" id="login-btn">Iniciar sesión</button></div>
      <p id="login-error" class="error-text" role="alert"></p>
    </form>

    <form id="register-form" hidden>
      <label for="reg-name">Nombre</label>
      <input type="text" id="reg-name" autocomplete="name" required>
      <label for="reg-email">Correo</label>
      <input type="email" id="reg-email" autocomplete="email" required>
      <label for="reg-password">Contraseña (mínimo 8 caracteres)</label>
      <input type="password" id="reg-password" autocomplete="new-password" required>
      <label for="reg-password-confirm">Confirmar contraseña</label>
      <input type="password" id="reg-password-confirm" autocomplete="new-password" required>
      <div class="row"><button type="submit" id="register-btn">Crear cuenta</button></div>
      <p id="register-error" class="error-text" role="alert"></p>
    </form>
  </section>

  <!-- Aplicación -->
  <div id="app-section" hidden>

    <section aria-labelledby="trees-title">
      <h2 id="trees-title">Mis árboles</h2>
      <form id="plant-form" class="row">
        <label for="seed-select" style="margin:0">Plantar un árbol:</label>
        <select id="seed-select" required></select>
        <button type="submit" id="plant-btn">Plantar</button>
        <button type="button" id="refresh-btn" class="secondary">Actualizar</button>
      </form>
      <p id="plant-error" class="error-text" role="alert"></p>
      <p id="trees-status" role="status" class="muted"></p>
      <div id="trees-list" class="grid"></div>

      <h3 style="margin-top:20px">Detalle del árbol</h3>
      <div class="card">
        <p id="detail-status" role="status" class="muted">Selecciona un árbol para ver su detalle.</p>
        <pre id="detail-content"></pre>
      </div>
    </section>

    <section aria-labelledby="shop-title">
      <h2 id="shop-title">Tienda</h2>
      <p id="shop-status" role="status" class="muted"></p>
      <div id="shop-list" class="grid"></div>
    </section>

    <section aria-labelledby="inv-title">
      <h2 id="inv-title">Inventario</h2>
      <p id="inv-status" role="status" class="muted"></p>
      <div id="inv-list" class="grid"></div>

      <h3 style="margin-top:20px">Efectos activos</h3>
      <p id="effects-status" role="status" class="muted"></p>
      <ul id="effects-list" class="effects"></ul>
    </section>
  </div>
</main>

<script>
const API = '/api';
const MAX_LEVEL = 10;
const STATUS_LABEL = { ACTIVE: '🌱 Activo', MATURE: '🌳 Maduro (listo para cosechar)', DEAD: '💀 Muerto', HARVESTED: '🧺 Cosechado' };

const state = {
  user: null,
  trees: [],
  seeds: [],
  shop: [],
  inventory: { coins: 0, items: [], active_effects: [] },
  pendingKeys: {},
};

// ---------- Utilidades ----------
const $ = (id) => document.getElementById(id);

function h(tag, attrs = {}, ...children) {
  const el = document.createElement(tag);
  for (const [key, value] of Object.entries(attrs)) {
    if (key === 'class') el.className = value;
    else if (key.startsWith('on')) el.addEventListener(key.slice(2), value);
    else if (value === true) el.setAttribute(key, '');
    else if (value !== false && value != null) el.setAttribute(key, value);
  }
  for (const child of children.flat()) {
    if (child == null || child === false) continue;
    el.append(child.nodeType ? child : document.createTextNode(String(child)));
  }
  return el;
}

function newKey() {
  if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
  return Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 12);
}

async function apiFetch(path, options = {}) {
  const token = localStorage.getItem('gc_token');
  const res = await fetch(API + path, {
    ...options,
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
      ...(options.headers || {}),
    },
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) {
    // Se conservan el código HTTP y el cuerpo para reaccionar según el tipo de error.
    const error = new Error(data.error || data.message || 'Error en la petición');
    error.status = res.status;
    error.data = data;
    throw error;
  }
  return data;
}

let noticeTimer;
function notify(message, type = 'info') {
  const el = $('notice');
  el.className = type;
  el.textContent = message;
  clearTimeout(noticeTimer);
  noticeTimer = setTimeout(() => { el.textContent = ''; el.className = ''; }, 8000);
}

// Deshabilita un botón mientras se procesa una solicitud (el backend valida igualmente).
async function locked(button, busyText, action) {
  const original = button.textContent;
  button.disabled = true;
  button.textContent = busyText;
  try {
    return await action();
  } finally {
    button.disabled = false;
    button.textContent = original;
  }
}

function formatDuration(totalSeconds) {
  const s = Math.max(0, Math.ceil(totalSeconds));
  const hh = Math.floor(s / 3600);
  const mm = Math.floor((s % 3600) / 60);
  const ss = s % 60;
  const pad = (n) => String(n).padStart(2, '0');
  return hh > 0 ? `${hh} h ${pad(mm)} min` : `${pad(mm)}:${pad(ss)}`;
}

function sessionExpired() {
  localStorage.removeItem('gc_token');
  showAuth();
  $('login-error').textContent = 'Tu sesión expiró. Inicia sesión de nuevo.';
}

// Maneja un error de API de forma uniforme.
function handleError(err, target) {
  if (err.status === 401) return sessionExpired();
  const message = err.message || 'Ocurrió un error.';
  if (target) target.textContent = message;
  notify(message, 'error');
}

// ---------- Vistas ----------
function showAuth() {
  state.user = null;
  $('app-section').hidden = true;
  $('session-bar').hidden = true;
  $('auth-section').hidden = false;
}

function showApp() {
  $('auth-section').hidden = true;
  $('app-section').hidden = false;
  $('session-bar').hidden = false;
}

function renderSession() {
  if (!state.user) return;
  $('user-info').textContent = state.user.name;
  $('coins-badge').textContent = `🪙 ${state.inventory.coins ?? state.user.coins} monedas`;
}

// ---------- Árboles ----------
function treeEffects(treeId) {
  return state.inventory.active_effects.filter((e) => e.tree_id === treeId);
}

function renderTrees() {
  const list = $('trees-list');
  list.replaceChildren();
  $('trees-status').textContent = state.trees.length === 0 ? 'Aún no tienes árboles. ¡Planta el primero!' : '';

  for (const t of state.trees) {
    const perLevel = t.seed_type?.cuidados_por_nivel ?? 5;
    const effects = treeEffects(t.id);
    const canCare = t.status === 'ACTIVE';

    const card = h('article', { class: 'card', 'aria-labelledby': `tree-${t.id}-title` },
      h('h3', { id: `tree-${t.id}-title` }, `${t.seed_type?.name ?? 'Árbol'} #${t.id}`),
      h('span', { class: `badge ${t.status}` }, STATUS_LABEL[t.status] ?? t.status),
      h('dl', {},
        h('dt', {}, 'Nivel'), h('dd', {}, `${t.level} / ${MAX_LEVEL}`),
        h('dt', {}, 'Salud'),
        h('dd', {}, h('progress', { max: 100, value: t.health, 'aria-label': 'Salud' }), ` ${t.health}/100`),
        h('dt', {}, 'Progreso'),
        h('dd', {}, h('progress', { max: perLevel, value: t.progress, 'aria-label': 'Progreso al siguiente nivel' }), ` ${t.progress}/${perLevel}`),
        h('dt', {}, 'Próximo cuidado'),
        h('dd', {}, canCare
          ? h('span', { class: 'countdown', 'data-tree': t.id, 'data-next': t.next_care_at ?? '' }, '…')
          : '—'),
      ),
      effects.length > 0 && h('ul', { class: 'effects' }, effects.map((e) =>
        h('li', {}, `${e.item?.name}: quedan `, h('span', { class: 'effect-timer', 'data-expires': e.expires_at }, formatDuration(e.remaining_seconds))),
      )),
      t.status === 'MATURE' && h('p', { class: 'muted' }, `Recompensa al cosechar: ${t.seed_type?.monedas_cosecha ?? '?'} monedas.`),
      h('div', { class: 'row' },
        canCare && h('button', { type: 'button', id: `care-${t.id}`, onclick: (e) => careTree(t, e.currentTarget) }, 'Cuidar'),
        t.status === 'MATURE' && h('button', { type: 'button', onclick: (e) => harvestTree(t, e.currentTarget) }, 'Cosechar'),
        h('button', { type: 'button', class: 'secondary', onclick: () => showDetail(t.id) }, 'Ver detalle'),
      ),
    );
    list.append(card);
  }
  tick();
}

async function loadTrees() {
  $('trees-status').textContent = 'Cargando árboles...';
  try {
    state.trees = await apiFetch('/trees');
    renderTrees();
  } catch (err) {
    if (err.status === 401) return sessionExpired();
    $('trees-list').replaceChildren();
    $('trees-status').textContent = 'Error: ' + err.message;
  }
}

async function careTree(tree, button) {
  await locked(button, 'Cuidando...', async () => {
    try {
      const res = await apiFetch(`/trees/${tree.id}/care`, { method: 'POST' });
      const t = res.tree;
      notify(t.status === 'MATURE' ? '¡El árbol alcanzó la madurez! Ya puedes cosecharlo.' : res.message, 'success');
    } catch (err) {
      if (err.status === 409) notify(err.message, 'info');
      else return handleError(err);
    }
    await refreshAll();
  });
}

async function harvestTree(tree, button) {
  const reward = tree.seed_type?.monedas_cosecha;
  if (!confirm(`¿Cosechar el árbol #${tree.id}? Recibirás ${reward ?? 'las'} monedas y el árbol pasará al historial. No se puede deshacer.`)) return;

  await locked(button, 'Cosechando...', async () => {
    try {
      const res = await apiFetch(`/trees/${tree.id}/harvest`, { method: 'POST' });
      notify(`${res.message}: +${res.reward} monedas (saldo ${res.coins}).`, 'success');
    } catch (err) {
      if (err.status === 409) notify(err.message, 'info');
      else return handleError(err);
    }
    await refreshAll();
  });
}

async function showDetail(id) {
  const status = $('detail-status');
  const content = $('detail-content');
  status.textContent = 'Cargando detalle...';
  content.textContent = '';
  try {
    const t = await apiFetch('/trees/' + id);
    status.textContent = '';
    content.textContent =
      `Tipo: ${t.seed_type?.name ?? '-'}\nNivel: ${t.level}\nSalud: ${t.health}\n` +
      `Progreso: ${t.progress}\nEstado: ${t.status}\nÚltimo cuidado: ${t.last_cared_at ?? '-'}\n` +
      `Próximo cuidado: ${t.next_care_at ?? '-'}`;
  } catch (err) {
    if (err.status === 401) return sessionExpired();
    status.textContent =
      err.status === 403 ? 'No tienes permiso para ver este árbol.' :
      err.status === 404 ? 'El árbol no existe.' :
      'No se pudo cargar el detalle.';
  }
}

// ---------- Plantar ----------
async function loadSeeds() {
  try {
    state.seeds = await apiFetch('/seed-types');
    const select = $('seed-select');
    select.replaceChildren(...state.seeds.map((s) =>
      h('option', { value: s.id }, `${s.name} (${s.cuidados_por_nivel} cuidados por nivel, ${s.monedas_cosecha} monedas)`)));
  } catch (err) {
    if (err.status === 401) sessionExpired();
  }
}

$('plant-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  $('plant-error').textContent = '';
  const seed_type_id = Number($('seed-select').value);
  await locked($('plant-btn'), 'Plantando...', async () => {
    try {
      await apiFetch('/trees', { method: 'POST', body: JSON.stringify({ seed_type_id }) });
      notify('Árbol plantado.', 'success');
      await refreshAll();
    } catch (err) {
      handleError(err, $('plant-error'));
    }
  });
});

$('refresh-btn').addEventListener('click', () => refreshAll());

// ---------- Tienda ----------
async function loadShop() {
  $('shop-status').textContent = 'Cargando tienda...';
  try {
    state.shop = await apiFetch('/shop/items');
    renderShop();
  } catch (err) {
    if (err.status === 401) return sessionExpired();
    $('shop-status').textContent = 'Error: ' + err.message;
  }
}

function renderShop() {
  const list = $('shop-list');
  list.replaceChildren();
  $('shop-status').textContent = state.shop.length === 0 ? 'La tienda no tiene ítems disponibles.' : '';
  const coins = state.inventory.coins;

  for (const item of state.shop) {
    const missing = item.cost - coins;
    list.append(h('article', { class: 'card' },
      h('h3', {}, item.name),
      h('p', {}, item.description),
      h('p', { class: 'muted' }, `Costo: ${item.cost} monedas`),
      h('div', { class: 'row' },
        h('button', { type: 'button', disabled: missing > 0, onclick: (e) => buyItem(item, e.currentTarget) }, 'Comprar'),
        missing > 0 && h('span', { class: 'muted' }, `Te faltan ${missing} monedas`),
      ),
    ));
  }
}

async function buyItem(item, button) {
  // La misma llave se reutiliza si hay que reintentar, así un reintento nunca cobra dos veces.
  const key = (state.pendingKeys['buy-' + item.id] ??= newKey());

  await locked(button, 'Comprando...', async () => {
    try {
      const res = await apiFetch('/shop/purchases', {
        method: 'POST',
        headers: { 'Idempotency-Key': key },
        body: JSON.stringify({ item_id: item.id }),
      });
      delete state.pendingKeys['buy-' + item.id];
      notify(`Compraste ${item.name}. Saldo: ${res.coins} monedas.`, 'success');
    } catch (err) {
      if (err.status) delete state.pendingKeys['buy-' + item.id]; // respuesta definitiva del servidor
      if (err.status === 422 && err.data?.code === 'INSUFFICIENT_COINS') notify(err.message, 'info');
      else return handleError(err);
    }
    await refreshAll();
  });
}

// ---------- Inventario ----------
async function loadInventory() {
  $('inv-status').textContent = 'Cargando inventario...';
  try {
    state.inventory = await apiFetch('/inventory');
    renderInventory();
  } catch (err) {
    if (err.status === 401) return sessionExpired();
    $('inv-status').textContent = 'Error: ' + err.message;
  }
}

function renderInventory() {
  renderSession();
  const list = $('inv-list');
  list.replaceChildren();
  const { items, active_effects: effects } = state.inventory;
  $('inv-status').textContent = items.length === 0 ? 'Tu inventario está vacío. Compra ítems en la tienda.' : '';

  const activeTrees = state.trees.filter((t) => t.status === 'ACTIVE');

  for (const row of items) {
    const item = row.item;
    const selectId = `target-${item.id}`;
    const select = item.targets_tree
      ? h('select', { id: selectId }, activeTrees.map((t) => h('option', { value: t.id }, `${t.seed_type?.name ?? 'Árbol'} #${t.id} (nivel ${t.level})`)))
      : null;

    list.append(h('article', { class: 'card' },
      h('h3', {}, `${item.name} × ${row.quantity}`),
      h('p', {}, item.description),
      item.targets_tree && h('label', { for: selectId }, 'Aplicar al árbol'),
      select,
      h('div', { class: 'row' },
        h('button', {
          type: 'button',
          disabled: item.targets_tree && activeTrees.length === 0,
          onclick: (e) => useItem(item, select ? Number(select.value) : null, e.currentTarget),
        }, 'Usar'),
        item.targets_tree && activeTrees.length === 0 && h('span', { class: 'muted' }, 'No tienes árboles activos'),
      ),
    ));
  }

  const effectsList = $('effects-list');
  effectsList.replaceChildren(...effects.map((e) =>
    h('li', {}, `${e.item?.name} en el árbol #${e.tree_id}: quedan `,
      h('span', { class: 'effect-timer', 'data-expires': e.expires_at }, formatDuration(e.remaining_seconds)))));
  $('effects-status').textContent = effects.length === 0 ? 'No hay efectos activos.' : '';
}

async function useItem(item, treeId, button) {
  if (!confirm(`¿Usar 1 unidad de "${item.name}"? Se consumirá del inventario y no se puede deshacer.`)) return;
  const key = (state.pendingKeys['use-' + item.id + '-' + treeId] ??= newKey());
  const slot = 'use-' + item.id + '-' + treeId;

  await locked(button, 'Usando...', async () => {
    try {
      const res = await apiFetch(`/inventory/${item.id}/use`, {
        method: 'POST',
        headers: { 'Idempotency-Key': key },
        body: JSON.stringify(item.targets_tree ? { tree_id: treeId } : {}),
      });
      delete state.pendingKeys[slot];
      notify(res.effect ? `${item.name} aplicado al árbol #${res.tree.id}.` : `Plantaste un nuevo árbol (#${res.tree.id}).`, 'success');
    } catch (err) {
      if (err.status) delete state.pendingKeys[slot];
      if (err.status === 409) notify(err.message, 'info');
      else return handleError(err);
    }
    await refreshAll();
  });
}

// ---------- Contadores (solo informativos: el servidor decide) ----------
let refreshScheduled = false;
function scheduleRefresh() {
  if (refreshScheduled) return;
  refreshScheduled = true;
  setTimeout(async () => { refreshScheduled = false; await loadTrees(); await loadInventory(); }, 800);
}

function tick() {
  const now = Date.now();
  document.querySelectorAll('.countdown').forEach((el) => {
    const careBtn = $(`care-${el.dataset.tree}`);
    const next = el.dataset.next ? Date.parse(el.dataset.next) : null;
    const remaining = next ? (next - now) / 1000 : 0;

    if (remaining > 0) {
      el.textContent = `Podrás cuidarlo en ${formatDuration(remaining)}`;
      if (careBtn && !careBtn.dataset.busy) careBtn.disabled = true;
      el.dataset.wasWaiting = '1';
    } else {
      el.textContent = 'Listo para cuidar';
      if (careBtn && careBtn.textContent === 'Cuidar') careBtn.disabled = false;
      // Al terminar el contador se vuelve a consultar al servidor.
      if (el.dataset.wasWaiting === '1') { el.dataset.wasWaiting = ''; scheduleRefresh(); }
    }
  });

  document.querySelectorAll('.effect-timer').forEach((el) => {
    const remaining = (Date.parse(el.dataset.expires) - now) / 1000;
    el.textContent = formatDuration(remaining);
    if (remaining <= 0 && !el.dataset.done) { el.dataset.done = '1'; scheduleRefresh(); }
  });
}
setInterval(tick, 1000);

// ---------- Carga general ----------
async function refreshAll() {
  // El inventario (saldo y efectos) se necesita para pintar árboles y tienda.
  await loadInventory();
  await Promise.all([loadTrees(), loadShop()]);
  renderInventory();
}

async function enterApp(user) {
  state.user = user;
  showApp();
  renderSession();
  await loadSeeds();
  await refreshAll();
}

// ---------- Autenticación ----------
$('tab-login').addEventListener('click', () => { $('login-form').hidden = false; $('register-form').hidden = true; });
$('tab-register').addEventListener('click', () => { $('register-form').hidden = false; $('login-form').hidden = true; });

$('login-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  $('login-error').textContent = '';
  await locked($('login-btn'), 'Entrando...', async () => {
    try {
      const data = await apiFetch('/login', {
        method: 'POST',
        body: JSON.stringify({ email: $('login-email').value, password: $('login-password').value }),
      });
      localStorage.setItem('gc_token', data.token);
      await enterApp(data.user);
    } catch (err) {
      $('login-error').textContent = err.data?.errors?.email?.[0] ?? err.message;
    }
  });
});

$('register-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  $('register-error').textContent = '';
  await locked($('register-btn'), 'Creando...', async () => {
    try {
      const data = await apiFetch('/register', {
        method: 'POST',
        body: JSON.stringify({
          name: $('reg-name').value,
          email: $('reg-email').value,
          password: $('reg-password').value,
          password_confirmation: $('reg-password-confirm').value,
        }),
      });
      localStorage.setItem('gc_token', data.token);
      await enterApp(data.user);
    } catch (err) {
      $('register-error').textContent = Object.values(err.data?.errors ?? {}).flat().join(' ') || err.message;
    }
  });
});

$('logout-btn').addEventListener('click', async () => {
  try { await apiFetch('/logout', { method: 'POST' }); } catch (_) { /* se limpia igualmente */ }
  localStorage.removeItem('gc_token');
  showAuth();
});

// Recupera la sesión al cargar la página.
(async function init() {
  if (!localStorage.getItem('gc_token')) return;
  try {
    await enterApp(await apiFetch('/me'));
  } catch (_) {
    localStorage.removeItem('gc_token');
    showAuth();
  }
})();
</script>
@endverbatim
</body>
</html>
