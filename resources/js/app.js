import { assignStyles, fillBlock, loadFonts, paintCover, paintPoster } from './type.js';
import { paintStory, wireStoryActions } from './stories.js';

const calm = matchMedia('(prefers-reduced-motion: reduce)');

/** Ajusta el lienzo a su tamaño en pantalla y devuelve sus medidas en píxeles reales. */
function fit(canvas) {
    const ratio = Math.min(devicePixelRatio || 1, 2);
    const w = Math.round(canvas.clientWidth * ratio);
    const h = Math.round(canvas.clientHeight * ratio);
    if (canvas.width !== w || canvas.height !== h) {
        canvas.width = w;
        canvas.height = h;
    }
    return { ctx: canvas.getContext('2d'), w, h };
}

// --- Portadas, carteles y rótulos ------------------------------------------

function paintCovers(group) {
    const covers = [...group.querySelectorAll('canvas[data-cover]')].filter((canvas) => canvas.dataset.title);
    const songs = covers.map(({ dataset }) => ({ title: dataset.title, artist: dataset.artist ?? '' }));
    assignStyles(songs).forEach((style, i) => {
        const { ctx, w } = fit(covers[i]);
        paintCover(ctx, w, songs[i], style);
    });
}

function paintAll() {
    document.querySelectorAll('[data-covers]').forEach(paintCovers);
    document.querySelectorAll('canvas[data-poster]').forEach((canvas) => {
        const { ctx, w, h } = fit(canvas);
        paintPoster(ctx, w, h, JSON.parse(canvas.dataset.poster));
    });
    document.querySelectorAll('canvas[data-block]').forEach((canvas) => {
        const { ctx, w, h } = fit(canvas);
        ctx.clearRect(0, 0, w, h);
        fillBlock(ctx, canvas.dataset.block, { x: 0, y: 0, w, h, ink: getComputedStyle(canvas).color, phase: 1.2, pitch: 1.1 });
    });
}

const written = [...document.querySelectorAll('[data-title], [data-poster]')]
    .map(({ dataset }) => (dataset.title ?? '') + (dataset.artist ?? '') + (dataset.poster ?? '')).join('');
loadFonts(written).then(paintAll);

let resizing;
addEventListener('resize', () => {
    clearTimeout(resizing);
    resizing = setTimeout(paintAll, 120);
});

// --- Inicio: la pregunta llena la pantalla y tu canción ocupa su lugar ------

const stage = document.querySelector('[data-stage]');
if (stage) {
    const canvas = stage.querySelector('canvas');
    const [title, artist] = ['title', 'artist'].map((name) => stage.querySelector(`[data-stage-${name}]`));
    const question = canvas.dataset.question;
    const root = document.documentElement.style;
    const DURATION = 1500;
    let started = 0;
    let running = false;
    let song = { title: question, artist: '' };
    let style;

    const draw = (progress) => {
        const { ctx, w, h } = fit(canvas);
        const left = (1 - progress) ** 3;
        ctx.clearRect(0, 0, w, h);
        fillBlock(ctx, song.title, { x: 0, y: 0, w, h, ...style, swing: 38 + 62 * left, shift: -7 * left });
    };
    const frame = (now) => {
        const progress = Math.min(1, (now - started) / DURATION);
        draw(progress);
        running = progress < 1;
        if (running) requestAnimationFrame(frame);
    };
    const play = () => {
        if (calm.matches) return draw(1);
        started = performance.now();
        if (!running) {
            running = true;
            requestAnimationFrame(frame);
        }
    };
    const update = async () => {
        song = { title: title.value.trim() || question, artist: artist.value.trim() };
        [style] = assignStyles([song]);
        if (song.title !== question) {
            root.setProperty('--ground', style.bg);
            root.setProperty('--ink', style.ink);
        } else {
            root.removeProperty('--ground');
            root.removeProperty('--ink');
            style = { ...style, bg: '', ink: getComputedStyle(stage).color, phase: 0.6, pitch: 0.8 };
        }
        await loadFonts(song.title);
        play();
    };

    stage.classList.add('is-live');
    [title, artist].forEach((input) => input.addEventListener('input', update));
    addEventListener('resize', () => { if (!running) draw(1); });
    update();
}

// --- Editor del top 5 -----------------------------------------------------

const editor = document.querySelector('[data-editor]');
if (editor) {
    const list = editor.querySelector('[data-rows]');
    const live = editor.querySelector('[data-live]');
    const rows = () => [...list.children];
    let dirty = false;

    const refresh = () => {
        rows().forEach((row, i) => {
            row.querySelectorAll('[name^="songs["]').forEach((input) => {
                input.name = input.name.replace(/^songs\[\d+\]/, `songs[${i}]`);
            });
            row.querySelector('[data-position]').textContent = i + 1;
            row.querySelector('[data-up]').disabled = i === 0;
            row.querySelector('[data-down]').disabled = i === rows().length - 1;

            const canvas = row.querySelector('canvas');
            canvas.dataset.title = row.querySelector('[data-title-input]').value.trim();
            canvas.dataset.artist = row.querySelector('[data-artist-input]').value.trim();
            if (!canvas.dataset.title) canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
        });
        paintCovers(list);
    };

    const move = (row, step) => {
        const before = new Map(rows().map((item) => [item, item.getBoundingClientRect().top]));
        step < 0 ? row.previousElementSibling.before(row) : row.nextElementSibling.after(row);
        dirty = true;
        refresh();

        if (!calm.matches) {
            rows().forEach((item) => {
                const delta = before.get(item) - item.getBoundingClientRect().top;
                if (delta) item.animate([{ transform: `translateY(${delta}px)` }, { transform: 'none' }], { duration: 320, easing: 'cubic-bezier(.2,.8,.2,1)' });
            });
        }

        const button = row.querySelector(step < 0 ? '[data-up]' : '[data-down]');
        (button.disabled ? row.querySelector(step < 0 ? '[data-down]' : '[data-up]') : button).focus();
        live.textContent = `Ahora en el puesto ${rows().indexOf(row) + 1}`;
    };

    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-up], [data-down]');
        if (button) move(button.closest('[data-row]'), 'up' in button.dataset ? -1 : 1);
    });
    list.addEventListener('input', () => {
        dirty = true;
        refresh();
    });
    // Un alfabeto nuevo puede necesitar otra parte de la fuente: se carga al salir del campo.
    list.addEventListener('change', (event) => loadFonts(event.target.value).then(refresh));
    editor.addEventListener('submit', () => { dirty = false; });
    addEventListener('beforeunload', (event) => { if (dirty) event.preventDefault(); });
    refresh();
}

// --- Historias ------------------------------------------------------------

document.querySelectorAll('[data-stories]').forEach((section) => {
    const data = JSON.parse(section.dataset.stories);
    section.querySelectorAll('canvas[data-story]').forEach(async (canvas) => {
        await paintStory(canvas, data);
        const figure = canvas.closest('figure');
        if (figure?.querySelector('[data-download]')) wireStoryActions(figure, canvas);
    });
});

// --- Detalles de formulario -----------------------------------------------

document.querySelectorAll('[data-timezone]').forEach((input) => {
    input.value = Intl.DateTimeFormat().resolvedOptions().timeZone ?? '';
});

document.querySelectorAll('[data-count]').forEach((field) => {
    const output = document.getElementById(field.dataset.count);
    const update = () => { output.textContent = `${field.value.length} de ${field.maxLength}`; };
    field.addEventListener('input', update);
    update();
});

document.querySelectorAll('[data-reveal]').forEach((button) => {
    const input = document.getElementById(button.dataset.reveal);
    button.hidden = false;
    button.addEventListener('click', () => {
        const visible = input.type === 'text';
        input.type = visible ? 'password' : 'text';
        button.textContent = visible ? 'Ver' : 'Ocultar';
        button.setAttribute('aria-pressed', String(!visible));
    });
});
