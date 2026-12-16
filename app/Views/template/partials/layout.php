<?php
ob_start();
$this->renderSection('title', true);
$sectionTitle = trim(ob_get_clean());

$pageTitle = $sectionTitle !== '' ? $sectionTitle : ($title ?? 'No definido');

ob_start();
$this->renderSection('breadcrumbs', true);
$bc = trim(ob_get_clean());
?>
<!doctype html>
<html lang="es">
<!--begin::Head-->

<head>
    <meta charset="utf-8" />
    <title>Shoei | <?= esc(strip_tags($pageTitle)) ?></title>

    <!--begin::Theme Init (prevents flash of incorrect theme on load, #6043)-->
    <script>
        (() => {
            'use strict';
            const root = document.documentElement;

            // Applications with their own theming opt out of AdminLTE's color mode
            // entirely, here as well as in the bundle.
            if (root.getAttribute('data-lte-color-mode') === 'off') {
                return;
            }

            const STORAGE_KEY = 'lte-theme';
            let stored = null;
            try {
                stored = localStorage.getItem(STORAGE_KEY);
            } catch {
                // localStorage may be unavailable (private mode, sandboxed iframe).
            }
            // Mirror the precedence in color-mode.ts: the visitor's stored choice
            // wins, then a theme this page declared itself, then the OS preference.
            const authored = root.getAttribute('data-bs-theme');
            let resolved = 'light';
            if (stored === 'dark' || stored === 'light') {
                resolved = stored;
            } else if (authored === 'dark' || authored === 'light') {
                resolved = authored;
            } else if (globalThis.matchMedia('(prefers-color-scheme: dark)').matches) {
                resolved = 'dark';
            }
            root.setAttribute('data-bs-theme', resolved);
            root.style.colorScheme = resolved;
            // Flag values computed here, so the bundle does not mistake them for a
            // theme the page declared and stop following the OS preference.
            if (resolved !== authored) {
                root.setAttribute('data-lte-theme-resolved', '');
            }
        })();
    </script>
    <!--end::Theme Init-->

    <!--begin::Accessibility Meta Tags-->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light dark" />
    <meta name="theme-color" content="#007bff" media="(prefers-color-scheme: light)" />
    <meta name="theme-color" content="#1a1a1a" media="(prefers-color-scheme: dark)" />
    <!--end::Accessibility Meta Tags-->

    <!--begin::Primary Meta Tags-->
    <meta name="author" content="Mario García" />
    <meta name="description" content="Sistema de gestión de tickets" />
    <meta name="keywords" content="sistema, gestion, tickets, ayuda" />
    <!--end::Primary Meta Tags-->

    <!--begin::Fonts-->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.0.12/index.css"
        integrity="sha256-tXJfXfp6Ewt1ilPzLDtQnJV4hclT9XuaZUKyUvmyr+Q="
        crossorigin="anonymous"
        media="print"
        onload="this.media = 'all'" />
    <!--end::Fonts-->

    <!--begin::Third Party Plugin(OverlayScrollbars)-->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.11.0/styles/overlayscrollbars.min.css"
        crossorigin="anonymous" />
    <!--end::Third Party Plugin(OverlayScrollbars)-->

    <!--begin::Third Party Plugin(Bootstrap Icons)-->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
        crossorigin="anonymous" />
    <!--end::Third Party Plugin(Bootstrap Icons)-->

    <!--begin::Required Plugin(AdminLTE)-->
    <link rel="stylesheet" href="<?= base_url('dist/css/adminlte.css') ?>" />
    <!--end::Required Plugin(AdminLTE)-->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/tom-select@2.7.0/dist/css/tom-select.bootstrap5.min.css"
        integrity="sha384-dBBUUG/rOlQcpM3Jp7O/2wgpaufQnBX2k10r4kLhMxxrC0BSdQ3nPe96G5ug24R+"
        crossorigin="anonymous" />

    <!--begin::Loader-->
    <link rel="stylesheet" href="<?= base_url('dist/css/loader.css') ?>?v=<?= filemtime(FCPATH . 'dist/css/loader.css') ?>" />
    <!--end::Loader-->
</head>
<!--end::Head-->
<!--begin::Body-->

<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <!--begin::Loader Overlay-->
    <div id="loader-overlay" class="loader-overlay d-none" role="status" aria-live="polite">
        <div class="text-white text-center">
            <div class="spinner-border text-light" style="width: 3rem; height: 3rem;" aria-hidden="true"></div>
            <p class="mt-2 mb-0" id="loader-text">Cargando...</p>
        </div>
    </div>
    <!--end::Loader Overlay-->

    <!--begin::App Wrapper-->
    <div class="app-wrapper">
        <?php if (auth()->loggedIn()): ?>
            <?= $this->include('template/partials/navbar') ?>
            <?= $this->include('template/partials/sidebar') ?>
        <?php endif; ?>
        <!--begin::App Main-->
        <main class="app-main">
            <!--begin::App Content Header-->
            <div class="app-content-header">
                <!--begin::Container-->
                <div class="container-fluid">
                    <!--begin::Row-->
                    <div class="row">
                        <div class="col-sm-6">
                            <h1 class="mb-0 fs-3"><?= esc($pageTitle) ?></h1>
                        </div>
                        <div class="col-sm-6">
                            <nav aria-label="breadcrumb">
                                <ol class="breadcrumb float-sm-end">
                                    <li class="breadcrumb-item"><a href="<?= site_url('/') ?>">Inicio</a></li>
                                    <?php foreach ($breadcrumbs ?? [] as $texto => $url): ?>
                                        <li class="breadcrumb-item"><a href="<?= esc($url, 'attr') ?>"><?= esc($texto) ?></a></li>
                                    <?php endforeach; ?>
                                    <li class="breadcrumb-item active" aria-current="page"><?= esc($pageTitle) ?></li>
                                </ol>
                            </nav>
                        </div>
                    </div>
                    <!--end::Row-->
                </div>
                <!--end::Container-->
            </div>
            <!--end::App Content Header-->
            <!--begin::App Content-->
            <div class="app-content">
                <!--begin::Container-->
                <div class="container-fluid">
                    <?= $this->include('template/partials/alerts') ?>
                    <?= $this->renderSection('content') ?>
                </div>
                <!--end::Container-->
            </div>
            <!--end::App Content-->
        </main>
        <!--end::App Main-->
        <?php if (auth()->loggedIn()): ?>
            <?= $this->include('template/partials/footer') ?>
        <?php endif; ?>
    </div>
    <!--end::App Wrapper-->

    <!--begin::Script-->
    <!--begin::Third Party Plugin(OverlayScrollbars)-->
    <script
        src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.11.0/browser/overlayscrollbars.browser.es6.min.js"
        crossorigin="anonymous"></script>
    <!--end::Third Party Plugin(OverlayScrollbars)-->
    <!--begin::Required Plugin(popperjs for Bootstrap 5)-->
    <script
        src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"
        crossorigin="anonymous"></script>
    <!--end::Required Plugin(popperjs for Bootstrap 5)-->
    <!--begin::Required Plugin(Bootstrap 5)-->
    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"
        crossorigin="anonymous"></script>
    <!--end::Required Plugin(Bootstrap 5)-->
    <!--begin::Required Plugin(AdminLTE)-->
    <script src="<?= base_url('dist/js/adminlte.js') ?>"></script>
    <!--end::Required Plugin(AdminLTE)-->

    <!--begin::OverlayScrollbars Configure-->
    <script>
        (function() {
            const SELECTOR_SIDEBAR_WRAPPER = '.sidebar-wrapper';
            const Default = {
                scrollbarTheme: 'os-theme-light',
                scrollbarAutoHide: 'leave',
                scrollbarClickScroll: true,
            };
            document.addEventListener('DOMContentLoaded', function() {
                const sidebarWrapper = document.querySelector(SELECTOR_SIDEBAR_WRAPPER);

                // Disable OverlayScrollbars on mobile devices to prevent touch interference
                const isMobile = window.innerWidth <= 992;

                if (
                    sidebarWrapper &&
                    OverlayScrollbarsGlobal?.OverlayScrollbars !== undefined &&
                    !isMobile
                ) {
                    OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
                        scrollbars: {
                            theme: Default.scrollbarTheme,
                            autoHide: Default.scrollbarAutoHide,
                            clickScroll: Default.scrollbarClickScroll,
                        },
                    });
                }
            });
        })();
    </script>
    <!--end::OverlayScrollbars Configure-->

    <!--begin::Charts follow the colour mode-->
    <script>
        // ApexCharts draws light-theme tooltips and axis text unless told otherwise,
        // which is unreadable in dark mode (#6105). Give it the page's colour mode as
        // a global default before any chart is created — this runs before the chart
        // pages' own scripts — and keep every chart that has a `chart.id` in step
        // when the mode changes (ColorMode, the OS in auto mode, or your own code).
        (() => {
            'use strict';
            const mode = () =>
                document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
            // `Apex` is ApexCharts' global-options object; it must exist before the library loads.
            // theme.mode also sets a dark chart background — keep the card's instead.
            // eslint-disable-next-line unicorn/no-global-object-property-assignment
            globalThis.Apex ||= {};
            const apex = globalThis.Apex;
            apex.theme = {
                mode: mode()
            };
            apex.chart = Object.assign(apex.chart || {}, {
                background: 'transparent'
            });
            new MutationObserver(() => {
                const next = mode();
                apex.theme = {
                    mode: next
                };
                const instances = apex._chartInstances || [];
                for (const {
                        chart
                    }
                    of instances) {
                    chart.updateOptions({
                        theme: {
                            mode: next
                        }
                    }, false, false);
                }
            }).observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['data-bs-theme'],
            });
        })();
    </script>
    <!--end::Charts follow the colour mode-->

    <!--begin::Color Mode Toggle-->
    <!-- The light/dark/auto switcher ships in adminlte.js as the ColorMode
     module (since 4.1) — no page script needed. Only the no-flash snippet
     in <head> stays inline, because it must run before first paint. -->
    <!--end::Color Mode Toggle-->

    <!--begin::Sidebar State-->
    <script>
        (function() {
            // Aplicar el estado guardado lo antes posible (evita el parpadeo)
            try {
                if (localStorage.getItem("sidebar-collapsed") === "true") {
                    document.body.classList.add("sidebar-collapse");
                }
            } catch (e) {}

            document.addEventListener("DOMContentLoaded", function() {
                const toggleButtons = document.querySelectorAll('[data-lte-toggle="sidebar"]');

                toggleButtons.forEach(function(btn) {
                    btn.addEventListener("click", function() {
                        setTimeout(() => {
                            const newState = document.body.classList.contains("sidebar-collapse");
                            try {
                                localStorage.setItem("sidebar-collapsed", newState);
                            } catch (e) {}
                        }, 10);
                    });
                });
            });
        })();
    </script>
    <!--end::Sidebar State-->

    <!--begin::Loader Script-->
    <script>
        (function() {
            const overlay = document.getElementById('loader-overlay');
            const text = document.getElementById('loader-text');

            function showLoader(message) {
                text.textContent = message || 'Cargando...';
                overlay.classList.remove('d-none');
            }

            function hideLoader() {
                overlay.classList.add('d-none');
                document.querySelectorAll('form[data-loader] button[type="submit"]')
                    .forEach(b => b.disabled = false);
            }

            // Exponerlos por si los necesitas en AJAX: showLoader() / hideLoader()
            window.showLoader = showLoader;
            window.hideLoader = hideLoader;

            document.addEventListener('submit', function(e) {
                const form = e.target;
                if (!form.dataset.loader) return;

                showLoader(form.dataset.loader);
                const btn = form.querySelector('button[type="submit"]');
                if (btn) btn.disabled = true;
            });

            // Al volver con el botón "atrás" el navegador puede restaurar la página con el loader visible
            window.addEventListener('pageshow', function(e) {
                if (e.persisted) hideLoader();
            });
        })();
    </script>
    <!--end::Loader Script-->

    <script
        src="https://cdn.jsdelivr.net/npm/tom-select@2.7.0/dist/js/tom-select.complete.min.js"
        integrity="sha384-6MTvOa3EHHoM7xZpNAMYb7CudHNfwio+DW1LFx1HBz6Udh5eW8hJjh4HKUsg7MoO"
        crossorigin="anonymous"></script>

    <?= $this->renderSection('js') ?>
    <!--end::Script-->
</body>
<!--end::Body-->

</html>