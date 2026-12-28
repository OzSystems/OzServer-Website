// The homepage's opening. The sectors round Melbourne log on a few at a time, the view closes in on the TMA, and the
// airspace there becomes the logo. The 100 nautical mile circle round Melbourne already has the logo's shape: Mungo's side of
// it is the white half, turned 9 degrees, and Benalla and Huon have the rest. An arrival from Sydney is handed to Benalla, given
// the BOOIN 1V arrival for runway 34, flies it, and lands in the middle as the logo's star. The name comes out,
// then the whole logo goes to its place on the page.
//
// Aircraft are drawn as vatSys draws them with the Australia profile: its ADS-B symbol (which is the logo's star), its
// typeface, and its tag: the runway, then the callsign and wake category, then level, trend, cleared level and speed.
//
// Whether it plays is decided by partials/home-intro.blade.php. The page is laid out underneath the whole time and hidden
// only by the class `intro` on <html>: removing that and the canvas leaves the page as it always was.
(() => {
    'use strict';

    const root = document.documentElement;
    if (!root.classList.contains('intro')) return;

    const NIGHT = '#060A13', LAND = '#111A2D', COAST = '#41557F', PAPER = '#EEF2FB', BLUE = '#5B8CFF', PALE = '#9DBBFF';
    const paper = (a) => `rgba(238,242,251,${a})`, blue = (a) => `rgba(91,140,255,${a})`;
    // vatSys's colours for a track's state. Its black and dark blue would not be seen on the night, so those two are lighter
    const MINE = 'rgb(200,255,200)', OFFERED = 'rgb(255,205,105)', ANNOUNCED = '#7FA5FF', OTHER = '#A9B5D0';

    // When things happen, in milliseconds
    const LOGON = 250, APART = 900, ZOOM = LOGON + 3 * APART, ZOOMED = 5500, CLOSE = 4800;
    const OFFER = 4300, ACCEPT = 5200, ASSIGN = 5500, SWEEP = 7200, LANDS = 8300, MORPH = 8650, BUILT = 9700;
    const WORD = 800, HOLD = 500, LANDING = 1150, FLY = BUILT + WORD + HOLD, END = FLY + LANDING;

    const cut = (v, lo = 0, hi = 1) => Math.min(hi, Math.max(lo, v));
    const span = (t, from, length) => cut((t - from) / length);
    const mix = (a, b, k) => a + (b - a) * k;
    const geo = (a, b, k) => a * Math.pow(b / a, k); // a zoom that looks the same speed all the way
    const ease = (k) => (k < .5 ? 4 * k ** 3 : 1 - (2 - 2 * k) ** 3 / 2);
    const out = (k) => 1 - (1 - k) ** 3;
    const RAD = Math.PI / 180, CIRCLE = 2 * Math.PI;

    const canvas = document.createElement('canvas'), c = canvas.getContext('2d');

    // ---------------- the map ----------------
    // Lengths are in the logo's own units: its ring has a radius of 12.6, which is Melbourne's 100 nautical miles.
    // The chart is the page's own (App\Support\ChartViews, 'australia'): 20 of its units to a degree of latitude, and
    // longitude narrowed for 26 south. That is too wide at Melbourne, so it is squeezed on the way in to make a true circle.
    const RING = 12.6, NM = RING / 100, MELBOURNE = [-37.6733, 144.8433], TMA = 30 * NM, TURN = 9 * RAD;
    const SY = 3 * NM, WIDE = SY, TRUE = SY * Math.cos(MELBOURNE[0] * RAD) / Math.cos(26 * RAD);
    const chart = ([lat, lon]) => [(lon - 84) * Math.cos(26 * RAD) * 20, (-3 - lat) * 20];
    const [CX, CY] = chart(MELBOURNE), MIDDLE = [900, 455]; // the middle of Australia

    const drawn = (name) => document.querySelector(`.chart[data-region="australia"] .${name}`)?.getAttribute('d') || '';
    const land = new Path2D(drawn('land')), grid = new Path2D(drawn('graticule')), lines = new Path2D(drawn('sector'));

    // The primary sectors that log on, a group at a time, each joined with the sectors it covers (at the end of this file).
    // The view starts to close in with the fourth group
    const ORDER = [['BLA'], ['MUN', 'HUO'], ['GUN', 'SNO'], ['MNN', 'ARL'], ['TBD']];
    const primaries = PRIMARIES().map((p) => ({ ...p, area: new Path2D(p.fill), rim: new Path2D(p.edge), at: LOGON + ORDER.findIndex((group) => group.includes(p.n)) * APART }));
    const primary = Object.fromEntries(primaries.map((p) => [p.n, p]));

    // From the chart to the screen, `at` its middle, sx and sy its units, turned by `turn`, and drawn round (0, 0)
    const camera = (at, sx, sy, turn) => {
        const cos = Math.cos(turn), sin = Math.sin(turn);
        return {
            to: ([x, y]) => { const a = (x - at[0]) * sx, b = (y - at[1]) * sy; return [a * cos - b * sin, a * sin + b * cos]; },
            paint: (inside) => { c.save(); c.rotate(turn); c.scale(sx, sy); c.translate(-at[0], -at[1]); c.lineJoin = 'round'; inside(1 / sy); c.restore(); },
        };
    };

    // ---------------- the traffic ----------------
    const PORTS = {
        SY: [-33.946, 151.177], BN: [-27.384, 153.117], AD: [-34.945, 138.531], PH: [-31.94, 115.967], CS: [-16.886, 145.755], DN: [-12.415, 130.877], HB: [-42.836, 147.51],
        TL: [-19.253, 146.765], AA: [-37.008, 174.785], SG: [1.36, 103.99], DP: [-8.748, 115.167], ML: MELBOURNE, MI: [-34.229, 142.086], PD: [-20.378, 118.626],
    };
    // Speeds are in nautical miles a second. dir is where the tag sits, in vatSys's steps of 22.5 degrees clockwise from east.
    // level is [now, cleared]; `during` is when it climbs or descends between them
    const flight = (from, to, start, speed, callsign, dir, level, gs, during) => {
        const a = chart(PORTS[from]), b = chart(PORTS[to]);
        return { a, b, start, dir, level, during, callsign, gs, rate: speed / 1000 / (3 * Math.hypot(b[0] - a[0], b[1] - a[1])) };
    };
    const traffic = [
        flight('SY', 'BN', .15, 16), flight('BN', 'SY', .3, 16), flight('SY', 'PH', .2, 16), flight('PH', 'SY', .5, 16), flight('CS', 'BN', .35, 16), flight('DN', 'BN', .25, 16), flight('SY', 'DN', .3, 16), flight('SG', 'SY', .5, 16),
        flight('ML', 'SG', .3, 16), flight('DP', 'PH', .3, 16), flight('AA', 'SY', .55, 16), flight('PH', 'PD', .2, 16), flight('TL', 'BN', .4, 16),
        flight('PH', 'ML', .75, 16, 'QFA776', 6, [370, 370], 45),
        flight('AD', 'ML', .26, 15, 'JST775', 10, [290, 130], 41, [4300, 9500]),
        flight('ML', 'HB', .04, 12, 'VOZ1318', 2, [170, 220], 39, [4600, 7000]),
        flight('ML', 'MI', .04, 12, 'QLK76D', 10, [140, 180], 29, [4600, 6600]),
        flight('ML', 'BN', .005, 12, 'JST566', 12, [150, 210], 38, [4600, 7200]),
    ];
    const where = (f, t) => { const k = f.start + t * f.rate; return k < 0 || k > 1 ? null : [mix(f.a[0], f.b[0], k), mix(f.a[1], f.b[1], k)]; };
    // The level line's first two items, changing a few times a second as it does on a scope
    const level = ([from, to], during, t) => {
        const now = during ? Math.round(mix(from, to, span(Math.floor(t / 160) * 160, during[0], during[1] - during[0]))) : from;
        return { level: String(now).padStart(3, '0'), way: now < to ? 'r' : now > to ? '\u00AC' : '>', cleared: String(to).padStart(3, '0') };
    };

    // The arrival's way in from Sydney: BOOIN 1V (BOOIN, ATPER, MAITE, IGPON, MOSVO, EGEKA, SHEED), then round onto a short
    // final for runway 34. Corners are rounded off, and `left` is how many nautical miles each point has to run
    const way = (() => {
        let points = [
            PORTS.SY, [-37.45061, 145.638], [-37.54658, 145.45497], [-37.64725, 145.26186], [-37.67047, 145.21731], [-37.72525, 145.11186], [-37.72789, 145.01964], [-37.73081, 144.91467],
            [-37.7125, 144.846], [-37.68578, 144.841], MELBOURNE,
        ].map(chart);
        for (let i = 0; i < 3; i++) {
            const cornered = points;
            points = [cornered[0]];
            for (let j = 1; j < cornered.length; j++) for (const k of [.25, .75]) points.push([0, 1].map((n) => mix(cornered[j - 1][n], cornered[j][n], k)));
            points.push(cornered.at(-1));
        }
        let left = 0;
        return points.reverse().map((p, i, all) => {
            if (i > 0) left += Math.hypot((p[0] - all[i - 1][0]) * TRUE, (p[1] - all[i - 1][1]) * SY) / NM;
            return { p, left };
        });
    })();
    const toRun = (t) => 220 * Math.pow(1 - span(t, 0, LANDS), 1.17);
    const arrival = (t) => {
        const left = toRun(t), i = Math.max(1, way.findIndex((w) => w.left >= left)), a = way[i - 1], b = way[i], k = (left - a.left) / (b.left - a.left);
        return [mix(a.p[0], b.p[0], k), mix(a.p[1], b.p[1], k)];
    };
    // A steady descent to the airport's 400 feet: cleared to 9,000, then for a visual approach, which vatSys shows as VSA
    const descent = (t) => {
        const left = toRun(Math.floor(t / 120) * 120), now = t >= LANDS ? 4 : Math.min(350, Math.floor(4 + left * 3.1));
        return { level: String(now).padStart(3, '0'), way: t >= LANDS ? '>' : '\u00AC', cleared: now > 100 ? '090' : 'VSA', gs: Math.round(Math.min(46, 14 + left * .5)) };
    };

    const STAR = new Path2D('M0-4C0-4 12-12 4 0C4 0 12 12 0 4C0 4-12 12-4 0C-4 0-12-12 0-4Z');
    const symbol = (x, y, scale, colour, fill = 0) => {
        c.save();
        c.translate(x, y);
        c.scale(scale, scale);
        c.lineWidth = 1.6 / Math.max(1, scale * .7);
        c.strokeStyle = c.fillStyle = colour;
        c.stroke(STAR);
        c.globalAlpha *= fill;
        if (fill > 0) c.fill(STAR);
        c.restore();
    };
    const trail = (points, colour, r, a) => points.forEach(([x, y], i) => {
        c.save();
        c.globalAlpha *= a * (1 - i / (points.length + 1));
        c.fillStyle = colour;
        c.beginPath();
        c.arc(x, y, r, 0, 7);
        c.fill();
        c.restore();
    });
    const write = (text, x, y, size, colour, align = 'left') => {
        c.font = `700 ${size}px "Terminus Intro", "Geist Mono", monospace`;
        c.textAlign = align;
        c.textBaseline = 'middle';
        c.fillStyle = colour;
        c.fillText(text, x, y);
    };
    const label = (x, y, { callsign, runway, gs, dir }, { level, way, cleared }, size, colour) => {
        const a = dir * 22.5 * RAD, ex = x + 40 * Math.cos(a), ey = y + 40 * Math.sin(a), west = dir > 4 && dir < 12, left = west ? ex - 5.5 * size : ex + 1;
        c.lineWidth = 1;
        c.strokeStyle = colour;
        c.beginPath();
        c.moveTo(x, y);
        c.lineTo(ex, ey);
        c.stroke();
        if (runway) write(runway, left, ey - size, size, colour);
        write(`${callsign} M`, left, ey, size, colour);
        write(`${level}${way}${cleared} ${gs}`, left, ey + size, size, colour);
    };
    // A controller's callsign and frequency, as vatSys writes on its maps
    const sign = (x, y, { c: callsign, q: frequency }, colour, size) => {
        write(callsign, x, y - size / 2, size, colour, 'center');
        write(frequency, x, y + size / 2, size, colour, 'center');
    };

    // ---------------- the mark ----------------
    // Angles run clockwise from east, as the canvas has them. w and b are how far round each half has been drawn
    const A_NE = Math.atan2(-10.57, 6.86) + CIRCLE, A_SW = Math.atan2(6.86, -10.57), B_NE = Math.atan2(-6.86, 10.57), B_SW = Math.atan2(10.57, -6.86);
    const halves = (w, b, width) => {
        c.lineCap = 'round';
        c.lineWidth = width;
        for (const [from, to, colour] of [[A_SW, mix(A_SW, A_NE, w), PAPER], [B_NE, mix(B_NE, B_SW, b), BLUE]]) {
            if (to - from < .0001) continue;
            c.strokeStyle = colour;
            c.beginPath();
            c.arc(0, 0, RING, from, to);
            c.stroke();
        }
    };
    const mark = () => {
        halves(1, 1, 2.8);
        c.save();
        c.scale(.56, .56);
        c.fillStyle = PAPER;
        c.fill(STAR);
        c.restore();
    };

    // ---------------- where things go on the page ----------------
    const heroMark = document.querySelector('.hero-mark svg');
    const WORD_SIZE = 29.4, WORD_X = 22.1, LOGO_LEFT = -14, LOGO_RIGHT = 146.6; // the whole logo, in its own units (partials/logo.blade.php)

    // Read on every frame, so turning a phone or a font arriving late can't put anything in the wrong place
    const view = () => {
        const W = root.clientWidth, H = window.innerHeight, big = Math.min(H, W) * .62 / 28;
        const m = heroMark.getBoundingClientRect(), unit = m.width / (LOGO_RIGHT - LOGO_LEFT);
        return {
            W, H, big, small: W < 700, whole: Math.min(big * .6, W * .84 / (LOGO_RIGHT - LOGO_LEFT)), wide: Math.min(W, H) / 300,
            mark: { x: m.left - LOGO_LEFT * unit, y: m.top + m.height / 2, unit },
        };
    };

    // ---------------- up to the finished mark ----------------
    const map = (t, v, cam, e) => {
        cam.paint((px) => {
            c.lineWidth = px;
            c.strokeStyle = 'rgba(150,172,225,.055)';
            c.stroke(grid);
            c.fillStyle = LAND;
            c.fill(land);
            c.strokeStyle = COAST;
            c.stroke(land);
            c.strokeStyle = 'rgba(150,172,225,.1)';
            c.stroke(lines);
            c.lineWidth = px * 1.5;
            for (const p of primaries) {
                const k = span(t, p.at, 600), west = p.n === 'MUN' ? span(t, 4000, 800) : 0; // Mungo's half is the white one
                if (k === 0) continue;
                c.fillStyle = blue(.15 * k * (1 - west));
                c.fill(p.area);
                c.fillStyle = paper(.12 * west);
                if (west > 0) c.fill(p.area);
                c.strokeStyle = west > 0 ? paper(.55) : `rgba(132,168,255,${.6 * k})`;
                c.stroke(p.rim);
            }
        });

        // Short names while it is wide, then callsigns and frequencies up close
        const [ox, oy] = cam.to([CX, CY]), R = v.big * RING, shown = c.globalAlpha;
        for (const p of primaries) {
            c.globalAlpha = shown * span(t, p.at + 200, 400) * (1 - span(t, ZOOM + 1000, 600));
            write(p.n, ...cam.to([p.x, p.y]), v.small ? 10 : 14, '#A9C0FF', 'center');
        }
        const size = v.small ? 11 : 16, inside = oy - v.big * TMA * .5; // Melbourne Approach's name, clear of the runway
        c.globalAlpha = shown * span(t, ZOOM + 700, 400) * (1 - span(t, CLOSE - 250, 250));
        write('MAE', ox, inside, v.small ? 10 : 14, '#A9C0FF', 'center');
        c.globalAlpha = shown * span(t, CLOSE, 500);
        sign(ox - R * .65, oy, primary.MUN, PAPER, size);
        sign(ox + R * 1.25, oy - R * .16, primary.BLA, PALE, size);
        sign(ox - R * .2, oy + R * .7, primary.HUO, PALE, size);
        c.globalAlpha *= 1 - span(t, LANDS - 200, 300);
        sign(ox, inside, { c: 'ML_APP', q: '132.000' }, PALE, v.small ? 9 : 14);

        c.globalAlpha = shown;
        for (const f of traffic) {
            const p = where(f, t);
            if (!p) continue;
            const [x, y] = cam.to(p);
            if (Math.abs(x) > v.W / 2 + 150 || Math.abs(y) > v.H / 2 + 80) continue;
            trail([1, 2, 3, 4].map((i) => where(f, t - i * 480)).filter(Boolean).map(cam.to), OTHER, mix(1, 1.6, e), .7);
            symbol(x, y, mix(.55, .9, e), OTHER);
            if (!f.callsign || v.small || Math.hypot(x - ox, y - oy) < R * .42) continue;
            c.globalAlpha = shown * span(t, CLOSE - 100, 600);
            label(x, y, f, level(f.level, f.during, t), 14, OTHER);
            c.globalAlpha = shown;
        }
    };

    const scene = (t, v) => {
        const e = ease(span(t, ZOOM, ZOOMED - ZOOM)), z = geo(v.wide, v.big, e), back = (1 - e) * v.wide / z, sx = mix(WIDE, TRUE, e);
        const cam = camera([CX + (MIDDLE[0] - CX) * back, CY + (MIDDLE[1] - CY) * back], sx * z, SY * z, TURN * e), centre = cam.to([CX, CY]);
        const seen = 1 - span(t, MORPH - 100, 650);
        if (seen > 0) {
            c.save();
            c.globalAlpha = seen;
            map(t, v, cam, e);
            c.restore();
        }

        // Melbourne Approach (MAE, the 30 miles round the airport) logs on as the view starts to close in. Later it closes on
        // the airport, and the two halves are drawn round where the circle is
        c.save();
        c.translate(...centre);
        c.scale(z, z);
        const thin = 1.4 / z, rest = 1 - span(t, MORPH, 450), sweep = ease(span(t, SWEEP, 1000));
        c.globalAlpha = rest * span(t, ZOOM, 600);
        c.lineWidth = thin;
        c.fillStyle = blue(.15);
        c.strokeStyle = 'rgba(132,168,255,.6)';
        c.beginPath();
        c.arc(0, 0, mix(1.5, TMA, rest), 0, CIRCLE);
        c.fill();
        c.stroke();
        c.globalAlpha = 1;
        halves(sweep, sweep, mix(thin * 1.6, 2.8, ease(span(t, MORPH, BUILT - MORPH))));
        c.restore();

        // The arrival: announced to Benalla, offered, accepted, given its STAR, and landed as the star
        const [x, y] = cam.to(arrival(t)), offered = t >= OFFER && t < ACCEPT, colour = offered ? OFFERED : t < OFFER ? ANNOUNCED : MINE;
        const grown = ease(span(t, LANDS + 200, 700)), hidden = offered && Math.floor(t / 300) % 4 === 0; // vatSys blinks an offered tag
        trail([1, 2, 3, 4, 5].filter((i) => t > i * 340).map((i) => cam.to(arrival(t - i * 340))), colour, mix(1.2, 2, e), 1 - grown);
        const descending = descent(t);
        c.save();
        c.globalAlpha = span(t, ZOOM + 900, 500) * (1 - span(t, LANDS + 250, 250));
        if (!hidden) label(x, y, { callsign: 'QFA451', dir: 3, gs: descending.gs, runway: t > ASSIGN ? '34V' : '' }, descending, v.small ? 13 : 16, colour);
        c.restore();
        symbol(x, y, geo(mix(.8, 1.15, e), .56 * v.big, grown), grown > .5 ? PAPER : colour, span(t, LANDS + 150, 350));
    };

    // The mark makes room, the name comes out from behind it, and the whole logo goes to its place on the page
    const logo = (t, v) => {
        const over = ease(span(t, BUILT, WORD * .65)), name = out(span(t, BUILT + WORD * .45, WORD * .55)), l = ease(span(t, FLY, LANDING));
        const unit = mix(v.big, v.whole, over), x = v.W / 2 - (LOGO_LEFT + LOGO_RIGHT) / 2 * v.whole * over, s = geo(unit, v.mark.unit, l);
        c.save();
        c.translate(mix(x, v.mark.x, l), mix(v.H / 2, v.mark.y, l));
        c.scale(s, s);
        if (name > 0) {
            c.save();
            if (name < 1) {
                c.beginPath();
                c.rect(15, -20, 200, 40);
                c.clip();
            }
            c.globalAlpha = span(name, .15, .6);
            c.font = '600 100px Geist, ui-sans-serif, system-ui, sans-serif';
            c.letterSpacing = '-1px';
            c.textAlign = 'left';
            c.textBaseline = 'alphabetic';
            c.fillStyle = PAPER;
            c.translate(WORD_X - 26 * (1 - name), 0);
            c.scale(WORD_SIZE / 100, WORD_SIZE / 100);
            c.fillText('OzServer', 0, 35.5);
            c.restore();
        }
        mark();
        c.restore();
    };

    const draw = (t) => {
        const v = view(), d = Math.min(2, window.devicePixelRatio || 1), w = Math.round(v.W * d), h = Math.round(v.H * d);
        if (canvas.width !== w || canvas.height !== h) { canvas.width = w; canvas.height = h; }
        c.setTransform(d, 0, 0, d, 0, 0);
        c.clearRect(0, 0, v.W, v.H);
        c.globalAlpha = 1 - span(t, FLY, LANDING * .75);
        c.fillStyle = NIGHT;
        c.fillRect(0, 0, v.W, v.H);
        c.globalAlpha = 1;
        if (t < BUILT) {
            c.save();
            c.translate(v.W / 2, v.H / 2);
            scene(t, v);
            c.restore();
            const dark = 1 - span(t, 0, 350);
            if (dark > 0) { c.fillStyle = `rgba(6,10,19,${dark})`; c.fillRect(0, 0, v.W, v.H); }
        } else logo(t, v);
    };

    // ---------------- playing it ----------------
    // The page underneath is still unseen, so it holds at the top
    const watching = new AbortController(), { signal } = watching;
    const finish = () => {
        watching.abort();
        root.classList.remove('intro', 'intro-landing');
        canvas.remove();
    };

    // A frame counts for 100ms at most, so a tab opened in the background waits, and plays when it is looked at
    let time = 0, last = null;
    const step = (now) => {
        try {
            time += last === null ? 0 : Math.min(100, now - last);
            last = now;
            if (time >= FLY) root.classList.add('intro-landing');
            if (time < END) {
                draw(time);
                requestAnimationFrame(step);
            } else {
                root.classList.add('intro-landed'); // the page's own logo takes over
                canvas.remove();
                watching.abort();
                setTimeout(() => { finish(); root.classList.remove('intro-landed'); }, 900); // once the rest has faded in
            }
        } catch (error) {
            finish();
            throw error;
        }
    };

    try {
        if (!heroMark || !c || !c.roundRect) throw new Error('OzServer intro: nowhere on the page to finish');
        const hold = (e) => { if (!e.ctrlKey && !(e.touches?.length > 1) && e.cancelable) e.preventDefault(); };
        window.addEventListener('wheel', hold, { passive: false, signal });
        window.addEventListener('touchmove', hold, { passive: false, signal });
        window.addEventListener('scroll', () => window.scrollTo({ top: 0, behavior: 'instant' }), { signal });
        canvas.className = 'intro-canvas';
        canvas.setAttribute('aria-hidden', 'true');
        document.body.append(canvas);
        document.fonts?.load('600 20px Geist');
        document.fonts?.load('700 16px "Terminus Intro"');
        window.introStarted = true;
        requestAnimationFrame(step);
    } catch (error) {
        finish();
        throw error;
    }

    // The primary sectors, each joined with the CTR sectors it covers and drawn on the chart above: name, callsign, frequency,
    // where its name goes, the area and its outline. From OzServer-API's /map/sector-shapes on 28 December 2026.
    function PRIMARIES() {
        return [
            { n: 'ARL', c: 'BN-ARL_CTR', q: '130.900', x: 1182.6, y: 556.1, fill: 'M1197.1 572.4L1199.9 569.2L1200 568.9L1217 549.2L1223.1 554L1211.5 592L1205.7 588.9L1202.1 589.3L1197.7 590.3L1197.1 572.4ZM1197.7 590.3L1202.1 589.3L1205.7 588.9L1211.5 592L1211.6 595.8L1210.2 604L1207.7 603.9L1204.9 604.1L1202 604.8L1198.1 600.4L1197.7 590.3ZM1188.7 594.6L1187.3 583.6L1197.1 572.4L1198.1 600.4L1202 604.8L1196 607.5L1189.6 601.6L1188.7 594.6ZM1128.5 526.8L1145.3 522.7L1168.4 520L1173.6 518.8L1182.5 545.9L1153.8 565L1128.5 526.8ZM1182.5 545.9L1187.9 542.3L1208.2 536.4L1216.4 548.8L1217 549.2L1200 568.9L1199.9 569.2L1187.3 583.6L1182.5 545.9ZM1173.6 518.8L1199 512.6L1203.5 519.1L1209.7 525.4L1212.5 527.6L1208.2 536.4L1187.9 542.3L1182.5 545.9L1173.6 518.8ZM1153.8 565L1182.5 545.9L1189.6 601.6L1196 607.5L1190.4 610L1186.6 606.2L1174.9 594.4L1165.4 581.9L1153.8 565Z', edge: 'M1217.3 549.5L1223.1 554L1211.7 591.8M1211.5 592L1211.6 595.8L1210.2 604L1207.7 603.9L1204.9 604.1L1202.2 604.8M1201.3 605.1L1197.1 607M1128.5 526.8L1145.3 522.7L1168.4 520L1173.6 518.8M1153.8 565L1128.5 526.8M1208.2 536.4L1216.4 548.8M1173.6 518.8L1199 512.6L1203.5 519.1L1209.7 525.4L1212.5 527.6L1208.2 536.4M1195 607.9L1190.4 610L1174.9 594.4L1165.4 581.9L1153.8 565' },
            { n: 'BLA', c: 'ML-BLA_CTR', q: '132.200', x: 1131.3, y: 671.6, fill: 'M1133.2 639.2L1146.9 636.9L1155.3 647L1167.9 645.9L1168.5 647.5L1169.5 648.6L1169 655.3L1154.7 662.4L1144.6 687.5L1147.3 689.2L1149.6 691.2L1151.6 693.6L1153 696.2L1153.9 699L1154.2 701.9L1154 704.2L1137 702.3L1130.5 701.1L1131.1 698.6L1131.5 692.8L1130.8 687.1L1129 681.5L1126.1 676.3L1122.3 671.6L1117.6 667.5L1112.3 664.2L1109 662.7L1124 647.5L1131.1 641.8L1133.2 639.2ZM1161 646.5L1167.9 645.9L1168.5 647.5L1169.5 648.6L1169 655.3L1166.4 654.3L1164.8 653.3L1163.5 652L1162.4 650.6L1161.6 649L1161 646.5ZM1093.8 689.9L1094.4 677.1L1109 662.7L1112.3 664.2L1117.6 667.5L1122.3 671.6L1126.1 676.3L1129 681.5L1130.8 687.1L1131.5 692.8L1131.1 698.6L1130.5 701.1L1097.3 694.1L1097.4 692.6L1096.6 691.1L1095.6 690.3L1093.8 689.9Z', edge: 'M1133.2 639.2L1146.9 636.9L1155.3 647L1161 646.5M1167.7 655.9L1154.7 662.4L1144.6 687.5L1147.3 689.2L1149.6 691.2L1151.6 693.6L1153 696.2L1153.9 699L1154.2 701.9L1154 704.2L1137 702.3L1130.5 701.1M1109 662.7L1124 647.5L1131.1 641.8L1133.2 639.2M1093.8 689.9L1094.4 677.1L1109 662.7M1130.5 701.1L1097.3 694.1L1097.4 692.6L1096.6 691.1L1095.6 690.3L1093.8 689.9' },
            { n: 'GUN', c: 'ML-GUN_CTR', q: '133.150', x: 1179.1, y: 618.7, fill: 'M1146.9 636.9L1148.3 636.7L1149.9 633.8L1152.5 630.5L1155.6 627.7L1158.7 625.7L1175.2 620.9L1173.4 629.4L1174.7 632.5L1176.9 633.1L1179.2 634.1L1181.3 635.4L1178.8 637.8L1174.5 642.8L1173.3 642.2L1172 642L1169.9 642.5L1168.5 643.8L1168 645L1167.9 645.9L1155.3 647L1146.9 636.9ZM1161 646.5L1160.9 645.6L1161.3 643.1L1170.2 637.5L1178.1 637.3L1178.8 637.8L1174.5 642.8L1172.7 642L1170.6 642.2L1169.4 642.8L1168.5 643.8L1168 645L1167.9 645.9L1161 646.5ZM1157 589.9L1169.1 586.8L1174.9 594.4L1190.4 610L1189.1 612.5L1188.1 615.6L1187.8 618.8L1188.1 621.8L1182.5 619.6L1178.9 619.9L1158.7 625.7L1155.6 627.7L1153.2 629.8L1146 607.7L1155.1 592.7L1157 589.9ZM1178.9 619.9L1182.5 619.6L1190.1 622.5L1191.2 625.7L1192.4 627.8L1183.7 633.8L1182.4 632.1L1180.4 627.8L1179.1 623.3L1178.9 619.9ZM1173.4 629.4L1175.2 620.9L1178.9 619.9L1179.1 623.3L1180.4 627.8L1182.4 632.1L1183.7 633.8L1181.3 635.4L1179.2 634.1L1176.9 633.1L1174.7 632.5L1173.4 629.4ZM1202.2 604.8L1204.9 604.1L1207.7 603.9L1210.2 604L1213.2 604.8L1215.7 605.9L1218 607.4L1220 609.2L1221.7 611.3L1222.9 613.7L1223.6 616.2L1223.9 618.8L1223.7 621.4L1223 623.9L1221.8 626.3L1220.2 628.5L1218.2 630.3L1215.9 631.9L1213.3 633L1210.5 633.6L1207.7 633.9L1205.3 633.5L1205.1 633.7L1202.1 633L1199.5 631.9L1197.1 630.3L1195.1 628.5L1193.9 626.8L1192.4 627.8L1191.2 625.7L1190.1 622.5L1192 622.7L1198 620.9L1198 620.7L1199.2 620.3L1199.4 620.6L1204.2 618.8L1204.4 617.9L1204.2 617.2L1203.7 617.2L1202.6 615L1204.3 613.7L1204.7 612.8L1204.7 611.5L1202.2 604.8ZM1193.9 608.4L1196.7 613.7L1198 614.3L1202.6 615L1203.7 617.2L1204.2 617.2L1204.4 617.9L1204.2 618.8L1199.4 620.6L1199.2 620.3L1198 620.7L1198 620.9L1192 622.7L1190.1 622.5L1188.1 621.8L1187.8 618.8L1188.1 615.6L1189.1 612.5L1190.4 610L1193.9 608.4ZM1193.9 608.4L1202.2 604.8L1204.6 611L1204.7 612.8L1204.3 613.7L1202.6 615L1198 614.3L1196.7 613.7L1193.9 608.4Z', edge: 'M1146.9 636.9L1148.3 636.7L1149.9 633.8L1152.5 630.5M1181.1 635.5L1179.5 637M1161 646.5L1155.3 647L1146.9 636.9M1157 589.9L1169.1 586.8L1174.9 594.4L1190.4 610M1153.2 629.8L1146 607.7L1155.1 592.7L1157 589.9M1191.7 628.3L1183.7 633.8M1183.7 633.8L1181.3 635.4M1202.2 604.8L1204.9 604.1L1207.7 603.9L1210.2 604L1213.2 604.8L1215.7 605.9L1218 607.4L1220 609.2L1221.7 611.3L1222.9 613.7L1223.6 616.2L1223.9 618.8L1223.7 621.4L1223 623.9L1221.8 626.3L1220.2 628.5L1218.2 630.3L1215.9 631.9L1213.3 633L1210.5 633.6L1207.7 633.9L1205.3 633.5L1205.1 633.7L1202.1 633L1199.5 631.9L1197.1 630.3L1195.1 628.5L1193.9 626.8L1193.1 627.3M1190.4 610L1193.9 608.4M1195 607.9L1201.3 605.1' },
            { n: 'HUO', c: 'ML-HUO_CTR', q: '122.600', x: 1113.2, y: 762.9, fill: 'M1024.6 718L1068.3 718L1074.4 722L1080.5 724.5L1087 726L1093.7 726.5L1098.8 726.3L1098.8 735.9L1100.1 740L1125.2 740L1134.4 734.3L1142 727.4L1142.6 726.5L1145.8 732.6L1148.3 732L1150.3 731.8L1152.4 732L1154.3 732.4L1156.2 733.2L1157.8 734.2L1159.3 735.4L1160.5 736.8L1161.3 738.4L1161.8 740L1198 751.3L1204.4 800L1198.4 817L1174.9 810.4L1112 814.6L1051.2 796L1024.6 787L1024.6 718ZM1121 783.5L1120.1 782L1120.3 781.8L1123.8 779L1127.1 777.3L1127 777.1L1128.5 778.5L1130.3 779.5L1132.2 780.3L1134.2 780.7L1136.3 780.9L1138.4 780.7L1140.4 780.3L1142.4 779.5L1144.1 778.5L1145.6 777.3L1146.9 775.6L1150.9 776.6L1154 777.7L1148.5 786.6L1151.1 788L1152.8 789.4L1154.3 791.1L1155.3 792.9L1156 794.9L1156.3 796.9L1156.1 798.9L1155.4 800.9L1154.4 802.7L1153 804.4L1151.2 805.9L1149.2 807L1146.9 807.9L1144.5 808.4L1141.9 808.6L1139.4 808.4L1137 807.9L1134.7 807L1132.7 805.9L1130.9 804.4L1129.5 802.7L1128.5 800.9L1127.8 798.9L1127.6 796.9L1127.9 794.9L1128.6 792.9L1129 792.1L1123.5 787.5L1121 783.5ZM1136.3 760.9L1138.4 761L1140.4 761.5L1142.3 762.2L1144 763.2L1145.5 764.4L1146.7 765.8L1147.6 767.4L1148.1 769.1L1148.3 770.8L1148.2 772.6L1147.6 774.3L1146.7 775.8L1145.6 777.3L1144.1 778.5L1142.4 779.5L1140.4 780.3L1138.4 780.7L1136.3 780.9L1134.2 780.7L1132.2 780.3L1130.3 779.5L1128.5 778.5L1127.1 777.3L1125.9 775.8L1125 774.3L1124.5 772.6L1124.3 770.8L1124.5 769.1L1125.1 767.4L1125.9 765.8L1127.2 764.4L1128.6 763.2L1130.3 762.2L1132.2 761.5L1134.2 761L1136.3 760.9ZM1065.3 715.4L1085.1 702.9L1085.6 700.2L1088 701.9L1089.3 702.5L1091.7 703L1093.7 703.2L1095.7 703L1097.6 702.6L1099.4 701.9L1101 700.8L1102.4 699.6L1103.6 698.2L1104.7 695.7L1133.3 701.7L1154 704.2L1152.2 710.8L1148 719.5L1141.9 727.4L1134.4 734.3L1125.2 740L1100.1 740L1098.8 735.9L1098.8 726.3L1093.7 726.5L1087 726L1080.5 724.5L1074.4 722L1068.9 718.6L1065.3 715.4Z', edge: 'M1024.6 718L1066.8 718M1142.6 726.5L1145.8 732.6L1148.3 732L1150.3 731.8L1152.4 732L1154.3 732.4L1156.2 733.2L1157.8 734.2L1159.3 735.4L1160.5 736.8L1161.3 738.4L1161.8 740L1198 751.3L1204.4 800L1198.4 817L1174.9 810.4L1112 814.6L1051.2 796L1024.6 787L1024.6 718M1065.3 715.4L1085.1 702.9L1085.6 700.2L1088 701.9L1089.3 702.5L1091.7 703L1093.7 703.2L1095.7 703L1097.6 702.6L1099.4 701.9L1101 700.8L1102.4 699.6L1103.6 698.2L1104.7 695.7L1133.3 701.7L1154 704.2L1152.2 710.8L1148 719.5L1142.6 726.5M1067.3 717.2L1065.3 715.4' },
            { n: 'MNN', c: 'BN-MNN_CTR', q: '130.100', x: 1246.2, y: 608.5, fill: 'M1223.1 554L1251.9 543.3L1249.9 553.4L1230.3 597.7L1223.6 596.7L1214.6 593.6L1211.5 592L1223.1 554ZM1211.6 595.8L1211.5 592L1214.6 593.6L1223.6 596.7L1230.3 597.7L1220.7 610L1218 607.4L1215.7 605.9L1213.2 604.8L1210.2 604L1211.6 595.8ZM1230.3 597.7L1245.9 562.6L1252.8 567.3L1261.6 575.3L1269 584.6L1274.6 595L1278.3 606.1L1279.9 617.6L1279.7 618.2L1279.2 629.2L1276.4 640.5L1271.5 651.2L1264.4 660.9L1255 669.8L1230.1 664.4L1230 664.5L1234.4 658.6L1237.6 652.2L1239.1 646.3L1219.2 629.5L1220.2 628.5L1221.8 626.3L1223 623.9L1223.7 621.4L1223.9 618.8L1223.6 616.2L1222.9 613.7L1221.7 611.3L1220.7 610L1230.3 597.7Z', edge: 'M1223.1 554L1251.9 543.3L1249.9 553.4L1245.9 562.6M1211.7 591.8L1223.1 554M1211.6 595.8L1211.6 593.3M1220 609.2L1218 607.4L1215.7 605.9L1213.2 604.8L1210.2 604L1211.6 595.8M1245.9 562.6L1252.8 567.3L1261.6 575.3L1269 584.6L1274.6 595L1278.3 606.1L1279.9 617.6L1279.7 618.2L1279.2 629.2L1276.4 640.5L1271.5 651.2L1264.4 660.9L1255 669.8L1230.1 664.4L1230 664.5L1234.4 658.6L1237.6 652.2L1239.1 646.3L1219.2 629.5L1220.2 628.5L1221.8 626.3L1223 623.9L1223.7 621.4L1223.9 618.8L1223.6 616.2L1222.9 613.7L1221.2 610.7' },
            { n: 'MUN', c: 'ML-MUN_CTR', q: '132.600', x: 1068.1, y: 654.6, fill: 'M1016.9 606.9L1069.9 600L1078.6 600L1091.1 602.7L1097.3 606.9L1074.5 614.8L1088.1 660.2L1081 661.8L1075.1 664.2L1069.8 667.5L1065.1 671.6L1061.3 676.3L1058.4 681.5L1056.6 687.1L1055.9 692.8L1056.3 698.6L1057.9 704.3L1060.5 709.6L1064.3 714.4L1068.3 718L1000.7 718L1000.7 673.3L1024.6 669.6L1024.6 662.3L1025.1 661.8L1028.7 654.3L1030.8 646.4L1031.3 638.3L1030.3 630.2L1027.7 622.4L1023.8 615.1L1018.6 608.6L1016.9 606.9ZM1065.3 715.4L1064.3 714.4L1060.5 709.6L1057.9 704.3L1056.3 698.6L1055.9 692.8L1056.6 687.1L1058.4 681.5L1061.3 676.3L1065.1 671.6L1069.8 667.5L1075.1 664.2L1081 661.8L1087.3 660.4L1093.7 659.9L1100.1 660.4L1106.4 661.8L1109 662.7L1094.4 677.1L1094.2 683.2L1091.7 683.3L1089.8 683.8L1088 684.5L1086.4 685.5L1085 686.8L1083.9 688.2L1083 689.8L1082.5 691.4L1082.3 693.2L1082.5 694.9L1083 696.6L1083.8 698.2L1085.6 700.2L1085.1 702.9L1065.3 715.4ZM1074.5 614.8L1097.3 606.9L1105.3 612.3L1104.2 627L1112.1 637.3L1131.4 641.4L1124 647.5L1109 662.7L1106.4 661.8L1100.1 660.4L1093.7 659.9L1088.1 660.2L1074.5 614.8ZM1105.9 603.9L1119.2 599.1L1146 607.7L1153.2 629.8L1149.9 633.8L1148.3 636.7L1133.2 639.2L1131.4 641.4L1112.1 637.3L1104.2 627L1105.9 603.9Z', edge: 'M1016.9 606.9L1069.9 600L1078.6 600L1091.1 602.7L1096.3 606.2M1065.3 715.4L1068.3 718L1000.7 718L1000.7 673.3L1024.6 669.6L1024.6 662.3L1025.1 661.8L1028.7 654.3L1030.8 646.4L1031.3 638.3L1030.3 630.2L1027.7 622.4L1023.8 615.1L1018.6 608.6L1016.9 606.9M1109 662.7L1094.4 677.1L1094.2 683.2L1091.7 683.3L1089.8 683.8L1088 684.5L1086.4 685.5L1085 686.8L1083.9 688.2L1083 689.8L1082.5 691.4L1082.3 693.2L1082.5 694.9L1083 696.6L1083.8 698.2L1085.6 700.2L1085.1 702.9L1065.3 715.4M1097.3 606.9L1104.2 611.6M1131.1 641.8L1124 647.5L1109 662.7M1105.9 603.9L1119.2 599.1L1146 607.7L1153.2 629.8L1149.9 633.8L1148.3 636.7L1133.2 639.2L1131.4 641.4M1105.3 612.3L1105.9 603.9' },
            { n: 'SNO', c: 'ML-SNO_CTR', q: '124.000', x: 1184.8, y: 682.3, fill: 'M1154.7 662.4L1165.2 657.1L1167.6 660.2L1172.1 664.4L1177.4 667.8L1183.2 670.3L1189.5 671.8L1196 672.3L1199.2 672.3L1199.9 678.9L1192.2 703.8L1198 751.3L1161.8 740L1161.3 738.4L1160.5 736.8L1159.3 735.4L1157.8 734.2L1156.2 733.2L1154.3 732.4L1152.4 732L1150.3 731.8L1148.3 732L1145.8 732.6L1142.6 726.5L1148 719.5L1152.2 710.8L1153.9 704.8L1154.2 701.9L1153.9 699L1153 696.2L1151.6 693.6L1149.6 691.2L1147.3 689.2L1144.6 687.5L1154.7 662.4ZM1183.7 633.8L1193.9 626.8L1195.1 628.5L1197.1 630.3L1199.5 631.9L1202.1 633L1205.1 633.7L1207.7 633.9L1210.5 633.6L1213.3 633L1215.9 631.9L1218.2 630.3L1219.2 629.5L1239.1 646.3L1237.6 652.2L1234.4 658.6L1230.1 664.4L1224.7 669.4L1218.4 673.5L1211.4 676.5L1203.8 678.4L1199.9 678.9L1199.2 672.3L1196 672.3L1189.5 671.8L1183.2 670.3L1177.4 667.8L1172.1 664.4L1167.6 660.2L1165.2 657.1L1169 655.3L1169.5 648.6L1168.5 647.5L1168.2 646.9L1167.9 645.6L1168.2 644.4L1168.9 643.3L1169.9 642.5L1171.3 642L1172.7 642L1174.5 642.8L1178.8 637.8L1181.1 635.5L1183.7 633.8ZM1169 655.3L1169.5 648.6L1168.5 647.5L1168 646.3L1168 645L1168.5 643.8L1169.4 642.8L1171.3 642L1172.7 642L1174.5 642.8L1178.8 637.8L1180.4 639.2L1181.5 640.6L1182.3 642.2L1182.8 643.9L1183 645.6L1182.9 646.7L1176.1 651.1L1169 655.3Z', edge: 'M1154.7 662.4L1165.2 657.1M1199.9 678.9L1192.2 703.8L1198 751.3L1161.8 740L1161.3 738.4L1160.5 736.8L1159.3 735.4L1157.8 734.2L1156.2 733.2L1154.3 732.4L1152.4 732L1150.3 731.8L1148.3 732L1145.8 732.6L1142.6 726.5L1148 719.5L1152.2 710.8L1153.9 704.8L1154.2 701.9L1153.9 699L1153 696.2L1151.6 693.6L1149.6 691.2L1147.3 689.2L1144.6 687.5L1154.7 662.4M1183.7 633.8L1193.9 626.8L1195.1 628.5L1197.1 630.3L1199.5 631.9L1202.1 633L1205.1 633.7L1207.7 633.9L1210.5 633.6L1213.3 633L1215.9 631.9L1218.2 630.3L1219.2 629.5L1239.1 646.3L1237.6 652.2L1234.4 658.6L1230.1 664.4L1224.7 669.4L1218.4 673.5L1211.4 676.5L1203.8 678.4L1199.9 678.9M1165.2 657.1L1169 655.3M1179.5 637L1181.1 635.5L1183.7 633.8' },
            { n: 'TBD', c: 'ML-TBD_CTR', q: '123.050', x: 969.2, y: 625.9, fill: 'M1002.6 612.8L1008.8 600.5L1012.3 602.9L1018.6 608.6L1023.8 615.1L1027.7 622.4L1030.3 630.2L1031.3 638.3L1030.8 646.4L1028.7 654.3L1025.1 661.8L1024.6 662.3L1024.6 669.6L1000.7 673.3L1000.7 679.2L916.8 663.4L916.8 650L949.5 650L967.9 643.4L967.2 641L967 638.9L967.2 636.8L967.8 634.8L968.8 632.9L970.1 631.2L971.7 629.7L973.6 628.5L975.7 627.7L977.6 627.2L976.2 622.6L980.1 622.3L983.3 622.5L986.3 623.3L989.2 624.5L991.3 625.8L1001.9 614.1L1002.6 612.8ZM977.4 626.7L976.2 622.6L980.1 622.3L983.3 622.5L986.3 623.3L989.2 624.5L991.3 625.8L988 629.3L990.2 631.2L991.5 632.9L992.5 634.8L993.1 636.8L993.3 638.9L993.1 641L992.5 643L991.6 644.9L990.3 646.6L988.6 648.1L986.7 649.3L984.7 650.2L982.4 650.8L980.1 650.9L977.8 650.8L975.6 650.2L973.5 649.3L971.6 648.1L970 646.6L968.7 644.9L967.7 643L967.2 641L967 638.9L967.2 636.8L967.8 634.8L968.8 632.9L970.1 631.2L971.7 629.7L973.6 628.5L975.7 627.7L977.6 627.2L977.4 626.7ZM917.4 588.6L924.3 571.7L988.7 571.7L1003.2 597.4L1008.8 600.5L1001.9 614.1L991.3 625.8L989.2 624.5L986.3 623.3L983.3 622.5L980.1 622.3L976.2 622.6L977.6 627.2L975.7 627.7L973.6 628.5L971.7 629.7L970.1 631.2L968.8 632.9L967.8 634.8L967.2 636.8L967 638.9L967.2 641L967.9 643.4L949.5 650L916.8 650L916.8 635.4L905.9 616.8L919.2 599.9L917.4 588.6Z', edge: 'M1008.8 600.5L1012.3 602.9L1016.9 606.9L1018.6 608.6L1023.8 615.1L1027.7 622.4L1030.3 630.2L1031.3 638.3L1030.8 646.4L1028.7 654.3L1025.1 661.8L1024.6 662.3L1024.6 669.6L1000.7 673.3L1000.7 679.2L916.8 663.4L916.8 650M917.4 588.6L924.3 571.7L988.7 571.7L1003.2 597.4L1008.8 600.5M916.8 650L916.8 635.4L905.9 616.8L919.2 599.9L917.4 588.6' },
        ];
    }
})();
