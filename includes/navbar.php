
<header class="fixed top-0 z-50 w-full border-b border-white/10 bg-[#090b0d] text-white shadow-lg">

    <nav class="mx-auto flex h-20 max-w-7xl items-center justify-between px-5 sm:px-8">

        <!-- LOGO -->
        <a href="./index.php"
           class="text-2xl font-extrabold tracking-tight">
            re<span class="text-[#F5C542]">Claim</span>.
        </a>


        <!-- DESKTOP MENU -->
        <div class="hidden items-center gap-10 md:flex">

            <!-- BERANDA -->
            <a href="./index.php"
               class="text-sm font-semibold text-white transition hover:text-[#F5C542]">
                Beranda
            </a>


            <!-- CATALOG DROPDOWN -->
            <details class="group relative">

                <summary class="flex cursor-pointer list-none items-center gap-2 text-sm font-semibold text-white transition hover:text-[#F5C542] [&::-webkit-details-marker]:hidden">

                    Catalog

                    <svg class="h-4 w-4 transition duration-200 group-open:rotate-180"
                         fill="none"
                         stroke="currentColor"
                         viewBox="0 0 24 24">

                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              stroke-width="2"
                              d="m6 9 6 6 6-6"/>

                    </svg>

                </summary>


                <!-- DROPDOWN CONTENT -->
                <div class="absolute left-0 top-full z-50 mt-4 w-60 rounded-xl border border-gray-700 bg-[#151719] p-2 shadow-xl">

                    <p class="px-3 py-2 text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Kategori Barang
                    </p>

                    <a href="./screen/catalog/catalog-screen.php?category=furniture"
                       class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm text-gray-300 transition hover:bg-white/10 hover:text-[#F5C542]">
                        <span>🪑</span>
                        Furniture
                    </a>

                    <a href="./screen/catalog/catalog-screen.php?category=elektronik"
                       class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm text-gray-300 transition hover:bg-white/10 hover:text-[#F5C542]">
                        <span>💻</span>
                        Elektronik
                    </a>

                    <a href="./screen/catalog/catalog-screen.php?category=peralatan"
                       class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm text-gray-300 transition hover:bg-white/10 hover:text-[#F5C542]">
                        <span>🛠️</span>
                        Peralatan
                    </a>

                    <a href="./screen/catalog/catalog-screen.php?category=lainnya"
                       class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm text-gray-300 transition hover:bg-white/10 hover:text-[#F5C542]">
                        <span>📦</span>
                        Lainnya
                    </a>

                    <div class="my-2 border-t border-gray-700"></div>

                    <a href="./screen/catalog/catalog-screen.php"
                       class="block rounded-lg px-3 py-3 text-sm font-semibold text-[#F5C542] transition hover:bg-white/10">
                        Lihat Semua Barang →
                    </a>

                </div>

            </details>


            <!-- BARANG KU -->
            <a href="./screen/catalog/catalog-screen.php?filter=mine"
               class="text-sm font-semibold text-white transition hover:text-[#F5C542]">
                Barang Ku
            </a>

        </div>


        <!-- ACCOUNT AVATAR -->
        <a href="./screen/account/account-screen.php"
           aria-label="Account"
           class="flex h-11 w-11 items-center justify-center rounded-full border border-white/20 bg-white/10 transition hover:border-[#F5C542] hover:bg-[#F5C542] hover:text-[#090b0d]">

            <svg class="h-5 w-5"
                 fill="none"
                 stroke="currentColor"
                 viewBox="0 0 24 24">

                <path stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="1.8"
                      d="M20 21a8 8 0 0 0-16 0m8-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z"/>

            </svg>

        </a>


        <!-- MOBILE MENU -->
        <details class="group relative md:hidden">

            <summary class="flex h-11 w-11 cursor-pointer list-none items-center justify-center rounded-xl border border-white/20 bg-white/10 [&::-webkit-details-marker]:hidden">

                <svg class="h-6 w-6 group-open:hidden"
                     fill="none"
                     stroke="currentColor"
                     viewBox="0 0 24 24">

                    <path stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="2"
                          d="M4 7h16M4 12h16M4 17h16"/>

                </svg>

                <svg class="hidden h-6 w-6 group-open:block"
                     fill="none"
                     stroke="currentColor"
                     viewBox="0 0 24 24">

                    <path stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="2"
                          d="m6 6 12 12M18 6 6 18"/>

                </svg>

            </summary>


            <!-- MOBILE DROPDOWN -->
            <div class="absolute right-0 top-full mt-4 w-64 rounded-xl border border-gray-700 bg-[#151719] p-3 shadow-xl">

                <a href="./index.php"
                   class="block rounded-lg px-4 py-3 text-sm font-semibold text-white hover:bg-white/10">
                    Beranda
                </a>


                <details class="group">

                    <summary class="flex cursor-pointer list-none items-center justify-between rounded-lg px-4 py-3 text-sm font-semibold text-white hover:bg-white/10 [&::-webkit-details-marker]:hidden">

                        Catalog

                        <svg class="h-4 w-4 transition group-open:rotate-180"
                             fill="none"
                             stroke="currentColor"
                             viewBox="0 0 24 24">

                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  stroke-width="2"
                                  d="m6 9 6 6 6-6"/>

                        </svg>

                    </summary>


                    <div class="ml-3 border-l border-gray-700 pl-3">

                        <a href="./screen/catalog/catalog-screen.php?category=furniture"
                           class="block rounded-lg px-3 py-2 text-sm text-gray-400 hover:text-[#F5C542]">
                            Furniture
                        </a>

                        <a href="./screen/catalog/catalog-screen.php?category=elektronik"
                           class="block rounded-lg px-3 py-2 text-sm text-gray-400 hover:text-[#F5C542]">
                            Elektronik
                        </a>

                        <a href="./screen/catalog/catalog-screen.php?category=peralatan"
                           class="block rounded-lg px-3 py-2 text-sm text-gray-400 hover:text-[#F5C542]">
                            Peralatan
                        </a>

                        <a href="./screen/catalog/catalog-screen.php?category=lainnya"
                           class="block rounded-lg px-3 py-2 text-sm text-gray-400 hover:text-[#F5C542]">
                            Lainnya
                        </a>

                    </div>

                </details>


                <a href="./screen/catalog/catalog-screen.php?filter=mine"
                   class="block rounded-lg px-4 py-3 text-sm font-semibold text-white hover:bg-white/10">
                    Barang Ku
                </a>


                <div class="my-2 border-t border-gray-700"></div>


                <a href="./screen/account/account-screen.php"
                   class="block rounded-lg px-4 py-3 text-sm font-semibold text-[#F5C542] hover:bg-white/10">
                    Account
                </a>

            </div>

        </details>

    </nav>

</header>