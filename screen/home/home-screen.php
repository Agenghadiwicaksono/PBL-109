
<?php

require_once __DIR__ . '/../../includes/products.php';

$products = catalog_products();

?>


<!-- =================================
     HERO SECTION
================================= -->

<section class="relative isolate overflow-hidden bg-gradient-to-br from-[#075d65] via-[#0b7880] to-[#07545e]">

    <!-- BACKGROUND DECORATION -->
    <div class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">

        <div class="absolute -right-32 -top-32 h-[450px] w-[450px] rounded-full border border-white/10"></div>

        <div class="absolute -right-20 -top-20 h-[350px] w-[350px] rounded-full border border-white/10"></div>

        <div class="absolute -bottom-40 left-1/3 h-96 w-96 rounded-full bg-[#F5C542]/10 blur-3xl"></div>

        <div class="absolute left-0 top-0 h-full w-1/2 bg-gradient-to-r from-black/10 to-transparent"></div>

    </div>


    <!-- HERO CONTENT -->
    <div class="mx-auto grid min-h-[620px] max-w-7xl items-center gap-12 px-6 pb-16 pt-32 sm:px-8 lg:grid-cols-2 lg:gap-16 lg:py-24">

        <!-- LEFT CONTENT -->
        <div class="relative z-10">

            <!-- WELCOME BADGE -->
            <div class="mb-7 inline-flex items-center gap-3 rounded-full border border-white/20 bg-white/10 px-4 py-2 backdrop-blur-sm">

                <span class="h-2.5 w-2.5 rounded-full bg-[#F5C542]"></span>

                <span class="text-sm font-medium text-white/90">
                    Selamat Datang di reClaim
                </span>

            </div>


            <!-- TITLE -->
            <h1 class="text-6xl font-black leading-[1.05] tracking-tight text-white sm:text-7xl lg:text-8xl">

                reClaim<span class="text-[#F5C542]">.</span>

            </h1>


            <!-- DESCRIPTION -->
            <p class="mt-7 max-w-lg text-base leading-8 text-white/80 sm:text-lg">

                Share atau klaim barang bekas anda.

            </p>


            <!-- BUTTONS -->
            <div class="mt-9 flex flex-wrap gap-4">

                <a
                    href="#produk"
                    class="group inline-flex items-center gap-3 rounded-xl bg-[#F5C542] px-7 py-4 text-sm font-bold text-[#075d65] shadow-lg transition duration-300 hover:-translate-y-1 hover:bg-yellow-300"
                >

                    Search Now

                    <svg
                        class="h-4 w-4 transition-transform group-hover:translate-x-1"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >

                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M5 12h14m-6-6 6 6-6 6"
                        />

                    </svg>

                </a>


                <a
                    href="<?= htmlspecialchars(url('index.php?intent=share')) ?>"
                    class="inline-flex items-center gap-3 rounded-xl border border-white/40 bg-white/5 px-7 py-4 text-sm font-bold text-white transition duration-300 hover:-translate-y-1 hover:bg-white hover:text-[#075d65]"
                >

                    <svg
                        class="h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >

                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 5v14m-7-7h14"
                        />

                    </svg>

                    Share Now

                </a>

            </div>


            <!-- SMALL INFORMATION -->
            <div class="mt-12 flex flex-wrap items-center gap-8 border-t border-white/15 pt-7">

                <div>
                    <p class="text-xs text-white/50">
                        Platform
                    </p>

                    <p class="mt-1 text-sm font-bold text-white">
                        reClaim Polibatam
                    </p>
                </div>

                <div class="h-9 w-px bg-white/20"></div>

                <div>
                    <p class="text-xs text-white/50">
                        Our Purpose
                    </p>

                    <p class="mt-1 text-sm font-bold text-white">
                        Sustainable Campus
                    </p>
                </div>

            </div>

        </div>


        <!-- RIGHT CONTENT / IMAGE -->
        <div class="relative mx-auto w-full max-w-xl lg:max-w-none">

            <!-- IMAGE BACKGROUND -->
            <div class="absolute inset-10 rounded-full bg-[#F5C542]/15 blur-3xl"></div>

            <!-- IMAGE CONTAINER -->
            <div class="relative rounded-[2rem] border border-white/15 bg-white/10 p-5 shadow-2xl backdrop-blur-sm sm:p-8">

                <!-- TOP LABEL -->
                <div class="mb-3 flex items-center justify-between">
                    
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-white/50">
                            reClaim Community
                        </p>

                        <p class="mt-1 text-sm font-bold text-white">
                            Give Items a Second Life
                        </p>
                    </div>

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#F5C542] text-[#075d65]">

                        <svg
                            class="h-6 w-6"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >

                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M20 7h-9m9 0-3-3m3 3-3 3M4 17h9m-9 0 3 3m-3-3 3-3"
                            />

                        </svg>

                    </div>

                </div>


                <!-- MAIN ILLUSTRATION -->
                <div class="flex min-h-[280px] items-center justify-center sm:min-h-[340px]">

                    <img
                        src="<?= htmlspecialchars(url('src/img/rafiki.png')) ?>"
                        alt="Ilustrasi reClaim"
                        class="relative z-10 max-h-[380px] w-full object-contain drop-shadow-2xl transition duration-500 hover:scale-105"
                    >

                </div>


                <!-- BOTTOM LABEL -->
                <div class="flex items-center justify-between border-t border-white/15 pt-5">

                    <div>
                        <p class="text-xs text-white/50">
                            Reuse. Share. Reclaim.
                        </p>

                        <p class="mt-1 text-sm font-bold text-white">
                            A Better Sustainable Future
                        </p>
                    </div>

                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-[#F5C542]/20 text-[#F5C542]">

                        <svg
                            class="h-5 w-5"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >

                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M5 12h14m-6-6 6 6-6 6"
                            />

                        </svg>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- =================================
     TENTANG RECLAIM
================================= -->

<section id="tentang" class="bg-white px-5 py-20 sm:px-8">

    <div class="mx-auto max-w-7xl">

        <!-- HEADING -->

        <div class="mb-10 flex items-center gap-3">

            <div class="h-1 w-10 rounded-full bg-[#0b7b83]"></div>

            <h2 class="text-2xl font-bold text-slate-900">
                Tentang reClaim
            </h2>

        </div>


        <!-- INFORMATION CARDS -->

        <div class="grid gap-6 md:grid-cols-3">


            <!-- CARD 1 -->

            <div class="rounded-2xl border border-slate-100 bg-slate-50 p-7 transition duration-300 hover:-translate-y-1 hover:shadow-lg">

                <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-teal-100 text-2xl text-teal-700">
                    ♧
                </div>

                <h3 class="mb-4 text-lg font-bold text-slate-900">
                    Apa itu <span class="text-[#0b7b83]">reClaim?</span>
                </h3>

                <p class="text-sm leading-7 text-slate-600">
                    reClaim adalah e-catalogue berbasis web yang menghubungkan pemilik dan pencari barang layak pakai di Polibatam, terutama barang berukuran besar, demi mendukung kampus yang berkelanjutan.
                </p>

            </div>


            <!-- CARD 2 -->

            <div class="rounded-2xl border border-slate-100 bg-slate-50 p-7 transition duration-300 hover:-translate-y-1 hover:shadow-lg">

                <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-teal-100 text-2xl text-teal-700">
                    ⚡
                </div>

                <h3 class="mb-4 text-lg font-bold text-slate-900">
                    Panduan
                </h3>

                <p class="text-sm leading-7 text-slate-600">
                    Di web ini user dapat melakukan share barang bekas yg sudah tidak terpakai, atau user bisa mencari barang klaim barang bekas yg di butuhkan di dalam web reClaim ini.
                </p>

            </div>


            <!-- CARD 3 -->

            <div class="rounded-2xl border border-slate-100 bg-slate-50 p-7 transition duration-300 hover:-translate-y-1 hover:shadow-lg">

                <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-teal-100 text-2xl text-teal-700">
                    ♧
                </div>

                <h3 class="mb-4 text-lg font-bold text-slate-900">
                    Peraturan
                </h3>

                <p class="text-sm leading-7 text-slate-600">
                    Perhatian!! semua barang yang ada di web ini hanya untuk digunakan kembali, bukan untuk diperjualbelikan
                </p>

            </div>

        </div>

    </div>

</section>



<!-- =================================
     KATEGORI
================================= -->

<section id="kategori" class="bg-slate-50 px-5 py-16 sm:px-8">

    <div class="mx-auto max-w-7xl">

        <div class="mb-10 text-center">

            <h2 class="text-2xl font-bold text-slate-900">
                Cari berdasarkan Kategori
            </h2>

        </div>


        <div class="grid grid-cols-2 gap-4 sm:grid-cols-5">

            <a href="<?= htmlspecialchars(url('screen/catalog/catalog-screen.php')) ?>"
               class="flex min-h-20 items-center justify-center rounded-xl bg-[#0b7b83] text-sm font-bold text-white shadow-sm transition hover:bg-[#075d65]">
                Semua
            </a>

            <a href="<?= htmlspecialchars(url('screen/catalog/catalog-screen.php')) ?>?category=furniture"
               class="flex min-h-20 flex-col items-center justify-center gap-1 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 transition hover:border-[#0b7b83] hover:bg-teal-50">
                <span class="text-xl">🪑</span>
                Furniture
            </a>

            <a href="<?= htmlspecialchars(url('screen/catalog/catalog-screen.php')) ?>?category=elektronik"
               class="flex min-h-20 flex-col items-center justify-center gap-1 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 transition hover:border-[#0b7b83] hover:bg-teal-50">
                <span class="text-xl">💻</span>
                Elektronik
            </a>

            <a href="<?= htmlspecialchars(url('screen/catalog/catalog-screen.php')) ?>?category=peralatan"
               class="flex min-h-20 flex-col items-center justify-center gap-1 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 transition hover:border-[#0b7b83] hover:bg-teal-50">
                <span class="text-xl">🛠️</span>
                Peralatan
            </a>

            <a href="<?= htmlspecialchars(url('screen/catalog/catalog-screen.php')) ?>?category=lainnya"
               class="flex min-h-20 flex-col items-center justify-center gap-1 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 transition hover:border-[#0b7b83] hover:bg-teal-50">
                <span class="text-xl">📦</span>
                Lainnya
            </a>

        </div>

    </div>

</section>



<!-- =================================
     PRODUCT LISTING
================================= -->

<section id="produk" class="bg-white px-5 py-16 sm:px-8">

    <div class="mx-auto max-w-7xl">

        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">

            <?php foreach ($products as $product): ?>

                <article class="group relative overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl">


                    <!-- FAVORITE -->

                    <button
                        type="button"
                        aria-label="Tambahkan ke favorit"
                        aria-pressed="false"
                        class="absolute right-4 top-4 z-10 flex h-9 w-9 items-center justify-center rounded-full bg-white text-slate-600 shadow-sm transition hover:bg-rose-50 hover:text-rose-500"
                    >

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            class="h-5 w-5"
                        >

                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M20.8 8.8c0 4.2-8.8 10-8.8 10s-8.8-5.8-8.8-10A4.8 4.8 0 0 1 12 6.5a4.8 4.8 0 0 1 8.8 2.3Z"
                            />

                        </svg>

                    </button>


                    <!-- PRODUCT IMAGE -->

                    <a href="<?= htmlspecialchars(url('screen/catalog/catalog-screen.php?id=' . $product['id'])) ?>"
                       class="flex h-56 items-center justify-center overflow-hidden bg-slate-50 p-5">

                        <img
                            src="<?= htmlspecialchars(asset('public/assets/images/meja-kayu-jati.svg')) ?>"
                            alt="<?= htmlspecialchars($product['name']) ?>"
                            loading="lazy"
                            class="h-full w-full object-contain transition duration-300 group-hover:scale-105"
                        >

                    </a>


                    <!-- PRODUCT INFO -->

                    <div class="px-5 pb-5 pt-4 text-center">

                        <h3 class="min-h-11 text-sm font-bold text-slate-900">
                            <?= htmlspecialchars($product['name']) ?>
                        </h3>

                        <a
                            href="<?= htmlspecialchars(url('index.php?intent=claim&id=' . $product['id'])) ?>"
                            class="mt-4 flex min-h-10 w-full items-center justify-center rounded-lg bg-[#075d65] px-4 text-xs font-bold text-white transition hover:bg-[#0b7b83]"
                        >
                            Claim Now
                        </a>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    </div>

</section>