import { loadArt, spotifyUrl } from './art.js';
import { isOwn, uploadCover, wirePhoto } from './cover.js';
import { wireLenses } from './lens.js';
import { BRAND, assignStyles, fillBlock, loadFonts, paintCover, paintPoster } from './type.js';
import { clearDraft, readDraft, saveDraft } from './draft.js';
import { wireMaker } from './maker.js';
import { saveFile } from './phone.js';
import { paintPile, pileHeight } from './pile.js';
import { wireSocial } from './social.js';
import { wireStory } from './editor.js';
import { paintStory } from './stories.js';
import { wireSearch } from './search.js';
import { sameSong, wireTiles } from './tiles.js';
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
        // La inicial de una foto va dentro de un círculo: necesita más aire.
        paintCover(ctx, w, songs[i], style, 'initial' in covers[i].dataset ? { margin: 0.27 } : {});
    });
}

// Un perfil puede tener cientos de portadas: cada grupo se pinta al acercarse a la pantalla.
const near = new IntersectionObserver((entries) => entries.forEach(({ isIntersecting, target }) => {
    if (!isIntersecting) return;
    near.unobserve(target);
    paintCovers(target);
}), { rootMargin: '600px' });

function paintAll() {
    document.querySelectorAll('[data-covers]').forEach((group) => {
        near.unobserve(group);
        near.observe(group);
    });
    document.querySelectorAll('canvas[data-poster]').forEach((canvas) => {
        const songs = JSON.parse(canvas.dataset.poster);
        loadArt(songs).then(() => {
            const { ctx, w, h } = fit(canvas);
            paintPoster(ctx, w, h, songs);
        });
    });
    document.querySelectorAll('canvas[data-pile]').forEach((canvas) => {
        const songs = JSON.parse(canvas.dataset.pile);
        canvas.style.height = `${pileHeight(songs.length, Number(canvas.dataset.most))}px`;
        loadArt(songs).then(() => {
            const { ctx, w, h } = fit(canvas);
            paintPile(ctx, w, h, songs, w / canvas.clientWidth);
        });
    });
    document.querySelectorAll('canvas[data-letters]').forEach((canvas) => {
        const { ctx, w, h } = fit(canvas);
        ctx.clearRect(0, 0, w, h);
        fillBlock(ctx, canvas.dataset.letters, { ...BRAND, x: 0, y: 0, w, h, phase: canvas.dataset.phase * 1.7 });
    });
}

const written = [...document.querySelectorAll('[data-title], [data-poster], [data-letters], [data-pile]')]
    .map(({ dataset }) => (dataset.title ?? '') + (dataset.artist ?? '') + (dataset.poster ?? '') + (dataset.letters ?? '') + (dataset.pile ?? '')).join('');
loadFonts(written).then(paintAll);

let resizing;
addEventListener('resize', () => {
    clearTimeout(resizing);
    resizing = setTimeout(paintAll, 120);
});

// --- Fondo y vidrio --------------------------------------------------------

const wall = createWall(document.querySelector('[data-wall]'));
wireLenses(document.querySelectorAll('[data-lens]'));

wireSocial({ wall });

const maker = document.querySelector('[data-maker]');
if (maker) wireMaker(maker, { wall, paintCovers });

// Portada: la canción que buscas ocupa el primer puesto, la historia y el fondo.
const stage = document.querySelector('[data-stage]');
if (stage) {
    const data = JSON.parse(stage.dataset.stage);
    const input = stage.querySelector('[data-stage-title]');
    const list = stage.querySelector('[data-covers]');
    const story = stage.querySelector('[data-story]');
    const next = stage.querySelector('[data-stage-next]');
    let chosen = null;

    const show = (song) => {
        chosen = song;
        input.value = song.title;
        data.songs[0] = song;
        data.period = { short: stage.dataset.year };
        data.dedication = 'Aquí va la frase que le dediques.';
        Object.assign(list.querySelector('canvas').dataset, { title: song.title, artist: song.artist, art: song.cover ?? '' });
        list.querySelector('[data-first-title]').textContent = song.title;
        list.querySelector('[data-first-artist]').textContent = song.artist;
        stage.querySelector('[data-stage-live]').textContent = `Elegida: ${song.title}, de ${song.artist}`;
        loadFonts(song.title).then(() => paintCovers(list));
        paintStory(story, data);
        wall.set(data.songs);
    };
    wireSearch(input, input.dataset, show);
    paintStory(story, data);
    next.addEventListener('click', () => {
        const draft = readDraft();
        if (chosen && draft.songs.length < 5 && !draft.songs.some((song) => sameSong(song, chosen))) {
            draft.songs.push({ title: chosen.title, artist: chosen.artist, cover: chosen.cover });
            saveDraft(draft);
        }
    });
    wireTiles(document.querySelector('[data-tiles]'), {
        limit: 12,
        picked: (song) => Number(Boolean(chosen) && sameSong(song, chosen)),
        pick: (song) => {
            show(song);
            stage.scrollIntoView({ behavior: calm.matches ? 'auto' : 'smooth' });
            next.focus({ preventScroll: true });
        },
    });
}

// Al elegir la favorita, su degradado pasa al fondo.
const choices = [...document.querySelectorAll('.choice')];
if (choices.length && !document.querySelector('.choice :checked') && document.querySelector('[data-draft]')) {
    // Viene de hacer su top 5 sin cuenta: la favorita y la frase ya las había puesto.
    const { songs, winner, dedication } = readDraft();
    const index = choices.findIndex((item) => songs[winner - 1] && sameSong(songOf(item.querySelector('canvas')), songs[winner - 1]));
    if (index >= 0) {
        choices[index].querySelector('input').checked = true;
        document.getElementById('dedication').value ||= dedication;
    }
    document.querySelector('main form').addEventListener('submit', clearDraft);
}
choices.forEach((choice, index) => choice.addEventListener('change', () => {
    wall.set(choices.map((item) => songOf(item.querySelector('canvas'))), index);
}));

// --- Editor del top 5 -----------------------------------------------------

const editor = document.querySelector('[data-editor]');
if (editor) {
    const list = editor.querySelector('[data-rows]');
    const live = editor.querySelector('[data-live]');
    const rows = () => [...list.children];
    const token = editor.querySelector('[name="_token"]').value;
    let dirty = false;
    // Fotos que aún están subiendo: guardar las espera.
    const uploads = new Set();
    const upload = (data) => {
        const task = uploadCover(data, token);
        const done = task.catch(() => {}).then(() => uploads.delete(done));
        uploads.add(done);
        return task;
    };

    const fieldsOf = (row) => [...row.querySelectorAll('[name^="songs["]')];
    const filled = (row) => fieldsOf(row).some((field) => field.value.trim());

    /** Vacía un puesto entero, con su reseña. Es fácil tocarlo sin querer, así que se puede deshacer. */
    const drop = (row) => {
        const before = fieldsOf(row).map((field) => field.value);
        const name = row.querySelector('[data-title-input]').value.trim() || 'la canción';
        const note = row.querySelector('[data-removed]');
        const write = (values) => {
            fieldsOf(row).forEach((field, i) => { field.value = values[i]; });
            row.querySelector('textarea').dispatchEvent(new Event('input', { bubbles: true }));
            dirty = true;
            refresh();
        };
        write(before.map(() => ''));
        note.querySelector('[data-removed-text]').textContent = `Has quitado ${name}.`;
        note.hidden = false;
        live.textContent = `Quitada: ${name}. El puesto ${rows().indexOf(row) + 1} queda libre.`;
        const undo = note.querySelector('[data-undo]');
        undo.onclick = () => {
            write(before);
            live.textContent = `Vuelve a estar: ${name}`;
            row.querySelector('[data-remove]').focus();
        };
        undo.focus({ preventScroll: true });
    };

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
            const photo = row.querySelector('[data-photo]');
            photo.hidden = !canvas.dataset.title;
            photo.classList.toggle('photo--missing', !canvas.dataset.art);
            const photoText = photo.querySelector('[data-photo-text]');
            photoText.textContent = canvas.dataset.art ? 'Cambiar portada' : 'Poner portada';
            photo.querySelector('input').setAttribute('aria-label', `${photoText.textContent} de ${canvas.dataset.title}`);
            const remove = row.querySelector('[data-remove]');
            remove.disabled = !filled(row);
            remove.setAttribute('aria-label', canvas.dataset.title ? `Quitar ${canvas.dataset.title}` : `Vaciar el puesto ${i + 1}`);
            if (filled(row)) row.querySelector('[data-removed]').hidden = true;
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
        const button = event.target.closest('[data-up], [data-down], [data-remove]');
        if (!button) return;
        if ('remove' in button.dataset) drop(button.closest('[data-row]'));
        else move(button.closest('[data-row]'), 'up' in button.dataset ? -1 : 1);
    });
    list.addEventListener('input', (event) => {
        dirty = true;
        // Otro título ya no es la canción elegida: su portada no vale.
        const cover = event.target.closest('[data-row]').querySelector('[data-cover-input]');
        if (event.target.matches('[data-title-input]') && !isOwn(cover.value)) cover.value = '';
        if (!event.target.matches('textarea')) refresh();
    });
    rows().forEach((row) => {
        const field = (name) => row.querySelector(`[data-${name}-input]`);
        wirePhoto(row.querySelector('[data-photo]'), {
            done: async (data) => {
                field('cover').value = await upload(data);
                dirty = true;
                live.textContent = `Portada puesta: ${field('title').value}`;
                refresh();
            },
            failed: (message) => { row.querySelector('[data-photo-text]').textContent = message; },
        });
        wireSearch(field('title'), editor.dataset, async (song) => {
            ['title', 'artist', 'cover'].forEach((name) => { field(name).value = song[name] ?? ''; });
            dirty = true;
            live.textContent = `Elegida: ${song.title}, de ${song.artist}`;
            await loadFonts(song.title);
            refresh();
        });
    });
    const fill = (row, song) => ['title', 'artist', 'cover'].forEach((name) => { row.querySelector(`[data-${name}-input]`).value = song[name] ?? ''; });
    const blank = () => rows().find((row) => !row.querySelector('[data-title-input]').value.trim());
    const placeOf = (song) => rows().findIndex((row) => sameSong(songOf(row.querySelector('canvas')), song)) + 1;
    const tiles = document.querySelector('[data-tiles]');
    if (tiles) {
        wireTiles(tiles, {
            limit: 12,
            picked: placeOf,
            pick: (song) => {
                const place = placeOf(song);
                const row = place ? rows()[place - 1] : blank();
                if (!row) return void (live.textContent = 'Ya tienes cinco. Quita una para añadir otra.');
                if (place && row.querySelector('textarea').value.trim()) return void (live.textContent = 'Esa canción ya tiene reseña. Bórrala antes de quitarla.');
                fill(row, place ? {} : song);
                dirty = true;
                live.textContent = place ? `Quitada: ${song.title}` : `Puesto ${rows().indexOf(row) + 1}: ${song.title}, de ${song.artist}`;
                loadFonts(song.title).then(refresh);
                refresh();
            },
        });
    }
    // El top 5 hecho antes de tener cuenta pasa al formulario; se guarda cuando se pulse el botón.
    if ('draft' in editor.dataset && rows().every((row) => !row.querySelector('[data-title-input]').value)) {
        const { songs } = readDraft();
        songs.forEach((song, i) => {
            const own = isOwn(song.cover);
            fill(rows()[i], own ? { ...song, cover: '' } : song);
            // Hasta ahora la foto solo estaba en este navegador.
            if (own) {
                upload(song.cover).then(
                    (cover) => { fill(rows()[i], { ...song, cover }); refresh(); },
                    () => { live.textContent = rows()[i].querySelector('[data-photo-text]').textContent = 'La foto no se ha guardado. Vuelve a ponerla'; },
                );
            }
        });
        if (songs.length) {
            dirty = true;
            editor.querySelector('[data-imported]').hidden = false;
        }
    }
    // Un alfabeto nuevo puede necesitar otra parte de la fuente: se carga al salir del campo.
    list.addEventListener('change', (event) => loadFonts(event.target.value).then(refresh));
    editor.addEventListener('submit', (event) => {
        if (uploads.size) {
            event.preventDefault();
            live.textContent = 'Guardando tus portadas…';
            Promise.all(uploads).then(() => editor.requestSubmit());
            return;
        }
        dirty = false;
    });
    addEventListener('beforeunload', (event) => { if (dirty) event.preventDefault(); });
    refresh();
}

// --- Historias ------------------------------------------------------------

document.querySelectorAll('[data-stories]').forEach((section) => {
    const data = JSON.parse(section.dataset.stories);
    section.querySelectorAll('canvas[data-story]').forEach((canvas) => {
        if (canvas.closest('figure')?.querySelector('[data-edit]')) wireStory(canvas, section.dataset.owner).paint(data);
        else paintStory(canvas, data);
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

// Código de recuperación: copiarlo o guardarlo sin que salga del navegador.
const code = document.querySelector('[data-code]');
if (code) {
    const say = (text) => { code.querySelector('[data-code-status]').textContent = text; };
    const copy = code.querySelector('[data-code-copy]');
    copy.hidden = !navigator.clipboard;
    copy.addEventListener('click', () => navigator.clipboard.writeText(code.dataset.code).then(
        () => { copy.textContent = 'Copiado'; say('Código copiado.'); },
        () => say('No se ha podido copiar. Selecciónalo a mano.'),
    ));
    code.querySelector('[data-code-save]').addEventListener('click', async () => {
        const text = `Código de recuperación de soty (${location.host}): ${code.dataset.code}\n`;
        const saved = await saveFile(new File([text], 'soty-codigo-de-recuperacion.txt', { type: 'text/plain' }));
        say(saved ? 'Archivo guardado.' : 'No se ha podido guardar. Cópialo a mano.');
    });
    code.hidden = false;
}
