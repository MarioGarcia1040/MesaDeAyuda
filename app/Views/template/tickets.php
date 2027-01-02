<?= $this->extend('template/partials/layout') ?>

<?= $this->section('title') ?>Tickets<?= $this->endSection() ?>

<?= $this->section('breadcrumbs') ?>
<li class="breadcrumb-item active" aria-current="page">Tickets</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php

$estadoBadge = [
    'abierto'    => 'text-bg-primary',
    'en_proceso' => 'text-bg-warning',
    'resuelto'   => 'text-bg-success',
    'cerrado'    => 'text-bg-secondary',
];
$estadoLabel = [
    'abierto'    => 'Abierto',
    'en_proceso' => 'En proceso',
    'resuelto'   => 'Resuelto',
    'cerrado'    => 'Cerrado',
];
$prioridadBadge = [
    'alta'  => 'text-bg-danger',
    'media' => 'text-bg-info',
    'baja'  => 'text-bg-secondary',
];

// Valores opcionales que el controlador puede o no enviar
$applicant   = $applicant ?? null;
$canAssign   = $canAssignTicket ?? $canCreateTicket;   // permiso para asignar
$assignees   = $agents ?? $users ?? [];                 // usuarios que pueden recibir tickets

// Nombre legible de un usuario (objeto Shield/Entity)
$nombreUsuario = static function ($user): string {

    $nombre = trim(($user->nombre ?? '') . ' ' . ($user->apellido ?? ''));

    return $nombre !== '' ? $nombre : ($user->email ?? 'Usuario sin nombre');
};

?>

<!-- Tarjetas resumen -->
<div class="row g-3 mb-3">
    <?php
    $resume = [
        ['Abiertos',   $countTicketsByStatus['abierto']    ?? 0, 'text-primary', 'abierto'],
        ['En proceso', $countTicketsByStatus['en_proceso'] ?? 0, 'text-warning', 'en_proceso'],
        ['Resueltos',  $countTicketsByStatus['resuelto']   ?? 0, 'text-success', 'resuelto'],
        ['Cerrados',   $countTicketsByStatus['cerrado']    ?? 0, 'text-secondary', 'cerrado'],
    ];
    foreach ($resume as [$title, $value, $color, $status]): ?>
        <div class="col-md-3 col-6">
            <div class="card h-100">
                <div class="card-body">
                    <p class="text-secondary small mb-1"><?= esc($title) ?></p>
                    <h3 class="mb-0 fw-bold <?= esc($color, 'attr') ?>">
                        <a href="<?= base_url('tickets/' . service('uri')->getSegment(2) . '/' . $status) ?>"
                            class="stretched-link text-reset text-decoration-none">
                            <?= esc($value) ?>
                        </a>
                    </h3>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Listado -->
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 align-items-center">
        <h3 class="card-title mb-0 me-auto">Listado</h3>

        <div class="input-group input-group-sm" style="width: 16rem">
            <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
            <input type="search" id="ticket-search" class="form-control"
                placeholder="Buscar tickets&hellip;" aria-label="Buscar tickets">
        </div>

        <select id="ticket-filter-estado" class="form-select form-select-sm" style="width: 10rem"
            aria-label="Filtrar por estado">
            <option value="">Todos los estados</option>
            <?php foreach ($estadoLabel as $valor => $texto): ?>
                <option value="<?= esc($valor, 'attr') ?>"><?= esc($texto) ?></option>
            <?php endforeach; ?>
        </select>

        <?php if ($canCreateTicket): ?>
            <button type="button" class="btn btn-primary btn-sm"
                data-bs-toggle="modal" data-bs-target="#ticketCreateModal">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                Nuevo ticket
            </button>
        <?php endif; ?>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0" id="tickets-table">
                <thead>
                    <tr>
                        <th>Folio</th>
                        <th>Asunto</th>
                        <th>Estado</th>
                        <th>Prioridad</th>
                        <th>Asignado a</th>
                        <th>Creado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr id="tickets-empty" hidden>
                        <td colspan="7" class="text-center text-muted py-4">No se encontraron tickets.</td>
                    </tr>

                    <?php foreach ($tickets as $t): ?>
                        <?php
                        $asignado = $t['assigned_name'] ?: 'Sin asignar';
                        $creado   = !empty($t['created_at'])
                            ? date('d/m/Y H:i', strtotime($t['created_at']))
                            : '-';
                        ?>
                        <tr data-estado="<?= esc($t['status'], 'attr') ?>"
                            data-search="<?= esc(implode(' ', [
                                                $t['id'],
                                                $t['subject'],
                                                $t['applicant_name'],
                                                $t['category_name'],
                                                $estadoLabel[$t['status']] ?? '',
                                                $t['priority'],
                                                $asignado,
                                            ]), 'attr') ?>">

                            <td class="text-nowrap fw-semibold">#<?= esc($t['id']) ?></td>

                            <td>
                                <a href="#"
                                    class="fw-semibold text-decoration-none"
                                    data-bs-toggle="modal"
                                    data-bs-target="#ticketDetailModal"
                                    data-ticket-id="<?= esc($t['id'], 'attr') ?>"
                                    data-ticket-subject="<?= esc($t['subject'], 'attr') ?>"
                                    data-ticket-description="<?= esc($t['description'], 'attr') ?>">
                                    <?= esc($t['subject']) ?>
                                </a>
                                <div class="small text-secondary">
                                    <?= esc($t['applicant_name']) ?> &middot; <?= esc($t['category_name']) ?>
                                </div>
                            </td>

                            <td>
                                <span class="badge <?= esc($estadoBadge[$t['status']] ?? 'text-bg-secondary', 'attr') ?>">
                                    <?= esc($estadoLabel[$t['status']] ?? $t['status']) ?>
                                </span>
                            </td>

                            <td>
                                <span class="badge <?= esc($prioridadBadge[$t['priority']] ?? 'text-bg-secondary', 'attr') ?>">
                                    <?= esc(ucfirst($t['priority'])) ?>
                                </span>
                            </td>

                            <td class="text-nowrap"><?= esc($asignado) ?></td>

                            <td class="text-nowrap"><?= esc($creado) ?></td>

                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-secondary" type="button"
                                        title="Ver" aria-label="Ver ticket #<?= esc($t['id'], 'attr') ?>"
                                        data-bs-toggle="modal"
                                        data-bs-target="#ticketDetailModal"
                                        data-ticket-id="<?= esc($t['id'], 'attr') ?>"
                                        data-ticket-subject="<?= esc($t['subject'], 'attr') ?>"
                                        data-ticket-description="<?= esc($t['description'], 'attr') ?>">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </button>

                                    <?php if ($canAssign): ?>
                                        <button class="btn btn-outline-secondary" type="button"
                                            title="Asignar" aria-label="Asignar ticket #<?= esc($t['id'], 'attr') ?>"
                                            data-bs-toggle="modal"
                                            data-bs-target="#ticketAssignModal"
                                            data-ticket-id="<?= esc($t['id'], 'attr') ?>"
                                            data-ticket-subject="<?= esc($t['subject'], 'attr') ?>"
                                            data-assigned-to="<?= esc($t['assigned_to'] ?? '', 'attr') ?>">
                                            <i class="bi bi-person" aria-hidden="true"></i>
                                        </button>
                                    <?php endif; ?>

                                    <button class="btn btn-outline-secondary" type="button"
                                        title="Editar" aria-label="Editar ticket #<?= esc($t['id'], 'attr') ?>"
                                        data-bs-toggle="modal"
                                        data-bs-target="#ticketStatusCommentUpdateModal"
                                        data-ticket-id="<?= esc($t['id'], 'attr') ?>"
                                        data-ticket-subject="<?= esc($t['subject'], 'attr') ?>"
                                        data-ticket-description="<?= esc($t['description'] ?? '', 'attr') ?>"
                                        data-ticket-applicant="<?= esc($t['applicant_name'] ?? '', 'attr') ?>"
                                        data-ticket-assigned="<?= esc($t['assigned_name'] ?? '', 'attr') ?>"
                                        data-ticket-priority="<?= esc($t['priority'], 'attr') ?>"
                                        data-ticket-category="<?= esc($t['category_id'] ?? '', 'attr') ?>"
                                        data-ticket-status="<?= esc($t['status'], 'attr') ?>">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </button>

                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card-footer d-flex flex-wrap align-items-center gap-2">
        <span id="tickets-count" class="fs-7 text-body-secondary" aria-live="polite">
            Mostrando <?= count($tickets) ?> de <?= count($tickets) ?> tickets
        </span>
        <div class="d-flex align-items-center gap-2 ms-auto">
            <select id="tickets-page-size" class="form-select form-select-sm w-auto" aria-label="Tickets por página">
                <option value="10" selected>10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
            <ul class="pagination pagination-sm m-0" id="tickets-pagination"></ul>
        </div>
    </div>
</div>

<?php if ($canCreateTicket): ?>
    <div class="modal fade" id="ticketCreateModal" tabindex="-1"
        aria-labelledby="ticketCreateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="ticketCreateModalLabel">Nuevo ticket</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <form id="ticketForm" class="js-ajax-form" data-loader-text="Registrando datos..."
                        action="<?= base_url('tickets/create') ?>" method="post" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="abierto">

                        <div class="alert alert-danger d-none js-form-alert" role="alert"></div>

                        <?php if ($applicant): ?>
                            <input type="hidden" name="applicant_id" value="<?= esc($applicant, 'attr') ?>">
                        <?php else: ?>
                            <div class="row mb-3">
                                <label for="ticketApplicant" class="col-sm-3 col-form-label">Solicita</label>
                                <div class="col-sm-9">
                                    <select id="ticketApplicant" name="applicant_id" class="form-select">
                                        <option value="">Seleccione un usuario</option>
                                        <?php foreach ($users as $user): ?>
                                            <option value="<?= esc($user->id, 'attr') ?>"><?= esc($nombreUsuario($user)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback"></div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="row mb-3">
                            <label for="ticketCategory" class="col-sm-3 col-form-label">Categoría</label>
                            <div class="col-sm-9">
                                <select id="ticketCategory" name="category_id" class="form-select">
                                    <option value="">Seleccione una categoría</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= esc($category['id'], 'attr') ?>"><?= esc($category['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <label for="ticketSubject" class="col-sm-3 col-form-label">Asunto</label>
                            <div class="col-sm-9">
                                <input type="text" class="form-control" id="ticketSubject" name="subject" maxlength="255">
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <label for="ticketDescription" class="col-sm-3 col-form-label">Descripción</label>
                            <div class="col-sm-9">
                                <textarea class="form-control" id="ticketDescription" name="description" rows="4"></textarea>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <label for="ticketPriority" class="col-sm-3 col-form-label">Prioridad</label>
                            <div class="col-sm-9">
                                <select id="ticketPriority" name="priority" class="form-select">
                                    <?php foreach ($priorityLabel as $valor => $texto): ?>
                                        <option value="<?= esc($valor, 'attr') ?>"
                                            <?= \App\Models\TicketsModel::PRIORITY_MEDIUM === $valor ? 'selected' : '' ?>>
                                            <?= esc($texto) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="modal-footer px-0 pb-0">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Guardar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>


<div class="modal fade" id="ticketDetailModal" tabindex="-1"
    aria-labelledby="ticketDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5" id="ticketDetailModalLabel">Descripción</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <p class="fw-semibold mb-2" id="detailSubject"></p>
                <div id="detailDescription" class="text-break" style="white-space: pre-wrap"></div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="ticketStatusCommentUpdateModal" tabindex="-1"
    aria-labelledby="ticketStatusCommentUpdateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5" id="ticketStatusCommentUpdateModalLabel">Editar ticket #
                    <span id="ticketId"></span>
                </h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <form id="ticketEditForm" class="js-ajax-form" data-loader-text="Actualizando ticket..."
                    action="<?= base_url('tickets/update-status') ?>" method="post" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="ticket_id" id="ticketIdHidde">

                    <div class="alert alert-danger d-none js-form-alert" role="alert"></div>

                    <p class="mb-3">Asunto <strong id="ticketSubject"></strong></p>
                    <p class="mb-3">Detalle <strong id="ticketDescription"></strong></p>
                    <p class="mb-3">Solicitante <strong id="ticketApplicant"></strong></p>
                    <p class="mb-3">Asignado a <strong id="ticketAssigned"></strong></p>

                    <div class="row mb-3">
                        <label for="ticketStatus" class="col-sm-3 col-form-label">Estado</label>
                        <div class="col-sm-9">
                            <select id="ticketStatus" name="status" class="form-select" required>
                                <option value="abierto">Abierto</option>
                                <option value="en_proceso">En proceso</option>
                                <option value="resuelto">Resuelto</option>
                                <option value="cerrado">Cerrado</option>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                    <?php if (! $applicant): ?>
                        <div class="row mb-3">
                            <label for="ticketPriority" class="col-sm-3 col-form-label">Prioridad</label>
                            <div class="col-sm-9">
                                <select id="ticketPriority" name="priority" class="form-select">
                                    <?php foreach ($priorityLabel as $valor => $texto): ?>
                                        <option value="<?= esc($valor, 'attr') ?>"
                                            <?= \App\Models\TicketsModel::PRIORITY_MEDIUM === $valor ? 'selected' : '' ?>>
                                            <?= esc($texto) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <label for="ticketCategory" class="col-sm-3 col-form-label">Categoría</label>
                            <div class="col-sm-9">
                                <select id="ticketCategory" name="category_id" class="form-select">
                                    <option value="">Sin categoría</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= esc($category['id'], 'attr') ?>"><?= esc($category['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="ticketComment" class="form-label">Comentario (opcional)</label>
                        <textarea id="ticketComment" name="comment" class="form-control" rows="4" maxlength="1000"></textarea>
                        <div class="invalid-feedback"></div>
                    </div>

                    <div class="d-flex justify-content-end mt-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_internal" value="1" id="ticketCommentInternal">
                            <label class="form-check-label" for="ticketCommentInternal">Interno</label>
                        </div>
                    </div>

                    <div class="modal-footer px-0 pb-0">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php if ($canAssign): ?>
    <div class="modal fade" id="ticketAssignModal" tabindex="-1"
        aria-labelledby="ticketAssignModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="ticketAssignModalLabel">Asignar ticket</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <form id="assignForm" class="js-ajax-form" data-loader-text="Asignando ticket..."
                        action="<?= base_url('tickets/assign') ?>" method="post" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="ticket_id" id="assignTicketId">

                        <div class="alert alert-danger d-none js-form-alert" role="alert"></div>

                        <p class="mb-3">Ticket <strong id="assignTicketLabel"></strong></p>

                        <div class="mb-3">
                            <label for="assignUser" class="form-label">Asignar a</label>
                            <select id="assignUser" name="assigned_to" class="form-select">
                                <option value="">Seleccione personal de soporte</option>
                                <?php foreach ($assignees as $user): ?>
                                    <option value="<?= esc($user->id, 'attr') ?>"><?= esc($nombreUsuario($user)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="modal-footer px-0 pb-0">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Asignar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>

<?= $this->section('js') ?>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const buscador = document.getElementById('ticket-search');
        const filtro = document.getElementById('ticket-filter-estado');
        const selectorTamano = document.getElementById('tickets-page-size');
        const filas = Array.from(document.querySelectorAll('#tickets-table tbody tr[data-estado]'));
        const vacio = document.getElementById('tickets-empty');
        const contador = document.getElementById('tickets-count');
        const nav = document.getElementById('tickets-pagination');

        if (!buscador || !filtro) return;

        let porPagina = parseInt(selectorTamano?.value ?? '10', 10);
        let pagina = 1;
        let coincidentes = filas;

        // Sin acentos y en minúsculas, para que "categoria" encuentre "Categoría"
        const normalizar = (s) => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

        // Se calcula una sola vez por fila, no en cada tecla
        const textos = new Map();
        filas.forEach(fila => textos.set(fila, normalizar(fila.dataset.search || fila.textContent)));

        const crearItem = (etiqueta, destino, {
            activo = false,
            deshabilitado = false,
            aria = null
        } = {}) => {
            const li = document.createElement('li');
            li.className = 'page-item' + (activo ? ' active' : '') + (deshabilitado ? ' disabled' : '');

            const a = document.createElement('a');
            a.className = 'page-link';
            a.href = '#';
            a.textContent = etiqueta;
            if (aria) a.setAttribute('aria-label', aria);
            if (activo) a.setAttribute('aria-current', 'page');

            a.addEventListener('click', (e) => {
                e.preventDefault();
                if (activo || deshabilitado) return;
                pagina = destino;
                render();
            });

            li.appendChild(a);
            return li;
        };

        const dibujarPaginas = (totalPaginas) => {
            nav.replaceChildren();

            const fin = Math.min(totalPaginas, Math.max(1, pagina - 2) + 4);
            const inicio = Math.max(1, fin - 4);

            nav.appendChild(crearItem('«', pagina - 1, {
                deshabilitado: pagina === 1,
                aria: 'Anterior'
            }));
            for (let i = inicio; i <= fin; i++) {
                nav.appendChild(crearItem(String(i), i, {
                    activo: i === pagina
                }));
            }
            nav.appendChild(crearItem('»', pagina + 1, {
                deshabilitado: pagina === totalPaginas,
                aria: 'Siguiente'
            }));
        };

        const render = () => {
            const total = coincidentes.length;
            const totalPaginas = Math.max(1, Math.ceil(total / porPagina));
            pagina = Math.min(pagina, totalPaginas);

            const inicio = (pagina - 1) * porPagina;
            const fin = inicio + porPagina;

            filas.forEach(f => f.hidden = true);
            coincidentes.slice(inicio, fin).forEach(f => f.hidden = false);

            if (vacio) vacio.hidden = total > 0;
            contador.textContent = total ?
                `Mostrando ${inicio + 1} a ${Math.min(fin, total)} de ${total} tickets` :
                'Sin resultados';

            dibujarPaginas(totalPaginas);
        };

        const filtrar = () => {
            const texto = normalizar(buscador.value.trim());
            const estado = filtro.value;

            coincidentes = filas.filter(fila =>
                textos.get(fila).includes(texto) &&
                (!estado || fila.dataset.estado === estado)
            );

            pagina = 1;
            render();
        };

        buscador.addEventListener('input', filtrar);
        filtro.addEventListener('change', filtrar);
        selectorTamano?.addEventListener('change', () => {
            porPagina = parseInt(selectorTamano.value, 10);
            pagina = 1;
            render();
        });

        filtrar(); // aplica los valores restaurados por el navegador
        window.addEventListener('pageshow', filtrar); // y al volver con "atrás"
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const csrfName = '<?= csrf_token() ?>';
        const forms = Array.from(document.querySelectorAll('form.js-ajax-form'));

        // Todos los formularios comparten el mismo token CSRF de la página
        const updateCsrf = (token) => {
            if (!token) return;
            document.querySelectorAll(`input[name="${csrfName}"]`).forEach(input => input.value = token);
        };

        const setupAjaxForm = (form) => {
            const alertBox = form.querySelector('.js-form-alert');
            const submitBtn = form.querySelector('[type="submit"]');
            const loaderText = form.dataset.loaderText || 'Procesando...';

            const showAlert = (message) => {
                alertBox.textContent = message;
                alertBox.classList.remove('d-none');
            };

            const clearErrors = () => {
                alertBox.classList.add('d-none');
                alertBox.textContent = '';
                form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
                form.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
            };

            const showErrors = (errors) => {
                const general = [];

                Object.entries(errors).forEach(([name, message]) => {
                    const field = form.elements[name];
                    const fb = field && field.type !== 'hidden' ?
                        field.parentElement.querySelector('.invalid-feedback') :
                        null;

                    if (!fb) {
                        general.push(message);
                        return;
                    }
                    field.classList.add('is-invalid');
                    fb.textContent = message;
                });

                if (general.length) showAlert(general.join(' '));
                form.querySelector('.is-invalid')?.focus();
            };

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                clearErrors();
                submitBtn.disabled = true;
                showLoader(loaderText);
                let redirecting = false;

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    });

                    let data = null;
                    try {
                        data = await response.json();
                    } catch (_) {}

                    updateCsrf(data?.csrf);

                    if (response.status === 422 && data?.errors) {
                        showErrors(data.errors);
                        return;
                    }

                    if (!response.ok || !data) {
                        showAlert(data?.message || 'Ocurrió un error inesperado. Intente de nuevo.');
                        return;
                    }

                    // Éxito: se deja el loader visible hasta que la página recargue
                    redirecting = true;
                    bootstrap.Modal.getInstance(form.closest('.modal'))?.hide();
                    window.location.href = data.redirect ?? window.location.href;

                } catch (err) {
                    showAlert('No se pudo conectar con el servidor.');
                } finally {
                    if (!redirecting) {
                        hideLoader();
                        submitBtn.disabled = false;
                    }
                }
            });

            form.closest('.modal')?.addEventListener('hidden.bs.modal', () => {
                form.reset();
                clearErrors();
            });

            // Al volver con "atrás" el navegador puede restaurar la página con el botón bloqueado
            window.addEventListener('pageshow', (e) => {
                if (e.persisted) {
                    submitBtn.disabled = false;
                    hideLoader();
                }
            });
        };

        forms.forEach(setupAjaxForm);
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Detalle
        const detailModal = document.getElementById('ticketDetailModal');

        detailModal?.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const {
                ticketId,
                ticketSubject,
                ticketDescription
            } = trigger.dataset;

            detailModal.querySelector('#ticketDetailModalLabel').textContent = `Ticket #${ticketId}`;
            detailModal.querySelector('#detailSubject').textContent = ticketSubject ?? '';
            detailModal.querySelector('#detailDescription').textContent =
                ticketDescription?.trim() || 'Sin descripción.';
        });

        // Asignar
        const assignModal = document.getElementById('ticketAssignModal');

        assignModal?.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const {
                ticketId,
                ticketSubject,
                assignedTo
            } = trigger.dataset;

            assignModal.querySelector('#assignTicketId').value = ticketId;
            assignModal.querySelector('#assignTicketLabel').textContent = `#${ticketId} · ${ticketSubject}`;
            assignModal.querySelector('#assignUser').value = assignedTo ?? '';
        });
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('ticketStatusCommentUpdateModal');
        if (!modal) return;

        modal.addEventListener('show.bs.modal', (event) => {
            const button = event.relatedTarget;
            if (!button) return;

            const {
                ticketId,
                ticketSubject,
                ticketDescription,
                ticketApplicant,
                ticketAssigned,
                ticketStatus,
                ticketPriority,
                ticketCategory
            } = button.dataset;

            modal.querySelector('#ticketEditForm').reset();
            modal.querySelector('#ticketId').textContent = ticketId;
            modal.querySelector('#ticketIdHidde').value = ticketId;
            modal.querySelector('#ticketSubject').textContent = ticketSubject || '—';
            modal.querySelector('#ticketDescription').textContent =
                ticketDescription?.trim() || 'Sin descripción.';
            modal.querySelector('#ticketApplicant').textContent = ticketApplicant || '—';
            modal.querySelector('#ticketAssigned').textContent = ticketAssigned || 'Sin asignar';
            modal.querySelector('#ticketStatus').value = ticketStatus;
            const prioritySelect = modal.querySelector('#ticketPriority');
            if (prioritySelect) prioritySelect.value = ticketPriority;
            const categorySelect = modal.querySelector('#ticketCategory');
            if (categorySelect) categorySelect.value = button.dataset.ticketCategory;
        });
    });
</script>

<?= $this->endSection() ?>