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

    // Automatically close mobile navigation drawers when viewport expands to desktop (>= 992px)
    const desktopMedia = window.matchMedia('(min-width: 992px)');
    const handleViewportChange = (mq) => {
        if (!mq.matches) {
            return;
        }
        ['patientMobileDrawer', 'adminMobileDrawer'].forEach((drawerId) => {
            const drawerEl = document.getElementById(drawerId);
            if (drawerEl && drawerEl.classList.contains('show')) {
                const instance = bootstrap.Offcanvas.getInstance(drawerEl);
                if (instance) {
                    instance.hide();
                }
            }
        });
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

    // Numeric-only helper for 16-digit NIK input on Admin Patient Registration
    document.querySelectorAll('[data-pulih-numeric-only]').forEach((input) => {
        input.addEventListener('input', () => {
            const cleaned = input.value.replace(/\D+/g, '');
            if (input.value !== cleaned) {
                input.value = cleaned;
            }
        });
    });

    // Quick-fill chips for Poli/Layanan and Catatan on Admin Schedule Form
    document.querySelectorAll('[data-pulih-fill-target]').forEach((chip) => {
        chip.addEventListener('click', () => {
            const selector = chip.getAttribute('data-pulih-fill-target');
            const fillValue = chip.getAttribute('data-pulih-fill-value') || '';
            const targetInput = selector ? document.querySelector(selector) : null;
            if (targetInput) {
                targetInput.value = fillValue;
                targetInput.focus();
                targetInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
    });

    // Prevent double-submission on Admin action forms (registrasi, simpan jadwal, tandai selesai, kirim/resend email)
    document.querySelectorAll('[data-pulih-admin-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const submitBtn = form.querySelector('[data-pulih-submit-btn]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.disabled = true;
                submitBtn.setAttribute('aria-busy', 'true');
            }
        });
    });

    // Smart Patient/Schedule sync & 1-click Email Reminder Templates (BR-06 compliant)
    const reminderForm = document.querySelector('[data-pulih-reminder-form]');
    if (reminderForm) {
        const patientSelect = reminderForm.querySelector('[data-pulih-reminder-patient]');
        const scheduleSelect = reminderForm.querySelector('[data-pulih-reminder-schedule]');
        const emailPreviewText = reminderForm.querySelector('[data-pulih-target-email-text]');
        const subjectInput = reminderForm.querySelector('[data-pulih-reminder-subject]');
        const bodyInput = reminderForm.querySelector('[data-pulih-reminder-body]');
        const templateButtons = Array.from(reminderForm.querySelectorAll('[data-pulih-reminder-template]'));

        const syncPatientAndSchedules = () => {
            if (!patientSelect) {
                return;
            }
            const selectedPatientOption = patientSelect.options[patientSelect.selectedIndex];
            const selectedPatientId = patientSelect.value;
            const patientEmail = selectedPatientOption
                ? selectedPatientOption.getAttribute('data-patient-email') || ''
                : '';

            if (emailPreviewText) {
                emailPreviewText.textContent = patientEmail || 'Pilih pasien terlebih dahulu';
            }

            if (!scheduleSelect) {
                return;
            }

            const options = Array.from(scheduleSelect.options);
            let currentValid = false;
            let firstMatchingValue = '';

            options.forEach((opt) => {
                if (!opt.value) {
                    opt.hidden = false;
                    opt.disabled = false;
                    return;
                }
                const optPatientId = opt.getAttribute('data-patient-id') || '';
                const matches = !selectedPatientId || optPatientId === selectedPatientId;
                opt.hidden = !matches;
                opt.disabled = !matches;

                if (matches && !firstMatchingValue) {
                    firstMatchingValue = opt.value;
                }
                if (matches && scheduleSelect.value === opt.value) {
                    currentValid = true;
                }
            });

            if (selectedPatientId && !currentValid) {
                scheduleSelect.value = firstMatchingValue || '';
            }
        };

        if (patientSelect) {
            patientSelect.addEventListener('change', syncPatientAndSchedules);
            syncPatientAndSchedules();
        }

        const buildReminderDraft = (templateKey) => {
            const patientOpt = patientSelect ? patientSelect.options[patientSelect.selectedIndex] : null;
            const scheduleOpt = scheduleSelect ? scheduleSelect.options[scheduleSelect.selectedIndex] : null;

            const patientName = (patientOpt && patientOpt.getAttribute('data-patient-name'))
                ? patientOpt.getAttribute('data-patient-name')
                : 'Pasien';

            const dateLabel = (scheduleOpt && scheduleOpt.value && scheduleOpt.getAttribute('data-date-label'))
                ? scheduleOpt.getAttribute('data-date-label')
                : 'jadwal kontrol terdekat Anda';

            const timeLabel = (scheduleOpt && scheduleOpt.value && scheduleOpt.getAttribute('data-time-label'))
                ? scheduleOpt.getAttribute('data-time-label')
                : '08:30';

            if (templateKey === 'besok') {
                return {
                    subject: `Pengingat Kunjungan Kontrol Besok - ${dateLabel}`,
                    body:
                        `Yth. Bapak/Ibu ${patientName},\n\n` +
                        `Kami mengingatkan dengan hormat bahwa jadwal kontrol kesehatan Anda di Fasilitas Kesehatan PULIH akan dilaksanakan pada ${dateLabel} pukul ${timeLabel} WIB.\n\n` +
                        `Mohon hadir 15 menit lebih awal dengan membawa kartu identitas, buku kontrol, serta obat rutin yang masih tersisa.\n\n` +
                        `Terima kasih dan semoga sehat selalu.`,
                };
            }

            if (templateKey === 'jadwal_baru') {
                return {
                    subject: `Informasi Jadwal Kontrol Berikutnya - ${dateLabel}`,
                    body:
                        `Yth. Bapak/Ibu ${patientName},\n\n` +
                        `Jadwal kontrol rutin Anda berikutnya telah tercatat pada ${dateLabel} pukul ${timeLabel} WIB di Fasilitas Kesehatan PULIH.\n\n` +
                        `Anda juga dapat melihat rincian jadwal dan riwayat kontrol kapan saja melalui website Portal Pasien PULIH menggunakan Nama Lengkap dan Tanggal Lahir.\n\n` +
                        `Terima kasih atas perhatian Bapak/Ibu.`,
                };
            }

            return {
                subject: `Pengingat Jadwal Kontrol - ${dateLabel}`,
                body:
                    `Yth. Bapak/Ibu ${patientName},\n\n` +
                    `Kami mengingatkan jadwal kontrol Anda pada ${dateLabel} pukul ${timeLabel} WIB di Puskesmas PULIH. ` +
                    `Mohon datang 15 menit lebih awal dan membawa buku kontrol.\n\n` +
                    `Terima kasih dan semoga sehat selalu.`,
            };
        };

        templateButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const key = btn.getAttribute('data-pulih-reminder-template') || 'rutin';
                const draft = buildReminderDraft(key);

                if (subjectInput) {
                    subjectInput.value = draft.subject;
                }
                if (bodyInput) {
                    bodyInput.value = draft.body;
                    bodyInput.focus();
                }

                templateButtons.forEach((b) => b.classList.toggle('is-selected', b === btn));
            });
        });
    }
});
