@extends('layouts.public', ['activeNav' => 'home'])

@section('title', 'Beranda')
@section('meta_description', 'Website resmi informasi profil, layanan kesehatan, jadwal pelayanan, berita, dan kontak UPTD Puskesmas Sukamaju terintegrasi dengan Portal Pasien PULIH.')

@php
    use Illuminate\Support\Facades\Route;

    $profileUrl = Route::has('public.profile') ? route('public.profile') : url('/profil');
    $servicesUrl = Route::has('public.services') ? route('public.services') : url('/layanan');
    $newsUrl = Route::has('public.news') ? route('public.news') : url('/berita');
    $contactUrl = Route::has('public.contact') ? route('public.contact') : url('/kontak');
    $patientLoginUrl = Route::has('patient.login') ? route('patient.login') : url('/login');
@endphp

@section('content')
    {{-- ==============================================================
         1. HERO SECTION (Deep Navy #1C4B76 + Nested Panel #44749F)
         ============================================================== --}}
    <section class="pk-hero" aria-labelledby="heroHeading">
        <div class="pulih-container">
            <div class="row g-4 g-lg-5 align-items-center">
                <div class="col-lg-7">
                    <span class="pk-hero-eyebrow">
                        <i class="bi bi-hospital-fill" aria-hidden="true"></i>
                        <span>UPTD Puskesmas Sukamaju</span>
                    </span>

                    <h1 id="heroHeading" class="pk-hero-title">
                        Pelayanan Kesehatan Masyarakat yang Profesional, Ramah, dan Mudah Diakses
                    </h1>

                    <p class="pk-hero-lead">
                        Temukan informasi profil fasilitas, layanan kesehatan, jadwal pelayanan, serta pengumuman terbaru UPTD Puskesmas Sukamaju. Pasien kontrol rutin juga dapat memantau jadwal dan riwayat kunjungan melalui Portal Pasien PULIH.
                    </p>

                    <div class="pk-hero-actions">
                        <a href="{{ $servicesUrl }}" class="pk-hero-btn-light">
                            <i class="bi bi-heart-pulse-fill" aria-hidden="true"></i>
                            <span>Lihat Layanan Kesehatan</span>
                        </a>
                        <a href="{{ $patientLoginUrl }}" class="pk-hero-btn-outline">
                            <i class="bi bi-calendar2-check-fill" aria-hidden="true"></i>
                            <span>Masuk Portal Pasien PULIH</span>
                        </a>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="pk-hero-panel">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                            <h2 class="h5 fw-bold text-white mb-0">Informasi Cepat Pelayanan</h2>
                            <span class="pulih-pill-badge pulih-badge-success small">
                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                <span>Layanan Aktif</span>
                            </span>
                        </div>

                        <div class="d-flex flex-column gap-3">
                            <div class="pk-hero-panel-item">
                                <span class="pk-hero-panel-icon" aria-hidden="true">
                                    <i class="bi bi-clock-fill"></i>
                                </span>
                                <div>
                                    <div class="fw-bold text-white">Jam Operasional Pelayanan</div>
                                    <div class="small text-white-50">[Diisi hari &amp; jam pelayanan resmi UPTD Puskesmas Sukamaju]</div>
                                </div>
                            </div>

                            <div class="pk-hero-panel-item">
                                <span class="pk-hero-panel-icon" aria-hidden="true">
                                    <i class="bi bi-geo-alt-fill"></i>
                                </span>
                                <div>
                                    <div class="fw-bold text-white">Lokasi Puskesmas</div>
                                    <div class="small text-white-50">[Alamat lengkap resmi UPTD Puskesmas Sukamaju]</div>
                                </div>
                            </div>

                            <div class="pk-hero-panel-item">
                                <span class="pk-hero-panel-icon" aria-hidden="true">
                                    <i class="bi bi-envelope-check-fill"></i>
                                </span>
                                <div>
                                    <div class="fw-bold text-white">Kontrol Rutin PTM (PULIH)</div>
                                    <div class="small text-white-50">Jadwal kontrol, riwayat kunjungan, dan pengingat resmi melalui email pasien.</div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 pt-2 d-flex flex-wrap gap-3">
                            <a href="#jadwal-ringkas" class="pk-utility-link small">
                                <i class="bi bi-calendar3" aria-hidden="true"></i>
                                <span>Lihat Jadwal Pelayanan</span>
                            </a>
                            <a href="{{ $contactUrl }}" class="pk-utility-link small">
                                <i class="bi bi-telephone" aria-hidden="true"></i>
                                <span>Hubungi Puskesmas</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ==============================================================
         2. SAMBUTAN & PENGENALAN UPTD PUSKESMAS SUKAMAJU
         ============================================================== --}}
    <section class="pk-section pk-section--white" aria-labelledby="welcomeHeading">
        <div class="pulih-container">
            <div class="row g-4 g-lg-5 align-items-center">
                <div class="col-lg-7">
                    <x-public.section-heading
                        eyebrow="Sambutan & Pengenalan"
                        eyebrow-icon="bi-building-check"
                        heading-id="welcomeHeading"
                        title="Selamat Datang di Website Resmi UPTD Puskesmas Sukamaju"
                        description="UPTD Puskesmas Sukamaju berperan sebagai fasilitas pelayanan kesehatan tingkat pertama yang menyelenggarakan upaya kesehatan masyarakat dan upaya kesehatan perseorangan secara terpadu, berkesinambungan, dan mudah dijangkau masyarakat."
                    />

                    <p class="mb-3">
                        Melalui website ini, masyarakat, pasien, dan keluarga pasien dapat mengakses informasi profil Puskesmas, jenis layanan kesehatan, persyaratan pendaftaran, jadwal pelayanan, serta pengumuman kegiatan kesehatan secara terbuka dan jelas.
                    </p>

                    <div class="d-flex flex-wrap gap-3 mt-4">
                        <a href="{{ $profileUrl }}" class="btn-pulih-primary">
                            <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
                            <span>Baca Profil Lengkap</span>
                        </a>
                        <a href="{{ $contactUrl }}" class="btn-pulih-secondary">
                            <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                            <span>Lokasi &amp; Kontak</span>
                        </a>
                    </div>
                </div>

                <div class="col-lg-5">
                    <x-public.info-card
                        icon="bi-person-badge-fill"
                        title="Sambutan Kepala Puskesmas"
                        badge="Slot Konten Resmi"
                        badge-tone="warning"
                        :accent="true"
                    >
                        <p class="mb-3 pulih-text-secondary">
                            "[Sambutan resmi Kepala UPTD Puskesmas Sukamaju mengenai komitmen mutu pelayanan kesehatan masyarakat, kemudahan akses informasi, serta pemanfaatan layanan digital PULIH.]"
                        </p>

                        <div class="p-3 rounded-3 border" style="background-color: var(--pulih-bg-page);">
                            <div class="fw-bold pulih-text-primary">[Nama Kepala UPTD Puskesmas Sukamaju]</div>
                            <div class="small pulih-text-muted">Kepala UPTD Puskesmas Sukamaju</div>
                        </div>
                    </x-public.info-card>
                </div>
            </div>
        </div>
    </section>

    {{-- ==============================================================
         3. RINGKASAN LAYANAN KESEHATAN
         ============================================================== --}}
    <section class="pk-section" aria-labelledby="servicesSummaryHeading">
        <div class="pulih-container">
            <x-public.section-heading
                eyebrow="Layanan Kesehatan"
                eyebrow-icon="bi-heart-pulse-fill"
                heading-id="servicesSummaryHeading"
                title="Ringkasan Layanan Kesehatan"
                description="Beragam pelayanan kesehatan dasar dan program kesehatan masyarakat yang tersedia di UPTD Puskesmas Sukamaju. Rincian jadwal dan persyaratan mengikuti ketetapan resmi Puskesmas."
                :split="true"
            >
                <a href="{{ $servicesUrl }}" class="btn-pulih-secondary">
                    <span>Semua Layanan</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </x-public.section-heading>

            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <x-public.service-card
                        icon="bi-clipboard2-pulse-fill"
                        title="Pelayanan Pemeriksaan Umum"
                        category="Pemeriksaan"
                        category-key="pemeriksaan"
                        description="Pemeriksaan kesehatan umum, konsultasi keluhan medis, serta penatalaksanaan awal bagi masyarakat segala usia."
                        schedule="[Sesuai jadwal resmi poli]"
                        :link-url="$servicesUrl . '#daftar-layanan'"
                    />
                </div>

                <div class="col-md-6 col-lg-4">
                    <x-public.service-card
                        icon="bi-activity"
                        title="Pelayanan PTM & Portal PULIH"
                        category="PTM & PULIH"
                        category-key="ptm"
                        status-label="Terintegrasi PULIH"
                        status-tone="success"
                        description="Pemantauan rutin Penyakit Tidak Menular (PTM), pencatatan jadwal kontrol berkala, dan pengingat kontrol resmi melalui email pasien."
                        schedule="[Sesuai jadwal layanan PTM]"
                        :link-url="$patientLoginUrl"
                        link-label="Akses Portal"
                    />
                </div>

                <div class="col-md-6 col-lg-4">
                    <x-public.service-card
                        icon="bi-emoji-smile-fill"
                        title="Pelayanan Kesehatan Gigi & Mulut"
                        category="Pemeriksaan"
                        category-key="pemeriksaan"
                        description="Pemeriksaan kesehatan gigi dan mulut, edukasi kebersihan rongga mulut, serta tindakan perawatan dasar."
                        schedule="[Sesuai jadwal resmi poli]"
                        :link-url="$servicesUrl . '#daftar-layanan'"
                    />
                </div>

                <div class="col-md-6 col-lg-4">
                    <x-public.service-card
                        icon="bi-people-fill"
                        title="Kesehatan Ibu, Anak & KB (KIA/KB)"
                        category="KIA & Imunisasi"
                        category-key="kia"
                        description="Pemeriksaan kehamilan, pemantauan tumbuh kembang anak, konseling gizi ibu-anak, dan pelayanan Keluarga Berencana."
                        schedule="[Sesuai jadwal layanan KIA/KB]"
                        :link-url="$servicesUrl . '#daftar-layanan'"
                    />
                </div>

                <div class="col-md-6 col-lg-4">
                    <x-public.service-card
                        icon="bi-capsule-pill"
                        title="Pelayanan Kefarmasian"
                        category="Penunjang"
                        category-key="penunjang"
                        description="Pelayanan obat sesuai resep dokter Puskesmas disertai pemberian informasi aturan pakai obat secara jelas kepada pasien."
                        schedule="[Mengikuti jam pelayanan]"
                        :link-url="$servicesUrl . '#daftar-layanan'"
                    />
                </div>

                <div class="col-md-6 col-lg-4">
                    <x-public.service-card
                        icon="bi-eyedropper"
                        title="Pelayanan Laboratorium Dasar"
                        category="Penunjang"
                        category-key="penunjang"
                        description="Pemeriksaan laboratorium penunjang tingkat pertama untuk membantu penegakan diagnosis dan pemantauan kondisi pasien."
                        schedule="[Sesuai jam pelayanan lab]"
                        :link-url="$servicesUrl . '#daftar-layanan'"
                    />
                </div>
            </div>
        </div>
    </section>

    {{-- ==============================================================
         4. INFORMASI JADWAL PELAYANAN & PORTAL PULIH
         ============================================================== --}}
    <section id="jadwal-ringkas" class="pk-section pk-section--white" aria-labelledby="scheduleSummaryHeading">
        <div class="pulih-container">
            <x-public.section-heading
                eyebrow="Jadwal Pelayanan"
                eyebrow-icon="bi-calendar2-week-fill"
                heading-id="scheduleSummaryHeading"
                title="Informasi Jadwal Pelayanan"
                description="Struktur jadwal pelayanan UPTD Puskesmas Sukamaju disusun jelas agar pengunjung mudah merencanakan waktu kunjungan."
                :split="true"
            >
                <span class="pk-placeholder-note">
                    <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
                    <span>Jam resmi diisi sesuai ketetapan Puskesmas</span>
                </span>
            </x-public.section-heading>

            <div class="row g-4 align-items-stretch">
                <div class="col-lg-8">
                    <div class="pulih-card overflow-hidden h-100">
                        <div class="table-responsive">
                            <table class="table pk-schedule-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Unit / Jenis Pelayanan</th>
                                        <th scope="col">Hari Pelayanan</th>
                                        <th scope="col">Jam Pendaftaran &amp; Layanan</th>
                                        <th scope="col">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="fw-semibold pulih-text-primary">Loket Pendaftaran</td>
                                        <td>[Hari kerja resmi]</td>
                                        <td>[Jam buka – tutup loket]</td>
                                        <td><span class="pulih-pill-badge pulih-badge-indigo small">Layanan Utama</span></td>
                                    </tr>
                                    <tr>
                                        <td class="fw-semibold pulih-text-primary">Poli Umum &amp; Poli Gigi</td>
                                        <td>[Hari kerja resmi]</td>
                                        <td>[Jam pelayanan poli]</td>
                                        <td><span class="pulih-pill-badge pulih-badge-indigo small">Rawat Jalan</span></td>
                                    </tr>
                                    <tr>
                                        <td class="fw-semibold pulih-text-primary">Pelayanan PTM / PULIH</td>
                                        <td>[Hari pelayanan PTM]</td>
                                        <td>[Jam pelayanan PTM]</td>
                                        <td><span class="pulih-pill-badge pulih-badge-success small">Terjadwal</span></td>
                                    </tr>
                                    <tr>
                                        <td class="fw-semibold pulih-text-primary">KIA, KB &amp; Imunisasi</td>
                                        <td>[Hari pelayanan KIA/KB]</td>
                                        <td>[Jam pelayanan KIA/KB]</td>
                                        <td><span class="pulih-pill-badge pulih-badge-indigo small">Sesuai Program</span></td>
                                    </tr>
                                    <tr>
                                        <td class="fw-semibold pulih-text-primary">Farmasi &amp; Laboratorium Dasar</td>
                                        <td>[Hari kerja resmi]</td>
                                        <td>[Mengikuti jam pelayanan]</td>
                                        <td><span class="pulih-pill-badge pulih-badge-indigo small">Penunjang</span></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <x-public.info-card
                        icon="bi-calendar2-check-fill"
                        title="Cek Jadwal Kontrol Pasien"
                        badge="Portal PULIH"
                        badge-tone="success"
                        :tinted="true"
                    >
                        <p class="mb-3">
                            Bagi pasien Penyakit Tidak Menular (PTM) yang telah terdaftar di meja administrasi UPTD Puskesmas Sukamaju, Anda dapat melihat jadwal kontrol berikutnya dan riwayat kunjungan langsung melalui Portal Pasien PULIH.
                        </p>
                        <ul class="ps-3 mb-4 small pulih-text-secondary">
                            <li class="mb-1">Masuk mudah hanya dengan Nama Lengkap &amp; Tanggal Lahir.</li>
                            <li class="mb-1">Pengingat jadwal dikirimkan langsung ke email terdaftar.</li>
                            <li>Tampilan ramah lansia di HP maupun komputer.</li>
                        </ul>
                        <a href="{{ $patientLoginUrl }}" class="btn-pulih-primary w-100">
                            <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                            <span>Masuk Portal Pasien</span>
                        </a>
                    </x-public.info-card>
                </div>
            </div>
        </div>
    </section>

    {{-- ==============================================================
         5. BERITA & PENGUMUMAN TERBARU
         ============================================================== --}}
    <section class="pk-section" aria-labelledby="latestNewsHeading">
        <div class="pulih-container">
            <x-public.section-heading
                eyebrow="Informasi & Berita"
                eyebrow-icon="bi-newspaper"
                heading-id="latestNewsHeading"
                title="Berita &amp; Pengumuman Terbaru"
                description="Ikuti pembaruan kegiatan Puskesmas, pengumuman layanan, serta edukasi kesehatan masyarakat dari UPTD Puskesmas Sukamaju."
                :split="true"
            >
                <a href="{{ $newsUrl }}" class="btn-pulih-secondary">
                    <span>Lihat Semua Informasi</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </x-public.section-heading>

            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <x-public.news-card
                        category="Pengumuman"
                        category-key="pengumuman"
                        tone="warning"
                        icon="bi-megaphone-fill"
                        date="[Tanggal Pengumuman Resmi]"
                        title="[Pengumuman Resmi Pelayanan UPTD Puskesmas Sukamaju]"
                        excerpt="Slot pengumuman resmi terkait penyesuaian jam layanan, jadwal imunisasi, atau pemberitahuan penting bagi pengunjung Puskesmas."
                        full-content="Slot ini disiapkan untuk menampilkan pengumuman resmi UPTD Puskesmas Sukamaju (misalnya perubahan jadwal layanan hari libur nasional, agenda pelayanan luar gedung, atau informasi pendaftaran). Konten akan diperbarui langsung oleh pengelola resmi Puskesmas."
                    />
                </div>

                <div class="col-md-6 col-lg-4">
                    <x-public.news-card
                        category="Artikel Kesehatan"
                        category-key="artikel"
                        tone="success"
                        icon="bi-heart-pulse-fill"
                        date="[Tanggal Publikasi]"
                        title="Pentingnya Kontrol Rutin untuk Pengendalian Penyakit Tidak Menular"
                        excerpt="Pemeriksaan kesehatan secara berkala membantu memantau tekanan darah, kadar gula darah, dan kepatuhan pengobatan pasien secara terukur."
                        full-content="Kontrol rutin di fasilitas kesehatan tingkat pertama merupakan langkah penting dalam menjaga kestabilan kondisi kesehatan pasien Penyakit Tidak Menular (PTM). Melalui pendampingan petugas kesehatan serta dukungan pengingat jadwal di Portal Pasien PULIH, pasien dan keluarga dapat lebih mudah memantau jadwal kunjungan berikutnya."
                    />
                </div>

                <div class="col-md-6 col-lg-4">
                    <x-public.news-card
                        category="Berita Kegiatan"
                        category-key="kegiatan"
                        tone="neutral"
                        icon="bi-calendar-event-fill"
                        date="[Tanggal Kegiatan Resmi]"
                        title="[Dokumentasi Kegiatan Kesehatan Masyarakat UPTD Puskesmas Sukamaju]"
                        excerpt="Slot publikasi kegiatan penyuluhan, posyandu, skrining kesehatan, dan kolaborasi lintas sektor di wilayah kerja Puskesmas."
                        full-content="Slot ini disiapkan untuk memuat dokumentasi serta laporan resmi kegiatan UPTD Puskesmas Sukamaju bersama masyarakat di wilayah kerja setempat. Seluruh informasi tanggal, lokasi, dan dokumentasi akan diisi berdasarkan data resmi Puskesmas."
                    />
                </div>
            </div>
        </div>
    </section>

    {{-- ==============================================================
         6. KONTAK & LOKASI RINGKAS
         ============================================================== --}}
    <section class="pk-section pk-section--white" aria-labelledby="homeContactHeading">
        <div class="pulih-container">
            <x-public.section-heading
                eyebrow="Kontak & Lokasi"
                eyebrow-icon="bi-geo-alt-fill"
                heading-id="homeContactHeading"
                title="Informasi Kontak &amp; Lokasi Puskesmas"
                description="Hubungi atau kunjungi UPTD Puskesmas Sukamaju untuk informasi pelayanan lebih lanjut."
                :split="true"
            >
                <a href="{{ $contactUrl }}" class="btn-pulih-primary">
                    <i class="bi bi-map-fill" aria-hidden="true"></i>
                    <span>Buka Halaman Kontak</span>
                </a>
            </x-public.section-heading>

            <div class="row g-3 g-md-4">
                <div class="col-md-6 col-lg-3">
                    <div class="pk-contact-item h-100">
                        <span class="pulih-icon-badge pulih-badge-indigo pulih-icon-badge--sm" aria-hidden="true">
                            <i class="bi bi-geo-alt-fill"></i>
                        </span>
                        <div>
                            <h3 class="h6 fw-bold mb-1">Alamat Resmi</h3>
                            <p class="small mb-0 pk-placeholder-value">[Alamat lengkap UPTD Puskesmas Sukamaju]</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3">
                    <div class="pk-contact-item h-100">
                        <span class="pulih-icon-badge pulih-badge-indigo pulih-icon-badge--sm" aria-hidden="true">
                            <i class="bi bi-telephone-fill"></i>
                        </span>
                        <div>
                            <h3 class="h6 fw-bold mb-1">Nomor Telepon</h3>
                            <p class="small mb-0 pk-placeholder-value">[Nomor telepon resmi Puskesmas]</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3">
                    <div class="pk-contact-item h-100">
                        <span class="pulih-icon-badge pulih-badge-indigo pulih-icon-badge--sm" aria-hidden="true">
                            <i class="bi bi-envelope-fill"></i>
                        </span>
                        <div>
                            <h3 class="h6 fw-bold mb-1">Email Resmi</h3>
                            <p class="small mb-0 pk-placeholder-value">[Email resmi UPTD Puskesmas Sukamaju]</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3">
                    <div class="pk-contact-item h-100">
                        <span class="pulih-icon-badge pulih-badge-indigo pulih-icon-badge--sm" aria-hidden="true">
                            <i class="bi bi-clock-fill"></i>
                        </span>
                        <div>
                            <h3 class="h6 fw-bold mb-1">Jam Operasional</h3>
                            <p class="small mb-0 pk-placeholder-value">[Hari &amp; jam operasional resmi]</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('modals')
    @include('components.public.news-modal')
@endpush
