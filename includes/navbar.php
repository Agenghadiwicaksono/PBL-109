<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PBL-109</title>

    <link href="./src/output.css" rel="stylesheet">

    <style>
        html {
            scroll-behavior: smooth;
        }

        body {
            background: #020617;
        }

        /* Glass Navbar */
        .glass-navbar {
            background: rgba(15, 23, 42, 0.88);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
        }

        /* Navigation Link */
        .nav-link {
            position: relative;
            transition: color 0.3s ease;
        }

        .nav-link::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: -7px;
            width: 0;
            height: 2px;
            background: #F5C542;
            transition: width 0.3s ease;
        }

        .nav-link:hover::after {
            width: 100%;
        }

        .nav-link:hover {
            color: #F5C542;
        }

        /* Smooth Dropdown */
        .dropdown-menu {
            display: block;
            visibility: hidden;
            opacity: 0;
            transform: translateY(-12px) scale(0.96);
            transform-origin: top center;
            pointer-events: none;

            transition:
                opacity 0.3s ease,
                transform 0.35s cubic-bezier(0.16, 1, 0.3, 1),
                visibility 0.3s ease;
        }

        .dropdown-menu.show {
            visibility: visible;
            opacity: 1;
            transform: translateY(0) scale(1);
            pointer-events: auto;
        }

        /* Arrow Animation */
        .arrow-icon {
            transition: transform 0.3s ease;
        }

        .dropdown-open .arrow-icon {
            transform: rotate(180deg);
        }

        /* Dropdown Item */
        .menu-item {
            transition:
                background-color 0.25s ease,
                color 0.25s ease,
                transform 0.25s ease;
        }

        .menu-item:hover {
            transform: translateX(5px);
            background: rgba(245, 197, 66, 0.12);
            color: #F5C542;
        }

        /* Profile */
        .profile-ring {
            transition: all 0.3s ease;
        }

        .profile-ring:hover {
            box-shadow: 0 0 0 3px #F5C542;
        }

        /* Mobile Menu Animation */
        .mobile-menu {
            display: grid;
            grid-template-rows: 0fr;
            opacity: 0;
            transition:
                grid-template-rows 0.4s ease,
                opacity 0.3s ease;
        }

        .mobile-menu.show {
            grid-template-rows: 1fr;
            opacity: 1;
        }

        .mobile-menu-inner {
            overflow: hidden;
        }

        /* Mobile Category */
        .mobile-category {
            display: grid;
            grid-template-rows: 0fr;
            opacity: 0;
            transition:
                grid-template-rows 0.35s ease,
                opacity 0.3s ease;
        }

        .mobile-category.show {
            grid-template-rows: 1fr;
            opacity: 1;
        }
    </style>
</head>

<body class="min-h-screen">

    <!-- NAVBAR START -->
    <nav class="glass-navbar fixed top-0 left-0 w-full z-50 border-b border-white/10">

        <div class="max-w-screen-xl mx-auto px-6 py-4 flex items-center justify-between">

            <!-- LOGO -->
            <a href="#" class="flex items-center gap-3 group">

                <img src="https://flowbite.com/docs/images/logo.svg"
                    class="h-9 transition-transform duration-300 group-hover:rotate-12 group-hover:scale-110"
                    alt="Logo">

                <span class="text-xl font-bold text-white tracking-wide">
                    PBL<span class="text-[#F5C542]">-109</span>
                </span>

            </a>

            <!-- DESKTOP NAVIGATION -->
            <div class="hidden md:flex items-center gap-9">

                <a href="#" class="nav-link text-white font-medium">
                    Beranda
                </a>

                <!-- CATEGORY DROPDOWN -->
                <div class="relative">

                    <button id="categoryButton"
                        class="nav-link flex items-center gap-2 text-white font-medium"
                        aria-expanded="false">

                        Kategori

                        <svg class="arrow-icon w-4 h-4"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24">

                            <path stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="m19 9-7 7-7-7"/>

                        </svg>

                    </button>

                    <!-- CATEGORY MENU -->
                    <div id="categoryMenu"
                        class="dropdown-menu absolute top-10 left-0 w-56 bg-slate-900 border border-white/10 rounded-xl shadow-2xl p-2">

                        <a href="#" class="menu-item block p-3 rounded-lg text-gray-300">
                            <span class="font-medium">Dashboard</span>
                            <p class="text-xs text-gray-500 mt-1">
                                Ringkasan aktivitas
                            </p>
                        </a>

                        <a href="#" class="menu-item block p-3 rounded-lg text-gray-300">
                            <span class="font-medium">Barang Elektronik</span>
                            <p class="text-xs text-gray-500 mt-1">
                                Kategori elektronik
                            </p>
                        </a>

                        <a href="#" class="menu-item block p-3 rounded-lg text-gray-300">
                            <span class="font-medium">Barang Lainnya</span>
                            <p class="text-xs text-gray-500 mt-1">
                                Kategori lainnya
                            </p>
                        </a>

                    </div>
                </div>

                <a href="#" class="nav-link text-white font-medium">
                    Favorit
                </a>

                <a href="#" class="nav-link text-white font-medium">
                    Barang Saya
                </a>

                <a href="#" class="nav-link text-white font-medium">
                    Contact
                </a>

            </div>

            <!-- PROFILE -->
            <div class="hidden md:block relative">

                <button id="profileButton"
                    class="profile-ring rounded-full p-1"
                    aria-expanded="false"
                    aria-label="User profile">

                    <img src="https://flowbite.com/docs/images/people/profile-picture-5.jpg"
                        class="w-10 h-10 rounded-full object-cover"
                        alt="Profile">

                </button>

                <!-- PROFILE DROPDOWN -->
                <div id="profileMenu"
                    class="dropdown-menu absolute right-0 top-14 w-52 bg-slate-900 border border-white/10 rounded-xl shadow-2xl p-2">

                    <div class="p-3 border-b border-white/10">

                        <p class="text-white font-semibold">
                            Joseph McFall
                        </p>

                        <p class="text-gray-400 text-xs">
                            name@flowbite.com
                        </p>

                    </div>

                    <a href="#" class="menu-item block p-3 rounded-lg text-gray-300">
                        Profile
                    </a>

                    <a href="#" class="menu-item block p-3 rounded-lg text-gray-300">
                        Settings
                    </a>

                    <a href="#" class="menu-item block p-3 rounded-lg text-red-400">
                        Sign Out
                    </a>

                </div>
            </div>

            <!-- MOBILE HAMBURGER -->
            <button id="mobileButton"
                class="md:hidden text-white p-2"
                aria-label="Toggle navigation"
                aria-expanded="false">

                <div class="space-y-1.5">

                    <span id="line1"
                        class="block w-7 h-0.5 bg-white transition-all duration-300">
                    </span>

                    <span id="line2"
                        class="block w-7 h-0.5 bg-white transition-all duration-300">
                    </span>

                    <span id="line3"
                        class="block w-7 h-0.5 bg-white transition-all duration-300">
                    </span>

                </div>

            </button>

        </div>

        <!-- MOBILE MENU -->
        <div id="mobileMenu" class="mobile-menu md:hidden border-t border-white/10">

            <div class="mobile-menu-inner">

                <div class="px-6 py-5 flex flex-col gap-5">

                    <a href="#" class="text-white hover:text-[#F5C542] transition">
                        Beranda
                    </a>

                    <!-- MOBILE CATEGORY -->
                    <button id="mobileCategoryButton"
                        class="flex justify-between items-center text-white hover:text-[#F5C542]">

                        Kategori

                        <svg id="mobileArrow"
                            class="w-4 h-4 transition-transform duration-300"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24">

                            <path stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="m19 9-7 7-7-7"/>

                        </svg>

                    </button>

                    <div id="mobileCategoryMenu" class="mobile-category">

                        <div class="mobile-menu-inner pl-4 border-l border-[#F5C542] flex flex-col gap-4">

                            <a href="#" class="text-gray-400 hover:text-[#F5C542] transition">
                                Dashboard
                            </a>

                            <a href="#" class="text-gray-400 hover:text-[#F5C542] transition">
                                Barang Elektronik
                            </a>

                            <a href="#" class="text-gray-400 hover:text-[#F5C542] transition">
                                Barang Lainnya
                            </a>

                        </div>

                    </div>

                    <a href="#" class="text-white hover:text-[#F5C542] transition">
                        Favorit
                    </a>

                    <a href="#" class="text-white hover:text-[#F5C542] transition">
                        Barang Saya
                    </a>

                    <a href="#" class="text-white hover:text-[#F5C542] transition">
                        Contact
                    </a>

                    <!-- MOBILE PROFILE -->
                    <div class="border-t border-white/10 pt-4 flex items-center gap-3">

                        <img src="https://flowbite.com/docs/images/people/profile-picture-5.jpg"
                            class="w-9 h-9 rounded-full"
                            alt="Profile">

                        <span class="text-white font-medium">
                            Joseph McFall
                        </span>

                    </div>

                </div>

            </div>

        </div>

    </nav>
    <!-- NAVBAR END -->


    <!-- MAIN CONTENT -->
    <main class="pt-32 px-6 max-w-screen-xl mx-auto">

        <h1 class="text-4xl font-bold text-white">
            Selamat Datang di
            <span class="text-[#F5C542]">PBL-109</span>
        </h1>

        <p class="text-gray-400 mt-4">
            Temukan dan jelajahi berbagai kategori barang.
        </p>

    </main>


    <!-- JAVASCRIPT -->
    <script src="../path/to/flowbite/dist/flowbite.min.js"></script>
    <script>

        // DESKTOP DROPDOWN
        const categoryButton = document.getElementById("categoryButton");
        const categoryMenu = document.getElementById("categoryMenu");

        const profileButton = document.getElementById("profileButton");
        const profileMenu = document.getElementById("profileMenu");


        // CLOSE DROPDOWN
        function closeDropdown(button, menu) {

            menu.classList.remove("show");

            button.classList.remove("dropdown-open");

            button.setAttribute("aria-expanded", "false");

        }


        // TOGGLE DROPDOWN
        function toggleDropdown(button, menu) {

            const isOpen = menu.classList.contains("show");

            closeDropdown(categoryButton, categoryMenu);
            closeDropdown(profileButton, profileMenu);

            if (!isOpen) {

                menu.classList.add("show");

                button.classList.add("dropdown-open");

                button.setAttribute("aria-expanded", "true");

            }

        }


        // CATEGORY CLICK
        categoryButton.addEventListener("click", (event) => {

            event.stopPropagation();

            toggleDropdown(categoryButton, categoryMenu);

        });


        // PROFILE CLICK
        profileButton.addEventListener("click", (event) => {

            event.stopPropagation();

            toggleDropdown(profileButton, profileMenu);

        });


        // CLICK OUTSIDE DROPDOWN
        document.addEventListener("click", (event) => {

            if (
                !categoryButton.contains(event.target) &&
                !categoryMenu.contains(event.target)
            ) {

                closeDropdown(categoryButton, categoryMenu);

            }

            if (
                !profileButton.contains(event.target) &&
                !profileMenu.contains(event.target)
            ) {

                closeDropdown(profileButton, profileMenu);

            }

        });


        // MOBILE NAVBAR
        const mobileButton = document.getElementById("mobileButton");
        const mobileMenu = document.getElementById("mobileMenu");

        mobileButton.addEventListener("click", () => {

            const isOpen = mobileMenu.classList.toggle("show");

            mobileButton.setAttribute("aria-expanded", isOpen);

            // Hamburger Animation
            document.getElementById("line1").classList.toggle(
                "rotate-45", isOpen
            );

            document.getElementById("line1").classList.toggle(
                "translate-y-2", isOpen
            );

            document.getElementById("line2").classList.toggle(
                "opacity-0", isOpen
            );

            document.getElementById("line3").classList.toggle(
                "-rotate-45", isOpen
            );

            document.getElementById("line3").classList.toggle(
                "-translate-y-2", isOpen
            );

        });


        // MOBILE CATEGORY DROPDOWN
        const mobileCategoryButton = document.getElementById(
            "mobileCategoryButton"
        );

        const mobileCategoryMenu = document.getElementById(
            "mobileCategoryMenu"
        );

        mobileCategoryButton.addEventListener("click", () => {

            const isOpen = mobileCategoryMenu.classList.toggle("show");

            document.getElementById("mobileArrow").classList.toggle(
                "rotate-180", isOpen
            );

        });


        // CLOSE MOBILE MENU WHEN LINK CLICKED
        mobileMenu.querySelectorAll("a").forEach((link) => {

            link.addEventListener("click", () => {

                mobileMenu.classList.remove("show");

                mobileButton.setAttribute("aria-expanded", "false");

                document.getElementById("line1").classList.remove(
                    "rotate-45", "translate-y-2"
                );

                document.getElementById("line2").classList.remove(
                    "opacity-0"
                );

                document.getElementById("line3").classList.remove(
                    "-rotate-45", "-translate-y-2"
                );

            });

        });

    </script>

</body>
</html>