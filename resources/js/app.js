import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

document.addEventListener('DOMContentLoaded', () => {
    // Initialize optional Bootstrap tooltips across portal views
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
        bootstrap.Tooltip.getOrCreateInstance(el);
    });

    // Smooth transition when opening a Modal (e.g., Profil Pasien) from inside an open Offcanvas Drawer
    document.querySelectorAll('[data-pulih-modal-from-offcanvas]').forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            const modalSelector = trigger.getAttribute('data-pulih-modal-from-offcanvas');
            const modalEl = modalSelector ? document.querySelector(modalSelector) : null;
            if (!modalEl) {
                return;
            }

            const parentOffcanvasEl = trigger.closest('.offcanvas');
            const offcanvasInstance = parentOffcanvasEl
                ? bootstrap.Offcanvas.getInstance(parentOffcanvasEl)
                : null;

            if (offcanvasInstance && parentOffcanvasEl.classList.contains('show')) {
                event.preventDefault();
                parentOffcanvasEl.addEventListener(
                    'hidden.bs.offcanvas',
                    () => {
                        bootstrap.Modal.getOrCreateInstance(modalEl).show();
                    },
                    { once: true }
                );
                offcanvasInstance.hide();
            } else {
                event.preventDefault();
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        });
    });

    // Automatically close mobile navigation drawer when viewport expands to desktop (>= 992px)
    const desktopMedia = window.matchMedia('(min-width: 992px)');
    const handleViewportChange = (mq) => {
        if (!mq.matches) {
            return;
        }
        const drawerEl = document.getElementById('patientMobileDrawer');
        if (drawerEl && drawerEl.classList.contains('show')) {
            const instance = bootstrap.Offcanvas.getInstance(drawerEl);
            if (instance) {
                instance.hide();
            }
        }
    };

    if (typeof desktopMedia.addEventListener === 'function') {
        desktopMedia.addEventListener('change', handleViewportChange);
    }
});
