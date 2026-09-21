<?php
// admin/home-editor.php — Editor visual de la landing
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_helpers.php';
require_login();

$path = dirname(__DIR__) . '/content/home.json';
$data = read_json($path);
$csrf = csrf_token();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Editor visual — Landing</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <style>
    :root{
      --bg:#eef2f7;
      --ink:#101828;
      --muted:#667085;
      --panel:#ffffff;
      --line:#d9e2ef;
      --accent:#ec4899;
      --accent-2:#111827;
      --shadow:0 18px 48px rgba(16,24,40,.14);
    }
    *{ box-sizing:border-box; }
    body{ margin:0; background:var(--bg); color:var(--ink); font-family:Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; overflow:hidden; }
    .editor-shell{ height:100vh; display:grid; grid-template-rows:64px 1fr; }
    .topbar{ background:#0b1220; color:#fff; display:flex; align-items:center; justify-content:space-between; gap:16px; padding:0 18px; box-shadow:0 10px 30px rgba(0,0,0,.22); z-index:20; }
    .brand{ display:flex; align-items:center; gap:12px; min-width:0; }
    .brand img{ height:34px; width:auto; }
    .brand h1{ font-size:15px; font-weight:800; margin:0; }
    .brand p{ margin:0; color:#b9c1d4; font-size:12px; }
    .toolbar{ display:flex; align-items:center; gap:8px; flex-wrap:wrap; justify-content:flex-end; }
    .btn-editor{ border:1px solid rgba(255,255,255,.16); background:rgba(255,255,255,.07); color:#fff; border-radius:10px; height:38px; padding:0 12px; font-weight:700; font-size:13px; display:inline-flex; align-items:center; gap:8px; text-decoration:none; }
    .btn-editor:hover{ background:rgba(255,255,255,.12); color:#fff; }
    .btn-save{ background:var(--accent); border-color:var(--accent); }
    .btn-save:hover{ filter:brightness(.96); background:var(--accent); }
    .status-pill{ min-width:118px; text-align:center; color:#cbd5e1; font-size:12px; }
    .workspace{ min-height:0; display:grid; grid-template-columns:220px minmax(0, 1fr) 380px; gap:0; }
    .sidebar{ background:#111827; color:#e5e7eb; border-right:1px solid rgba(255,255,255,.08); padding:14px; overflow:auto; }
    .sidebar-title{ font-size:11px; color:#9ca3af; text-transform:uppercase; letter-spacing:.08em; margin:10px 0 8px; }
    .section-btn{ width:100%; border:0; background:transparent; color:#d1d5db; border-radius:10px; padding:10px 11px; text-align:left; display:flex; gap:10px; align-items:center; font-weight:700; font-size:13px; }
    .section-btn:hover{ background:rgba(255,255,255,.08); color:#fff; }
    .section-btn i{ width:18px; color:#f472b6; }
    .canvas-area{ min-width:0; min-height:0; display:grid; grid-template-rows:52px 1fr; background:#dfe6f0; }
    .canvas-toolbar{ display:flex; align-items:center; justify-content:space-between; gap:12px; padding:9px 14px; border-bottom:1px solid var(--line); background:rgba(255,255,255,.72); backdrop-filter:blur(10px); }
    .device-group{ display:flex; align-items:center; gap:6px; }
    .device-btn{ height:34px; width:38px; border:1px solid var(--line); background:#fff; border-radius:9px; color:#475467; }
    .device-btn.active{ background:#111827; color:#fff; border-color:#111827; }
    .hint{ color:var(--muted); font-size:12px; }
    .preview-stage{ min-height:0; overflow:auto; padding:18px; display:flex; justify-content:center; align-items:flex-start; }
    .preview-frame-wrap{ width:100%; max-width:1440px; height:calc(100vh - 134px); background:#fff; border-radius:12px; box-shadow:var(--shadow); overflow:hidden; transition:max-width .18s ease; }
    .preview-frame-wrap.tablet{ max-width:820px; }
    .preview-frame-wrap.mobile{ max-width:390px; }
    iframe{ width:100%; height:100%; border:0; background:#fff; display:block; }
    .inspector{ min-width:0; background:var(--panel); border-left:1px solid var(--line); display:grid; grid-template-rows:auto 1fr; min-height:0; }
    .inspector-head{ padding:18px; border-bottom:1px solid var(--line); }
    .eyebrow{ font-size:11px; color:var(--muted); text-transform:uppercase; letter-spacing:.08em; font-weight:800; }
    .inspector-title{ margin:3px 0 0; font-size:18px; font-weight:850; }
    .inspector-body{ padding:18px; overflow:auto; }
    .empty-state{ border:1px dashed #b8c2d4; border-radius:14px; padding:18px; background:#f8fafc; color:#475467; }
    .field{ margin-bottom:14px; }
    .field label{ display:block; font-size:12px; font-weight:800; color:#344054; margin-bottom:6px; }
    .form-control,.form-select{ border-radius:10px; border-color:#cfd8e7; font-size:13px; }
    textarea.form-control{ min-height:114px; resize:vertical; }
    .path-chip{ font-family:ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; background:#f2f4f7; color:#344054; border-radius:999px; padding:5px 9px; font-size:11px; display:inline-block; word-break:break-all; }
    .upload-row{ display:grid; grid-template-columns:1fr auto; gap:8px; align-items:center; }
    .upload-btn{ height:38px; border:1px solid var(--line); background:#fff; border-radius:10px; padding:0 10px; font-weight:800; color:#344054; }
    .mini-note{ color:var(--muted); font-size:12px; margin-top:6px; }
    .toast-area{ position:fixed; right:18px; bottom:18px; z-index:2000; display:grid; gap:8px; }
    .toast-lite{ background:#111827; color:#fff; border-radius:12px; padding:12px 14px; box-shadow:var(--shadow); font-size:13px; }
    .modal-content{ border:0; border-radius:18px; box-shadow:var(--shadow); }
    .settings-grid{ display:grid; grid-template-columns:1fr 1fr; gap:14px; }
    .settings-grid .wide{ grid-column:1 / -1; }
    .media-preview{ max-width:100%; border-radius:12px; border:1px solid var(--line); background:#f8fafc; margin-top:8px; max-height:180px; object-fit:cover; }
    @media (max-width: 1100px){
      body{ overflow:auto; }
      .editor-shell{ height:auto; min-height:100vh; }
      .workspace{ grid-template-columns:1fr; }
      .sidebar{ display:none; }
      .inspector{ min-height:520px; border-left:0; border-top:1px solid var(--line); }
      .preview-frame-wrap{ height:70vh; }
    }
  </style>
</head>
<body>
<div class="editor-shell">
  <header class="topbar">
    <div class="brand">
      <img src="../assets/logo2.png" alt="Logo">
      <div>
        <h1>Editor visual de landing</h1>
        <p>Clic en el sitio, edita a la derecha y guarda el JSON.</p>
      </div>
    </div>
    <div class="toolbar">
      <span class="status-pill" id="saveStatus">Sin cambios</span>
      <button class="btn-editor" type="button" data-bs-toggle="modal" data-bs-target="#settingsModal"><i class="fa-solid fa-sliders"></i> SEO / ajustes</button>
      <button class="btn-editor" type="button" id="btnReload"><i class="fa-solid fa-rotate"></i> Recargar</button>
      <a class="btn-editor" href="index.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
      <a class="btn-editor" href="../index.php" target="_blank" rel="noopener"><i class="fa-solid fa-up-right-from-square"></i> Ver sitio</a>
      <button class="btn-editor btn-save" type="button" id="btnSave"><i class="fa-solid fa-floppy-disk"></i> Guardar</button>
    </div>
  </header>

  <main class="workspace">
    <aside class="sidebar">
      <div class="sidebar-title">Secciones</div>
      <button class="section-btn" type="button" data-scroll="#intro-hero"><i class="fa-solid fa-circle-dot"></i> Intro</button>
      <button class="section-btn" type="button" data-scroll="#portada-hero"><i class="fa-solid fa-image"></i> Portada</button>
      <button class="section-btn" type="button" data-scroll=".pqz-section"><i class="fa-solid fa-user-check"></i> About</button>
      <button class="section-btn" type="button" data-scroll="#prueba-social"><i class="fa-solid fa-images"></i> Testimonios</button>
      <button class="section-btn" type="button" data-scroll="#comunidad"><i class="fa-solid fa-people-group"></i> Comunidad</button>
      <button class="section-btn" type="button" data-scroll=".videos-section"><i class="fa-solid fa-video"></i> Videos</button>
      <button class="section-btn" type="button" data-scroll="#programas"><i class="fa-solid fa-dumbbell"></i> Programas</button>
      <div class="sidebar-title">Ayuda</div>
      <p class="small text-secondary mb-0">Los bordes rosas dentro del sitio indican piezas editables. En textos puedes escribir directamente sobre la vista.</p>
    </aside>

    <section class="canvas-area">
      <div class="canvas-toolbar">
        <div class="device-group" aria-label="Vista previa">
          <button class="device-btn active" type="button" data-device="desktop" title="Desktop"><i class="fa-solid fa-display"></i></button>
          <button class="device-btn" type="button" data-device="tablet" title="Tablet"><i class="fa-solid fa-tablet-screen-button"></i></button>
          <button class="device-btn" type="button" data-device="mobile" title="Mobile"><i class="fa-solid fa-mobile-screen"></i></button>
        </div>
        <div class="hint">Tip: selecciona texto, imágenes o videos dentro de la vista previa.</div>
      </div>
      <div class="preview-stage">
        <div class="preview-frame-wrap" id="frameWrap">
          <iframe id="previewFrame" title="Vista previa editable" data-src="../index.php?editor=1"></iframe>
        </div>
      </div>
    </section>

    <aside class="inspector">
      <div class="inspector-head">
        <div class="eyebrow">Inspector</div>
        <h2 class="inspector-title" id="inspectorTitle">Nada seleccionado</h2>
      </div>
      <div class="inspector-body" id="inspectorBody">
        <div class="empty-state">
          <strong>Selecciona algo en el sitio.</strong><br>
          Puedes editar textos directamente en la vista o usar este panel para cambiar URLs, imágenes, videos y posters.
        </div>
      </div>
    </aside>
  </main>
</div>

<div class="modal fade" id="settingsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <div class="eyebrow">No visible</div>
          <h5 class="modal-title">SEO, WhatsApp y ajustes técnicos</h5>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <div class="settings-grid" id="settingsGrid">
          <div class="field">
            <label>Idioma</label>
            <input class="form-control" data-setting-path="site.lang">
          </div>
          <div class="field">
            <label>Título SEO / navegador</label>
            <input class="form-control" data-setting-path="site.title">
          </div>
          <div class="field wide">
            <label>WhatsApp mensaje default</label>
            <textarea class="form-control" data-setting-path="whatsapp.message_default"></textarea>
          </div>
          <div class="field">
            <label>WhatsApp base URL</label>
            <input class="form-control" data-setting-path="whatsapp.base_url">
          </div>
          <div class="field">
            <label>WhatsApp URL default</label>
            <input class="form-control" data-setting-path="whatsapp.url_default">
          </div>
          <div class="field">
            <label>Fondo portada</label>
            <input class="form-control" data-setting-path="assets.background_portada">
          </div>
          <div class="field">
            <label>Fondo portada móvil</label>
            <input class="form-control" data-setting-path="assets.background_portada_mobile">
          </div>
          <div class="field">
            <label>Fondo comunidad</label>
            <input class="form-control" data-setting-path="assets.background_community">
          </div>
          <div class="field">
            <label>Aria portada</label>
            <input class="form-control" data-setting-path="portada.aria_label">
          </div>
          <div class="field">
            <label>Aria testimonios</label>
            <input class="form-control" data-setting-path="social_proof.aria_label">
          </div>
          <div class="field">
            <label>Aria comunidad</label>
            <input class="form-control" data-setting-path="community.aria_label">
          </div>
          <div class="field">
            <label>Aria programas</label>
            <input class="form-control" data-setting-path="programs.aria_label">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cerrar</button>
        <button class="btn btn-dark" type="button" id="btnSaveSettings">Guardar todo</button>
      </div>
    </div>
  </div>
</div>

<div class="toast-area" id="toastArea"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const csrf = <?= json_encode($csrf) ?>;
const state = <?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
const frame = document.getElementById('previewFrame');
const frameWrap = document.getElementById('frameWrap');
const inspectorTitle = document.getElementById('inspectorTitle');
const inspectorBody = document.getElementById('inspectorBody');
const saveStatus = document.getElementById('saveStatus');
let selectedEl = null;
let selectedMeta = null;
let dirty = false;
let previewReadyCount = 0;

function pathParts(path){ return String(path || '').split('.').filter(Boolean); }
function getPath(path){
  return pathParts(path).reduce((cur, part) => cur == null ? undefined : cur[part], state);
}
function setPath(path, value){
  const parts = pathParts(path);
  let cur = state;
  parts.forEach((part, index) => {
    const last = index === parts.length - 1;
    if (last) {
      cur[part] = value;
      return;
    }
    if (cur[part] == null || typeof cur[part] !== 'object') {
      cur[part] = /^\d+$/.test(parts[index + 1] || '') ? [] : {};
    }
    cur = cur[part];
  });
}
function markDirty(){
  dirty = true;
  saveStatus.textContent = 'Cambios sin guardar';
  saveStatus.style.color = '#fecdd3';
}
function sendToFrame(message){
  frame.contentWindow?.postMessage({ source: 'zandy-parent', ...message }, '*');
}
function showToast(message){
  const item = document.createElement('div');
  item.className = 'toast-lite';
  item.textContent = message;
  document.getElementById('toastArea').appendChild(item);
  setTimeout(() => item.remove(), 2600);
}
function absPreviewPath(path){
  if (!path) return '';
  if (/^(https?:)?\/\//.test(path) || path.startsWith('/')) return path;
  return '../' + path;
}
function rootCssUrl(path){
  if (!path) return '';
  if (/^(https?:)?\/\//.test(path) || path.startsWith('/')) return path;
  return '/' + path.replace(/^\/+/, '');
}
function inputHtml(label, value, attrs = ''){
  return `<div class="field"><label>${label}</label><input class="form-control" value="${escapeAttr(value ?? '')}" ${attrs}></div>`;
}
function textareaHtml(label, value, attrs = ''){
  return `<div class="field"><label>${label}</label><textarea class="form-control" ${attrs}>${escapeHtml(value ?? '')}</textarea></div>`;
}
function escapeHtml(value){
  return String(value).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
}
function escapeAttr(value){ return escapeHtml(value).replace(/`/g, '&#096;'); }

function renderInspector(){
  if (!selectedMeta) return;
  const value = getPath(selectedMeta.path) ?? '';
  inspectorTitle.textContent = selectedMeta.label;
  let html = `<div class="field"><span class="path-chip">${escapeHtml(selectedMeta.path)}</span></div>`;

  if (selectedMeta.type === 'text' || selectedMeta.type === 'html') {
    html += textareaHtml(selectedMeta.type === 'html' ? 'HTML / texto enriquecido' : 'Texto', value, 'data-field="main"');
    html += '<p class="mini-note">También puedes escribir directamente sobre el elemento seleccionado en la vista previa.</p>';
  }

  if (selectedMeta.type === 'link') {
    html += textareaHtml('Texto visible', value, 'data-field="main"');
    html += inputHtml('URL destino', getPath(selectedMeta.urlPath) ?? '', 'data-field="url"');
  }

  if (selectedMeta.type === 'image') {
    html += mediaField('Imagen', value, 'main', 'image');
    if (value) html += `<img class="media-preview" src="${escapeAttr(absPreviewPath(value))}" alt="">`;
    if (selectedMeta.altPath) html += inputHtml('Alt / descripción', getPath(selectedMeta.altPath) ?? '', 'data-field="alt"');
    if (selectedMeta.afterPath) html += mediaField('Imagen después', getPath(selectedMeta.afterPath) ?? '', 'after', 'image');
    if (selectedMeta.namePath) html += inputHtml('Nombre', getPath(selectedMeta.namePath) ?? '', 'data-field="name"');
    if (selectedMeta.storyPath) html += textareaHtml('Historia', getPath(selectedMeta.storyPath) ?? '', 'data-field="story"');
  }

  if (selectedMeta.type === 'video') {
    html += mediaField('Video MP4', value, 'main', 'video');
    html += mediaField('Poster', getPath(selectedMeta.posterPath) ?? '', 'poster', 'image');
    html += '<p class="mini-note">Puedes subir un nuevo video o pegar una ruta existente como <code>assets/video1.mp4</code>.</p>';
  }

  if (selectedMeta.stylePath) {
    html += inputHtml('Estilo técnico', getPath(selectedMeta.stylePath) ?? '', 'data-field="style"');
  }

  inspectorBody.innerHTML = html;
  bindInspectorFields();
}

function mediaField(label, value, field, kind){
  return `
    <div class="field">
      <label>${label}</label>
      <div class="upload-row">
        <input class="form-control" value="${escapeAttr(value ?? '')}" data-field="${field}">
        <button class="upload-btn" type="button" data-upload="${field}" data-kind="${kind}"><i class="fa-solid fa-cloud-arrow-up"></i></button>
      </div>
    </div>`;
}

function bindInspectorFields(){
  inspectorBody.querySelectorAll('[data-field]').forEach(field => {
    field.addEventListener('input', () => {
      const key = field.dataset.field;
      updateSelectedValue(key, field.value);
    });
  });
  inspectorBody.querySelectorAll('[data-upload]').forEach(button => {
    button.addEventListener('click', () => chooseUpload(button.dataset.upload, button.dataset.kind));
  });
}

function updateSelectedValue(key, value){
  if (!selectedMeta) return;
  const path = ({
    main: selectedMeta.path,
    url: selectedMeta.urlPath,
    alt: selectedMeta.altPath,
    after: selectedMeta.afterPath,
    poster: selectedMeta.posterPath,
    name: selectedMeta.namePath,
    story: selectedMeta.storyPath,
    style: selectedMeta.stylePath
  })[key];
  if (!path) return;
  setPath(path, value);
  markDirty();
  sendToFrame({ type: 'apply', path, value });
  if (key === 'style') showToast('El estilo se verá completo al recargar la vista.');
}

function chooseUpload(field, kind){
  const input = document.createElement('input');
  input.type = 'file';
  input.accept = kind === 'video' ? 'video/mp4,video/quicktime' : 'image/jpeg,image/png,image/webp';
  input.addEventListener('change', async () => {
    const file = input.files?.[0];
    if (!file) return;
    const form = new FormData();
    form.append('csrf', csrf);
    form.append('kind', kind);
    form.append('file', file);
    setStatus('Subiendo...');
    const response = await fetch('upload.php', { method:'POST', body: form });
    const json = await response.json();
    if (!json.ok) {
      setStatus('Error');
      showToast(json.error || 'No se pudo subir el archivo');
      return;
    }
    updateSelectedValue(field, json.path);
    renderInspector();
    setStatus('Archivo listo');
    showToast('Archivo subido: ' + json.path);
  });
  input.click();
}

function setStatus(text){
  saveStatus.textContent = text;
  saveStatus.style.color = '#cbd5e1';
}

async function saveAll(){
  const form = new FormData();
  form.append('csrf', csrf);
  form.append('payload_json', JSON.stringify(state));
  setStatus('Guardando...');
  const response = await fetch('save-home.php', { method:'POST', body: form });
  const json = await response.json();
  if (!json.ok) {
    setStatus('Error al guardar');
    showToast(json.error || 'No se pudo guardar');
    return false;
  }
  dirty = false;
  setStatus('Guardado');
  showToast('JSON guardado correctamente');
  return true;
}

function bindSettings(){
  document.querySelectorAll('[data-setting-path]').forEach(field => {
    const path = field.dataset.settingPath;
    field.value = getPath(path) ?? '';
    field.addEventListener('input', () => {
      setPath(path, field.value);
      applySettingPreview(path, field.value);
      markDirty();
    });
  });
}
function applySettingPreview(path, value){
  let nextValue = value;
  if (path.startsWith('assets.background_')) nextValue = rootCssUrl(value);
  sendToFrame({ type: 'setting', path, value: nextValue });
}

frame.addEventListener('load', () => {
  if (previewReadyCount) {
    setStatus(`Vista lista: ${previewReadyCount} campos`);
    return;
  }
  setStatus('Cargando vista...');
});
window.addEventListener('message', event => {
  const msg = event.data || {};
  if (msg.source !== 'zandy-editor') return;
  if (msg.type === 'ready') {
    previewReadyCount = Number(msg.count || 0);
    setStatus(`Vista lista: ${msg.count} campos`);
  }
  if (msg.type === 'selected') {
    selectedEl = null;
    selectedMeta = msg.meta;
    renderInspector();
  }
  if (msg.type === 'changed') {
    setPath(msg.path, msg.value);
    markDirty();
  }
});
document.querySelectorAll('[data-scroll]').forEach(btn => {
  btn.addEventListener('click', () => {
    sendToFrame({ type:'scroll', selector: btn.dataset.scroll });
  });
});
document.querySelectorAll('[data-device]').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('[data-device]').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    frameWrap.className = 'preview-frame-wrap';
    if (btn.dataset.device !== 'desktop') frameWrap.classList.add(btn.dataset.device);
  });
});
document.getElementById('btnSave').addEventListener('click', saveAll);
document.getElementById('btnSaveSettings').addEventListener('click', saveAll);
document.getElementById('btnReload').addEventListener('click', () => {
  previewReadyCount = 0;
  frame.src = '../index.php?editor=1&t=' + Date.now();
});
window.addEventListener('beforeunload', event => {
  if (!dirty) return;
  event.preventDefault();
  event.returnValue = '';
});
bindSettings();
frame.src = frame.dataset.src + '&t=' + Date.now();
</script>
</body>
</html>
