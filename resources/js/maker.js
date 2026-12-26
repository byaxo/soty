// Página /crear: todo el recorrido sin cuenta, en una sola pantalla.

import { coverUrl, wirePhoto } from './cover.js';
import { clearDraft, readDraft, saveDraft } from './draft.js';
import { clearEdits, wireStory } from './editor.js';
import { sameSong, wireTiles } from './tiles.js';
import { loadFonts } from './type.js';

const SIZE = 5;
const GUEST = 'sin-cuenta';

export function wireMaker(root, { wall, paintCovers }) {
    const find = (name) => root.querySelector(`[data-${name}]`);
    const [order, result, slots, tray, trayList, live] = ['order', 'result', 'slots', 'tray', 'tray-list', 'live'].map(find);
    const undo = find('tray-undo');
    const [dedication, name, input] = ['dedication', 'name', 'tiles-input'].map(find);
    const period = JSON.parse(root.dataset.maker);
    const stories = [...root.querySelectorAll('canvas[data-story]')].map((canvas) => wireStory(canvas, GUEST));
    let draft = readDraft();
    let timer;

    /** La burbuja sobre la barra. Dura hasta el próximo cambio. */
    const remark = (message, undoable = false) => {
        tray.hidden = false;
        find('tray-note').hidden = false;
        find('tray-note-text').textContent = message;
        undo.hidden = !undoable;
    };
    const placeOf = (song) => draft.songs.findIndex((item) => sameSong(item, song)) + 1;
    const say = (message) => { live.textContent = message; };

    /** Cambia las canciones sin perder cuál es la favorita. */
    const change = (songs) => {
        const favourite = draft.songs[draft.winner - 1];
        draft.songs = songs;
        draft.winner = favourite ? songs.indexOf(favourite) + 1 : 0;
        update();
    };

    const toggle = ({ title, artist, cover }) => {
        const place = placeOf({ title, artist });
        if (place) {
            change(draft.songs.toSpliced(place - 1, 1));
            say(`Quitada: ${title}. Llevas ${draft.songs.length} de ${SIZE}.`);
        } else if (draft.songs.length === SIZE) {
            say('Ya tienes cinco. Quita una para añadir otra.');
            tray.classList.remove('is-full');
            requestAnimationFrame(() => tray.classList.add('is-full'));
            remark('Ya tienes cinco. Toca una de abajo para quitarla.');
        } else {
            change([...draft.songs, { title, artist, cover: cover ?? null }]);
            say(`Puesto ${draft.songs.length}: ${title}, de ${artist}.${draft.songs.length === SIZE ? ' Ya tienes las cinco. Ahora ordénalas y elige tu canción del año.' : ''}`);
        }
    };

    /** Quita desde la barra de abajo. Es fácil tocarla sin querer, así que se puede deshacer. */
    const drop = (index) => {
        const before = { songs: draft.songs, winner: draft.winner };
        const song = draft.songs[index];
        toggle(song);
        remark(`Quitada: ${song.title}`, true);
        undo.onclick = () => {
            Object.assign(draft, before);
            update();
            say(`Vuelve a estar: ${song.title}, puesto ${index + 1}`);
            trayList.children[index].firstElementChild.focus();
        };
        (trayList.children[Math.min(index, draft.songs.length - 1)]?.querySelector('button') ?? undo).focus({ preventScroll: true });
    };

    const move = (index, step) => {
        const songs = [...draft.songs];
        const [song] = songs.splice(index, 1);
        songs.splice(index + step, 0, song);
        change(songs);
        say(`${song.title}, ahora en el puesto ${index + step + 1}`);
        const button = slots.children[index + step].querySelector(step < 0 ? '[data-up]' : '[data-down]');
        (button.disabled ? slots.children[index + step].querySelector(step < 0 ? '[data-down]' : '[data-up]') : button).focus();
    };

    const slotOf = (song, i) => {
        const item = find('slot').content.firstElementChild.cloneNode(true);
        const part = (key) => item.querySelector(`[data-${key}]`);
        part('position').textContent = i + 1;
        Object.assign(part('cover').dataset, { title: song.title, artist: song.artist, art: song.cover ?? '' });
        item.querySelector('strong[data-title]').textContent = song.title;
        item.querySelector('span[data-artist]').textContent = song.artist;
        part('winner-title').textContent = `: ${song.title}`;
        part('winner').checked = draft.winner === i + 1;
        part('winner').addEventListener('change', () => { draft.winner = i + 1; update(false); });
        for (const [key, label] of [['up', 'Subir'], ['down', 'Bajar'], ['remove', 'Quitar']]) part(key).setAttribute('aria-label', `${label} ${song.title}`);
        part('photo-text').textContent = song.cover ? 'Cambiar portada' : 'Poner portada';
        part('photo').querySelector('input').setAttribute('aria-label', `${part('photo-text').textContent} de ${song.title}`);
        part('photo').classList.toggle('photo--missing', !song.cover);
        wirePhoto(part('photo'), {
            done: (data) => {
                song.cover = data;
                update();
                say(`Portada puesta: ${song.title}`);
                slots.children[draft.songs.indexOf(song)]?.querySelector('[data-photo] input').focus();
            },
            failed: say,
        });
        part('up').disabled = i === 0;
        part('down').disabled = i === draft.songs.length - 1;
        part('up').addEventListener('click', () => move(i, -1));
        part('down').addEventListener('click', () => move(i, 1));
        part('remove').addEventListener('click', () => {
            toggle(song);
            const next = slots.children[Math.min(i, draft.songs.length - 1)];
            (next?.querySelector('[data-remove]') ?? input).focus();
        });
        return item;
    };

    const paint = async () => {
        // Sin favorita marcada, la historia enseña la primera.
        const data = { ...draft, period, winner: draft.winner || 1 };
        for (const story of stories) await story.paint(data);
    };

    const update = (rebuild = true) => {
        const { songs } = draft;
        const full = songs.length === SIZE;
        saveDraft(draft);
        order.hidden = tray.hidden = !songs.length;
        result.hidden = !full;
        if (rebuild) {
            slots.replaceChildren(...songs.map(slotOf));
            trayList.replaceChildren(...Array.from({ length: SIZE }, (_, i) => {
                const item = document.createElement('li');
                if (!songs[i]) {
                    item.textContent = i + 1;
                    item.ariaHidden = 'true';
                    return item;
                }
                const button = Object.assign(document.createElement('button'), { type: 'button', title: `Quitar ${songs[i].title}` });
                button.setAttribute('aria-label', `Quitar ${songs[i].title}, puesto ${i + 1}`);
                button.append(songs[i].cover ? Object.assign(new Image(), { src: coverUrl(songs[i].cover, 250), alt: '' }) : String(i + 1));
                button.addEventListener('click', () => drop(i));
                item.append(button);
                return item;
            }));
            loadFonts(songs.map((song) => song.title).join('')).then(() => paintCovers(slots));
            tiles.refresh();
        }
        find('tray-note').hidden = true;
        find('tray-text').textContent = `${songs.length} de ${SIZE}`;
        Object.assign(find('tray-next'), full ? { hash: '#historias', textContent: 'Historias' } : { hash: '#ordena', textContent: 'Ordenar' });
        wall.set(songs, Math.max(0, draft.winner - 1));
        clearTimeout(timer);
        if (full) {
            stories.forEach((story) => story.pause());
            timer = setTimeout(paint, 350);
        }
    };

    const tiles = wireTiles(root.querySelector('[data-tiles]'), { pick: toggle, picked: placeOf, input, custom: (text) => {
        const box = root.querySelector('.byhand');
        box.open = true;
        const [title, artist] = ['title', 'artist'].map((key) => box.querySelector(`[name="${key}"]`));
        title.value ||= text;
        box.scrollIntoView({ block: 'center' });
        (title.value === text ? artist : title).focus({ preventScroll: true });
    } });

    [[dedication, 'dedication'], [name, 'name']].forEach(([field, key]) => {
        field.value = draft[key];
        field.addEventListener('input', () => {
            draft[key] = field.value.trim();
            // Lo último que se escribe manda sobre lo cambiado en el editor.
            stories.forEach((story) => story.forget(key));
            update(false);
        });
    });
    // Canción a medida: título, artista, versión y portada los pone la persona.
    const custom = find('byhand');
    const [photo, preview, note] = ['photo', 'photo-preview', 'byhand-note'].map(find);
    let cover = null;
    const setCover = (data) => {
        cover = data;
        preview.hidden = !data;
        if (data) preview.src = data;
        else preview.removeAttribute('src');
        photo.querySelector('[data-photo-text]').textContent = data ? 'Cambiar portada' : 'Poner portada';
    };
    const tell = (message) => { note.textContent = message; };
    wirePhoto(photo, { done: (data) => { setCover(data); tell('Portada lista.'); }, failed: tell });
    custom.addEventListener('submit', (event) => {
        event.preventDefault();
        const text = (key) => custom.elements[key].value.trim();
        const version = text('version').replace(/^\((.*)\)$/, '$1');
        const song = { title: `${text('title')}${version ? ` (${version})` : ''}`.slice(0, 120), artist: text('artist'), cover };
        if (!text('title') || !song.artist) return;
        if (placeOf(song)) return tell('Esa canción ya está en tu top 5.');
        toggle(song);
        if (!placeOf(song)) return tell('Ya tienes cinco. Quita una para añadir esta.');
        custom.reset();
        setCover(null);
        tell(`Añadida: ${song.title}`);
        custom.elements.title.focus();
    });
    find('reset').addEventListener('click', () => {
        clearDraft();
        clearEdits(GUEST);
        stories.forEach((story) => story.reset());
        draft = readDraft();
        dedication.value = name.value = '';
        update();
        say('Top 5 vacío.');
        input.focus();
        scrollTo({ top: 0 });
    });
    update();
}
