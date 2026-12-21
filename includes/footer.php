
<footer class="bg-white px-6 pb-10 pt-16">

    <div class="mx-auto max-w-6xl">

        <div class="flex flex-col items-center justify-between gap-6 md:flex-row">

            <a href="<?= htmlspecialchars(url('index.php')) ?>" 
                    class="flex items-center text-3xl font-bold leading-none tracking-tight text-[#2876b6]" aria-label="reclaim">
                <span aria-hidden="true">re</span>

                <img src="<?= htmlspecialchars(url('src/img/logo-reclaim.png')) ?>" alt="" class="mx-px h-[0.9em] w-auto"
                     onerror="this.replaceWith(document.createTextNode('c'))">

                <span aria-hidden="true">laim</span>
            </a>

            <nav class="flex flex-wrap justify-center gap-x-8 gap-y-2 text-base font-medium text-neutral-500" aria-label="Footer">
                <a href="" class="transition hover:text-neutral-900">Tentang</a>

                <a href="#" class="transition hover:text-neutral-900">Privacy Policy</a>

                <a href="#" class="transition hover:text-neutral-900">Licensing</a>

                <a href="#" class="transition hover:text-neutral-900">Contact</a>

            </nav>
        </div>

        <hr class="mt-10 border-neutral-400">

        <p class="mt-8 text-center text-base font-medium text-neutral-500">
            &copy; <?= date('Y') ?> reClaim&trade;. All Rights Reserved.
        </p>
    </div>
</footer>
