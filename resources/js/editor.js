// El editor de una historia: plantilla, fondo, vidrio, textos y ancho de cada letra. Los cambios
// se quedan en este navegador; las canciones guardadas no se tocan.

import { artOf, loadArt } from './art.js';
import { PLAIN, composeStory, paintStory, wireStoryActions } from './stories.js';
import { FONDOS, H, TEMPLATES, W, canBlur, tint } from './templates.js';
import { WIDTHS, assignStyles, keyOf, lettersOf, spareStyle } from './type.js';

const KEY = 'soty-historias';
const KEEP = 40;
const NAMES = { portada: 'Su portada', noche: 'Noche', oceano: 'Océano', violeta: 'Violeta', fucsia: 'Fucsia', brasa: 'Brasa', selva: 'Selva', color: 'Tu color', borrosa: 'Portada desenfocada', foto: 'Tu foto' };

let memory = {};
function readAll() {
    try {
        return JSON.parse(localStorage.getItem(KEY)) ?? {};
    } catch {
        return memory;
    }
}

const readEdit = (key) => {
    const { texts, widths, ...rest } = readAll()[key] ?? {};
    return { ...PLAIN, ...rest, texts: { ...texts }, widths: { ...widths } };
};

function saveEdit(key, { photo, ...edit }) {
    const all = readAll();
    delete all[key];
    // La foto pesa demasiado para guardarla: vale hasta que se cierra la página.
    all[key] = photo && edit.background === 'foto' ? { ...edit, background: PLAIN.background } : edit;
    memory = Object.fromEntries(Object.entries(all).slice(-KEEP));
    try {
        localStorage.setItem(KEY, JSON.stringify(memory));
    } catch {
        // Navegación privada o sin espacio: dura lo que dure la página.
    }
}

/** Olvida los cambios de quien no tiene cuenta. */
export function clearEdits(owner) {
    memory = Object.fromEntries(Object.entries(readAll()).filter(([key]) => !key.startsWith(`${owner}:`)));
    try {
        localStorage.setItem(KEY, JSON.stringify(memory));
    } catch {
        // Nada que borrar.
    }
}

/**
 * Una historia con sus botones y su editor. `paint(data)` la pinta con los cambios que tenga;
 * `forget(clave)` descarta el cambio de un texto y `reset()`, todos.
 */
export function wireStory(canvas, owner) {
    const figure = canvas.closest('figure');
    const actions = wireStoryActions(figure, canvas);
    const open = figure.querySelector('[data-edit]');
    const key = `${owner}:${canvas.dataset.filename}`;
    let edit = readEdit(key);
    let data = null;
    let run = 0;

    const paint = async (next = data) => {
        const mine = ++run;
        data = next;
        actions.pause();
        if (!await paintStory(canvas, data, { edit, current: () => mine === run })) return;
        actions.refresh(data, edit);
        open.disabled = false;
    };
    open.addEventListener('click', () => openEditor(canvas.dataset.story, data, edit, (changed) => {
        edit = changed;
        saveEdit(key, edit);
        paint();
    }));
    return {
        paint,
        pause: () => { run++; actions.pause(); },
        forget: (name) => { delete edit.texts[name]; delete edit.widths[name]; saveEdit(key, edit); },
        reset: () => { edit = structuredClone(PLAIN); },
    };
}

/** Lee una foto y la deja al tamaño de la historia. */
async function readBackground(file) {
    const url = URL.createObjectURL(file);
    try {
        const image = Object.assign(new Image(), { src: url });
        await image.decode();
        const scale = Math.max(W / image.naturalWidth, H / image.naturalHeight);
        const canvas = Object.assign(document.createElement('canvas'), { width: W, height: H });
        const [w, h] = [image.naturalWidth * scale, image.naturalHeight * scale];
        canvas.getContext('2d').drawImage(image, (W - w) / 2, (H - h) / 2, w, h);
        return canvas;
    } finally {
        URL.revokeObjectURL(url);
    }
}

let dialog;
let stage;

function openEditor(kind, data, saved, done) {
    dialog ??= document.querySelector('[data-story-editor]');
    const find = (name) => dialog.querySelector(`[data-${name}]`);
    const [preview, templates, backgrounds, fields, live] = ['preview', 'templates', 'backgrounds', 'fields', 'editor-live'].map(find);
    const edit = { ...saved, texts: { ...saved.texts }, widths: { ...saved.widths } };
    const listeners = new AbortController();
    const on = (target, type, handler) => target.addEventListener(type, handler, { signal: listeners.signal });
    const item = kind === 'top' ? 0 : data.winner - 1;
    const song = data.songs[item];
    let spots = [];
    let run = 0;
    let frame = 0;
    let thumbs = 0;

    // --- Pintar ---

    const paint = () => {
        const mine = ++run;
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(async () => {
            spots = await paintStory(preview, data, { kind, edit, current: () => mine === run }) ?? spots;
        });
    };
    /** Las miniaturas, de una en una para no parar la página. */
    const paintThumbs = async () => {
        const mine = ++thumbs;
        stage ??= document.createElement('canvas');
        for (const input of templates.querySelectorAll('input')) {
            await new Promise((resolve) => { setTimeout(resolve, 30); });
            if (mine !== thumbs) return;
            const thumb = input.parentElement.querySelector('canvas');
            if (await paintStory(stage, data, { kind, edit: { ...edit, template: input.value }, current: () => mine === thumbs })) {
                const ctx = thumb.getContext('2d');
                ctx.imageSmoothingQuality = 'high';
                ctx.drawImage(stage, 0, 0, thumb.width, thumb.height);
            }
        }
    };

    // --- Plantilla, fondo y vidrio ---

    const swatchOf = (name, group, content) => {
        const label = document.createElement('label');
        const input = Object.assign(document.createElement('input'), { type: 'radio', name: group, value: name, className: 'sr-only' });
        label.append(input, ...content);
        return label;
    };
    templates.replaceChildren(...Object.entries(TEMPLATES).map(([name, template]) => {
        const thumb = Object.assign(document.createElement('canvas'), { width: 216, height: 384 });
        thumb.ariaHidden = 'true';
        const label = swatchOf(name, 'template', [thumb, Object.assign(document.createElement('span'), { textContent: template.name })]);
        label.firstChild.checked = edit.template === name;
        return label;
    }));

    const base = kind === 'top' ? spareStyle(data.songs) : assignStyles(data.songs)[item];
    const paper = ({ stops }) => `linear-gradient(160deg, ${stops.join(', ')})`;
    const choices = ['portada', ...Object.keys(FONDOS), ...(canBlur(song) ? ['borrosa'] : [])];
    backgrounds.replaceChildren(...choices.map((name) => {
        const dot = document.createElement('i');
        const label = swatchOf(name, 'background', [dot, Object.assign(document.createElement('span'), { className: 'sr-only', textContent: NAMES[name] })]);
        label.title = NAMES[name];
        if (name === 'borrosa') {
            dot.className = 'is-blurred';
            dot.append(Object.assign(new Image(), { src: artOf(song).src, alt: '' }));
        } else dot.style.backgroundImage = paper(tint(base, name));
        return label;
    }));
    const [colour, photo] = [find('colour'), find('background-photo')];
    const showBackground = () => {
        const custom = edit.background.startsWith('#');
        dialog.querySelectorAll('[name="background"]').forEach((input) => { input.checked = input.value === edit.background; });
        find('background-name').textContent = NAMES[custom ? 'color' : edit.background];
        colour.parentElement.classList.toggle('is-on', custom);
        photo.parentElement.classList.toggle('is-on', edit.background === 'foto');
        if (custom) colour.value = edit.background;
        dialog.querySelectorAll('[name="glass"]').forEach((input) => { input.checked = (input.value === 'oscuro') === edit.dark; });
        find('link').checked = edit.link;
    };
    const setBackground = (background) => {
        edit.background = background;
        showBackground();
        paint();
        paintThumbs();
    };
    on(backgrounds, 'change', (event) => setBackground(event.target.value));
    on(colour, 'change', () => setBackground(colour.value));
    on(colour, 'input', () => { edit.background = colour.value; showBackground(); paint(); });
    on(photo, 'change', async () => {
        const [file] = photo.files;
        photo.value = '';
        if (!file) return;
        try {
            edit.photo = await readBackground(file);
            setBackground('foto');
            live.textContent = 'Foto puesta de fondo.';
        } catch {
            live.textContent = 'No hemos podido usar esa foto. Prueba con otra, en JPG o PNG.';
        }
    });
    on(find('glass'), 'change', (event) => {
        edit.dark = event.target.value === 'oscuro';
        paint();
        paintThumbs();
    });
    on(find('link'), 'change', (event) => { edit.link = event.target.checked; paint(); });

    // --- Textos y letras ---

    /** Las letras de un texto, escritas como el logo. Cada toque cambia el ancho de una. */
    const lettersFor = (key, box) => {
        const text = composeStory(kind, data, edit).text(key);
        const units = lettersOf(text);
        const widths = [...(edit.widths[key] ?? '').padEnd(units.length, '0')].slice(0, units.length).map((n) => Number(n) || 0);
        const show = (button, i) => {
            const width = WIDTHS[widths[i]];
            button.style.fontStretch = `${width.step}%`;
            button.dataset.width = widths[i];
            button.setAttribute('aria-label', `Letra ${i + 1}, ${units[i]}: ${width.name}`);
        };
        let next = 0;
        box.replaceChildren(...text.split(/\s+/).filter(Boolean).map((word) => {
            const group = document.createElement('span');
            for (const unit of lettersOf(word)) {
                const i = next++;
                const button = document.createElement('button');
                button.type = 'button';
                button.append(Object.assign(document.createElement('span'), { textContent: unit }));
                show(button, i);
                button.addEventListener('click', () => {
                    widths[i] = (widths[i] + 1) % WIDTHS.length;
                    edit.widths[key] = widths.join('');
                    show(button, i);
                    paint();
                });
                group.append(button);
            }
            return group;
        }));
    };

    const story = composeStory(kind, data, edit);
    const shown = kind === 'top' ? data.songs : [song];
    const fieldFor = (key, label, max, { short = label, long = false, wide = true } = {}) => {
        const node = find('field-template').content.firstElementChild.cloneNode(true);
        const part = (name) => node.querySelector(`[data-${name}]`);
        const id = `editor-${fields.querySelectorAll('.input').length}-${Math.random().toString(36).slice(2, 7)}`;
        const input = part(long ? 'long' : 'short');
        part(long ? 'short' : 'long').remove();
        const stretch = part('stretch');
        const letters = part('letters');
        Object.assign(node.querySelector('label'), { htmlFor: id, textContent: short });
        Object.assign(input, { id, maxLength: max, value: story.text(key), placeholder: story.original[key] });
        input.dataset.key = key;
        if (short !== label) input.setAttribute('aria-label', label);
        stretch.hidden = !wide;
        stretch.setAttribute('aria-label', `Alargar letras: ${label}`);
        letters.setAttribute('aria-label', `Letras de: ${label}`);
        const refresh = () => {
            const text = composeStory(kind, data, edit).text(key);
            stretch.disabled = !lettersOf(text).length;
            if (stretch.getAttribute('aria-expanded') === 'true') lettersFor(key, letters);
        };
        input.addEventListener('input', () => {
            if (input.value === story.original[key]) delete edit.texts[key];
            else edit.texts[key] = input.value;
            refresh();
            paint();
        });
        stretch.addEventListener('click', () => {
            const show = letters.hidden;
            letters.hidden = !show;
            stretch.setAttribute('aria-expanded', String(show));
            refresh();
        });
        refresh();
        return node;
    };
    const showFields = () => {
        const nodes = [fieldFor('heading', 'Título de la historia', 40, { short: 'Título' })];
        if (TEMPLATES[edit.template].word) nodes.push(fieldFor('word', 'Letras del fondo', 24));
        shown.forEach((entry, i) => {
            const place = kind === 'top' ? ` ${i + 1}` : '';
            const group = document.createElement('div');
            group.className = 'edit-song';
            if (place) group.append(Object.assign(document.createElement('b'), { textContent: i + 1, ariaHidden: 'true' }));
            group.append(
                fieldFor(`title:${keyOf(entry)}`, `Canción${place}`, 120, { short: 'Canción' }),
                fieldFor(`artist:${keyOf(entry)}`, `Artista${place}`, 120, { short: 'Artista' }),
            );
            nodes.push(group);
        });
        if (kind === 'winner') nodes.push(fieldFor('dedication', 'Dedicatoria', 140, { long: true }));
        nodes.push(fieldFor('name', 'Firma', 40));
        fields.replaceChildren(...nodes);
    };
    on(templates, 'change', (event) => {
        const word = TEMPLATES[edit.template].word;
        edit.template = event.target.value;
        if (word !== TEMPLATES[edit.template].word) showFields();
        paint();
    });

    // Tocar un texto en la historia lleva a su campo.
    on(preview, 'click', (event) => {
        const box = preview.getBoundingClientRect();
        const [x, y] = [((event.clientX - box.left) / box.width) * W, ((event.clientY - box.top) / box.height) * H];
        const near = 14;
        const spot = spots.findLast((at) => x > at.x - near && x < at.x + at.w + near && y > at.y - near && y < at.y + at.h + near);
        if (spot) fields.querySelector(`[data-key="${CSS.escape(spot.key)}"]`)?.focus();
    });

    // --- Abrir y cerrar ---

    const fresh = () => {
        showBackground();
        showFields();
        templates.querySelectorAll('input').forEach((input) => { input.checked = input.value === edit.template; });
        paint();
        paintThumbs();
    };
    on(find('restore'), 'click', () => {
        Object.assign(edit, structuredClone(PLAIN), { photo: undefined });
        fresh();
        live.textContent = 'La historia vuelve a estar como al principio.';
    });
    on(find('finish'), 'click', () => dialog.close('listo'));
    on(find('cancel'), 'click', () => dialog.close(''));
    on(dialog, 'close', () => {
        listeners.abort();
        run++;
        thumbs++;
        if (dialog.returnValue === 'listo') done(edit);
        document.documentElement.classList.remove('is-editing');
    });

    find('editor-title').textContent = kind === 'top' ? 'Personaliza tu top 5' : 'Personaliza tu canción';
    preview.setAttribute('aria-label', 'Vista previa de la historia');
    live.textContent = '';
    dialog.returnValue = '';
    dialog.showModal();
    dialog.querySelector('[data-editor-scroll]').scrollTop = 0;
    document.documentElement.classList.add('is-editing');
    loadArt(data.songs, true).then(fresh);
}
