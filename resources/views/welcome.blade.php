
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Manufacturing Sistem Intelijen Dokumen</title>

    <meta
        name="description"
        content="MDIS adalah sistem pengelolaan dokumen manufaktur berbantuan AI untuk klasifikasi dokumen, ekstraksi data, validasi, dan alur persetujuan."
    />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 text-slate-800 antialiased">

    {{-- Navigation --}}
    <header class="sticky top-0 z-50 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">

            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-lg font-bold text-white">
                    M
                </div>

                <div>
                    <h1 class="text-lg font-bold tracking-tight text-slate-900">
                        MDIS
                    </h1>
                    <p class="text-xs text-slate-500">
                        Sistem Intelijen Dokumen
                    </p>
                </div>
            </a>

            <nav class="flex items-center gap-3">
                @auth
                    <a
                        href="{{ url('/dashboard') }}"
                        class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
                    >
                        Dasbor
                    </a>
                @else
                    @if (Route::has('login'))
                        <a
                            href="{{ route('login') }}"
                            class="rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-indigo-600"
                        >
                            Masuk
                        </a>
                    @endif
                @endauth
            </nav>

        </div>
    </header>


    {{-- Hero Section --}}
    <main>

        <section class="relative overflow-hidden bg-slate-950">

            {{-- Background Decoration --}}
            <div class="absolute -right-32 -top-32 h-96 w-96 rounded-full bg-indigo-600/20 blur-3xl"></div>
            <div class="absolute -bottom-40 -left-32 h-96 w-96 rounded-full bg-blue-600/20 blur-3xl"></div>

            <div class="relative mx-auto grid max-w-7xl items-center gap-14 px-6 py-24 lg:grid-cols-2 lg:py-32">

                {{-- Hero Content --}}
                <div>
                    <div class="mb-6 inline-flex items-center gap-2 rounded-full border border-indigo-400/30 bg-indigo-400/10 px-4 py-2 text-sm font-medium text-indigo-300">
                        <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                        Pengelolaan Dokumen Berbantuan AI
                    </div>

                    <h2 class="max-w-2xl text-4xl font-bold leading-tight tracking-tight text-white sm:text-5xl lg:text-6xl">
                        Pengelolaan Dokumen Manufaktur yang Lebih Cerdas.
                    </h2>

                    <p class="mt-6 max-w-xl text-base leading-8 text-slate-300 sm:text-lg">
                        Manufacturing Sistem Intelijen Dokumen (MDIS)
                        membantu menyederhanakan pengelolaan dokumen melalui
                        klasifikasi berbantuan AI, ekstraksi data terstruktur,
                        validasi, serta alur pemeriksaan dan persetujuan oleh pengguna.
                    </p>

                    <div class="mt-9 flex flex-wrap items-center gap-4">

                        @auth
                            <a
                                href="{{ url('/dashboard') }}"
                                class="rounded-xl bg-indigo-500 px-7 py-3.5 text-sm font-semibold text-white shadow-lg shadow-indigo-500/20 transition hover:bg-indigo-400"
                            >
                                Go to Dasbor
                                <span class="ml-2">&rarr;</span>
                            </a>
                        @else
                            <a
                                href="{{ route('login') }}"
                                class="rounded-xl bg-indigo-500 px-7 py-3.5 text-sm font-semibold text-white shadow-lg shadow-indigo-500/20 transition hover:bg-indigo-400"
                            >
                                Coba Demo
                                <span class="ml-2">&rarr;</span>
                            </a>
                        @endauth

                        <a
                            href="#features"
                            class="rounded-xl border border-slate-600 px-7 py-3.5 text-sm font-semibold text-slate-200 transition hover:border-slate-400 hover:bg-white/5"
                        >
                            Lihat Fitur
                        </a>

                    </div>

                    <div class="mt-10 flex flex-wrap gap-x-8 gap-y-3 text-sm text-slate-400">
                        <span>Hak Akses Berdasarkan Peran</span>
                        <span>Ekstraksi Berbantuan AI</span>
                        <span>Alur Pemeriksaan oleh Pengguna</span>
                    </div>
                </div>


                {{-- Hero Alur Kerja Preview --}}
                <div class="relative">

                    <div class="rounded-2xl border border-white/10 bg-white/5 p-5 shadow-2xl backdrop-blur-sm sm:p-7">

                        <div class="flex items-center justify-between border-b border-white/10 pb-5">
                            <div>
                                <p class="text-sm font-semibold text-white">
                                    Manufaktur Prosesing Pipeline
                                </p>
                                <p class="mt-1 text-xs text-slate-400">
                                    Alur kerja pengelolaan dokumen yang terintegrasi
                                </p>
                            </div>

                            <span class="rounded-full bg-emerald-400/10 px-3 py-1 text-xs font-semibold text-emerald-400">
                                Alur Kerja
                            </span>
                        </div>

                        <div class="mt-6 space-y-4">

                            {{-- Step 1 --}}
                            <div class="flex items-center gap-4 rounded-xl border border-white/10 bg-white/5 p-4">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-blue-500/20 text-lg text-blue-300">
                                    01
                                </div>

                                <div class="flex-1">
                                    <p class="text-sm font-semibold text-white">
                                        Manufaktur Unggah
                                    </p>
                                    <p class="mt-1 text-xs text-slate-400">
                                        Unggah dan kelola dokumen PDF
                                    </p>
                                </div>

                                <span class="text-xs font-medium text-blue-300">
                                    Masukan
                                </span>
                            </div>

                            <div class="ml-9 h-5 border-l border-dashed border-slate-600"></div>

                            {{-- Step 2 --}}
                            <div class="flex items-center gap-4 rounded-xl border border-indigo-400/30 bg-indigo-500/10 p-4">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-indigo-500/20 text-lg text-indigo-300">
                                    02
                                </div>

                                <div class="flex-1">
                                    <p class="text-sm font-semibold text-white">
                                        Klasifikasi dan Ekstraksi oleh AI
                                    </p>
                                    <p class="mt-1 text-xs text-slate-400">
                                        Identifikasi dokumen dan ekstrak informasi
                                    </p>
                                </div>

                                <span class="text-xs font-medium text-indigo-300">
                                    AI
                                </span>
                            </div>

                            <div class="ml-9 h-5 border-l border-dashed border-slate-600"></div>

                            {{-- Step 3 --}}
                            <div class="flex items-center gap-4 rounded-xl border border-white/10 bg-white/5 p-4">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-amber-500/20 text-lg text-amber-300">
                                    03
                                </div>

                                <div class="flex-1">
                                    <p class="text-sm font-semibold text-white">
                                        Pemeriksaan dan Validasi oleh Pengguna
                                    </p>
                                    <p class="mt-1 text-xs text-slate-400">
                                        Periksa dan perbaiki informasi hasil ekstraksi
                                    </p>
                                </div>

                                <span class="text-xs font-medium text-amber-300">
                                    Pemeriksaan
                                </span>
                            </div>

                            <div class="ml-9 h-5 border-l border-dashed border-slate-600"></div>

                            {{-- Step 4 --}}
                            <div class="flex items-center gap-4 rounded-xl border border-emerald-400/30 bg-emerald-500/10 p-4">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-emerald-500/20 text-lg text-emerald-300">
                                    04
                                </div>

                                <div class="flex-1">
                                    <p class="text-sm font-semibold text-white">
                                        Persetujuan oleh Manager
                                    </p>
                                    <p class="mt-1 text-xs text-slate-400">
                                        Pemeriksaan and finalize document records
                                    </p>
                                </div>

                                <span class="text-xs font-medium text-emerald-300">
                                    Akhir
                                </span>
                            </div>

                        </div>
                    </div>

                    <p class="mt-4 text-center text-xs text-slate-500">
                        Ilustrasi alur pengelolaan dokumen pada MDIS
                    </p>

                </div>

            </div>
        </section>


        {{-- Features Section --}}
        <section id="features" class="py-24">

            <div class="mx-auto max-w-7xl px-6">

                <div class="mx-auto max-w-2xl text-center">
                    <span class="text-sm font-semibold uppercase tracking-widest text-indigo-600">
                        Fitur Utama
                    </span>

                    <h2 class="mt-4 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                        Intelligent Manufaktur Management
                    </h2>

                    <p class="mt-5 leading-7 text-slate-600">
                        MDIS menggabungkan pengelolaan dokumen, pemrosesan berbantuan AI,
                        serta proses pemeriksaan yang terstruktur
                        dalam satu aplikasi yang terintegrasi.
                    </p>
                </div>


                <div class="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">

                    {{-- Feature 1 --}}
                    <div class="rounded-2xl border border-slate-200 bg-white p-7 shadow-sm transition hover:-translate-y-1 hover:shadow-lg">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-xl font-bold text-blue-600">
                            01
                        </div>

                        <h3 class="mt-6 text-lg font-bold text-slate-900">
                            Manufaktur Management
                        </h3>

                        <p class="mt-3 text-sm leading-7 text-slate-600">
                            Unggah, atur, akses, dan kelola dokumen manufaktur
                            berformat PDF melalui satu sistem terpusat.
                        </p>
                    </div>


                    {{-- Feature 2 --}}
                    <div class="rounded-2xl border border-slate-200 bg-white p-7 shadow-sm transition hover:-translate-y-1 hover:shadow-lg">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-xl font-bold text-indigo-600">
                            02
                        </div>

                        <h3 class="mt-6 text-lg font-bold text-slate-900">
                            Klasifikasi dan Ekstraksi oleh AI
                        </h3>

                        <p class="mt-3 text-sm leading-7 text-slate-600">
                            Gunakan pemrosesan berbantuan AI untuk mengklasifikasikan dokumen
                            dan mengekstrak informasi penting menjadi data terstruktur.
                        </p>
                    </div>


                    {{-- Feature 3 --}}
                    <div class="rounded-2xl border border-slate-200 bg-white p-7 shadow-sm transition hover:-translate-y-1 hover:shadow-lg">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-xl font-bold text-amber-600">
                            03
                        </div>

                        <h3 class="mt-6 text-lg font-bold text-slate-900">
                            Validasi Data
                        </h3>

                        <p class="mt-3 text-sm leading-7 text-slate-600">
                            Validasi hasil ekstraksi, identifikasi informasi yang belum lengkap atau
                            tidak konsisten, serta tandai potensi
                            permasalahan data.
                        </p>
                    </div>


                    {{-- Feature 4 --}}
                    <div class="rounded-2xl border border-slate-200 bg-white p-7 shadow-sm transition hover:-translate-y-1 hover:shadow-lg">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-xl font-bold text-emerald-600">
                            04
                        </div>

                        <h3 class="mt-6 text-lg font-bold text-slate-900">
                            Human Pemeriksaan & Correction
                        </h3>

                        <p class="mt-3 text-sm leading-7 text-slate-600">
                            Berikan akses kepada Staff yang berwenang untuk memeriksa
                            informasi hasil ekstraksi, melakukan perbaikan, dan mengirimkan dokumen
                            untuk ditinjau.
                        </p>
                    </div>


                    {{-- Feature 5 --}}
                    <div class="rounded-2xl border border-slate-200 bg-white p-7 shadow-sm transition hover:-translate-y-1 hover:shadow-lg">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-violet-50 text-xl font-bold text-violet-600">
                            05
                        </div>

                        <h3 class="mt-6 text-lg font-bold text-slate-900">
                            Pemeriksaan & Approval Alur Kerja
                        </h3>

                        <p class="mt-3 text-sm leading-7 text-slate-600">
                            Dukung proses peninjauan oleh Manager, persetujuan, penolakan,
                            serta perubahan status dokumen secara terstruktur.
                        </p>
                    </div>


                    {{-- Feature 6 --}}
                    <div class="rounded-2xl border border-slate-200 bg-white p-7 shadow-sm transition hover:-translate-y-1 hover:shadow-lg">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-rose-50 text-xl font-bold text-rose-600">
                            06
                        </div>

                        <h3 class="mt-6 text-lg font-bold text-slate-900">
                            Pelaporan dan Riwayat Aktivitas
                        </h3>

                        <p class="mt-3 text-sm leading-7 text-slate-600">
                            Dukung pemantauan operasional melalui informasi pada dasbor,
                            catatan yang telah diverifikasi, dan riwayat aktivitas
                            sesuai fitur yang tersedia.
                        </p>
                    </div>

                </div>
            </div>
        </section>


        {{-- Alur Kerja Section --}}
        <section class="border-y border-slate-200 bg-white py-24">

            <div class="mx-auto max-w-7xl px-6">

                <div class="mx-auto max-w-2xl text-center">
                    <span class="text-sm font-semibold uppercase tracking-widest text-indigo-600">
                        Cara Kerja
                    </span>

                    <h2 class="mt-4 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                        From Manufaktur to Verified Data
                    </h2>

                    <p class="mt-5 leading-7 text-slate-600">
                        Alur kerja terstruktur yang menggabungkan otomatisasi berbantuan AI
                        dengan pemeriksaan oleh pengguna.
                    </p>
                </div>


                <div class="mt-14 grid gap-8 md:grid-cols-4">

                    <div class="text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-100 text-xl font-bold text-blue-700">
                            01
                        </div>

                        <h3 class="mt-5 font-bold text-slate-900">
                            Unggah
                        </h3>

                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            Staff mengunggah dokumen manufaktur dalam format PDF.
                        </p>
                    </div>


                    <div class="text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-100 text-xl font-bold text-indigo-700">
                            02
                        </div>

                        <h3 class="mt-5 font-bold text-slate-900">
                            Proses
                        </h3>

                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            AI membantu mengklasifikasikan dokumen
                            dan mengekstrak informasi menjadi data terstruktur.
                        </p>
                    </div>


                    <div class="text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-100 text-xl font-bold text-amber-700">
                            03
                        </div>

                        <h3 class="mt-5 font-bold text-slate-900">
                            Verifikasi
                        </h3>

                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            Staff memeriksa, memvalidasi, dan memperbaiki
                            informasi hasil ekstraksi.
                        </p>
                    </div>


                    <div class="text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-100 text-xl font-bold text-emerald-700">
                            04
                        </div>

                        <h3 class="mt-5 font-bold text-slate-900">
                            Setujui
                        </h3>

                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            Manager meninjau dan menyetujui atau menolak
                            dokumen yang diajukan.
                        </p>
                    </div>

                </div>
            </div>
        </section>


        {{-- User Roles Section --}}
        <section class="py-24">

            <div class="mx-auto max-w-7xl px-6">

                <div class="mx-auto max-w-2xl text-center">
                    <span class="text-sm font-semibold uppercase tracking-widest text-indigo-600">
                        Pengelolaan Hak Akses
                    </span>

                    <h2 class="mt-4 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                        Dirancang untuk Berbagai Tanggung Jawab
                    </h2>

                    <p class="mt-5 leading-7 text-slate-600">
                        Hak akses berdasarkan peran membantu membagi tanggung jawab
                        dalam proses pengelolaan dan pemeriksaan dokumen.
                    </p>
                </div>


                <div class="mt-12 grid gap-6 md:grid-cols-3">

                    <div class="rounded-2xl border border-slate-200 bg-white p-7">
                        <span class="text-sm font-semibold text-indigo-600">
                            ROLE 01
                        </span>

                        <h3 class="mt-3 text-xl font-bold text-slate-900">
                            Administrator
                        </h3>

                        <p class="mt-3 text-sm leading-7 text-slate-600">
                            Mengelola administrasi sistem, hak akses pengguna,
                            konfigurasi, serta kebutuhan administratif lainnya.
                        </p>
                    </div>


                    <div class="rounded-2xl border border-slate-200 bg-white p-7">
                        <span class="text-sm font-semibold text-blue-600">
                            ROLE 02
                        </span>

                        <h3 class="mt-3 text-xl font-bold text-slate-900">
                            Staff
                        </h3>

                        <p class="mt-3 text-sm leading-7 text-slate-600">
                            Mengelola dokumen yang menjadi tanggung jawabnya, memproses berkas,
                            memeriksa data hasil ekstraksi, melakukan perbaikan,
                            and submits documents untuk ditinjau.
                        </p>
                    </div>


                    <div class="rounded-2xl border border-slate-200 bg-white p-7">
                        <span class="text-sm font-semibold text-emerald-600">
                            ROLE 03
                        </span>

                        <h3 class="mt-3 text-xl font-bold text-slate-900">
                            Manager
                        </h3>

                        <p class="mt-3 text-sm leading-7 text-slate-600">
                            Pemeriksaans submitted documents and performs
                            persetujuan atau penolakan berdasarkan hasil pemeriksaan.
                        </p>
                    </div>

                </div>
            </div>
        </section>


        {{-- CTA Section --}}
        <section class="bg-indigo-700 py-20">

            <div class="mx-auto max-w-4xl px-6 text-center">

                <h2 class="text-3xl font-bold tracking-tight text-white sm:text-4xl">
                    Jelajahi MDIS
                </h2>

                <p class="mx-auto mt-5 max-w-2xl leading-7 text-indigo-100">
                    Pelajari bagaimana pemrosesan dokumen berbantuan AI,
                    pemeriksaan oleh pengguna, dan alur kerja berdasarkan hak akses
                    terintegrasi dalam MDIS.
                </p>

                <div class="mt-9">
                    @auth
                        <a
                            href="{{ url('/dashboard') }}"
                            class="inline-flex items-center rounded-xl bg-white px-7 py-3.5 text-sm font-semibold text-indigo-700 shadow-lg transition hover:bg-indigo-50"
                        >
                            Open Dasbor
                            <span class="ml-2">&rarr;</span>
                        </a>
                    @else
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex items-center rounded-xl bg-white px-7 py-3.5 text-sm font-semibold text-indigo-700 shadow-lg transition hover:bg-indigo-50"
                        >
                            Coba Demo
                            <span class="ml-2">&rarr;</span>
                        </a>
                    @endauth
                </div>

            </div>
        </section>

    </main>


    {{-- Footer --}}
    <footer class="border-t border-slate-200 bg-white">

        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-6 py-8 text-center sm:flex-row sm:text-left">

            <div>
                <p class="font-bold text-slate-900">
                    MDIS
                </p>

                <p class="mt-1 text-xs text-slate-500">
                    Manufacturing Sistem Intelijen Dokumen
                </p>
            </div>

            <p class="text-xs text-slate-500">
                Proyek Portofolio &middot; Dikembangkan dengan Laravel
            </p>

        </div>

    </footer>

</body>
</html>
