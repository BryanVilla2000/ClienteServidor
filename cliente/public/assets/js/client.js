/**
 * CLIENTE (NODO 1): JavaScript que se ejecuta en el navegador.
 * Se comunica con el SERVIDOR (NODO 2) mediante peticiones HTTP (fetch + CORS).
 *
 * Flujo:
 *  1. El usuario hace clic o envía un formulario en el CLIENTE.
 *  2. El CLIENTE envía la petición HTTP (GET/POST) al SERVIDOR.
 *  3. El SERVIDOR (PHP + PostgreSQL) procesa y responde HTML.
 *  4. El CLIENTE inserta la respuesta en la página.
 */

// URL del SERVIDOR definida en index.html (window.SERVER_URL).
// Puede ser absoluta (http://IP-SERVIDOR, con CORS) o una ruta del mismo
// NODO 1 (ej. /api) que Nginx reenvía al SERVIDOR.
const SERVER_URL = (window.SERVER_URL || 'http://192.168.1.20').replace(/\/+$/, '');
const SERVER_BASE = new URL(SERVER_URL + '/', window.location.href);

/**
 * CLIENTE: Envía una petición HTTP al SERVIDOR
 *
 * @param {string} path Ruta relativa, ej: /index.php?controller=diet&action=index
 * @param {string} method GET o POST
 * @param {URLSearchParams|null} body Datos del formulario (POST)
 * @returns {Promise<string>} HTML de respuesta
 */
async function requestToServer(path, method = 'GET', body = null) {
    const url = SERVER_URL + path;
    const options = {
        method: method,
        mode: 'cors',
        credentials: 'omit'
    };

    if (body && method === 'POST') {
        options.headers = { 'Content-Type': 'application/x-www-form-urlencoded' };
        options.body = body.toString();
    }

    try {
        const response = await fetch(url, options);
        showLastRequest(method, response.url || url, response.status);
        const html = await response.text();
        return extractMain(html);
    } catch (error) {
        console.error('Error comunicándose con el servidor:', error);
        showLastRequest(method, url, 'ERROR');
        return '<div class="alert alert-error">Error de conexión con el servidor (' +
            escapeHtml(SERVER_URL) + '): ' + escapeHtml(error.message) + '</div>';
    }
}

/**
 * CLIENTE: Toma solo el contenido <main> de la respuesta del SERVIDOR
 * (el CLIENTE ya tiene su propio encabezado y pie de página)
 */
function extractMain(html) {
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const main = doc.querySelector('main');
    return main ? main.innerHTML : doc.body.innerHTML;
}

/**
 * CLIENTE: Carga una ruta del SERVIDOR y la muestra
 */
async function loadPath(path, method = 'GET', body = null) {
    const content = document.getElementById('content');
    content.innerHTML = '<div id="loading">Cargando desde el servidor...</div>';
    content.innerHTML = await requestToServer(path, method, body);
    window.scrollTo(0, 0);
}

/**
 * CLIENTE: Carga el listado (index) de un módulo
 */
function loadPage(controller) {
    return loadPath('/index.php?controller=' + encodeURIComponent(controller) + '&action=index');
}

/**
 * Devuelve la ruta (path + query) de un enlace o formulario del SERVIDOR
 */
function toServerPath(rawUrl) {
    // Las rutas del SERVIDOR empiezan con /index.php...; se quita el prefijo /api si viene
    const url = new URL(rawUrl, SERVER_BASE);
    const prefix = SERVER_BASE.pathname.replace(/\/$/, '');
    const path = prefix && url.pathname.startsWith(prefix + '/') ? url.pathname.slice(prefix.length) : url.pathname;
    return path + url.search;
}

/**
 * Muestra en el pie de página la última petición enviada al SERVIDOR
 */
function showLastRequest(method, url, status) {
    const info = document.getElementById('last-request');
    if (info) {
        info.textContent = 'Última petición → ' + method + ' ' + url + ' [' + status + ']';
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = String(text);
    return div.innerHTML;
}

// CLIENTE: Navegación principal
document.querySelectorAll('.nav-link[data-controller]').forEach(link => {
    link.addEventListener('click', (e) => {
        e.preventDefault();
        loadPage(link.dataset.controller);
    });
});

// CLIENTE: Enlaces dentro del contenido recibido del SERVIDOR (ver, editar, eliminar...)
document.getElementById('content').addEventListener('click', (e) => {
    const link = e.target.closest('a[href*="controller="]');
    if (!link) {
        return;
    }
    // Los botones "Eliminar" traen onclick="return confirm(...)":
    // si el usuario cancela, el evento llega ya cancelado y no se envía nada.
    if (e.defaultPrevented) {
        return;
    }
    e.preventDefault();
    loadPath(toServerPath(link.getAttribute('href')));
});

// CLIENTE: Envío de formularios al SERVIDOR mediante POST
document.getElementById('content').addEventListener('submit', async (e) => {
    const form = e.target;
    const action = form.getAttribute('action') || '';
    if (!action.includes('controller=')) {
        return;
    }
    e.preventDefault();
    const body = new URLSearchParams(new FormData(form));
    const method = (form.getAttribute('method') || 'GET').toUpperCase();
    if (method === 'GET') {
        // Formularios de búsqueda/filtro: los campos viajan en la URL
        const url = new URL(toServerPath(action), SERVER_BASE);
        body.forEach((value, key) => url.searchParams.set(key, value));
        await loadPath(url.pathname + url.search);
        return;
    }
    await loadPath(toServerPath(action), method, body);
});

// CLIENTE: Cargar página inicial y mostrar los nodos
document.addEventListener('DOMContentLoaded', () => {
    const nodeInfo = document.getElementById('node-info');
    if (nodeInfo) {
        const node = window.SERVER_NODE && !window.SERVER_NODE.includes('PLACEHOLDER')
            ? window.SERVER_NODE
            : SERVER_BASE.href;
        const client = window.CLIENT_NODE && !window.CLIENT_NODE.includes('PLACEHOLDER')
            ? window.CLIENT_NODE + ' (abierto como ' + window.location.host + ')'
            : window.location.host;
        nodeInfo.textContent = 'CLIENTE (Nodo 1): ' + client +
            ' | SERVIDOR (Nodo 2): ' + node.replace(/^https?:\/\//, '').replace(/\/$/, '');
    }
    loadPage('member');
});
