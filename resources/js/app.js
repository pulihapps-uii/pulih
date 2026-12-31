import * as bootstrap from 'bootstrap';
import { initDashboard } from './dashboard';

window.bootstrap = bootstrap;

document.addEventListener('DOMContentLoaded', () => {
    initDashboard();

    // Dialog admin: buka lagi bila validasi gagal, dan minta konfirmasi sebelum aksi yang berdampak.
    // Konfirmasi didaftarkan paling awal agar bisa menghentikan penanda "sedang diproses".
    document.querySelectorAll('[data-pulih-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.getAttribute('data-pulih-confirm'))) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        });
    });
    // Pratinjau email mengikuti isian subjek dan isi pesan.
    const previewForm = document.querySelector('[data-pulih-reminder-form]');
    if (previewForm) {
        const pairs = [['subject', '[data-pulih-reminder-subject]'], ['body', '[data-pulih-reminder-body]']];
        const refresh = () => pairs.forEach(([name, selector]) => {
            const input = previewForm.querySelector(selector);
            const target = document.querySelector(`[data-pulih-preview-${name}]`);
            if (input && target) {
                target.textContent = input.value || (name === 'subject' ? 'Subjek pesan' : 'Isi pesan akan tampil di sini.');
            }
        });
        previewForm.addEventListener('input', refresh);
        // Tombol template mengisi nilai lewat skrip, jadi segarkan setelah klik.
        previewForm.addEventListener('click', () => setTimeout(refresh, 0));
        setTimeout(refresh, 0);
    }
    document.querySelectorAll('.modal[data-pulih-open]').forEach((el) => {
        bootstrap.Modal.getOrCreateInstance(el).show();
    });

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

    // Tombol garis tiga berubah menjadi silang selama menu terbuka
    document.querySelectorAll('.pulih-offcanvas').forEach((menu) => {
        const tombol = document.querySelector(`.pulih-hamburger-btn[data-bs-target="#${menu.id}"]`);
        const tandai = (terbuka) => {
            if (terbuka) {
                const bawah = tombol?.closest('header')?.getBoundingClientRect().bottom ?? 0;
                menu.style.setProperty('--pulih-menu-top', `${bawah}px`);
            }
            tombol?.setAttribute('aria-expanded', String(terbuka));
            tombol?.setAttribute('aria-label', terbuka ? 'Tutup menu navigasi' : 'Buka menu navigasi');
        };
        menu.addEventListener('show.bs.offcanvas', () => tandai(true));
        menu.addEventListener('hide.bs.offcanvas', () => tandai(false));
    });

    // Automatically close mobile navigation drawers when viewport expands to desktop (>= 992px)
    const desktopMedia = window.matchMedia('(min-width: 992px)');
    const handleViewportChange = (mq) => {
        if (!mq.matches) {
            return;
        }
        ['patientMobileDrawer', 'adminMobileDrawer', 'publicMobileDrawer'].forEach((drawerId) => {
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
                        `Kami mengingatkan dengan hormat bahwa jadwal kontrol kesehatan Anda di Puskesmas PULIH akan dilaksanakan pada ${dateLabel} pukul ${timeLabel} WIB.\n\n` +
                        `Mohon hadir 15 menit lebih awal dengan membawa kartu identitas, buku kontrol, serta obat rutin yang masih tersisa.\n\n` +
                        `Terima kasih dan semoga sehat selalu.`,
                };
            }

            if (templateKey === 'jadwal_baru') {
                return {
                    subject: `Informasi Jadwal Kontrol Berikutnya - ${dateLabel}`,
                    body:
                        `Yth. Bapak/Ibu ${patientName},\n\n` +
                        `Jadwal kontrol rutin Anda berikutnya telah tercatat pada ${dateLabel} pukul ${timeLabel} WIB di Puskesmas PULIH.\n\n` +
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

    // =========================================================================
    // Website Publik Puskesmas PULIH: Live Search & Category Filter
    // =========================================================================
    document.querySelectorAll('[data-pk-filter-scope]').forEach((scope) => {
        const searchInput = scope.querySelector('[data-pk-filter-search]');
        const filterButtons = Array.from(scope.querySelectorAll('[data-pk-filter-btn]'));
        const filterCols = Array.from(scope.querySelectorAll('[data-pk-filter-col]'));
        const emptyState = scope.querySelector('[data-pk-filter-empty]');
        const resetBtn = scope.querySelector('[data-pk-filter-reset]');

        let activeCategory = 'all';

        const applyFilter = () => {
            const query = (searchInput ? searchInput.value : '').trim().toLowerCase();
            let visibleCount = 0;

            filterCols.forEach((col) => {
                const item = col.querySelector('[data-pk-filter-item]');
                if (!item) {
                    return;
                }
                const itemCat = (item.getAttribute('data-pk-category') || '').toLowerCase();
                const itemText = (item.getAttribute('data-pk-search') || '').toLowerCase();

                const matchesCategory = activeCategory === 'all' || itemCat === activeCategory;
                const matchesQuery = !query || itemText.includes(query);
                const isVisible = matchesCategory && matchesQuery;

                col.classList.toggle('pk-is-hidden', !isVisible);
                if (isVisible) {
                    visibleCount += 1;
                }
            });

            if (emptyState) {
                emptyState.classList.toggle('pk-is-hidden', visibleCount > 0);
            }
        };

        filterButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                activeCategory = (btn.getAttribute('data-pk-filter-btn') || 'all').toLowerCase();
                filterButtons.forEach((b) => {
                    const isActive = b === btn;
                    b.classList.toggle('is-active', isActive);
                    b.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                });
                applyFilter();
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', applyFilter);
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', () => {
                activeCategory = 'all';
                if (searchInput) {
                    searchInput.value = '';
                }
                filterButtons.forEach((b) => {
                    const isAll = (b.getAttribute('data-pk-filter-btn') || '') === 'all';
                    b.classList.toggle('is-active', isAll);
                    b.setAttribute('aria-pressed', isAll ? 'true' : 'false');
                });
                applyFilter();
                if (searchInput) {
                    searchInput.focus();
                }
            });
        }
    });

    // =========================================================================
    // Website Publik Puskesmas PULIH: Modal Baca Detail Berita & Info
    // =========================================================================
    const newsModalEl = document.getElementById('publicNewsDetailModal');
    if (newsModalEl) {
        const modalCategory = document.getElementById('publicNewsModalCategory');
        const modalDate = document.getElementById('publicNewsModalDate');
        const modalTitle = document.getElementById('publicNewsModalTitle');
        const modalContent = document.getElementById('publicNewsModalContent');

        document.querySelectorAll('[data-pk-news-trigger]').forEach((trigger) => {
            trigger.addEventListener('click', () => {
                if (modalCategory) {
                    modalCategory.textContent = trigger.getAttribute('data-news-category') || 'Informasi';
                }
                if (modalDate) {
                    modalDate.textContent = trigger.getAttribute('data-news-date') || '';
                }
                if (modalTitle) {
                    modalTitle.textContent = trigger.getAttribute('data-news-title') || '';
                }
                if (modalContent) {
                    modalContent.textContent = trigger.getAttribute('data-news-content') || '';
                }

                bootstrap.Modal.getOrCreateInstance(newsModalEl).show();
            });
        });
    }

    // =========================================================================
    // Website Publik Puskesmas PULIH: Validasi Formulir Kontak
    // =========================================================================
    const contactForm = document.querySelector('[data-pk-contact-form]');
    if (contactForm) {
        const successAlert = document.getElementById('contactFormFeedback');
        const errorAlert = document.getElementById('contactFormError');
        const errorText = contactForm.closest('.pk-info-card')?.querySelector('[data-pk-contact-error-text]');

        contactForm.addEventListener('submit', (event) => {
            event.preventDefault();

            const nameField = contactForm.querySelector('#contactName');
            const emailField = contactForm.querySelector('#contactEmail');
            const topicField = contactForm.querySelector('#contactTopic');
            const messageField = contactForm.querySelector('#contactMessage');

            const nameVal = (nameField?.value || '').trim();
            const emailVal = (emailField?.value || '').trim();
            const topicVal = (topicField?.value || '').trim();
            const messageVal = (messageField?.value || '').trim();

            let invalidMessage = '';
            if (!nameVal) {
                invalidMessage = 'Mohon isi Nama Lengkap Anda terlebih dahulu.';
                nameField?.focus();
            } else if (emailVal && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
                invalidMessage = 'Format alamat email belum valid. Mohon periksa kembali atau kosongkan bila tidak diperlukan.';
                emailField?.focus();
            } else if (!topicVal) {
                invalidMessage = 'Mohon pilih Topik Informasi yang ingin disampaikan.';
                topicField?.focus();
            } else if (messageVal.length < 10) {
                invalidMessage = 'Mohon tuliskan pesan minimal 10 karakter agar petugas dapat memahami kebutuhan Anda.';
                messageField?.focus();
            }

            if (invalidMessage) {
                if (successAlert) {
                    successAlert.classList.add('pk-is-hidden');
                }
                if (errorText) {
                    errorText.textContent = invalidMessage;
                }
                if (errorAlert) {
                    errorAlert.classList.remove('pk-is-hidden');
                }
                return;
            }

            if (errorAlert) {
                errorAlert.classList.add('pk-is-hidden');
            }
            if (successAlert) {
                successAlert.classList.remove('pk-is-hidden');
            }
            contactForm.reset();
        });
    }
});
