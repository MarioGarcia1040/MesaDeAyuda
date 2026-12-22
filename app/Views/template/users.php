<?= $this->extend('template/partials/layout') ?>

<?= $this->section('title') ?>Usuarios<?= $this->endSection() ?>

<?= $this->section('breadcrumbs') ?>
<li class="breadcrumb-item active" aria-current="page">Usuarios</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!--begin::Row-->
<div class="row">
    <div class="col-12">
        <!--begin::Card-->
        <div class="card mb-4">
            <!--begin::Card Header-->
            <div class="card-header">
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-md-4">
                        <h3 class="card-title">Directorio</h3>
                    </div>
                    <div class="col-12 col-md-8">
                        <div class="d-flex flex-wrap justify-content-md-end gap-2">
                            <div class="input-group input-group-sm w-auto">
                                <span class="input-group-text">
                                    <i class="bi bi-search" aria-hidden="true"></i>
                                </span>
                                <input
                                    type="search"
                                    id="user-search"
                                    class="form-control"
                                    placeholder="Buscar..."
                                    aria-label="Buscar..."
                                    style="width: 180px" />
                            </div>
                            <select
                                id="user-role-filter"
                                class="form-select form-select-sm w-auto"
                                aria-label="Filtrar por rol">
                                <option value="all" selected>Todos los roles</option>
                                <?php foreach ($roles as $clave => $rol): ?>
                                    <option value="<?= esc($clave, 'attr') ?>"><?= esc($rol['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button
                                type="button"
                                class="btn btn-sm btn-primary"
                                data-bs-toggle="modal"
                                data-bs-target="#modal-add-user">
                                <i class="bi bi-person-plus-fill me-1" aria-hidden="true"> </i>
                                Nuevo usuario
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <!--end::Card Header-->
            <!--begin::Card Body-->
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle m-0" id="users-table">
                        <thead>
                            <tr>
                                <th>Usuario</th>
                                <th>Email</th>
                                <th>Teams</th>
                                <th>Teléfono</th>
                                <th>Rol</th>
                                <th>Estado</th>
                                <th>Registro</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <?php
                                $nombreCompleto = trim(($user->nombre ?? '') . ' ' . ($user->apellido ?? ''));
                                $email          = $user->email ?? null;
                                $telefono       = preg_replace('/\D/', '', $user->telefono ?? '');
                                $grupos         = ! empty($user->grupos)
                                    ? array_map('trim', explode(',', $user->grupos))
                                    : [];
                                $fecha          = ! empty($user->register_date)
                                    ? date('d/m/Y', strtotime($user->register_date))
                                    : 'Fecha no disponible';

                                if (($user->status ?? null) === 'banned') {
                                    $estado = 'Bloqueado';
                                } elseif (empty($user->last_active)) {
                                    $estado = 'Inactivo';
                                } else {
                                    $estado = 'Activo';
                                }
                                ?>
                                <tr data-role="<?= esc(mb_strtolower(implode(' ', $grupos)), 'attr') ?>"
                                    data-search="<?= esc(mb_strtolower($nombreCompleto . ' ' . $email . ' ' . $telefono . ' ' . $estado . ' ' . $fecha), 'attr') ?>">
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <?= user_avatar(32, 'shadow me-2', zoom: true, profile: $user) ?>
                                            <span class="fw-medium"><?= esc($nombreCompleto ?: 'Nombre no disponible') ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($email): ?>
                                            <a href="mailto:<?= esc($email, 'attr') ?>"><?= esc($email) ?></a>
                                        <?php else: ?>
                                            <span class="text-muted">Email no disponible</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($email): ?>
                                            <a class="btn btn-sm btn-outline-primary"
                                                href="https://teams.microsoft.com/l/chat/0/0?users=<?= esc($email, 'url') ?>"
                                                target="_blank" rel="noopener noreferrer"
                                                aria-label="Teams de <?= esc($nombreCompleto, 'attr') ?>">
                                                <i class="bi bi-microsoft-teams"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($telefono !== ''): ?>
                                            <a class="btn btn-sm btn-outline-success"
                                                href="https://wa.me/52<?= esc($telefono, 'url') ?>"
                                                target="_blank" rel="noopener noreferrer"
                                                aria-label="WhatsApp de <?= esc($nombreCompleto, 'attr') ?>">
                                                <i class="bi bi-whatsapp" aria-hidden="true"></i>
                                                <?= esc($user->telefono) ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($grupos): ?>
                                            <?php foreach ($grupos as $grupo): ?>
                                                <span class="badge text-bg-secondary"><?= esc($roles[$grupo]['title'] ?? ucfirst($grupo)) ?></span>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span class="badge text-bg-light text-dark">Sin grupo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($estado === 'Bloqueado'): ?>
                                            <span class="badge text-bg-danger" title="<?= esc($user->status_message ?? '', 'attr') ?>">Bloqueado</span>
                                        <?php elseif ($estado === 'Inactivo'): ?>
                                            <span class="badge text-bg-warning">Inactivo</span>
                                        <?php else: ?>
                                            <span class="badge text-bg-success">Activo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= esc($fecha) ?></td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <a href="<?= site_url('users/detail/' . (int) $user->user_id) ?>"
                                                class="btn btn-outline-secondary"
                                                aria-label="Editar <?= esc($nombreCompleto, 'attr') ?>">
                                                <i class="bi bi-pencil" aria-hidden="true"></i>
                                            </a>
                                            <?php $banned = $user->isBanned(); ?>
                                            <button type="button"
                                                class="btn <?= $banned ? 'btn-outline-success' : 'btn-outline-warning' ?>"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modal-ban-user"
                                                data-user-id="<?= (int) $user->user_id ?>"
                                                data-user-name="<?= esc($nombreCompleto, 'attr') ?>"
                                                data-user-email="<?= esc($user->email, 'attr') ?>"
                                                data-ban-reason="<?= $banned ? esc((string) $user->getBanMessage(), 'attr') : '' ?>"
                                                data-action="<?= $banned ? 'unban' : 'ban' ?>"
                                                aria-label="<?= $banned ? 'Desbloquear' : 'Bloquear' ?> <?= esc($nombreCompleto, 'attr') ?>">
                                                <i class="bi <?= $banned ? 'bi-unlock' : 'bi-lock' ?>" aria-hidden="true"></i>
                                            </button>
                                            <button type="button"
                                                class="btn btn-outline-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modal-delete-user"
                                                data-user-id="<?= (int) $user->user_id ?>"
                                                data-user-name="<?= esc($nombreCompleto, 'attr') ?>"
                                                data-user-email="<?= esc($email, 'attr') ?>"
                                                aria-label="Eliminar <?= esc($nombreCompleto, 'attr') ?>">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <!-- /.table-responsive -->
                <div id="users-empty" class="text-center text-body-secondary p-4" <?= empty($users) ? '' : 'hidden' ?>>
                    No se encontraron usuarios.
                </div>
            </div>
            <!--end::Card Body-->
            <!--begin::Card Footer-->
            <div class="card-footer d-flex flex-wrap align-items-center gap-2">
                <span id="users-count" class="fs-7 text-body-secondary" aria-live="polite">
                    Mostrando <?= count($users) ?> de <?= count($users) ?> usuarios
                </span>
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <select id="users-page-size" class="form-select form-select-sm w-auto" aria-label="Usuarios por página">
                        <option value="10" selected>10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                    <ul class="pagination pagination-sm m-0" id="users-pagination"></ul>
                </div>
            </div>
            <!--end::Card Footer-->
        </div>
        <!--end::Card-->
    </div>
    <!-- /.col -->
</div>
<!--end::Row-->

<!-- components/avatar_zoom.php -->
<div class="modal fade" id="modal-avatar-zoom" tabindex="-1" aria-label="Foto de perfil" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content bg-transparent border-0">
            <div class="modal-body p-0 text-center">
                <img id="avatar-zoom-img" src="" alt="Foto de perfil ampliada"
                    class="img-fluid rounded shadow" style="max-height: 80vh;">
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-add-user" tabindex="-1"
    aria-labelledby="modal-add-user-label" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="userAddForm" action="<?= base_url('users/add') ?>" method="post" novalidate>
                <?= csrf_field() ?>

                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="modal-add-user-label">Nuevo usuario</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div id="userAddFormAlert" class="alert alert-danger d-none" role="alert"></div>

                    <div class="input-group has-validation">
                        <div class="form-floating">
                            <input type="email" class="form-control" id="floatingAddUserInput"
                                name="email" inputmode="email" autocomplete="email"
                                placeholder="<?= lang('Auth.email') ?>">
                            <label for="floatingAddUserInput"><?= lang('Auth.email') ?></label>
                        </div>
                        <span class="input-group-text">
                            <i class="bi bi-envelope" aria-hidden="true"></i>
                        </span>
                        <div class="invalid-feedback"></div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="userAddFormSubmit">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-ban-user" tabindex="-1"
    aria-labelledby="modal-ban-user-label" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="userBanForm" action="<?= base_url('users/ban') ?>" method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="user_id" id="banUserId">

                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="modal-ban-user-label">Bloquear usuario</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div id="userBanFormAlert" class="alert alert-danger d-none" role="alert"></div>
                    <p class="mb-1"><strong>Nombre:</strong> <span id="banUserName"></span></p>
                    <p class="mb-1"><strong>Email:</strong> <span id="banUserEmail"></span></p>
                    <p class="mb-1 d-none" id="banReasonInfo">
                        <strong>Motivo del bloqueo:</strong> <span id="banReasonText"></span>
                    </p>

                    <div class="form-floating mt-3" id="banReasonGroup">
                        <textarea class="form-control text-lowercase" id="banReason" name="reason"
                            placeholder="Motivo" maxlength="255" style="height: 90px"></textarea>
                        <label for="banReason">Motivo (opcional)</label>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning" id="userBanFormSubmit">Bloquear</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-delete-user" tabindex="-1"
    aria-labelledby="modal-delete-user-label" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="userDeleteForm" action="<?= base_url('users/delete') ?>" method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="user_id" id="deleteUserId">

                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="modal-delete-user-label">Eliminar usuario</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div id="userDeleteFormAlert" class="alert alert-danger d-none"></div>
                    <p class="mb-1"><strong>Nombre:</strong> <span id="deleteUserName"></span></p>
                    <p class="mb-1"><strong>Email:</strong> <span id="deleteUserEmail"></span></p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger" id="userDeleteFormSubmit">Eliminar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('js') ?>

<script>
    document.addEventListener('click', (e) => {
        const avatar = e.target.closest('.avatar-zoom');
        if (!avatar) return;

        document.getElementById('avatar-zoom-img').src = avatar.dataset.full;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-avatar-zoom')).show();
    });

    document.getElementById('modal-avatar-zoom').addEventListener('hidden.bs.modal', () => {
        document.getElementById('avatar-zoom-img').src = '';
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        let porPagina = 10;
        let pagina = 1;

        const selectorTamano = document.getElementById('users-page-size');
        const buscador = document.getElementById('user-search');
        const filtro = document.getElementById('user-role-filter');
        const filas = Array.from(document.querySelectorAll('#users-table tbody tr[data-role]'));
        const contador = document.getElementById('users-count');
        const vacio = document.getElementById('users-empty');
        const nav = document.getElementById('users-pagination');

        let coincidentes = filas;

        // Ignora mayúsculas y acentos (José = jose)
        const normalizar = t => t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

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
            a.innerHTML = etiqueta;
            if (aria) a.setAttribute('aria-label', aria);
            if (activo) a.setAttribute('aria-current', 'page');

            a.addEventListener('click', e => {
                e.preventDefault();
                if (activo || deshabilitado) return;
                pagina = destino;
                render();
            });

            li.appendChild(a);
            return li;
        };

        const dibujarPaginas = totalPaginas => {
            nav.replaceChildren();

            // Ventana de 5 números alrededor de la página actual
            const fin = Math.min(totalPaginas, Math.max(1, pagina - 2) + 4);
            const inicio = Math.max(1, fin - 4);

            nav.appendChild(crearItem('&laquo;', pagina - 1, {
                deshabilitado: pagina === 1,
                aria: 'Anterior'
            }));
            for (let i = inicio; i <= fin; i++) {
                nav.appendChild(crearItem(i, i, {
                    activo: i === pagina
                }));
            }
            nav.appendChild(crearItem('&raquo;', pagina + 1, {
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

            vacio.hidden = total !== 0;
            contador.textContent = total ?
                `Mostrando ${inicio + 1} a ${Math.min(fin, total)} de ${total} usuarios` :
                'Sin resultados';

            dibujarPaginas(totalPaginas);
        };

        const filtrar = () => {
            const texto = normalizar(buscador.value.trim());
            const rol = filtro.value;

            coincidentes = filas.filter(fila => {
                const coincideTexto = normalizar(fila.dataset.search).includes(texto);
                const coincideRol = rol === 'all' || fila.dataset.role.split(' ').includes(rol);
                return coincideTexto && coincideRol;
            });

            pagina = 1; // al cambiar el filtro, vuelve a la primera página
            render();
        };

        buscador.addEventListener('input', filtrar);
        filtro.addEventListener('change', filtrar);
        selectorTamano.addEventListener('change', () => {
            porPagina = parseInt(selectorTamano.value, 10);
            pagina = 1;
            render();
        });

        filtrar();
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('userAddForm');
        const alertB = document.getElementById('userAddFormAlert');
        const btn = document.getElementById('userAddFormSubmit');
        const csrfName = '<?= csrf_token() ?>';

        const clearErrors = () => {
            alertB.classList.add('d-none');
            alertB.innerHTML = '';
            form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            form.querySelectorAll('.invalid-feedback').forEach(el => {
                el.textContent = '';
                el.classList.remove('d-block');
            });
        };

        const showAlert = (msg) => {
            alertB.textContent = msg;
            alertB.classList.remove('d-none');
        };

        const showErrors = (errors) => {
            const general = [];

            Object.entries(errors).forEach(([name, message]) => {
                const field = form.elements[name];
                const fb = field && field.type !== 'hidden' ?
                    field.closest('.input-group')?.querySelector('.invalid-feedback') :
                    null;

                if (!fb) {
                    general.push(message);
                    return;
                }
                field.classList.add('is-invalid');
                fb.textContent = message;
                fb.classList.add('d-block');
            });

            if (general.length) showAlert(general.join(' '));
            form.querySelector('.is-invalid')?.focus();
        };

        const updateCsrf = (token) => {
            if (!token) return;
            const input = form.querySelector(`input[name="${csrfName}"]`);
            if (input) input.value = token;
        };

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearErrors();
            btn.disabled = true;
            showLoader('Registrando datos...');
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
                    showAlert(data?.message ?? 'Ocurrió un error inesperado. Intente de nuevo.');
                    return;
                }

                redirecting = true;
                bootstrap.Modal.getInstance(form.closest('.modal'))?.hide();
                window.location.href = data.redirect ?? window.location.href;

            } catch (err) {
                showAlert('No se pudo conectar con el servidor.');
            } finally {
                if (!redirecting) {
                    hideLoader();
                    btn.disabled = false;
                }
            }
        });

        form.closest('.modal')?.addEventListener('hidden.bs.modal', () => {
            form.reset();
            clearErrors();
        });

        window.addEventListener('pageshow', (e) => {
            if (e.persisted) {
                btn.disabled = false;
                hideLoader();
            }
        });
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const banModal = document.getElementById('modal-ban-user');
        const banForm = document.getElementById('userBanForm');
        const banAlert = document.getElementById('userBanFormAlert');
        const banBtn = document.getElementById('userBanFormSubmit');
        const banTitle = document.getElementById('modal-ban-user-label');
        const banReason = document.getElementById('banReason');
        const reasonBox = document.getElementById('banReasonGroup');
        const csrfName = '<?= csrf_token() ?>';
        const reasonInfo = document.getElementById('banReasonInfo');
        const reasonText = document.getElementById('banReasonText');

        const baseUrl = '<?= base_url('users') ?>';

        const config = {
            ban: {
                title: 'Bloquear usuario',
                button: 'Bloquear',
                btnClass: 'btn-warning',
                loader: 'Bloqueando usuario...',
                showReason: true,
            },
            unban: {
                title: 'Desbloquear usuario',
                button: 'Desbloquear',
                btnClass: 'btn-success',
                loader: 'Desbloqueando usuario...',
                showReason: false,
            },
        };

        let current = config.ban;

        const showAlert = (msg) => {
            banAlert.textContent = msg;
            banAlert.classList.remove('d-none');
        };

        banModal.addEventListener('show.bs.modal', (event) => {
            const {
                userId,
                userName,
                userEmail,
                action,
                banReason: motivo
            } = event.relatedTarget.dataset;
            const type = action === 'unban' ? 'unban' : 'ban';
            current = config[type];

            banForm.action = `${baseUrl}/${type}`;
            document.getElementById('banUserId').value = userId;
            document.getElementById('banUserName').textContent = userName;
            document.getElementById('banUserEmail').textContent = userEmail;

            banTitle.textContent = current.title;
            banBtn.textContent = current.button;
            banBtn.classList.remove('btn-warning', 'btn-success');
            banBtn.classList.add(current.btnClass);

            reasonBox.classList.toggle('d-none', !current.showReason);
            banReason.value = '';

            // Motivo del bloqueo (solo al desbloquear)
            reasonInfo.classList.toggle('d-none', type !== 'unban');
            reasonText.textContent = motivo || 'Sin motivo registrado';

            banAlert.classList.add('d-none');
        });

        banForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            banAlert.classList.add('d-none');
            banBtn.disabled = true;
            showLoader(current.loader);
            let redirecting = false;

            try {
                const response = await fetch(banForm.action, {
                    method: 'POST',
                    body: new FormData(banForm),
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                });

                let data = null;
                try {
                    data = await response.json();
                } catch (_) {}

                if (data?.csrf) {
                    document.querySelectorAll(`input[name="${csrfName}"]`)
                        .forEach(input => input.value = data.csrf);
                }

                if (response.ok && data?.success && data?.redirect) {
                    redirecting = true;
                    bootstrap.Modal.getInstance(banModal)?.hide();
                    window.location.href = data.redirect;
                    return;
                }

                showAlert(data?.message ?? 'Ocurrió un error inesperado. Intente de nuevo.');

            } catch (err) {
                showAlert('No se pudo conectar con el servidor.');
            } finally {
                if (!redirecting) {
                    hideLoader();
                    banBtn.disabled = false;
                }
            }
        });

        window.addEventListener('pageshow', (e) => {
            if (e.persisted) {
                banBtn.disabled = false;
                hideLoader();
            }
        });
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const deleteModal = document.getElementById('modal-delete-user');
        const deleteForm = document.getElementById('userDeleteForm');
        const deleteAlert = document.getElementById('userDeleteFormAlert');
        const deleteBtn = document.getElementById('userDeleteFormSubmit');
        const csrfName = '<?= csrf_token() ?>';

        const showAlert = (msg) => {
            deleteAlert.textContent = msg;
            deleteAlert.classList.remove('d-none');
        };

        // Pasar los datos del botón al modal
        deleteModal.addEventListener('show.bs.modal', (event) => {
            const {
                userId,
                userName,
                userEmail
            } = event.relatedTarget.dataset;

            document.getElementById('deleteUserId').value = userId;
            document.getElementById('deleteUserName').textContent = userName;
            document.getElementById('deleteUserEmail').textContent = userEmail;

            deleteAlert.classList.add('d-none');
        });

        // Enviar por fetch
        deleteForm.addEventListener('submit', async (e) => {
            e.preventDefault(); // evita ver el JSON crudo
            deleteAlert.classList.add('d-none');
            deleteBtn.disabled = true;
            showLoader('Eliminando usuario...');
            let redirecting = false;

            try {
                const response = await fetch(deleteForm.action, {
                    method: 'POST',
                    body: new FormData(deleteForm),
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                });

                let data = null;
                try {
                    data = await response.json();
                } catch (_) {}

                if (data?.csrf) {
                    const input = deleteForm.querySelector(`input[name="${csrfName}"]`);
                    if (input) input.value = data.csrf;
                }

                // Éxito, o error con flash: redirige y el layout muestra el mensaje
                if (data?.redirect) {
                    redirecting = true;
                    bootstrap.Modal.getInstance(deleteModal)?.hide();
                    window.location.href = data.redirect;
                    return;
                }

                // Error sin flash: se queda en el modal
                showAlert(data?.message ?? 'Ocurrió un error inesperado. Intente de nuevo.');

            } catch (err) {
                showAlert('No se pudo conectar con el servidor.');
            } finally {
                if (!redirecting) {
                    hideLoader();
                    deleteBtn.disabled = false;
                }
            }
        });

        window.addEventListener('pageshow', (e) => {
            if (e.persisted) {
                deleteBtn.disabled = false;
                hideLoader();
            }
        });
    });
</script>

<?= $this->endSection() ?>