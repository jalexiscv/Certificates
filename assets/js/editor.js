/**
 * editor.js
 * Certificate Generator — Wizard logic, drag-and-drop field editor,
 * template upload, and certificate generation.
 */

'use strict';

// ═══════════════════════════════════════════════════════
// 1. FIELD DEFINITIONS
// ═══════════════════════════════════════════════════════

const FIELDS = [
  { id: 'titulo',          label: 'Título',          icon: 'fa-heading',        x: 50, y: 12, fontSize: 36, bold: true,  color: '#1a1a2e', align: 'center', opacity: 1.0, visible: true, maxWidthPct: 80 },
  { id: 'nombre_completo', label: 'Nombre Completo', icon: 'fa-user',           x: 50, y: 42, fontSize: 32, bold: true,  color: '#0d3b66', align: 'center', opacity: 1.0, visible: true, maxWidthPct: 80 },
  { id: 'descripcion',     label: 'Descripción',     icon: 'fa-align-left',     x: 50, y: 55, fontSize: 18, bold: false, color: '#333333', align: 'center', opacity: 1.0, visible: true, maxWidthPct: 75 },
  { id: 'documento',       label: 'Documento',       icon: 'fa-id-card',        x: 50, y: 65, fontSize: 16, bold: false, color: '#555555', align: 'center', opacity: 1.0, visible: true, maxWidthPct: 60 },
  { id: 'institucion',     label: 'Institución',     icon: 'fa-building-columns',x: 50, y: 72, fontSize: 20, bold: true,  color: '#1a1a2e', align: 'center', opacity: 1.0, visible: true, maxWidthPct: 70 },
  { id: 'firma',           label: 'Firmante',        icon: 'fa-signature',      x: 25, y: 85, fontSize: 16, bold: false, color: '#333333', align: 'center', opacity: 1.0, visible: true, maxWidthPct: 35 },
  { id: 'fecha',           label: 'Fecha',           icon: 'fa-calendar',       x: 50, y: 90, fontSize: 16, bold: false, color: '#555555', align: 'center', opacity: 1.0, visible: true, maxWidthPct: 50 },
  { id: 'codigo',          label: 'Código',          icon: 'fa-barcode',        x: 50, y: 96, fontSize: 12, bold: false, color: '#888888', align: 'center', opacity: 0.7, visible: true, maxWidthPct: 60 },
];

// ═══════════════════════════════════════════════════════
// 2. STATE
// ═══════════════════════════════════════════════════════

let state = {
  step: 1,
  templateFilename: null,
  templateUrl: null,
  fields: structuredClone(FIELDS),
  selectedFieldId: null,
  zoom: 1.0,
};

// ═══════════════════════════════════════════════════════
// 3. WIZARD NAVIGATION
// ═══════════════════════════════════════════════════════

function goToStep(n) {
  [1, 2, 3].forEach(s => {
    document.getElementById(`step-${s}`).classList.toggle('d-none', s !== n);
    const badge = document.getElementById(`badge-${s}`);
    badge.classList.remove('active', 'done');
    if (s < n) badge.classList.add('done');
    if (s === n) badge.classList.add('active');
  });

  const pct = Math.round((n / 3) * 100);
  document.getElementById('wizard-progress').style.width = pct + '%';
  document.getElementById('step-pct').textContent = pct + '%';

  const labels = [
    'Paso 1 de 3 — Subir Plantilla',
    'Paso 2 de 3 — Editor de Campos',
    'Paso 3 de 3 — Datos y Generación',
  ];
  document.getElementById('step-label').textContent = labels[n - 1];

  state.step = n;
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

// ═══════════════════════════════════════════════════════
// 4. STEP 1 — UPLOAD
// ═══════════════════════════════════════════════════════

function initUpload() {
  const dropZone  = document.getElementById('drop-zone');
  const fileInput = document.getElementById('template-file');
  const btnNext   = document.getElementById('btn-next-1');

  // Drag & drop events
  dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('drag-over'); });
  dropZone.addEventListener('dragleave', () => dropZone.classList.remove('drag-over'));
  dropZone.addEventListener('drop', e => {
    e.preventDefault();
    dropZone.classList.remove('drag-over');
    const file = e.dataTransfer.files[0];
    if (file) handleFile(file);
  });

  fileInput.addEventListener('change', () => {
    if (fileInput.files[0]) handleFile(fileInput.files[0]);
  });

  btnNext.addEventListener('click', () => { if (state.templateFilename) goToStep(2); });
  document.getElementById('btn-back-1').addEventListener('click', () => goToStep(1));
  document.getElementById('btn-next-2').addEventListener('click', () => goToStep(3));
}

function handleFile(file) {
  const errEl   = document.getElementById('upload-error');
  const btnNext = document.getElementById('btn-next-1');
  errEl.classList.add('d-none');
  btnNext.disabled = true;

  if (!['image/jpeg', 'image/png'].includes(file.type)) {
    showUploadError('Solo se aceptan archivos JPG o PNG.');
    return;
  }
  if (file.size > 10 * 1024 * 1024) {
    showUploadError('El archivo supera el límite de 10 MB.');
    return;
  }

  const formData = new FormData();
  formData.append('template', file);

  const progressWrap = document.getElementById('upload-progress-wrap');
  const progressBar  = document.getElementById('upload-bar');
  const pctLabel     = document.getElementById('upload-pct');
  progressWrap.classList.remove('d-none');

  const xhr = new XMLHttpRequest();
  xhr.open('POST', 'upload.php');

  xhr.upload.addEventListener('progress', e => {
    if (e.lengthComputable) {
      const pct = Math.round((e.loaded / e.total) * 100);
      progressBar.style.width = pct + '%';
      pctLabel.textContent = pct + '%';
    }
  });

  xhr.addEventListener('load', () => {
    progressWrap.classList.add('d-none');
    try {
      const res = JSON.parse(xhr.responseText);
      if (res.success) {
        state.templateFilename = res.filename;
        state.templateUrl      = res.url;
        showUploadPreview(res.url, file.name);
        btnNext.disabled = false;
        // Pre-load image in editor
        document.getElementById('editor-img').src = res.url;
      } else {
        showUploadError(res.error || 'Error desconocido.');
      }
    } catch {
      showUploadError('Respuesta inválida del servidor.');
    }
  });

  xhr.addEventListener('error', () => {
    progressWrap.classList.add('d-none');
    showUploadError('Error de red al subir el archivo.');
  });

  xhr.send(formData);
}

function showUploadError(msg) {
  const el = document.getElementById('upload-error');
  el.textContent = msg;
  el.classList.remove('d-none');
}

function showUploadPreview(url, name) {
  const wrap = document.getElementById('upload-preview');
  wrap.classList.remove('d-none');
  document.getElementById('preview-img').src = url;
  document.getElementById('preview-name').textContent = name;
}

// ═══════════════════════════════════════════════════════
// 5. STEP 2 — EDITOR
// ═══════════════════════════════════════════════════════

function initEditor() {
  const wrap = document.getElementById('editor-wrap');
  const img  = document.getElementById('editor-img');

  img.addEventListener('load', () => {
    // Remove old fields
    wrap.querySelectorAll('.cert-field').forEach(el => el.remove());
    // Render fields
    state.fields.forEach(f => renderField(f));
  });

  // Zoom controls
  document.getElementById('btn-zoom-in').addEventListener('click', () => {
    state.zoom = Math.min(state.zoom + 0.1, 3.0);
    applyZoom();
  });
  document.getElementById('btn-zoom-out').addEventListener('click', () => {
    state.zoom = Math.max(state.zoom - 0.1, 0.3);
    applyZoom();
  });
  document.getElementById('btn-reset').addEventListener('click', () => {
    state.fields = structuredClone(FIELDS);
    wrap.querySelectorAll('.cert-field').forEach(el => el.remove());
    state.fields.forEach(f => renderField(f));
    renderConfigPanel(null);
  });

  // Click outside deselects
  wrap.addEventListener('click', e => {
    if (e.target === wrap || e.target === img) {
      state.selectedFieldId = null;
      wrap.querySelectorAll('.cert-field').forEach(el => el.classList.remove('selected'));
      renderConfigPanel(null);
    }
  });

  // If template already loaded (navigating back)
  if (state.templateUrl && img.src.includes(state.templateUrl) && img.complete) {
    wrap.querySelectorAll('.cert-field').forEach(el => el.remove());
    state.fields.forEach(f => renderField(f));
  }
}

function applyZoom() {
  const img = document.getElementById('editor-img');
  img.style.width = (state.zoom * 100) + '%';
}

function renderField(field) {
  const wrap = document.getElementById('editor-wrap');
  const img  = document.getElementById('editor-img');

  const el = document.createElement('div');
  el.className   = 'cert-field' + (field.visible ? '' : ' hidden-field');
  el.dataset.id  = field.id;
  el.innerHTML   = `<i class="fa-solid ${field.icon} cert-field-icon"></i>${field.label}`;

  // Position (percent of image)
  positionField(el, field, img);

  // Select on click
  el.addEventListener('click', e => {
    e.stopPropagation();
    state.selectedFieldId = field.id;
    wrap.querySelectorAll('.cert-field').forEach(f => f.classList.remove('selected'));
    el.classList.add('selected');
    renderConfigPanel(field);
  });

  // Drag support (mouse + touch)
  makeDraggable(el, field, img);

  wrap.appendChild(el);
}

function positionField(el, field, img) {
  const iw = img.offsetWidth  || img.naturalWidth;
  const ih = img.offsetHeight || img.naturalHeight;
  el.style.left = (field.x / 100 * iw) + 'px';
  el.style.top  = (field.y / 100 * ih) + 'px';
  el.style.transform = 'translate(-50%, -50%)';
}

function makeDraggable(el, field, img) {
  let startX, startY, startLeft, startTop;

  function onStart(cx, cy) {
    startX   = cx;
    startY   = cy;
    startLeft = parseFloat(el.style.left);
    startTop  = parseFloat(el.style.top);
    el.classList.add('dragging');
  }

  function onMove(cx, cy) {
    const dx   = cx - startX;
    const dy   = cy - startY;
    const iw   = img.offsetWidth;
    const ih   = img.offsetHeight;
    const newL = Math.max(0, Math.min(iw, startLeft + dx));
    const newT = Math.max(0, Math.min(ih, startTop  + dy));
    el.style.left = newL + 'px';
    el.style.top  = newT + 'px';
    field.x = parseFloat(((newL / iw) * 100).toFixed(2));
    field.y = parseFloat(((newT / ih) * 100).toFixed(2));
  }

  function onEnd() {
    el.classList.remove('dragging');
  }

  // Mouse
  el.addEventListener('mousedown', e => {
    e.preventDefault();
    onStart(e.clientX, e.clientY);
    const mm = ev => onMove(ev.clientX, ev.clientY);
    const mu = () => { onEnd(); document.removeEventListener('mousemove', mm); document.removeEventListener('mouseup', mu); };
    document.addEventListener('mousemove', mm);
    document.addEventListener('mouseup', mu);
  });

  // Touch
  el.addEventListener('touchstart', e => {
    const t = e.touches[0];
    onStart(t.clientX, t.clientY);
    const tm = ev => { const tt = ev.touches[0]; onMove(tt.clientX, tt.clientY); };
    const te = () => { onEnd(); el.removeEventListener('touchmove', tm); el.removeEventListener('touchend', te); };
    el.addEventListener('touchmove', tm, { passive: true });
    el.addEventListener('touchend', te);
  }, { passive: true });
}

// ── Config panel ──────────────────────────────────────────
function renderConfigPanel(field) {
  const panel = document.getElementById('field-config-panel');

  if (!field) {
    panel.innerHTML = '<p class="text-muted small">Selecciona un campo en el editor para configurarlo.</p>';
    return;
  }

  panel.innerHTML = `
    <div class="mb-3">
      <label>Tamaño de fuente (px)</label>
      <input type="number" class="form-control" id="cfg-fontSize" value="${field.fontSize}" min="8" max="120" />
    </div>
    <div class="config-row">
      <div>
        <label>Color</label>
        <input type="color" class="form-control form-control-color w-100" id="cfg-color" value="${field.color}" />
      </div>
      <div>
        <label>Opacidad</label>
        <input type="range" class="form-range mt-2" id="cfg-opacity" min="0" max="1" step="0.05" value="${field.opacity}" />
      </div>
    </div>
    <div class="mb-3">
      <label>Alineación</label>
      <select class="form-select" id="cfg-align">
        <option value="left"   ${field.align==='left'   ? 'selected':''}>Izquierda</option>
        <option value="center" ${field.align==='center' ? 'selected':''}>Centro</option>
        <option value="right"  ${field.align==='right'  ? 'selected':''}>Derecha</option>
      </select>
    </div>
    <div class="mb-3 d-flex gap-3">
      <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" id="cfg-bold" ${field.bold ? 'checked':''}>
        <label class="form-check-label" for="cfg-bold">Negrita</label>
      </div>
      <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" id="cfg-visible" ${field.visible ? 'checked':''}>
        <label class="form-check-label" for="cfg-visible">Visible</label>
      </div>
    </div>
  `;

  // Live update on change
  const bind = (id, prop, transform) => {
    document.getElementById(id).addEventListener('input', e => {
      field[prop] = transform ? transform(e.target.value) : e.target.value;
      updateFieldElement(field);
    });
  };

  bind('cfg-fontSize', 'fontSize', v => parseInt(v, 10));
  bind('cfg-color',    'color');
  bind('cfg-opacity',  'opacity',  v => parseFloat(v));
  bind('cfg-align',    'align');

  document.getElementById('cfg-bold').addEventListener('change', e => {
    field.bold = e.target.checked;
    updateFieldElement(field);
  });
  document.getElementById('cfg-visible').addEventListener('change', e => {
    field.visible = e.target.checked;
    updateFieldElement(field);
  });
}

function updateFieldElement(field) {
  const el = document.querySelector(`.cert-field[data-id="${field.id}"]`);
  if (!el) return;
  el.classList.toggle('hidden-field', !field.visible);
  el.style.fontSize = field.fontSize + 'px';
  el.style.color    = field.color;
  el.style.opacity  = field.opacity;
  el.style.fontWeight = field.bold ? 'bold' : 'normal';
}

// ═══════════════════════════════════════════════════════
// 6. STEP 3 — DATA & GENERATE
// ═══════════════════════════════════════════════════════

function initGenerate() {
  // Pre-fill date
  const today = new Date();
  const yyyy  = today.getFullYear();
  const mm    = String(today.getMonth() + 1).padStart(2, '0');
  const dd    = String(today.getDate()).padStart(2, '0');
  document.getElementById('input-fecha').value = `${yyyy}-${mm}-${dd}`;

  // Generate initial code
  generateCode();

  document.getElementById('btn-regen-code').addEventListener('click', generateCode);
  document.getElementById('btn-back-2').addEventListener('click', () => goToStep(2));
  document.getElementById('btn-generate').addEventListener('click', generateCertificate);
}

function generateCode() {
  const now  = new Date();
  const part1 = now.getFullYear() + String(now.getMonth() + 1).padStart(2, '0');
  const rand  = () => Math.random().toString(36).substring(2, 6).toUpperCase();
  document.getElementById('input-codigo').value = `CERT-${part1}-${rand()}-${rand()}`;
}

async function generateCertificate() {
  const form = document.getElementById('cert-form');

  // Basic validation
  const requiredInputs = form.querySelectorAll('[required]');
  let valid = true;
  requiredInputs.forEach(inp => {
    if (!inp.value.trim()) {
      inp.classList.add('is-invalid');
      valid = false;
    } else {
      inp.classList.remove('is-invalid');
    }
  });
  if (!valid) return;

  if (!state.templateFilename) {
    alert('No hay plantilla cargada. Vuelve al Paso 1.');
    return;
  }

  // Collect form data
  const fd = new FormData(form);
  const data = Object.fromEntries(fd.entries());
  data.template = state.templateFilename;
  data.fields   = state.fields;

  // Show spinner
  document.getElementById('preview-placeholder').classList.add('d-none');
  document.getElementById('preview-result').classList.add('d-none');
  document.getElementById('generate-error').classList.add('d-none');
  document.getElementById('generate-spinner').classList.remove('d-none');
  document.getElementById('btn-generate').disabled = true;

  try {
    const res = await fetch('generate.php', {
      method:  'POST',
      headers: { 'Content-Type': 'application/json' },
      body:    JSON.stringify(data),
    });
    const json = await res.json();

    document.getElementById('generate-spinner').classList.add('d-none');
    document.getElementById('btn-generate').disabled = false;

    if (json.success) {
      const resultImg = document.getElementById('result-img');
      const btnDl     = document.getElementById('btn-download');
      resultImg.src   = json.url + '?t=' + Date.now();
      btnDl.href      = json.url;
      btnDl.download  = json.filename || 'certificado.png';
      document.getElementById('preview-result').classList.remove('d-none');
    } else {
      const errEl = document.getElementById('generate-error');
      errEl.textContent = json.error || 'Error al generar el certificado.';
      errEl.classList.remove('d-none');
    }
  } catch (err) {
    document.getElementById('generate-spinner').classList.add('d-none');
    document.getElementById('btn-generate').disabled = false;
    const errEl = document.getElementById('generate-error');
    errEl.textContent = 'Error de red: ' + err.message;
    errEl.classList.remove('d-none');
  }
}

// ═══════════════════════════════════════════════════════
// 7. BOOT
// ═══════════════════════════════════════════════════════

document.addEventListener('DOMContentLoaded', () => {
  initUpload();
  initEditor();
  initGenerate();
  goToStep(1);
});
