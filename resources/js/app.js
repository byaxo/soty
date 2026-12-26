import { loadArt, spotifyUrl } from './art.js';
import { wireLenses } from './lens.js';
import { BRAND, assignStyles, fillBlock, loadFonts, paintCover, paintGradient, paintPoster } from './type.js';
import { paintStory, wireStoryActions } from './stories.js';
import { wireSearch } from './search.js';
import { createWall } from './wall.js';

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

const songOf = ({ dataset }) => ({ title: dataset.title, artist: dataset.artist ?? '', cover: dataset.art || null });

/** Repinta un grupo al terminar de cargar sus portadas, si mientras tanto no ha cambiado. */
async function paintCovers(group) {
    const covers = [...group.querySelectorAll('canvas[data-cover]')].filter((canvas) => canvas.dataset.title);
    const songs = covers.map(songOf);
    await loadArt(songs);
    if (covers.some((canvas, i) => canvas.dataset.title !== songs[i].title || (canvas.dataset.art || null) !== songs[i].cover)) return;
    assignStyles(songs).forEach((style, i) => {
        const { ctx, w } = fit(covers[i]);
        paintCover(ctx, w, songs[i], style);
    });
}

function paintAll() {
    document.querySelectorAll('[data-covers]').forEach(paintCovers);
    document.querySelectorAll('canvas[data-poster]').forEach((canvas) => {
        const songs = JSON.parse(canvas.dataset.poster);
        loadArt(songs).then(() => {
            const { ctx, w, h } = fit(canvas);
            paintPoster(ctx, w, h, songs);
        });
    });
    document.querySelectorAll('canvas[data-block]').forEach((canvas) => {
        const { ctx, w, h } = fit(canvas);
        const pad = w * 0.08;
        paintGradient(ctx, { x: 0, y: 0, w, h }, BRAND);
        fillBlock(ctx, canvas.dataset.block, { x: pad, y: pad, w: w - 2 * pad, h: h - 2 * pad, ...BRAND });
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

// --- Fondo y vidrio --------------------------------------------------------

const wall = createWall(document.querySelector('[data-wall]'));
wireLenses(document.querySelectorAll('[data-lens]'));

// Portada: lo que escribes ocupa el primer puesto, la historia y el fondo.
const stage = document.querySelector('[data-stage]');
if (stage) {
    const data = JSON.parse(stage.dataset.stage);
    const { songs: [example], dedication } = data;
    const [title, artist] = ['title', 'artist'].map((name) => stage.querySelector(`[data-stage-${name}]`));
    const list = stage.querySelector('[data-covers]');
    const story = stage.querySelector('[data-story]');
    let timer;

    const update = () => {
        const typed = title.value.trim();
        data.songs[0] = typed ? { title: typed, artist: artist.value.trim() || 'Artista' } : example;
        data.dedication = typed ? 'Aquí va la frase que le dediques.' : dedication;
        Object.assign(list.querySelector('canvas').dataset, data.songs[0]);
        list.querySelector('[data-first-title]').textContent = data.songs[0].title;
        list.querySelector('[data-first-artist]').textContent = data.songs[0].artist;
        paintCovers(list);
        paintStory(story, data);
        wall.set(typed ? data.songs : []);
    };
    [title, artist].forEach((input) => input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(update, 140);
    }));
    // El navegador puede devolver lo escrito al volver atrás.
    loadFonts().then(update);
}

// Al elegir la favorita, su degradado pasa al fondo.
const choices = [...document.querySelectorAll('.choice')];
choices.forEach((choice, index) => choice.addEventListener('change', () => {
    wall.set(choices.map((item) => songOf(item.querySelector('canvas'))), index);
}));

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
            canvas.dataset.art = row.querySelector('[data-cover-input]').value;
            const link = row.querySelector('[data-listen]');
            const listen = spotifyUrl({ cover: canvas.dataset.art });
            link.hidden = !listen;
            if (listen) link.href = listen;
            if (!canvas.dataset.title) canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
        });
        paintCovers(list);
        wall.set(rows().map((row) => songOf(row.querySelector('canvas'))));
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
    list.addEventListener('input', (event) => {
        dirty = true;
        // Otro título ya no es la canción elegida: su portada no vale.
        if (event.target.matches('[data-title-input]')) event.target.closest('[data-row]').querySelector('[data-cover-input]').value = '';
        if (!event.target.matches('textarea')) refresh();
    });
    rows().forEach((row) => {
        const field = (name) => row.querySelector(`[data-${name}-input]`);
        wireSearch(field('title'), editor.dataset, async (song) => {
            ['title', 'artist', 'cover'].forEach((name) => { field(name).value = song[name] ?? ''; });
            dirty = true;
            live.textContent = `Elegida: ${song.title}, de ${song.artist}`;
            await loadFonts(song.title);
            refresh();
        });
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
