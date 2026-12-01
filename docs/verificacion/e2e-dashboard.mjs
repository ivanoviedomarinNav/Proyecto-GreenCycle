import { JSDOM } from 'jsdom';

const BASE = 'http://127.0.0.1:8000/';
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let failures = 0;
const check = (name, cond, extra = '') => { console.log(`${cond ? 'OK  ' : 'FAIL'} ${name} ${cond ? '' : extra}`); if (!cond) failures++; };

const dom = await JSDOM.fromURL(BASE, {
  runScripts: 'dangerously', resources: 'usable', pretendToBeVisual: true,
  beforeParse(window) {
    window.fetch = (url, opts) => fetch(new URL(url, BASE), opts);
    window.confirm = () => true;
  },
});
const { window } = dom;
const $ = (id) => window.document.getElementById(id);
const text = (id) => $(id).textContent;
const waitFor = async (fn, label, ms = 8000) => {
  const end = Date.now() + ms;
  while (Date.now() < end) { try { if (fn()) { check(label, true); return true; } } catch {} await sleep(100); }
  check(label, false, '(timeout)'); return false;
};
const buttonIn = (root, label) => [...root.querySelectorAll('button')].find((b) => b.textContent.trim() === label);
const cards = (id) => [...$(id).querySelectorAll('article')];
const treeCard = (n) => cards('trees-list').find((c) => c.querySelector('h3').textContent.endsWith('#' + n));
const coins = () => Number((text('coins-badge').match(/(\d+) monedas/) || [])[1]);
const api = (path, method = 'GET', headers = {}) => fetch(BASE + 'api' + path, { method, headers: { Authorization: 'Bearer ' + window.localStorage.getItem('gc_token'), Accept: 'application/json', ...headers } });

await sleep(800);
check('pantalla inicial: login visible, app oculta', !$('auth-section').hidden && $('app-section').hidden);

// --- Login con la cuenta demo
$('login-email').value = 'UsuarioPrueba@gmail.com';
$('login-password').value = 'Prueba123';
$('login-form').requestSubmit();
await waitFor(() => !$('app-section').hidden && cards('trees-list').length === 3, 'login muestra los 3 árboles demo');
check('saldo inicial 20 monedas', coins() === 20, text('coins-badge'));
check('estado con texto (no solo color)', text('trees-list').includes('Maduro') && text('trees-list').includes('Activo'));
check('catálogo con 3 ítems y precios', cards('shop-list').length === 3 && text('shop-list').includes('Costo: 15 monedas'));
check('inventario vacío', text('inv-status').includes('vacío'));
check('no hay efectos activos', text('effects-status').includes('No hay efectos'));

// --- Cosechar el árbol maduro (#3) con confirmación
buttonIn(treeCard(3), 'Cosechar').click();
await waitFor(() => coins() === 30, 'cosecha acredita +10 monedas (saldo 30)');
await waitFor(() => treeCard(3).textContent.includes('Cosechado'), 'el árbol #3 pasa a Cosechado');
check('mensaje de cosecha', text('notice').includes('+10'), text('notice'));
check('árbol cosechado ya no tiene Cosechar ni Cuidar', !buttonIn(treeCard(3), 'Cosechar') && !buttonIn(treeCard(3), 'Cuidar'));

// --- Cuidar el árbol #1
await waitFor(() => $('care-1') && !$('care-1').disabled, 'botón Cuidar habilitado (sin cooldown)');
$('care-1').click();
await waitFor(() => text('notice').includes('Cuidado aplicado'), 'cuidado aplicado');
await waitFor(() => treeCard(1).textContent.includes('Podrás cuidarlo en'), 'contador de cooldown visible');
check('botón Cuidar deshabilitado durante el cooldown', $('care-1').disabled);
check('progreso actualizado desde el servidor (1/5)', treeCard(1).textContent.includes('1/5'));

// --- El servidor es quien manda: segundo cuidado → 409 con next_care_at
const again = await api('/trees/1/care', 'POST');
const body = await again.json();
check('segundo cuidado seguido → 409 TREE_ON_COOLDOWN', again.status === 409 && body.code === 'TREE_ON_COOLDOWN' && !!body.next_care_at);

// --- Árbol #2 (nivel 9, progreso 4): un cuidado lo hace madurar y luego se cosecha
$('care-2').click();
await waitFor(() => text('notice').includes('madurez'), 'el árbol #2 alcanza la madurez');
await waitFor(() => !!buttonIn(treeCard(2), 'Cosechar'), 'aparece Cosechar en el árbol #2');
buttonIn(treeCard(2), 'Cosechar').click();
await waitFor(() => coins() === 40, 'segunda cosecha (saldo 40)');

// --- Acceso cruzado: el árbol del otro usuario (#4) se rechaza
const cross = await api('/trees/4/care', 'POST');
check('cuidar árbol ajeno → 403', cross.status === 403);
const crossHarvest = await api('/trees/4/harvest', 'POST');
check('cosechar árbol ajeno → 403', crossHarvest.status === 403);

// --- Compra con doble clic: se cobra una sola vez
const riego = () => buttonIn(cards('shop-list')[1], 'Comprar');
const b = riego(); b.click(); b.click();
await waitFor(() => coins() === 32, 'doble clic en Comprar Riego cobra una sola vez (40-8=32)');
await waitFor(() => text('inv-list').includes('Riego automático × 1'), 'inventario muestra Riego automático × 1 (no × 2)');

// --- Comprar y usar Acelerador
buttonIn(cards('shop-list')[0], 'Comprar').click();
await waitFor(() => coins() === 27, 'compra del Acelerador (27)');
await waitFor(() => cards('inv-list').length === 2, 'inventario con dos ítems');
buttonIn(cards('inv-list').find((c) => c.textContent.includes('Acelerador')), 'Usar').click();
await waitFor(() => text('effects-list').includes('Acelerador'), 'efecto Acelerador activo con tiempo restante');
check('el Acelerador se consumió', !text('inv-list').includes('Acelerador'));

// --- Efecto repetido sobre el mismo árbol: se rechaza sin consumir
buttonIn(cards('shop-list')[0], 'Comprar').click();
await waitFor(() => text('inv-list').includes('Acelerador × 1'), 'segundo Acelerador comprado (22)');
buttonIn(cards('inv-list').find((c) => c.textContent.includes('Acelerador')), 'Usar').click();
await waitFor(() => text('notice').includes('ya está vigente'), 'efecto repetido rechazado con mensaje del servidor');
check('la unidad no se consumió', text('inv-list').includes('Acelerador × 1'));

// --- Usar Riego automático
buttonIn(cards('inv-list').find((c) => c.textContent.includes('Riego')), 'Usar').click();
await waitFor(() => text('effects-list').includes('Riego automático'), 'efecto Riego automático activo');

// --- Semilla especial: con 22 monedas se compra, planta y deja saldo 7
buttonIn(cards('shop-list')[2], 'Comprar').click();
await waitFor(() => coins() === 7, 'compra de Semilla especial (saldo 7)');
check('con 7 monedas: Acelerador (5) habilitado; Riego (8) y Semilla (15) deshabilitados', !buttonIn(cards('shop-list')[0], 'Comprar').disabled && buttonIn(cards('shop-list')[1], 'Comprar').disabled && buttonIn(cards('shop-list')[2], 'Comprar').disabled);
buttonIn(cards('inv-list').find((c) => c.textContent.includes('Semilla especial')), 'Usar').click();
await waitFor(() => text('trees-list').includes('Semilla especial'), 'la semilla especial planta un árbol nuevo');

// --- Plantar árbol básico
$('plant-form').requestSubmit();
await waitFor(() => text('notice').includes('plantado'), 'plantar árbol básico');

// --- Detalle y errores del detalle
buttonIn(treeCard(1), 'Ver detalle').click();
await waitFor(() => text('detail-content').includes('Nivel:'), 'detalle del árbol propio');

// --- Logout y credenciales inválidas
$('logout-btn').click();
await waitFor(() => !$('auth-section').hidden && $('app-section').hidden, 'logout vuelve al login');
check('token eliminado', window.localStorage.getItem('gc_token') === null);
$('login-email').value = 'UsuarioPrueba@gmail.com';
$('login-password').value = 'incorrecta';
$('login-form').requestSubmit();
await waitFor(() => text('login-error').length > 0, 'credenciales inválidas muestran error');

console.log(failures === 0 ? '\nE2E COMPLETO: TODO OK' : `\nE2E CON ${failures} FALLOS`);
window.close();
process.exit(failures === 0 ? 0 : 1);
