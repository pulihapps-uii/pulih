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

    // Prevent accidental double-tap submission on Patient Login form (ramah lansia)
    document.querySelectorAll('[data-pulih-login-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const submitBtn = form.querySelector('[data-pulih-submit-btn]');
            const submitLabel = form.querySelector('[data-pulih-submit-label]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.disabled = true;
                submitBtn.setAttribute('aria-busy', 'true');
                if (submitLabel) {
                    submitLabel.textContent = 'Memeriksa Data...';
                }
            }
        });
    });

    // Sync mobile horizontal swipe carousel indicators for Kartu Sorotan Jadwal Terdekat
    const highlightTrack = document.querySelector('[data-pulih-highlight-track]');
    const dotsContainer = document.querySelector('[data-pulih-highlight-dots]');

    if (highlightTrack && dotsContainer) {
        const slides = Array.from(highlightTrack.querySelectorAll('[data-pulih-highlight-slide]'));
        const dots = Array.from(dotsContainer.querySelectorAll('[data-pulih-dot-index]'));

        const updateActiveDot = () => {
            if (!slides.length || !dots.length) {
                return;
            }
            const trackRect = highlightTrack.getBoundingClientRect();
            let closestIndex = 0;
            let minDistance = Number.POSITIVE_INFINITY;

            slides.forEach((slide, index) => {
                const distance = Math.abs(slide.getBoundingClientRect().left - trackRect.left);
                if (distance < minDistance) {
                    minDistance = distance;
                    closestIndex = index;
                }
            });

            dots.forEach((dot, index) => {
                dot.classList.toggle('is-active', index === closestIndex);
            });
        };

        let rafPending = false;
        highlightTrack.addEventListener(
            'scroll',
            () => {
                if (rafPending) {
                    return;
                }
                rafPending = true;
                window.requestAnimationFrame(() => {
                    updateActiveDot();
                    rafPending = false;
                });
            },
            { passive: true }
        );

        dots.forEach((dot) => {
            dot.addEventListener('click', () => {
                const index = Number.parseInt(dot.getAttribute('data-pulih-dot-index') || '0', 10);
                const targetSlide = slides[index];
                if (targetSlide) {
                    targetSlide.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'start' });
                }
            });
        });
    }

    // Keyboard ArrowLeft / ArrowRight navigation across Weekly Calendar Strip days
    document.querySelectorAll('.pulih-week-strip').forEach((strip) => {
        const dayLinks = Array.from(strip.querySelectorAll('.pulih-week-day'));
        dayLinks.forEach((link, idx) => {
            link.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowRight' && dayLinks[idx + 1]) {
                    event.preventDefault();
                    dayLinks[idx + 1].focus();
                } else if (event.key === 'ArrowLeft' && dayLinks[idx - 1]) {
                    event.preventDefault();
                    dayLinks[idx - 1].focus();
                }
            });
        });
    });
});
