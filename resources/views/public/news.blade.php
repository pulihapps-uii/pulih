@extends('layouts.public', ['activeNav' => 'news'])

@section('title', 'Informasi & Berita')
@section('meta_description', 'Artikel kesehatan, berita kegiatan UPTD Puskesmas Sukamaju, pengumuman layanan, dan informasi kesehatan masyarakat.')

@section('content')
    <x-public.breadcrumb
        title="Informasi &amp; Berita"
        description="Pusat publikasi artikel kesehatan, berita kegiatan Puskesmas, pengumuman resmi, dan informasi kesehatan masyarakat UPTD Puskesmas Sukamaju."
        :items="[['label' => 'Informasi & Berita']]"
    />

    {{-- Pengumuman Penting (Warning Semantic Banner) --}}
    <section class="pt-4 pt-lg-5 pb-2" aria-label="Pengumuman resmi">
        <div class="pulih-container">
            <div class="pulih-alert pulih-alert--warning align-items-center justify-content-between flex-wrap gap-3" role="note">
                <div class="d-flex align-items-start gap-3">
                    <span class="pulih-icon-badge pulih-badge-warning pulih-icon-badge--sm flex-shrink-0" aria-hidden="true">
                        <i class="bi bi-megaphone-fill"></i>
                    </span>
                    <div>
                        <div class="fw-bold mb-1">Papan Pengumuman Resmi UPTD Puskesmas Sukamaju</div>
                        <p class="mb-0 small">
                            [Slot pengumuman penting terbaru dari pengelola resmi UPTD Puskesmas Sukamaju — misalnya penyesuaian jam layanan, jadwal imunisasi massal, atau agenda pelayanan luar gedung.]
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Filter & Daftar Informasi/Berita --}}
    <section class="pk-section pt-4" aria-labelledby="newsDirectoryHeading" data-pk-filter-scope>
        <div class="pulih-container">
            <x-public.section-heading
                eyebrow="Publikasi Resmi"
                eyebrow-icon="bi-newspaper"
                heading-id="newsDirectoryHeading"
                title="Artikel, Kegiatan, Pengumuman &amp; Edukasi Kesehatan"
                description="Filter informasi berdasarkan kategori atau cari topik kesehatan yang ingin Anda baca."
            />

            {{-- Search & Category Filter --}}
            <div class="pulih-card p-3 p-md-4 mb-4">
                <div class="row g-3 align-items-center">
                    <div class="col-lg-5">
                        <label for="newsSearchInput" class="visually-hidden">Cari berita atau artikel kesehatan</label>
                        <div class="pulih-search-box">
                            <i class="bi bi-search pulih-text-muted" aria-hidden="true"></i>
                            <input
                                type="search"
                                id="newsSearchInput"
                                class="pulih-search-input"
                                placeholder="Cari artikel, pengumuman, atau topik kesehatan..."
                                data-pk-filter-search
                            >
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="pk-filter-bar" role="group" aria-label="Filter kategori berita">
                            <button type="button" class="pk-filter-chip is-active" data-pk-filter-btn="all" aria-pressed="true">
                                Semua
                            </button>
                            <button type="button" class="pk-filter-chip" data-pk-filter-btn="artikel" aria-pressed="false">
                                Artikel Kesehatan
                            </button>
                            <button type="button" class="pk-filter-chip" data-pk-filter-btn="kegiatan" aria-pressed="false">
                                Berita Kegiatan
                            </button>
                            <button type="button" class="pk-filter-chip" data-pk-filter-btn="pengumuman" aria-pressed="false">
                                Pengumuman
                            </button>
                            <button type="button" class="pk-filter-chip" data-pk-filter-btn="masyarakat" aria-pressed="false">
                                Info Kesehatan Masyarakat
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Cards Grid --}}
            <div class="row g-4" data-pk-filter-grid>
                <div class="col-md-6 col-lg-4" data-pk-filter-col>
                    <x-public.news-card
                        category="Pengumuman"
                        category-key="pengumuman"
                        tone="warning"
                        icon="bi-megaphone-fill"
                        date="[Tanggal Pengumuman Resmi]"
                        title="[Pengumuman Jadwal Pelayanan & Loket Pendaftaran Resmi]"
                        excerpt="Slot pengumuman resmi terkait perubahan jadwal layanan, hari libur nasional, atau informasi antrean pendaftaran UPTD Puskesmas Sukamaju."
                        full-content="Bagian ini disediakan untuk menampilkan pengumuman resmi dari UPTD Puskesmas Sukamaju kepada masyarakat. Seluruh tanggal, jam operasional, dan ketentuan resmi akan diumumkan melalui kanal resmi Puskesmas."
                    />
                </div>

                <div class="col-md-6 col-lg-4" data-pk-filter-col>
                    <x-public.news-card
                        category="Artikel Kesehatan"
                        category-key="artikel"
                        tone="success"
                        icon="bi-heart-pulse-fill"
                        date="[Tanggal Publikasi]"
                        read-time="Edukasi Dasar"
                        title="Menjaga Kepatuhan Kontrol Rutin bagi Pasien Penyakit Tidak Menular"
                        excerpt="Kontrol kesehatan berkala di fasilitas kesehatan tingkat pertama membantu mencegah komplikasi hipertensi dan diabetes sejak dini."
                        full-content="Penyakit Tidak Menular (PTM) seperti hipertensi dan diabetes memerlukan pemantauan jangka panjang yang konsisten.\n\nBeberapa langkah sederhana yang dianjurkan:\n1. Hadir sesuai jadwal kontrol rutin yang telah ditetapkan petugas kesehatan.\n2. Mengonsumsi obat rutin sesuai anjuran dokter dan tidak menghentikan obat tanpa konsultasi.\n3. Membawa buku kontrol serta memeriksa email pengingat jadwal dari sistem PULIH UPTD Puskesmas Sukamaju."
                    />
                </div>

                <div class="col-md-6 col-lg-4" data-pk-filter-col>
                    <x-public.news-card
                        category="Berita Kegiatan"
                        category-key="kegiatan"
                        tone="neutral"
                        icon="bi-calendar-event-fill"
                        date="[Tanggal Kegiatan Resmi]"
                        title="[Dokumentasi Kegiatan Pelayanan Luar Gedung & Posyandu]"
                        excerpt="Slot laporan resmi kegiatan penyuluhan, pemeriksaan kesehatan masyarakat, serta kolaborasi kader di wilayah kerja UPTD Puskesmas Sukamaju."
                        full-content="Bagian ini disiapkan untuk memuat dokumentasi resmi pelaksanaan kegiatan UPTD Puskesmas Sukamaju, seperti Posyandu, Posbindu PTM, kelas ibu hamil, maupun penyuluhan kesehatan lingkungan. Data tanggal dan lokasi diisi sesuai berita acara kegiatan resmi."
                    />
                </div>

                <div class="col-md-6 col-lg-4" data-pk-filter-col>
                    <x-public.news-card
                        category="Info Kesehatan Masyarakat"
                        category-key="masyarakat"
                        tone="neutral"
                        icon="bi-shield-plus"
                        date="[Tanggal Publikasi]"
                        read-time="Panduan PHBS"
                        title="Penerapan Perilaku Hidup Bersih dan Sehat (PHBS) di Lingkungan Keluarga"
                        excerpt="Langkah pencegahan sederhana mulai dari mencuci tangan dengan sabun, konsumsi gizi seimbang, aktivitas fisik rutin, hingga menjaga kebersihan air."
                        full-content="Perilaku Hidup Bersih dan Sehat (PHBS) merupakan upaya promotif dan preventif yang dimulai dari lingkungan rumah tangga.\n\nKebiasaan utama yang dianjurkan meliputi:\n- Mencuci tangan memakai air mengalir dan sabun.\n- Mengonsumsi makanan bergizi seimbang serta buah dan sayur.\n- Melakukan aktivitas fisik secara teratur sesuai kondisi usia.\n- Menjaga kebersihan lingkungan rumah untuk mencegah penyakit menular."
                    />
                </div>

                <div class="col-md-6 col-lg-4" data-pk-filter-col>
                    <x-public.news-card
                        category="Artikel Kesehatan"
                        category-key="artikel"
                        tone="success"
                        icon="bi-clipboard2-heart-fill"
                        date="[Tanggal Publikasi]"
                        read-time="Panduan Kunjungan"
                        title="Persiapan Sebelum Melakukan Pemeriksaan Kesehatan di Puskesmas"
                        excerpt="Panduan praktis dokumen dan catatan yang sebaiknya dibawa pengunjung agar pemeriksaan dan konsultasi berjalan efektif."
                        full-content="Agar pemeriksaan di Puskesmas berjalan nyaman dan lancar, pengunjung disarankan menyiapkan:\n1. Identitas resmi (KTP/KK) dan kartu jaminan kesehatan bila memiliki.\n2. Daftar keluhan yang dirasakan beserta lama keluhan.\n3. Catatan riwayat alergi obat serta obat yang sedang dikonsumsi.\n4. Buku kontrol atau informasi email aktif bagi pasien kontrol rutin PTM di Portal PULIH."
                    />
                </div>

                <div class="col-md-6 col-lg-4" data-pk-filter-col>
                    <x-public.news-card
                        category="Info Kesehatan Masyarakat"
                        category-key="masyarakat"
                        tone="neutral"
                        icon="bi-envelope-check-fill"
                        date="[Informasi Layanan Digital]"
                        title="Panduan Mengakses Jadwal & Riwayat Kontrol melalui Portal Pasien PULIH"
                        excerpt="Pasien PTM terdaftar dapat memantau jadwal kontrol mendatang hanya dengan Nama Lengkap dan Tanggal Lahir tanpa kata sandi rumit."
                        full-content="Sistem PULIH memudahkan pasien Penyakit Tidak Menular (PTM) di UPTD Puskesmas Sukamaju untuk memantau jadwal dan riwayat kontrol.\n\nAlur singkat:\n1. Petugas administrasi mencatat data pasien saat registrasi awal dan akun pasien terbuat secara otomatis.\n2. Pengingat jadwal kontrol dikirimkan langsung ke alamat email terdaftar pasien.\n3. Pasien dapat masuk ke Portal Pasien PULIH menggunakan Nama Lengkap dan Tanggal Lahir untuk melihat jadwal dan riwayat kontrol kapan saja."
                    />
                </div>
            </div>

            {{-- Empty Filter State --}}
            <div class="pulih-card p-4 text-center mt-4 pk-is-hidden" data-pk-filter-empty role="status">
                <i class="bi bi-journal-x fs-2 text-primary mb-2 d-block" aria-hidden="true"></i>
                <h3 class="h5 fw-bold mb-1">Informasi tidak ditemukan</h3>
                <p class="pulih-text-secondary mb-3">Tidak ada berita atau artikel yang cocok dengan pencarian Anda saat ini.</p>
                <button type="button" class="btn-pulih-soft" data-pk-filter-reset>
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                    <span>Tampilkan Semua Informasi</span>
                </button>
            </div>
        </div>
    </section>
@endsection

@push('modals')
    @include('components.public.news-modal')
@endpush
