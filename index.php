<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Generador de Diplomas y Certificados</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link rel="stylesheet" href="assets/css/style.css" />
</head>
<body class="bg-light">

<!-- NAVBAR -->
<nav class="navbar navbar-dark bg-primary shadow-sm">
  <div class="container-fluid px-4">
    <a class="navbar-brand fw-bold" href="#">
      <i class="fa-solid fa-certificate me-2"></i>Generador de Certificados
    </a>
    <span class="text-white-50 small">PHP &middot; Bootstrap 5 &middot; Vanilla JS</span>
  </div>
</nav>

<!-- PROGRESS BAR -->
<div class="container mt-4 mb-2">
  <div class="d-flex justify-content-between align-items-center mb-1">
    <span id="step-label" class="small fw-semibold text-primary">Paso 1 de 3 &mdash; Subir Plantilla</span>
    <span id="step-pct" class="small text-muted">33%</span>
  </div>
  <div class="progress" style="height:6px">
    <div id="wizard-progress" class="progress-bar bg-primary" role="progressbar" style="width:33%"></div>
  </div>
</div>

<!-- STEP INDICATORS -->
<div class="container mb-4">
  <div class="d-flex gap-2">
    <div class="step-badge active" id="badge-1"><i class="fa-solid fa-upload"></i> Plantilla</div>
    <div class="step-badge" id="badge-2"><i class="fa-solid fa-arrows-up-down-left-right"></i> Editor</div>
    <div class="step-badge" id="badge-3"><i class="fa-solid fa-file-export"></i> Generar</div>
  </div>
</div>

<!-- ═══════════════ STEP 1: UPLOAD ═══════════════ -->
<div id="step-1" class="container">
  <div class="card shadow-sm border-0">
    <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
      <h5 class="fw-bold mb-0"><i class="fa-solid fa-upload text-primary me-2"></i>Subir Plantilla de Certificado</h5>
      <p class="text-muted small mt-1">Sube una imagen JPG o PNG que sirva de fondo para el certificado (máx. 10 MB).</p>
    </div>
    <div class="card-body">
      <div id="drop-zone" class="drop-zone mb-3">
        <i class="fa-solid fa-image fa-3x text-muted mb-3"></i>
        <p class="mb-1 fw-semibold">Arrastra tu plantilla aquí</p>
        <p class="small text-muted mb-3">o haz clic para seleccionar</p>
        <input type="file" id="template-file" accept="image/jpeg,image/png" class="d-none" />
        <button class="btn btn-outline-primary btn-sm" onclick="document.getElementById('template-file').click()">
          <i class="fa-solid fa-folder-open me-1"></i>Elegir archivo
        </button>
      </div>
      <div id="upload-progress-wrap" class="d-none mb-3">
        <div class="d-flex justify-content-between small mb-1">
          <span>Subiendo&hellip;</span><span id="upload-pct">0%</span>
        </div>
        <div class="progress"><div id="upload-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary" style="width:0%"></div></div>
      </div>
      <div id="upload-preview" class="d-none text-center mb-3">
        <img id="preview-img" src="" alt="preview" class="img-fluid rounded border" style="max-height:300px" />
        <p id="preview-name" class="small text-muted mt-2"></p>
      </div>
      <div id="upload-error" class="alert alert-danger d-none"></div>
      <div class="d-flex justify-content-end">
        <button id="btn-next-1" class="btn btn-primary" disabled>
          Siguiente <i class="fa-solid fa-arrow-right ms-1"></i>
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ═══════════════ STEP 2: EDITOR ═══════════════ -->
<div id="step-2" class="container d-none">
  <div class="row g-3">
    <!-- Canvas panel -->
    <div class="col-lg-8">
      <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex align-items-center justify-content-between">
          <span class="fw-bold"><i class="fa-solid fa-arrows-up-down-left-right text-primary me-2"></i>Posicionar Campos</span>
          <div class="d-flex gap-2">
            <button class="btn btn-sm btn-outline-secondary" id="btn-zoom-out" title="Zoom -"><i class="fa-solid fa-magnifying-glass-minus"></i></button>
            <button class="btn btn-sm btn-outline-secondary" id="btn-zoom-in"  title="Zoom +"><i class="fa-solid fa-magnifying-glass-plus"></i></button>
            <button class="btn btn-sm btn-outline-warning"   id="btn-reset"    title="Resetear posiciones"><i class="fa-solid fa-rotate-left"></i></button>
          </div>
        </div>
        <div class="card-body p-2">
          <div id="editor-scroll" style="overflow:auto">
            <div id="editor-wrap" class="position-relative d-inline-block">
              <img id="editor-img" src="" alt="template" style="display:block;user-select:none" />
              <!-- draggable fields injected by JS -->
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Config panel -->
    <div class="col-lg-4">
      <div class="card shadow-sm border-0 sticky-top" style="top:80px">
        <div class="card-header bg-white">
          <span class="fw-bold"><i class="fa-solid fa-sliders text-primary me-2"></i>Configurar Campo</span>
        </div>
        <div class="card-body p-3" id="field-config-panel">
          <p class="text-muted small">Selecciona un campo en el editor para configurarlo.</p>
        </div>
        <div class="card-footer bg-white border-top-0">
          <button class="btn btn-outline-secondary w-100 mb-2" id="btn-back-1">
            <i class="fa-solid fa-arrow-left me-1"></i>Atrás
          </button>
          <button class="btn btn-primary w-100" id="btn-next-2">
            Continuar <i class="fa-solid fa-arrow-right ms-1"></i>
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ═══════════════ STEP 3: DATA & GENERATE ═══════════════ -->
<div id="step-3" class="container d-none">
  <div class="row g-3">
    <!-- Form -->
    <div class="col-lg-6">
      <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
          <span class="fw-bold"><i class="fa-solid fa-pen-to-square text-primary me-2"></i>Datos del Certificado</span>
        </div>
        <div class="card-body">
          <form id="cert-form" novalidate>
            <div class="mb-3">
              <label class="form-label fw-semibold">Título del Diploma / Certificado</label>
              <input type="text" class="form-control" name="titulo" placeholder="Diploma de Honor" required />
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Nombre Completo del Beneficiario</label>
              <input type="text" class="form-control" name="nombre_completo" placeholder="Juan Carlos Pérez García" required />
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Tipo de Documento</label>
              <select class="form-select" name="tipo_documento">
                <option value="CC">Cédula de Ciudadanía (CC)</option>
                <option value="CE">Cédula de Extranjería (CE)</option>
                <option value="TI">Tarjeta de Identidad (TI)</option>
                <option value="PP">Pasaporte (PP)</option>
                <option value="NIT">NIT</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Número de Documento</label>
              <input type="text" class="form-control" name="documento" placeholder="1234567890" required />
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Descripción / Logro</label>
              <textarea class="form-control" name="descripcion" rows="3" placeholder="Por haber completado satisfactoriamente el curso de&hellip;" required></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Institución</label>
              <input type="text" class="form-control" name="institucion" placeholder="Universidad Nacional" required />
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Firmante</label>
              <input type="text" class="form-control" name="firma" placeholder="Dr. Roberto Martínez — Rector" />
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label fw-semibold">Fecha de Emisión</label>
                <input type="date" class="form-control" name="fecha" id="input-fecha" required />
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label fw-semibold">Código Único</label>
                <div class="input-group">
                  <input type="text" class="form-control" name="codigo" id="input-codigo" readonly />
                  <button type="button" class="btn btn-outline-secondary" id="btn-regen-code" title="Regenerar"><i class="fa-solid fa-rotate"></i></button>
                </div>
              </div>
            </div>
          </form>
        </div>
        <div class="card-footer bg-white border-top-0 d-flex gap-2">
          <button class="btn btn-outline-secondary" id="btn-back-2">
            <i class="fa-solid fa-arrow-left me-1"></i>Atrás
          </button>
          <button class="btn btn-primary flex-fill" id="btn-generate">
            <i class="fa-solid fa-wand-magic-sparkles me-1"></i>Generar Certificado
          </button>
        </div>
      </div>
    </div>

    <!-- Preview -->
    <div class="col-lg-6">
      <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
          <span class="fw-bold"><i class="fa-solid fa-eye text-primary me-2"></i>Vista Previa</span>
        </div>
        <div class="card-body text-center" id="preview-panel">
          <div id="preview-placeholder" class="py-5 text-muted">
            <i class="fa-solid fa-image fa-3x mb-3 d-block"></i>
            <span>El certificado generado aparecerá aquí</span>
          </div>
          <div id="preview-result" class="d-none">
            <img id="result-img" src="" alt="Certificado generado" class="img-fluid rounded border mb-3" />
            <a id="btn-download" href="#" class="btn btn-success w-100" download>
              <i class="fa-solid fa-download me-2"></i>Descargar PNG
            </a>
          </div>
          <div id="generate-spinner" class="d-none py-5">
            <div class="spinner-border text-primary" role="status"></div>
            <p class="mt-3 text-muted">Generando certificado&hellip;</p>
          </div>
          <div id="generate-error" class="alert alert-danger d-none text-start"></div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="mb-5"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/editor.js"></script>
</body>
</html>
