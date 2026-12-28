{{-- The homepage's opening (public/js/home-intro.js), for its <head>. Plays at most once in 6 hours per browser, at the
     top of the page, and never for people who ask their device for less motion. Without JavaScript, or if the script
     can't load or hasn't started within 4 seconds, the page is shown without it. --}}
@if ($intro = \App\Support\PublicUrl::file('js/home-intro.js'))
        <style>
            /* vatSys's typeface, cut down to the characters its tags use */
            @font-face { font-family: "Terminus Intro"; font-weight: 700; font-display: block; src: url("{{ \App\Support\PublicUrl::file('fonts/terminus-intro.ttf') }}") format("truetype"); }
            .intro-canvas { position: fixed; top: 0; left: 0; z-index: 9000; width: 100%; height: 100%; pointer-events: none; }
            .intro:not(.intro-landing), .intro:not(.intro-landing) body { background: #060A13; }
            .intro body { pointer-events: none; }
            .intro body > :not([id="oz-flash"]) { opacity: 0; }
            .intro body > .intro-canvas, .intro.intro-landing body > .hero { opacity: 1; }
            .intro .hero-mark, .intro .brand, .intro .nav-links, .intro .nav > .btn, .intro .pitch > :not(.hero-mark), .intro .chart-box, .intro .rail, .intro #chips { opacity: 0; }

            /* The logo flies to its place, and the page comes in round them from the top down */
            .intro-landing .brand, .intro-landing .nav-links, .intro-landing .nav > .btn { animation: intro-in .6s .45s ease-out forwards; }
            .intro-landing .chart-box, .intro-landing #chips { animation: intro-in .9s .5s ease-out forwards; }
            .intro-landing .pitch > :not(.hero-mark) { animation: intro-rise .65s .75s cubic-bezier(.2, .7, .2, 1) forwards; }
            .intro-landing .pitch > p:not(.hero-mark) { animation-delay: .87s; }
            .intro-landing .pitch > .cta:not(.hero-mark) { animation-delay: .99s; }
            .intro-landing .rail, .intro-landing body > :not(.hero, .intro-canvas, [id="oz-flash"]) { animation: intro-in .7s 1.1s ease-out forwards; }
            .intro.intro-landed .hero-mark { opacity: 1; }
            .intro.intro-landed body { pointer-events: auto; }
            @keyframes intro-in { from { opacity: 0; } to { opacity: 1; } }
            @keyframes intro-rise { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
        </style>
        <script>
            (function (root) {
                try {
                    if (!window.requestAnimationFrame || matchMedia('(prefers-reduced-motion: reduce)').matches || location.hash) return;
                    var now = Date.now(), since = now - Number(localStorage.getItem('ozserver_intro'));
                    if (since >= 0 && since < 6 * 60 * 60 * 1000) return;
                    localStorage.setItem('ozserver_intro', now);
                } catch (e) { return; }
                root.classList.add('intro');
                setTimeout(function () { if (!window.introStarted) root.classList.remove('intro'); }, 4000);
            })(document.documentElement);
        </script>
        <script src="{{ $intro }}" defer onerror="document.documentElement.classList.remove('intro')"></script>
@endif
