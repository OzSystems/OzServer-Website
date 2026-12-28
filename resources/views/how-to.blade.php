<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>How to use OzServer | OzServer</title>
        @include('partials.icons')
        <meta name="description" content="A controller's guide to the OzServer vatSys plugin: claiming and handing over sectors, requests, handoffs, departures, the VSCS, disconnects and the Arrival List.">
        @include('partials.fonts')
        <style>
            /* The guide, in the homepage's own terms: the night band across the top, then a plain
               document on the page colour with the section list beside it. */
            :root {
                --night: #060A13;
                --ice: #EEF2FB;
                --ice-dim: #9AA6C2;
                --plugin: #5B8CFF;

                --bg: #F7F8FA;
                --fg: #0A0F1C;
                --text: #2A3246;
                --muted: #5A6377;
                --rule: #DCE0E8;
                --tint: #ECEFF4;
                --accent: #2450E6;
                --warn: #B4610A;
                --warn-tint: #FBF1E2;

                --incoming: rgb(255, 235, 0);    /* RequestedSectorOverlay colours */
                --outgoing: rgb(144, 238, 144);
                --releasing: rgb(255, 120, 110);

                --sans: "Geist", ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
                --mono: "Geist Mono", ui-monospace, "Cascadia Mono", Consolas, monospace;
                --topbar: 64px;
                --measure: 1180px;
            }
            @media (prefers-color-scheme: dark) {
                :root { --bg: #0A0E18; --fg: #EEF2FB; --text: #C9D1E3; --muted: #96A1BA; --rule: #1E273A; --tint: #131B2C; --accent: #86A6FF; --warn: #E6BE7C; --warn-tint: #1E1A12; color-scheme: dark; }
            }

            * { box-sizing: border-box; }
            html { scroll-behavior: smooth; scroll-padding-top: calc(var(--topbar) + 20px); }
            body { margin: 0; min-height: 100vh; background: var(--bg); color: var(--text); font: 400 16px/1.6 var(--sans); -webkit-font-smoothing: antialiased; }
            a { color: inherit; }
            :focus-visible { outline: 2px solid var(--plugin); outline-offset: 3px; border-radius: 4px; }
            .wrap { max-width: var(--measure); margin: 0 auto; padding-left: max(24px, env(safe-area-inset-left, 0px)); padding-right: max(24px, env(safe-area-inset-right, 0px)); }

            /* ---------- the night band: site header and the guide's title ---------- */
            .oz-topbar { position: sticky; top: 0; z-index: 10; background: var(--night); color: var(--ice); border-bottom: 1px solid rgba(150, 172, 225, .16); }
            .oz-topbar .wrap { display: flex; align-items: center; gap: 28px; height: var(--topbar); }
            .oz-brand { display: inline-flex; align-items: center; gap: 10px; font: 600 18px/1 var(--sans); letter-spacing: -.01em; text-decoration: none; white-space: nowrap; }
            .oz-brand svg { width: 24px; height: 24px; }
            .oz-links { display: flex; gap: 28px; margin-left: auto; font-size: 15px; }
            .oz-links a { color: var(--ice-dim); text-decoration: none; transition: color .15s; }
            .oz-links a:hover, .oz-links a[aria-current] { color: var(--ice); }
            .oz-btn { display: inline-flex; align-items: center; height: 38px; padding: 0 16px; border-radius: 10px; background: var(--ice); color: #070B14; font: 500 14.5px/1 var(--sans); text-decoration: none; white-space: nowrap; }

            .oz-intro { background: var(--night); color: var(--ice); }
            .oz-intro .wrap { padding-block: clamp(44px, 6vw, 76px); }
            .oz-intro h1 { margin: 0; font-size: clamp(34px, 4.4vw, 56px); line-height: 1.02; letter-spacing: -.035em; font-weight: 600; text-wrap: balance; }
            .oz-intro p { margin: 18px 0 0; color: #C3CBDD; font-size: 18px; line-height: 1.5; max-width: 38em; }

            /* ---------- layout: section list + document ---------- */
            .oz-layout { display: grid; grid-template-columns: 232px minmax(0, 1fr); gap: clamp(32px, 5vw, 72px); align-items: start; padding-block: 40px 0; }
            .oz-side { position: sticky; top: calc(var(--topbar) + 24px); max-height: calc(100vh - var(--topbar) - 48px); overflow-y: auto; scrollbar-width: thin; font-size: 14.5px; }
            .oz-side summary { display: none; }
            .oz-side h4 { margin: 22px 0 6px; font-size: 13px; font-weight: 500; color: var(--fg); }
            .oz-side h4:first-of-type { margin-top: 0; }
            .oz-side ul { list-style: none; margin: 0; padding: 0; }
            .oz-side a { display: block; padding: 4px 0; color: var(--muted); text-decoration: none; transition: color .15s; }
            .oz-side a:hover { color: var(--fg); }
            .oz-side a.active { color: var(--accent); font-weight: 500; }

            .oz-content { min-width: 0; max-width: 780px; }
            .oz-doc { padding-block: 44px; border-top: 1px solid var(--rule); }
            .oz-doc:first-child { border-top: 0; padding-top: 0; }
            /* The section list already says which group a section is in. */
            .oz-doc > .oz-kicker { display: none; }
            .oz-doc h2 { margin: 0; font-size: 30px; line-height: 1.1; letter-spacing: -.025em; font-weight: 600; color: var(--fg); text-wrap: balance; }
            .oz-doc h3 { margin: 30px 0 0; font-size: 18.5px; letter-spacing: -.012em; font-weight: 600; color: var(--fg); }
            .oz-doc p { margin: 12px 0 0; }
            .oz-doc ul, .oz-doc ol { margin: 12px 0 0; padding-left: 22px; }
            .oz-doc li { margin-top: 6px; }
            .oz-doc b, .oz-doc strong { color: var(--fg); font-weight: 600; }
            .oz-doc a { color: var(--accent); text-underline-offset: 3px; }
            .oz-doc code { font: 500 .86em/1 var(--mono); background: var(--tint); padding: 2px 6px; border-radius: 5px; color: var(--fg); overflow-wrap: anywhere; }

            /* A vatSys control or menu entry, written the way it reads on screen. */
            .ui { font: 500 .84em/1.5 var(--mono); color: var(--fg); background: var(--tint); box-shadow: inset 0 0 0 1px var(--rule); border-radius: 5px; padding: 1px 6px; white-space: nowrap; }
            .oz-doc a.ui { color: var(--accent); }

            .oz-table { width: 100%; margin-top: 16px; border-collapse: collapse; font-size: 15px; }
            .oz-table th, .oz-table td { text-align: left; vertical-align: top; padding: 11px 16px 11px 0; border-top: 1px solid var(--rule); }
            .oz-table th { color: var(--muted); font-weight: 500; font-size: 13.5px; border-top: 0; padding-top: 0; }
            .oz-table td:first-child { color: var(--fg); width: 40%; }

            .oz-note { margin-top: 18px; padding: 14px 18px; border-radius: 10px; background: var(--tint); color: var(--text); }
            .oz-note.warn { background: var(--warn-tint); }
            .oz-note.warn b:first-child { color: var(--warn); }

            .oz-swatch { display: inline-block; width: 11px; height: 11px; border-radius: 3px; vertical-align: -1px; margin-right: 6px; box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .35); }

            /* ---------- screenshots: the plugin's own windows, on the scope at night ---------- */
            .oz-shot { margin: 22px 0 0; }
            .oz-shot button { all: unset; cursor: zoom-in; display: grid; place-items: center; box-sizing: border-box; width: 100%; padding: clamp(16px, 4vw, 36px); border-radius: 14px; background: var(--night); box-shadow: inset 0 0 0 1px rgba(150, 172, 225, .14); }
            .oz-shot button:focus-visible { outline: 2px solid var(--plugin); outline-offset: 3px; }
            .oz-shot img { display: block; max-width: 100%; height: auto; box-shadow: 0 18px 50px rgba(0, 0, 0, .55); }
            .oz-shot figcaption { margin-top: 10px; font-size: 14px; color: var(--muted); }
            .oz-shot.pending .oz-shot-slot { display: flex; flex-direction: column; justify-content: center; gap: 4px; min-height: 140px; padding: 16px 18px; border: 1px dashed var(--rule); border-radius: 14px; color: var(--muted); font-size: 14px; }
            .oz-shot.pending .oz-shot-slot code { align-self: flex-start; }
            .oz-zoom { border: 0; padding: 0; background: transparent; max-width: 96vw; max-height: 94vh; }
            .oz-zoom::backdrop { background: rgba(6, 10, 19, .88); }
            .oz-zoom img { display: block; max-width: 96vw; max-height: 94vh; cursor: zoom-out; }

            footer { margin-top: 56px; border-top: 1px solid var(--rule); padding-block: 34px; font-size: 14px; color: var(--muted); }
            footer .wrap { display: flex; flex-wrap: wrap; gap: 10px 28px; align-items: center; }
            .foot-brand { display: inline-flex; align-items: center; gap: 9px; color: var(--fg); }
            .foot-brand svg { width: 18px; height: 18px; flex: none; }
            footer a { text-decoration: none; }
            footer a:hover { color: var(--fg); }

            /* Narrow windows, including vatSys's own browser at its default size: the section list
               folds into a "Jump to a section" list above the document. */
            @media (max-width: 900px) {
                .oz-links { display: none; }
                .oz-topbar .oz-btn { margin-left: auto; }
                .oz-layout { grid-template-columns: minmax(0, 1fr); gap: 28px; padding-block: 24px 0; }
                .oz-side { position: static; max-height: none; padding: 14px 18px; border-radius: 12px; background: var(--tint); }
                .oz-side summary { display: block; cursor: pointer; font-weight: 500; color: var(--fg); }
                .oz-side details[open] summary { margin-bottom: 14px; }
                .oz-side ul { columns: 2 180px; }
                .oz-doc h2 { font-size: 26px; }
            }
            @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
        </style>
    </head>
    <body>
        @include('partials.flash')
        @php
            // Where the public folder sits in the site's URLs: '' when it is the web root, as on a
            // development machine, and '/public' on a host that serves the project folder itself,
            // as ozserver.org does. Worked out from the web server's document root rather than
            // configured, so a screenshot shows wherever the site is put.
            $publicUrl = \App\Support\PublicUrl::prefix();

            // Only someone running the site on their own machine is shown what is still missing.
            $host = request()->getHost();
            $onDevMachine = ! app()->environment('production')
                && (in_array($host, ['localhost', '127.0.0.1', '[::1]'], true) || str_ends_with($host, '.test') || str_ends_with($host, '.localhost'));

            // A screenshot from public/images/how-to/. One not yet added shows, on a development
            // machine, as a slot saying what belongs there; anywhere else it is simply left out.
            $shot = function (string $file, string $caption) use ($publicUrl, $onDevMachine) {
                $relative = 'images/how-to/'.$file;
                $absolute = public_path($relative);
                if (is_file($absolute)) {
                    $src = $publicUrl.'/'.$relative.'?v='.filemtime($absolute);
                    return '<figure class="oz-shot"><button type="button" data-zoom="'.e($src).'" aria-label="Enlarge screenshot">'
                        .'<img src="'.e($src).'" alt="'.e($caption).'" loading="lazy"></button>'
                        .'<figcaption>'.e($caption).'</figcaption></figure>';
                }
                if (! $onDevMachine) {
                    return '';
                }
                return '<figure class="oz-shot pending"><div class="oz-shot-slot"><b>Screenshot to add</b>'
                    .'<span>'.e($caption).'</span><code>public/'.e($relative).'</code></div></figure>';
            };
        @endphp

        <header class="oz-topbar">
            <div class="wrap">
                <a href="/" class="oz-brand">@include('partials.mark')OzServer</a>
                <nav class="oz-links" aria-label="Main">
                    <a href="/live-map">Live map</a>
                    <a href="/records">Records</a>
                    <a href="/how-to" aria-current="page">How-to Guide</a>
                    @auth
                        @include('partials.account-menu')
                    @else
                        <a href="/auth/sso/login">Log in</a>
                    @endauth
                </nav>
                <a href="/#install" class="oz-btn">Install</a>
            </div>
        </header>

        <section class="oz-intro">
            <div class="wrap">
                <h1>How to use OzServer</h1>
                <p>Everything you need to control with the OzServer plugin for vatSys: how to take airspace and hand it over, where your handoffs and departures go, and what happens when someone disconnects.</p>
            </div>
        </section>

        <div class="oz-layout wrap">
            <nav class="oz-side" aria-label="Guide sections">
                <details id="oz-side-details" open>
                    <summary>Jump to a section</summary>
                    <h4>Getting started</h4>
                    <ul>
                        <li><a href="#what-is-ozserver">What OzServer does</a></li>
                        <li><a href="#installing">Installing</a></li>
                        <li><a href="#menus">Where to find it</a></li>
                        <li><a href="#logging-on">Logging on</a></li>
                    </ul>
                    <h4>Sectors</h4>
                    <ul>
                        <li><a href="#transmitting">Claiming by transmitting</a></li>
                        <li><a href="#sectors-window">The Sectors window</a></li>
                        <li><a href="#requesting">Asking for a sector</a></li>
                        <li><a href="#answering">Answering a request</a></li>
                        <li><a href="#releasing">Releasing sectors</a></li>
                        <li><a href="#extending">What you can extend onto</a></li>
                    </ul>
                    <h4>VSCS</h4>
                    <ul>
                        <li><a href="#tma-lines">Approach and departure lines</a></li>
                        <li><a href="#extended-lines">Calling an extended sector</a></li>
                    </ul>
                    <h4>Traffic</h4>
                    <ul>
                        <li><a href="#tags">Aircraft and tags</a></li>
                        <li><a href="#handoff-window">The Handoff window</a></li>
                        <li><a href="#departures">Departures</a></li>
                        <li><a href="#tas">The TAS alert</a></li>
                        <li><a href="#arrival-list">Arrival List</a></li>
                        <li><a href="#atis">ATIS</a></li>
                    </ul>
                    <h4>Other controllers</h4>
                    <ul>
                        <li><a href="#no-plugin">Controllers without OzServer</a></li>
                        <li><a href="#disconnects">Disconnects and reconnects</a></li>
                        <li><a href="#roles">Observers, FMP and relief</a></li>
                        <li><a href="#sweatbox">SweatBox</a></li>
                    </ul>
                    <h4>Help</h4>
                    <ul>
                        <li><a href="#website">On this website</a></li>
                        <li><a href="#updates">Updates</a></li>
                        <li><a href="#announcements">Announcements</a></li>
                        <li><a href="#disabling">Turning OzServer off</a></li>
                        <li><a href="#troubleshooting">Troubleshooting</a></li>
                    </ul>
                </details>
            </nav>

            <main class="oz-content">
                <!-- ================= Getting started ================= -->
                <section id="what-is-ozserver" class="oz-doc">
                    <p class="oz-kicker">Getting started</p>
                    <h2>What OzServer does</h2>
                    <p>OzServer gives every controller the same picture of <b>who owns which sector</b>. Exactly one controller owns a sector at a time, and everyone's vatSys agrees on who that is.</p>
                    <ul>
                        <li><b>Taking airspace</b> works the way you already control: log on, or transmit on a VSCS line.</li>
                        <li><b>Airspace someone else holds</b> is asked for with a request. Nothing changes hands until the controller working it accepts.</li>
                        <li><b>Enroute aircraft go with the airspace.</b> When an enroute sector changes hands, the aircraft its old owner was working inside it go to the new owner automatically.</li>
                        <li><b>Handoffs go to whoever has the sector</b>, even when they're extending onto it.</li>
                    </ul>
                    <p>You don't need to do anything to stay in sync. This guide covers version 0.5.5 of the plugin.</p>
                </section>

                <section id="installing" class="oz-doc">
                    <p class="oz-kicker">Getting started</p>
                    <h2>Installing</h2>
                    <p>You need vatSys with an Australian or Pacific profile. Install OzServer once per profile, in one place only.</p>
                    <h3>With the vatSys Launcher (recommended)</h3>
                    <ol>
                        <li>Close vatSys.</li>
                        <li>In the vatSys Launcher, open <b>Plugins</b>, choose <code>OzSystems/OzServer-Plugin</code>, pick your profile (not <b>All</b>) and press <b>Install</b>.</li>
                        <li>Start vatSys.</li>
                    </ol>
                    <p>If you installed OzServer by hand before, delete that copy first.</p>
                    <h3>By hand</h3>
                    <ol>
                        <li>Download <code>OzServerPlugin-v&lt;version&gt;.zip</code> from the <a href="https://github.com/OzSystems/OzServer-Plugin/releases/latest" class="ui">latest release</a>.</li>
                        <li>Unzip it into <code>Documents\vatSys Files\Profiles\&lt;your profile&gt;\Plugins\OzServer-Plugin\</code>.</li>
                        <li>Restart vatSys.</li>
                    </ol>
                    <div class="oz-note">If Windows has blocked the download, right-click the zip, choose <b>Properties</b> and tick <b>Unblock</b> before unzipping it.</div>
                    <p>There's nothing to configure, and you only install it once. After that it <a href="#updates">updates itself</a>.</p>
                </section>

                <section id="menus" class="oz-doc">
                    <p class="oz-kicker">Getting started</p>
                    <h2>Where to find it</h2>
                    <p>OzServer adds these entries to vatSys's menus:</p>
                    <table class="oz-table">
                        <thead><tr><th>Menu</th><th>What it does</th></tr></thead>
                        <tbody>
                            <tr><td><span class="ui">Settings</span> &rarr; <span class="ui">Sectors</span></td><td>Opens the OzServer <a href="#sectors-window">Sectors window</a>, in place of vatSys's own. With Eurocat UI installed, its <b>Airspace</b> button opens it too.</td></tr>
                            <tr><td><span class="ui">Info</span> &rarr; <span class="ui">OzServer How-To</span></td><td>Opens this guide inside vatSys.</td></tr>
                            <tr><td><span class="ui">Tools</span> &rarr; <span class="ui">Disable OzServer</span></td><td>Switches OzServer off for the rest of the session. See <a href="#disabling">Turning OzServer off</a>.</td></tr>
                            <tr><td><span class="ui">Tools</span> &rarr; <span class="ui">SELCAL Debug</span></td><td>Shows how a SELCAL code is checked and which tones will be sent. vatSys's own SELCAL window also accepts SELCAL32 codes while OzServer is running.</td></tr>
                        </tbody>
                    </table>
                    {!! $shot('menu-settings.png', 'Sectors in the Settings menu, where vatSys\'s own Sectors entry was.') !!}
                    {!! $shot('menu-info.png', 'OzServer How-To at the end of the Info menu.') !!}
                </section>

                <section id="logging-on" class="oz-doc">
                    <p class="oz-kicker">Getting started</p>
                    <h2>Logging on</h2>
                    <p>Connect as you normally would. When you log on as a position, its sectors become yours.</p>
                    <h3>If someone is covering your position</h3>
                    <p>A window lists the sectors they have and asks if you want them:</p>
                    {!! $shot('own-position-prompt.png', 'Logging on to Benalla while Gundagai is covering it.') !!}
                    <ul>
                        <li><span class="ui">Request Sectors</span> asks for all of them at once. Pressing <b>Transmit</b> on any of them does the same. They move to you once the other controller accepts.</li>
                        <li><span class="ui">No</span> leaves them where they are. To be asked again, press <b>Transmit</b> on your own position's line.</li>
                    </ul>
                    <p>The window stays open until you answer it.</p>
                    <p>If the controller covering you <b>isn't using OzServer</b>, your position is yours straight away. Coordinate the handover with them by voice or text.</p>
                    <div class="oz-note">Once you hold your own position, changing its VSCS line never releases it.</div>
                </section>

                <!-- ================= Sectors ================= -->
                <section id="transmitting" class="oz-doc">
                    <p class="oz-kicker">Sectors</p>
                    <h2>Claiming by transmitting</h2>
                    <p>The quickest way to extend is the VSCS panel. Press <b>Transmit</b> on a sector's line:</p>
                    <ul>
                        <li>A <b>sub-sector's</b> line (for example <code>SNO</code>) claims only that sector.</li>
                        <li>A <b>primary's</b> line (for example <code>WOL</code>) claims it and its whole group.</li>
                    </ul>
                    <p>If nobody holds the airspace, it's yours straight away. If someone does, you're asked whether to send them a request. See <a href="#requesting">Asking for a sector</a>.</p>
                    <h3>Letting go</h3>
                    <ul>
                        <li><b>Idle</b> releases the sector for everyone else.</li>
                        <li><b>Receive</b> keeps it. You're still listening, so the airspace and its aircraft stay yours.</li>
                        <li>A sub-sector stays yours while you hold the sector above it, even with its own line on Idle. To give it away, drop it in the <a href="#sectors-window">Sectors window</a>.</li>
                    </ul>
                    <h3>Lines that change by themselves</h3>
                    <ul>
                        <li>When you gain another enroute position, its line is added and put on Transmit. An enroute controller isn't put on Transmit on approach lines, or the other way round.</li>
                        <li>Lines for enroute sub-sectors you now work on their primary's frequency are removed, unless you're transmitting on them or someone else holds them.</li>
                    </ul>
                </section>

                <section id="sectors-window" class="oz-doc">
                    <p class="oz-kicker">Sectors</p>
                    <h2>The Sectors window</h2>
                    <p>Open it from <span class="ui">Settings</span> &rarr; <span class="ui">Sectors</span>. It shows what you own, what you're about to change, and the rest of the airspace. The title bar shows your OzServer version and the network you're on.</p>
                    {!! $shot('sectors-window.png', 'Benalla\'s sectors on the left, planned changes in the middle, and the sectors nobody holds on the right.') !!}
                    <table class="oz-table">
                        <thead><tr><th>Part of the window</th><th>Shows</th></tr></thead>
                        <tbody>
                            <tr><td><span class="ui">Owned</span></td><td>Your sectors, with sub-sectors listed under their primary.</td></tr>
                            <tr><td><span class="ui">Planned Changes</span></td><td>Your requests, other controllers' requests to you, and sectors you're about to drop.</td></tr>
                            <tr><td><span class="ui">Available</span></td><td>Sectors nobody holds.</td></tr>
                            <tr><td><span class="ui">Controlled</span></td><td>Sectors other controllers hold, with who has them.</td></tr>
                        </tbody>
                    </table>
                    <p>Sectors are grouped under <b>Flow</b>, <b>Centre</b>, <b>Approach</b>, <b>Tower</b> and <b>Other</b>. Click a row with a <code>&gt;</code> beside it to open it. Hover over a name that's cut off to read all of it.</p>
                    {!! $shot('sectors-window-controlled.png', 'Controlled: Mungo has Yarrowee, Oxley and Griffith. Huon is worked without the plugin.') !!}
                    <h3>Making a change</h3>
                    <ol>
                        <li>Select a sector in <span class="ui">Available</span> or <span class="ui">Controlled</span> to add it, or in <span class="ui">Owned</span> to drop it.</li>
                        <li>Press the arrow button in the middle. The change appears under <span class="ui">Planned Changes</span> in yellow. Nothing has been sent yet.</li>
                        <li>Press <span class="ui">Apply Changes</span>. Free sectors are claimed, dropped sectors are released, and anything someone else holds is sent to them as a request. <span class="ui">Cancel</span> throws the planned changes away.</li>
                    </ol>
                    {!! $shot('planned-changes.png', 'Ready to apply: ask Mungo for Yarrowee, and drop Eildon Weir.') !!}
                    <h3>The colours on your scope</h3>
                    <p>While the window is open, the airspace under each heading is shaded on your scope in its colour:</p>
                    <table class="oz-table">
                        <thead><tr><th>Heading</th><th>Means</th></tr></thead>
                        <tbody>
                            <tr><td><i class="oz-swatch" style="background:var(--outgoing)"></i><span class="ui">Request Sector Jurisdiction</span></td><td>Sectors you're asking for, or about to ask for. Light green.</td></tr>
                            <tr><td><i class="oz-swatch" style="background:var(--incoming)"></i><span class="ui">Release Sector Jurisdiction</span></td><td>Sectors other controllers are asking you for. Yellow.</td></tr>
                            <tr><td><i class="oz-swatch" style="background:var(--releasing)"></i><span class="ui">Drop Sectors</span></td><td>Sectors you'll give up when you press <span class="ui">Apply Changes</span>. Red.</td></tr>
                        </tbody>
                    </table>
                </section>

                <section id="requesting" class="oz-doc">
                    <p class="oz-kicker">Sectors</p>
                    <h2>Asking for a sector</h2>
                    <p>When you transmit on airspace someone else holds, you're shown who has it and asked whether to send a request.</p>
                    {!! $shot('request-prompt.png', 'Pressing Transmit on Yarrowee while Mungo holds it.') !!}
                    <ul>
                        <li><span class="ui">Accept</span> sends them a request.</li>
                        <li><span class="ui">Reject</span> sends nothing. Any part of the airspace that was free is yours either way.</li>
                    </ul>
                    <p>Your line stays on Transmit whichever you choose. In the Sectors window, a sector you add from <span class="ui">Controlled</span> is requested when you press <span class="ui">Apply Changes</span>.</p>
                    <p>Your request waits under <span class="ui">Request Sector Jurisdiction</span> until they answer, and you're told if they reject it. To withdraw it, select it and press <span class="ui">Cancel Request</span>.</p>
                    <div class="oz-note">OzServer never sends a request without you agreeing to it first.</div>
                </section>

                <section id="answering" class="oz-doc">
                    <p class="oz-kicker">Sectors</p>
                    <h2>Answering a request</h2>
                    <p>When another controller asks for your airspace:</p>
                    <ul>
                        <li>a tone plays in your headset;</li>
                        <li>the <span class="ui">Settings</span> menu flashes, and <span class="ui">Sectors</span> shows a count;</li>
                        <li>the Sectors window opens with the request selected, and the airspace is shaded <i class="oz-swatch" style="background:var(--incoming)"></i>yellow on your scope.</li>
                    </ul>
                    {!! $shot('incoming-request.png', 'ML-ELW_CTR asking Benalla for Eildon Weir.') !!}
                    <p>Press <span class="ui">Accept</span> to hand the airspace over, or <span class="ui">Reject</span> to keep it. To answer several requests at once, select the <span class="ui">Release Sector Jurisdiction</span> heading first.</p>
                    <p>There's no hurry. If you close the window, the count stays in the menu until you answer:</p>
                    {!! $shot('menu-settings-request.png', 'One request waiting.') !!}
                    <div class="oz-note">Accepting hands over an enroute sector <b>and the aircraft you're working inside it</b>. Coordinate anything that needs saying first. Aircraft in an approach sector stay with you until you hand each one off.</div>
                </section>

                <section id="releasing" class="oz-doc">
                    <p class="oz-kicker">Sectors</p>
                    <h2>Releasing sectors</h2>
                    <p>To give up airspace you no longer want, either:</p>
                    <ul>
                        <li>switch its VSCS line to <b>Idle</b>, or</li>
                        <li>in the Sectors window, select it under <span class="ui">Owned</span>, press the arrow button, then <span class="ui">Apply Changes</span>.</li>
                    </ul>
                    <p>The sector is then free for another controller to take.</p>
                    <div class="oz-note warn">Releasing airspace doesn't hand its aircraft to anyone. Hand them off before you release it, as usual.</div>
                </section>

                <section id="extending" class="oz-doc">
                    <p class="oz-kicker">Sectors</p>
                    <h2>What you can extend onto</h2>
                    <p>OzServer doesn't limit how many enroute sectors you extend onto. VATPAC's own rules on extending still apply.</p>
                    <p><b>HF and VHF can't be mixed.</b> They can't be cross-coupled, so a VHF position can't open an HF sector such as Brisbane Radio, or the other way round. You're told if you try, and nothing is added. HF sectors are released in the Sectors window, not from the VSCS.</p>
                </section>

                <!-- ================= VSCS ================= -->
                <section id="tma-lines" class="oz-doc">
                    <p class="oz-kicker">VSCS</p>
                    <h2>Approach and departure lines</h2>
                    <p>Log on to an approach or departure position and the rest of that TMA's lines are added to your VSCS under your own. They start idle, so nothing is claimed.</p>
                    {!! $shot('vscs-tma-lines.png', 'Logged on as ML_DEP: 118.9 is on Transmit, with Melbourne\'s other lines added below it.') !!}
                    <p>Press <b>Transmit</b> on one to take that sector, or to ask for it if someone else has it.</p>
                    <div class="oz-note">vatSys has room for eight lines, so Sydney's leave out <code>SY-D_APP</code> and <code>SY-DE_APP</code>.</div>
                </section>

                <section id="extended-lines" class="oz-doc">
                    <p class="oz-kicker">VSCS</p>
                    <h2>Calling an extended sector</h2>
                    <p>When an enroute controller is extending, each sector they have gets its own hotline and coldline on the <span class="ui">Coord</span> page, with who has it underneath in brackets. You don't need to remember who is covering what.</p>
                    {!! $shot('vscs-extended.png', 'Gundagai is extending onto Benalla, Mungo and Huon. Any button marked (GUN) calls Gundagai.') !!}
                    <ul>
                        <li>Pressing one calls the controller who has the sector. Only the button you pressed lights up.</li>
                        <li>When they call you, their own position's button lights up.</li>
                    </ul>
                    <div class="oz-note">These buttons are on vatSys's own VSCS only. If you use the VSCS Extension, show the default VSCS window from it to see them.</div>
                </section>

                <!-- ================= Traffic ================= -->
                <section id="tags" class="oz-doc">
                    <p class="oz-kicker">Traffic</p>
                    <h2>Aircraft and tags</h2>
                    <h3>When a sector changes hands</h3>
                    <ul>
                        <li><b>Enroute sectors:</b> the aircraft the old owner was working inside it arrive under the new owner's jurisdiction, without flashing. Their cleared level, scratchpad and label data come too.</li>
                        <li><b>Approach and departure sectors:</b> aircraft stay with the controller who has them until each one is handed off.</li>
                    </ul>
                    <p>While you're planning or requesting an enroute sector, the aircraft that would come with it are drawn as ghost jurisdiction on your scope.</p>
                    <h3>What everyone sees</h3>
                    <p>For aircraft you're tracking, other controllers see your cleared level, scratchpad, global ops, SAR time and off-track deviations, even if they logged on after you set them.</p>
                    <h3>What OzServer does for you</h3>
                    <ul>
                        <li><b>Inbound IFR flights are activated.</b> A flight coming in from uncontrolled airspace is activated within about 150 NM of the first held sector on its route. The pilot hasn't been told their code, so <b>give it to them on first contact</b>. VFR flights, and flights departing inside or below your airspace, are left for you to activate.</li>
                        <li><b>Coupling.</b> If vatSys won't couple an activated flight plan to its radar track, OzServer does.</li>
                        <li><b>Pilots who drop out.</b> If a pilot you're tracking disconnects and is back within 5 minutes, you get the tag back.</li>
                    </ul>
                </section>

                <section id="handoff-window" class="oz-doc">
                    <p class="oz-kicker">Traffic</p>
                    <h2>The Handoff window</h2>
                    <p>OzServer's Handoff window opens wherever vatSys's would: the strip's controller field, the label menu, the Flight Plan window and the handoff key. Pick the <b>sector</b> the aircraft is going into, and it goes to whoever has it.</p>
                    {!! $shot('handoff-window.png', 'Inverell is next, and Isa is extending onto it. Pressing Enter hands the aircraft to BN-ISA_CTR.') !!}
                    <ul>
                        <li>The next sector on the route is already pressed in. Press <b>Enter</b> to hand off to it.</li>
                        <li>The line at the bottom says where the aircraft will go. Hover over any sector to see who has it.</li>
                        <li>Sectors nobody holds, and your own, are greyed out after the others.</li>
                        <li>A sub-sector worked by the same controller as its primary is greyed out too. Pressing it still hands off to them.</li>
                        <li><span class="ui">Other</span> and <span class="ui">None</span> work as they do in vatSys.</li>
                    </ul>
                    <p>The other controller sees a normal handoff and accepts it as usual.</p>
                </section>

                <section id="departures" class="oz-doc">
                    <p class="oz-kicker">Traffic</p>
                    <h2>Departures</h2>
                    <p>Before a flight takes off, OzServer works out who its departures controller is. As it gets airborne, the tag goes to them.</p>
                    <ul>
                        <li><b>If that's you,</b> the tag is yours as it takes off. It doesn't flash, and there's nothing to accept.</li>
                        <li><b>If it isn't you,</b> you aren't offered it.</li>
                    </ul>
                    <p>OzServer chooses in this order:</p>
                    <ol>
                        <li>The departure frequency on the flight's <b>OzStrips</b> strip. Change the frequency on the strip and the departure follows it.</li>
                        <li>With no frequency on the strip, the one OzStrips would fill in for that aerodrome.</li>
                        <li>If nobody has that frequency, or only enroute is online, whoever owns the TMA above the aerodrome.</li>
                    </ol>
                    <div class="oz-note">This needs OzStrips installed. Without it, if the aerodrome has no autofill file, or if nobody holds the airspace, departures work as they always have in vatSys. If the departures controller isn't using OzServer, the tag may come to you first and is then handed on.</div>
                </section>

                <section id="tas" class="oz-doc">
                    <p class="oz-kicker">Traffic</p>
                    <h2>The TAS alert</h2>
                    <p><code>TAS</code> in a label, where <code>RAM</code> normally shows, means a flight you're tracking has passed two waypoints more than two minutes early or late. The TAS in its flight plan is probably wrong. Check it with the pilot and correct the flight plan.</p>
                    <ul>
                        <li>It makes no sound. Click it to acknowledge it, and click again to remove it.</li>
                        <li>Legs flown on a direct, on a heading, off route, holding, or more than 4,000 ft from the RFL don't count.</li>
                    </ul>
                </section>

                <section id="arrival-list" class="oz-doc">
                    <p class="oz-kicker">Traffic</p>
                    <h2>Arrival List</h2>
                    <p>Open an Arrival List (for example <code>A:YSSY List</code>) as you always have. It's now shared: every controller sees the same departed flights inbound, in the same order, with their landing time, type and global ops.</p>
                    {!! $shot('arrival-list.png', 'Sydney\'s arrivals. Flights above the blue bar aren\'t in the sequence yet.') !!}
                    <ul>
                        <li><b>Reordering:</b> drag a flight to move it. Drag it below the bar to put it in the sequence, or above to take it out. If the airport's FMP (<code>SY_FMP</code> for YSSY) is online, only they can reorder.</li>
                        <li><b>Badges:</b> how many controllers have the list open (hover to see who), and whether the FMP is online.</li>
                        <li><b>Global ops:</b> click to edit, up to 15 characters. Any controller can.</li>
                        <li><b>Callsign:</b> click it for the aircraft menu.</li>
                    </ul>
                </section>

                <section id="atis" class="oz-doc">
                    <p class="oz-kicker">Traffic</p>
                    <h2>ATIS</h2>
                    <p>There's nothing to do. Your ATIS, whether vatSys's own or one broadcast through ATIS Plugin, is published as it changes and shown on the <a href="/live-map" target="_blank" rel="noopener">live map</a>.</p>
                </section>

                <!-- ================= Other controllers ================= -->
                <section id="no-plugin" class="oz-doc">
                    <p class="oz-kicker">Other controllers</p>
                    <h2>Controllers without OzServer</h2>
                    <p>A controller connected without the plugin still holds their airspace: their position, what their controller info says they cover (for example "Extending MUN, GUN"), and the sectors their frequencies stand for. Those sectors show under <span class="ui">Controlled</span>, marked <b>no plugin</b>.</p>
                    <p>They can't see or answer a request, so <b>coordinate by voice or text</b> and hand off tags yourself.</p>
                    <h3>Giving them their sectors</h3>
                    <p>If one logs on and you have their sectors, a window asks which to give them:</p>
                    {!! $shot('give-sectors.png', 'ML_APP has logged on without OzServer. Everything ticked goes to them.') !!}
                    <ul>
                        <li>Everything starts ticked. Untick any you want to keep, then press <span class="ui">Give Sectors</span>. Your VSCS goes to Receive on the ones you give.</li>
                        <li><span class="ui">Keep All</span> changes nothing.</li>
                    </ul>
                    <h3>Taking a sector from them</h3>
                    <p>Once they've handed a sector to you or logged off, transmit on it or add it in the Sectors window, then choose <span class="ui">Take Sectors</span>.</p>
                    {!! $shot('take-sectors.png', 'Taking Huon from a controller who isn\'t using OzServer.') !!}
                    <div class="oz-note warn">OzServer can't check that they've handed it over, so it's up to you.</div>
                </section>

                <section id="disconnects" class="oz-doc">
                    <p class="oz-kicker">Other controllers</p>
                    <h2>Disconnects and reconnects</h2>
                    <table class="oz-table">
                        <thead><tr><th>What happened</th><th>What happens to the airspace</th></tr></thead>
                        <tbody>
                            <tr><td>You closed vatSys or pressed <b>Disconnect</b></td><td>Your sectors are released straight away. Your tags are left with nobody.</td></tr>
                            <tr><td>vatSys crashed or your connection dropped</td><td>Your sectors are kept for you for <b>5 minutes</b>, unless someone else takes them.</td></tr>
                            <tr><td>You reconnected within 5 minutes</td><td>Your sectors, VSCS lines, tags and traffic come back, except anything someone has taken since.</td></tr>
                            <tr><td>Someone logged on as your position within 2 minutes</td><td>They take over your position and your tags inside it. Sectors you were extending onto aren't included.</td></tr>
                            <tr><td>5 minutes passed</td><td>Your sectors go to whoever covers the position above, or become available. Your tags are left with nobody.</td></tr>
                        </tbody>
                    </table>
                    <h3>Getting your sectors back</h3>
                    <p>If someone has your sectors when you reconnect within 5 minutes, one window lists them all, extensions included. Press <span class="ui">Request Sectors</span>, or <b>Transmit</b> on any of them, and each holder gets a single request to accept.</p>
                    {!! $shot('held-before-prompt.png', 'BN_APP reconnecting after Inverell was given their sectors.') !!}
                    <h3>When someone else's sectors come to you</h3>
                    <p>If a controller goes offline and their sectors pass to you, you're told who left and what you now have. Their aircraft aren't yours yet, so pick them up yourself.</p>
                    {!! $shot('sectors-passed.png', 'BN_APP has gone offline, and their sectors have come to the controller above.') !!}
                    <h3>Covering for a controller who dropped</h3>
                    <p>You can take a dropped controller's airspace while it's being kept for them. Transmit on it or add it, and you're told whose it is and how long it's kept. <span class="ui">Take Sectors</span> takes it now. <span class="ui">Leave</span> gives them the chance to come back.</p>
                    {!! $shot('take-sectors-disconnected.png', 'Gundagai dropped out a minute ago.') !!}
                    <div class="oz-note">A tag left with nobody still shows on everyone's scope, but nobody is given it automatically. Whoever has the airspace picks it up.</div>
                </section>

                <section id="roles" class="oz-doc">
                    <p class="oz-kicker">Other controllers</p>
                    <h2>Observers, FMP and relief</h2>
                    <ul>
                        <li><b>Observers</b> never claim anything. You see the airspace of the controller you're watching.</li>
                        <li><b>FMP positions</b> have the labels of aircraft outside their jurisdiction hidden. FMP can take enroute or TMA airspace only as short relief, by request.</li>
                        <li><b>Relief callsigns</b> count as the position itself. Logging on as <code>ML__APP</code> gives you ML_APP's sectors, and aircraft for ML_APP come to you.</li>
                        <li><b>Instructors</b> (<code>SY_I_APP</code>) aren't given any sectors when they log on, so the trainee keeps theirs. Take or request sectors from the Sectors window if you need them.</li>
                    </ul>
                </section>

                <section id="sweatbox" class="oz-doc">
                    <p class="oz-kicker">Other controllers</p>
                    <h2>SweatBox</h2>
                    <p>On a SweatBox, OzServer handles <b>sector ownership only</b>: claiming, requesting and handing over sectors, the Sectors window and the VSCS. Flight plans, tags, the ATIS and Arrival Lists are vatSys's own.</p>
                    <p>The live network, SweatBox 1 and SweatBox 2 each have their own sectors, so training never touches live airspace.</p>
                </section>

                <!-- ================= Help ================= -->
                <section id="website" class="oz-doc">
                    <p class="oz-kicker">Help</p>
                    <h2>On this website</h2>
                    <ul>
                        <li><a href="/live-map">Live map</a>: who has which sector right now, their traffic, and ATIS. Sectors held on OzServer are blue, and those held without the plugin are light orange.</li>
                        <li><a href="/records">Event records</a>: play back past events and see who controlled which airspace.</li>
                        <li><a href="/my-stats">My stats</a>: your own connections and hours. Log in to see it. Only you can.</li>
                    </ul>
                </section>

                <section id="updates" class="oz-doc">
                    <p class="oz-kicker">Help</p>
                    <h2>Updates</h2>
                    <p>OzServer checks for a new version when vatSys opens, and every 5 minutes after that.</p>
                    <p><b>As vatSys starts,</b> a new version is installed for you. A window says which version you now have, and there's nothing to do.</p>
                    {!! $shot('update-applied-window.png', 'Updated while vatSys was starting.') !!}
                    <p><b>While you're controlling,</b> a new version is downloaded and you're asked whether to restart:</p>
                    {!! $shot('update-window.png', 'A new version came out during the session.') !!}
                    <ul>
                        <li><span class="ui">Yes</span> closes vatSys and opens it again. Your frequencies, sectors and tags come back when you reconnect within 5 minutes.</li>
                        <li><span class="ui">No</span> closes the window. The update applies the next time you start vatSys.</li>
                    </ul>
                </section>

                <section id="announcements" class="oz-doc">
                    <p class="oz-kicker">Help</p>
                    <h2>Announcements</h2>
                    <p>The OzServer team can send a message to your vatSys, for example before a restart or to ask about a problem. It pops up with a sound. If there's a <span class="ui">Reply</span> button, you can answer from there.</p>
                    {!! $shot('developer-message.png', 'An announcement you can reply to.') !!}
                </section>

                <section id="disabling" class="oz-doc">
                    <p class="oz-kicker">Help</p>
                    <h2>Turning OzServer off</h2>
                    <p>If something is going wrong mid-session, <span class="ui">Tools</span> &rarr; <span class="ui">Disable OzServer</span> puts you back on plain vatSys. It asks first:</p>
                    {!! $shot('disable-prompt.png', 'Nothing happens until you press Disable.') !!}
                    <ul>
                        <li>Your sectors are released.</li>
                        <li>OzServer stops changing anything in vatSys.</li>
                        <li>vatSys's own <span class="ui">Sectors...</span>, Handoff and Arrival List windows come back.</li>
                    </ul>
                    <p>It lasts until you restart vatSys.</p>
                    {!! $shot('menu-tools.png', 'Disable OzServer, near the end of the Tools menu.') !!}
                </section>

                <section id="troubleshooting" class="oz-doc">
                    <p class="oz-kicker">Help</p>
                    <h2>Troubleshooting</h2>
                    <table class="oz-table">
                        <thead><tr><th>Problem</th><th>Try</th></tr></thead>
                        <tbody>
                            <tr><td>No OzServer entries in the menus</td><td>Check the plugin is in your profile's <code>Plugins\OzServer-Plugin</code> folder and isn't blocked by Windows. Then restart vatSys.</td></tr>
                            <tr><td>"Installed more than once" in the Errors window</td><td>vatSys found two copies and is using one. Close vatSys, delete the copy the message says is ignored, and restart.</td></tr>
                            <tr><td>Sectors aren't syncing</td><td>Check you're connected to the live network or a SweatBox, and that OzServer hasn't been disabled this session. Look in the Errors window for a connection message.</td></tr>
                            <tr><td>A sector you expected is taken</td><td>Switch to <span class="ui">Controlled</span> in the Sectors window to see who holds it, then send a request.</td></tr>
                            <tr><td>A sector is greyed out in the Handoff window</td><td>Nobody holds it, it's yours, or it's worked under its primary. Hover over it to see which.</td></tr>
                            <tr><td>Extended sectors aren't on the VSCS</td><td>They're on vatSys's own VSCS, on the <span class="ui">Coord</span> page. The VSCS Extension's window doesn't show them.</td></tr>
                            <tr><td>Anything badly wrong mid-session</td><td><span class="ui">Tools</span> &rarr; <span class="ui">Disable OzServer</span>.</td></tr>
                        </tbody>
                    </table>
                    <h3>Reporting a problem</h3>
                    <p>Open an issue on <a href="https://github.com/OzSystems/OzServer-Plugin/issues/new/choose" target="_blank" rel="noopener">GitHub</a> and attach your log. You'll find it at <code>Documents\vatSys Files\ozserver_&lt;date&gt;.txt</code>. If another controller was involved, say what they were holding and doing: most problems involve two controllers.</p>
                </section>
            </main>
        </div>

        <footer>
            <div class="wrap">
                <span class="foot-brand">
                    @include('partials.mark', ['ring' => 'currentColor', 'held' => 'var(--accent)'])
                    OzServer &mdash; &copy; Joshua Micallef | 2026{{ date('Y') > 2026 ? '-'.date('Y') : '' }}
                </span>
                <a href="/">Home</a>
                <a href="/live-map">Live map</a>
                <a href="/records">Records</a>
                <a href="https://github.com/OzSystems/OzServer-Plugin">GitHub</a>
                @include('partials.ozsystems')
            </div>
        </footer>

        <dialog class="oz-zoom" id="oz-zoom"><img alt=""></dialog>

        <script>
            (function () {
                var links = Array.prototype.slice.call(document.querySelectorAll('.oz-side a[href^="#"]'));
                var details = document.getElementById('oz-side-details');
                var narrow = window.matchMedia('(max-width: 900px)');

                // Wide: the side navigation is always open. Narrow: it folds away, and closes again
                // once a section has been picked.
                function fitNavigation() { details.open = !narrow.matches; }
                fitNavigation();
                if (narrow.addEventListener) narrow.addEventListener('change', fitNavigation); else narrow.addListener(fitNavigation);
                links.forEach(function (link) {
                    link.addEventListener('click', function () { if (narrow.matches) details.open = false; });
                });

                // Highlights the section being read: the last one whose heading has scrolled past
                // the top bar.
                var sections = links.map(function (link) { return document.getElementById(link.getAttribute('href').slice(1)); });
                function markActive() {
                    var offset = 100, current = sections[0];
                    sections.forEach(function (section) { if (section && section.getBoundingClientRect().top - offset <= 0) current = section; });
                    if (window.innerHeight + window.scrollY >= document.body.scrollHeight - 4) current = sections[sections.length - 1];
                    links.forEach(function (link, i) { link.classList.toggle('active', sections[i] === current); });
                }
                window.addEventListener('scroll', markActive, { passive: true });
                window.addEventListener('resize', markActive);
                markActive();

                // Screenshots open full size.
                var zoom = document.getElementById('oz-zoom');
                var zoomImg = zoom.querySelector('img');
                document.querySelectorAll('[data-zoom]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        if (typeof zoom.showModal !== 'function') { window.open(button.getAttribute('data-zoom'), '_blank'); return; }
                        zoomImg.src = button.getAttribute('data-zoom');
                        zoomImg.alt = button.querySelector('img').alt;
                        zoom.showModal();
                    });
                });
                zoom.addEventListener('click', function () { zoom.close(); });
            })();
        </script>
    </body>
</html>
