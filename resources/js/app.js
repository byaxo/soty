import { assignStyles, drawDisc, loadFonts } from './label.js';
import { paintStory, wireStoryActions } from './stories.js';

const calm = matchMedia('(prefers-reduced-motion: reduce)');

// --- Galletas -------------------------------------------------------------

function paintDisc(canvas, song, style) {
    const side = Math.round((canvas.clientWidth || 80) * Math.min(devicePixelRatio || 1, 2));
    canvas.width = side;
    canvas.height = side;
    drawDisc(canvas.getContext('2d'), {
        x: side / 2,
        y: side / 2,
        r: side / 2,
        song,
        style,
        vinyl: 'text' in canvas.dataset ? 0.62 : 0.78,
        text: 'text' in canvas.dataset,
        hole: getComputedStyle(canvas).getPropertyValue('--hole').trim() || undefined,
    });
}

function paintGroup(group) {
    const discs = [...group.querySelectorAll('canvas[data-disc]')].filter((canvas) => canvas.dataset.title);
    const songs = discs.map(({ dataset }) => ({ title: dataset.title, artist: dataset.artist ?? '' }));
    assignStyles(songs).forEach((style, i) => paintDisc(discs[i], songs[i], style));
}

const groups = [...document.querySelectorAll('[data-disc-group]')];
groups.forEach(paintGroup);
loadFonts([...document.querySelectorAll('canvas[data-disc]')].map((c) => c.dataset.title + c.dataset.artist).join('') || undefined)
    .then(() => groups.forEach(paintGroup));

let resizing;
addEventListener('resize', () => {
    clearTimeout(resizing);
    resizing = setTimeout(() => groups.forEach(paintGroup), 150);
});

// --- Portada: escribe tu canción y se graba en el disco -------------------

const press = document.querySelector('[data-press]');
if (press) {
    const canvas = press.querySelector('canvas');
    const [title, artist] = ['title', 'artist'].map((name) => press.querySelector(`[data-press-${name}]`));
    const fallback = { ...canvas.dataset };
    let timer;

    const spin = (turns, duration) => {
        if (calm.matches) return;
        canvas.getAnimations().forEach((animation) => animation.cancel());
        canvas.animate(
            [{ transform: `rotate(${-360 * turns}deg)` }, { transform: 'rotate(0deg)' }],
            { duration, easing: 'cubic-bezier(.12,.7,.2,1)' },
        );
    };

    const update = () => {
        const typed = title.value.trim() || artist.value.trim();
        canvas.dataset.title = title.value.trim() || (typed ? 'Tu canción' : fallback.title);
        canvas.dataset.artist = artist.value.trim() || (typed ? '' : fallback.artist);
        loadFonts(canvas.dataset.title + canvas.dataset.artist).then(() => paintGroup(press));
        clearTimeout(timer);
        timer = setTimeout(() => spin(1, 1100), 450);
    };

    [title, artist].forEach((input) => input.addEventListener('input', update));
    spin(1.5, 2200);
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
            canvas.classList.toggle('disc--empty', !canvas.dataset.title);
            if (!canvas.dataset.title) canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
        });
        paintGroup(list);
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
