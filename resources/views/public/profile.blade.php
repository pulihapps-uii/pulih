@extends('layouts.public', ['activeNav' => 'profile'])

@section('title', 'Profil Puskesmas')
@section('meta_description', 'Profil lengkap UPTD Puskesmas Sukamaju: sejarah, visi dan misi, struktur organisasi, informasi fasilitas, serta tenaga kesehatan.')

@section('content')
    <x-public.breadcrumb
        title="Profil UPTD Puskesmas Sukamaju"
        description="Mengenal sejarah, visi dan misi, struktur organisasi, ketersediaan fasilitas, serta unsur tenaga kesehatan UPTD Puskesmas Sukamaju."
        :items="[['label' => 'Profil Puskesmas']]"
    />

    {{-- 1. Sejarah Puskesmas --}}
    <section class="pk-section pk-section--white" aria-labelledby="historyHeading">
        <div class="pulih-container">
            <x-public.section-heading
                eyebrow="Sejarah Institusi"
                eyebrow-icon="bi-journal-bookmark-fill"
                heading-id="historyHeading"
                title="Sejarah UPTD Puskesmas Sukamaju"
                description="Informasi mengenai latar belakang pendirian, perkembangan wilayah kerja, dan peningkatan mutu layanan UPTD Puskesmas Sukamaju."
                :split="true"
            >
                <span class="pk-placeholder-note">
                    <i class="bi bi-file-earmark-text-fill" aria-hidden="true"></i>
                    <span>Diisi sesuai dokumen profil resmi Puskesmas</span>
                </span>
            </x-public.section-heading>

            <div class="row g-4">
                <div class="col-lg-8">
                    <x-public.info-card :accent="true">
                        <p class="mb-3">
                            <strong>[Ringkasan Sejarah Resmi UPTD Puskesmas Sukamaju]</strong> — Bagian ini disediakan untuk memuat narasi resmi mengenai tahun berdirinya UPTD Puskesmas Sukamaju, dasar penetapan unit pelaksana teknis daerah, serta cakupan wilayah kerja pelayanan kesehatan masyarakat.
                        </p>
                        <p class="mb-0">
                            Seiring perkembangan kebutuhan masyarakat, UPTD Puskesmas Sukamaju terus memperkuat layanan promotif, preventif, kuratif, dan rehabilitatif tingkat pertama, termasuk pemanfaatan sistem informasi digital <strong>PULIH</strong> untuk mendukung pemantauan kontrol pasien secara terstruktur.
                        </p>
                    </x-public.info-card>
                </div>

                <div class="col-lg-4">
                    <x-public.info-card icon="bi-building-fill" title="Identitas Singkat" :tinted="true">
                        <dl class="mb-0 small">
                            <dt class="pulih-text-primary">Nama Fasilitas</dt>
                            <dd class="pulih-text-secondary mb-3">UPTD Puskesmas Sukamaju</dd>

                            <dt class="pulih-text-primary">Jenis Fasilitas</dt>
                            <dd class="pulih-text-secondary mb-3">Fasilitas Pelayanan Kesehatan Tingkat Pertama (FKTP)</dd>

                            <dt class="pulih-text-primary">Kode Registrasi / Akreditasi</dt>
                            <dd class="pk-placeholder-value mb-3">[Diisi kode Puskesmas &amp; status akreditasi resmi]</dd>

                            <dt class="pulih-text-primary">Wilayah Kerja</dt>
                            <dd class="pk-placeholder-value mb-0">[Diisi daftar kelurahan/desa wilayah kerja resmi]</dd>
                        </dl>
                    </x-public.info-card>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Visi dan Misi --}}
    <section class="pk-section" aria-labelledby="visionMissionHeading">
        <div class="pulih-container">
            <x-public.section-heading
                eyebrow="Arah Pelayanan"
                eyebrow-icon="bi-compass-fill"
                heading-id="visionMissionHeading"
                title="Visi dan Misi"
                description="Landasan komitmen UPTD Puskesmas Sukamaju dalam memberikan pelayanan kesehatan yang bermutu dan berorientasi pada masyarakat."
            />

            <div class="row g-4">
                <div class="col-lg-5">
                    <x-public.info-card
                        icon="bi-eye-fill"
                        title="Visi"
                        badge="Dokumen Resmi"
                        badge-tone="warning"
                        :accent="true"
                    >
                        <p class="fs-5 fw-semibold pulih-text-primary mb-2">
                            "[Rumusan Visi Resmi UPTD Puskesmas Sukamaju]"
                        </p>
                        <p class="small pulih-text-muted mb-0">
                            Ditetapkan berdasarkan dokumen perencanaan dan profil resmi UPTD Puskesmas Sukamaju.
                        </p>
                    </x-public.info-card>
                </div>

                <div class="col-lg-7">
                    <x-public.info-card
                        icon="bi-list-check"
                        title="Misi"
                        badge="Dokumen Resmi"
                        badge-tone="warning"
                    >
                        <ol class="mb-0 ps-3 d-flex flex-column gap-2 pulih-text-secondary">
                            <li>[Butir Misi Resmi 1 UPTD Puskesmas Sukamaju — penyelenggaraan pelayanan kesehatan bermutu dan mudah diakses.]</li>
                            <li>[Butir Misi Resmi 2 UPTD Puskesmas Sukamaju — penguatan upaya promotif dan preventif kesehatan masyarakat.]</li>
                            <li>[Butir Misi Resmi 3 UPTD Puskesmas Sukamaju — peningkatan kompetensi sumber daya manusia dan tata kelola layanan.]</li>
                            <li>[Butir Misi Resmi 4 UPTD Puskesmas Sukamaju — penguatan kemitraan lintas sektor dan pemberdayaan masyarakat.]</li>
                        </ol>
                    </x-public.info-card>
                </div>
            </div>
        </div>
    </section>

    {{-- 3. Struktur Organisasi --}}
    <section class="pk-section pk-section--white" aria-labelledby="orgStructureHeading">
        <div class="pulih-container">
            <x-public.section-heading
                eyebrow="Tata Kelola"
                eyebrow-icon="bi-diagram-3-fill"
                heading-id="orgStructureHeading"
                title="Struktur Organisasi"
                description="Susunan penanggung jawab tata kelola pelayanan di UPTD Puskesmas Sukamaju. Nama pejabat diisi sesuai Surat Keputusan (SK) resmi yang berlaku."
            />

            <div class="row justify-content-center mb-4">
                <div class="col-md-8 col-lg-5">
                    <div class="pk-org-node pk-org-node--head text-center">
                        <span class="pulih-pill-badge pulih-badge-indigo mb-2 small">Pimpinan Unit</span>
                        <h3 class="pk-org-role">Kepala UPTD Puskesmas Sukamaju</h3>
                        <p class="pk-org-holder">[Nama Pejabat Resmi Kepala Puskesmas]</p>
                    </div>
                </div>
            </div>

            <div class="row g-3 g-md-4">
                <div class="col-md-6 col-lg-4">
                    <div class="pk-org-node">
                        <div class="small fw-bold text-primary mb-1">Kesekretariatan</div>
                        <h3 class="pk-org-role">Kepala Subbagian Tata Usaha</h3>
                        <p class="pk-org-holder">[Nama Pejabat Resmi]</p>
                        <p class="small pulih-text-secondary mt-2 mb-0">Mengelola administrasi umum, kepegawaian, keuangan, dan sistem informasi Puskesmas.</p>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="pk-org-node">
                        <div class="small fw-bold text-primary mb-1">Upaya Kesehatan Masyarakat</div>
                        <h3 class="pk-org-role">Penanggung Jawab UKM</h3>
                        <p class="pk-org-holder">[Nama Penanggung Jawab Resmi]</p>
                        <p class="small pulih-text-secondary mt-2 mb-0">Mengkoordinasikan promosi kesehatan, kesehatan lingkungan, gizi, KIA-KB, dan pencegahan penyakit.</p>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="pk-org-node">
                        <div class="small fw-bold text-primary mb-1">Upaya Kesehatan Perseorangan</div>
                        <h3 class="pk-org-role">Penanggung Jawab UKP, Kefarmasian &amp; Lab</h3>
                        <p class="pk-org-holder">[Nama Penanggung Jawab Resmi]</p>
                        <p class="small pulih-text-secondary mt-2 mb-0">Mengkoordinasikan pelayanan poli rawat jalan, PTM/PULIH, kefarmasian, dan laboratorium dasar.</p>
                    </div>
                </div>

                <div class="col-md-6 col-lg-6">
                    <div class="pk-org-node">
                        <div class="small fw-bold text-primary mb-1">Jejaring Wilayah</div>
                        <h3 class="pk-org-role">Penanggung Jawab Jaringan Pelayanan &amp; Jejaring</h3>
                        <p class="pk-org-holder">[Nama Penanggung Jawab Resmi]</p>
                        <p class="small pulih-text-secondary mt-2 mb-0">Mengkoordinasikan Puskesmas Pembantu, kegiatan luar gedung, serta pembinaan jejaring faskes wilayah kerja.</p>
                    </div>
                </div>

                <div class="col-md-6 col-lg-6">
                    <div class="pk-org-node">
                        <div class="small fw-bold text-primary mb-1">Penjaminan Mutu</div>
                        <h3 class="pk-org-role">Tim Mutu &amp; Keselamatan Pasien</h3>
                        <p class="pk-org-holder">[Nama Koordinator Resmi]</p>
                        <p class="small pulih-text-secondary mt-2 mb-0">Menjaga standar keselamatan pasien, mutu pelayanan klinis, serta penanganan masukan masyarakat.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. Informasi Fasilitas --}}
    <section class="pk-section" aria-labelledby="facilitiesHeading">
        <div class="pulih-container">
            <x-public.section-heading
                eyebrow="Sarana & Prasarana"
                eyebrow-icon="bi-grid-fill"
                heading-id="facilitiesHeading"
                title="Informasi Fasilitas Pelayanan"
                description="Ruang dan sarana pendukung yang dirancang untuk kenyamanan pengunjung serta kelancaran pelayanan kesehatan."
            />

            <div class="row g-4">
                @php
                    $facilities = [
                        ['icon' => 'bi-clipboard-check-fill', 'title' => 'Ruang Pendaftaran & Rekam Medis', 'desc' => 'Area penerimaan pengunjung, verifikasi data pasien, dan registrasi akun Portal Pasien PULIH oleh petugas administrasi.'],
                        ['icon' => 'bi-heart-pulse-fill', 'title' => 'Ruang Pemeriksaan Umum & PTM', 'desc' => 'Ruang konsultasi dan pemeriksaan kesehatan rutin termasuk pemantauan pasien Penyakit Tidak Menular (PTM).'],
                        ['icon' => 'bi-emoji-smile-fill', 'title' => 'Ruang Kesehatan Gigi & Mulut', 'desc' => 'Fasilitas pemeriksaan dan perawatan dasar kesehatan gigi serta edukasi kebersihan mulut.'],
                        ['icon' => 'bi-people-fill', 'title' => 'Ruang KIA, KB & Imunisasi', 'desc' => 'Ruang pelayanan kesehatan ibu hamil, tumbuh kembang balita, konsultasi KB, dan layanan imunisasi.'],
                        ['icon' => 'bi-capsule-pill', 'title' => 'Ruang Farmasi & Penyerahan Obat', 'desc' => 'Layanan penyiapan obat sesuai resep serta konsultasi aturan minum obat yang aman.'],
                        ['icon' => 'bi-eyedropper', 'title' => 'Ruang Laboratorium Dasar & Ruang Tunggu', 'desc' => 'Fasilitas pemeriksaan penunjang dasar serta ruang tunggu pengunjung yang bersih dan tertata.'],
                    ];
                @endphp

                @foreach ($facilities as $facility)
                    <div class="col-md-6 col-lg-4">
                        <x-public.info-card :icon="$facility['icon']" :title="$facility['title']">
                            <p class="mb-0 small pulih-text-secondary">{{ $facility['desc'] }}</p>
                        </x-public.info-card>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. Informasi Tenaga Kesehatan --}}
    <section class="pk-section pk-section--white" aria-labelledby="staffHeading">
        <div class="pulih-container">
            <x-public.section-heading
                eyebrow="Sumber Daya Manusia"
                eyebrow-icon="bi-person-hearts"
                heading-id="staffHeading"
                title="Informasi Tenaga Kesehatan"
                description="Pelayanan UPTD Puskesmas Sukamaju didukung oleh tenaga medis, tenaga kesehatan, dan tenaga administrasi profesional sesuai standar pelayanan Puskesmas."
                :split="true"
            >
                <span class="pk-placeholder-note">
                    <i class="bi bi-person-lines-fill" aria-hidden="true"></i>
                    <span>Daftar nama &amp; jumlah diisi sesuai data kepegawaian resmi</span>
                </span>
            </x-public.section-heading>

            <div class="row g-3 g-md-4">
                @php
                    $staffGroups = [
                        ['role' => 'Dokter Umum & Dokter Gigi', 'icon' => 'bi-stethoscope', 'slot' => '[Jumlah & daftar nama resmi tenaga medis]'],
                        ['role' => 'Perawat & Bidan', 'icon' => 'bi-heart-fill', 'slot' => '[Jumlah & daftar nama resmi keperawatan & kebidanan]'],
                        ['role' => 'Apoteker & Tenaga Kefarmasian', 'icon' => 'bi-capsule', 'slot' => '[Jumlah & daftar nama resmi tenaga kefarmasian]'],
                        ['role' => 'Ahli Teknologi Laboratorium Medik', 'icon' => 'bi-eyedropper', 'slot' => '[Jumlah & daftar nama resmi analis laboratorium]'],
                        ['role' => 'Tenaga Gizi, Kesling & Promkes', 'icon' => 'bi-shield-plus', 'slot' => '[Jumlah & daftar nama resmi kesehatan masyarakat]'],
                        ['role' => 'Petugas Administrasi & Rekam Medis', 'icon' => 'bi-laptop', 'slot' => '[Jumlah & daftar nama resmi petugas administrasi PULIH]'],
                    ];
                @endphp

                @foreach ($staffGroups as $group)
                    <div class="col-md-6 col-lg-4">
                        <x-public.info-card :icon="$group['icon']" :title="$group['role']">
                            <p class="small pk-placeholder-value mb-0">{{ $group['slot'] }}</p>
                        </x-public.info-card>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
