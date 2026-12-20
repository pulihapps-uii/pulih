{{-- Modal Detail Berita, Artikel & Pengumuman (Reusable di Homepage & Halaman Berita) --}}
<div
    class="modal fade"
    id="publicNewsDetailModal"
    tabindex="-1"
    aria-labelledby="publicNewsModalTitle"
    aria-hidden="true"
>
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content pulih-modal-content">
            <div class="modal-header border-bottom px-4 py-3" style="background-color: var(--pulih-bg-page);">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span id="publicNewsModalCategory" class="pulih-pill-badge pulih-badge-indigo small">Informasi</span>
                    <span id="publicNewsModalDate" class="small fw-semibold pulih-text-muted"></span>
                </div>
                <button
                    type="button"
                    class="pulih-offcanvas-close ms-auto"
                    data-bs-dismiss="modal"
                    aria-label="Tutup jendela berita"
                >
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>

            <div class="modal-body p-4">
                <h2 id="publicNewsModalTitle" class="h4 fw-bold pulih-text-primary mb-3"></h2>
                <p id="publicNewsModalContent" class="pulih-text-secondary mb-0" style="line-height: 1.75; white-space: pre-line;"></p>
            </div>

            <div class="modal-footer border-top px-4 py-3">
                <button type="button" class="btn-pulih-secondary" data-bs-dismiss="modal">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
