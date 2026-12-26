// Rejilla de portadas para elegir tocando: éxitos para empezar y, al buscar, los resultados.

import { spotifyUrl } from './art.js';

const WAIT = 300;

const element = (tag, properties = {}, ...children) => {
    const node = Object.assign(document.createElement(tag), properties);
    node.append(...children);
    return node;
};

export const sameSong = (a, b) => a.title === b.title && a.artist === b.artist;

/**
 * `pick(song)` se llama al tocar una portada; `picked(song)` dice qué puesto ocupa, o 0.
 * `custom(texto)` añade al final una casilla para crear a mano lo que se buscaba.
 */
export function wireTiles(root, { pick, picked = () => 0, input = null, limit = 24, custom = null }) {
    const { popular, search, source } = root.dataset;
    const [list, title, status, note] = ['list', 'title', 'status', 'note'].map((name) => root.querySelector(`[data-tiles-${name}]`));
    const more = root.querySelector('[data-tiles-more]');
    const heading = title.textContent;
    let hits = null;
    let songs = [];
    let request;
    let timer;

    const refresh = () => [...list.children].forEach((item, i) => {
        if (!songs[i]) return;
        const place = picked(songs[i]);
        const button = item.firstElementChild;
        button.setAttribute('aria-pressed', String(place > 0));
        button.querySelector('.tile__place').textContent = place || '';
    });

    const show = (found, name, message = '') => {
        songs = found;
        title.textContent = name;
        status.textContent = message;
        if (more) more.hidden = true;
        note.textContent = found.length ? `Canciones y portadas de ${source}` : message;
        if (found.some(spotifyUrl)) note.replaceChildren('Canciones y portadas de ', element('img', { src: '/spotify-black.svg', alt: source, width: 77, height: 21 }));
        list.replaceChildren(...found.map((song) => {
            // Sin portada, o si no llega, el título hace de portada.
            const blank = element('span', { className: 'tile__blank', ariaHidden: 'true', textContent: song.title });
            const cover = song.cover ? element('img', { alt: '', width: 250, height: 250, loading: 'lazy', decoding: 'async', src: `/portadas/${song.cover}/250` }) : blank;
            cover.addEventListener('error', () => {
                // Sin imagen, que al elegirla ofrezca poner una.
                song.cover = null;
                cover.replaceWith(blank);
            });
            const button = element('button', { type: 'button', className: 'tile' },
                cover,
                element('span', { className: 'tile__place', ariaHidden: 'true' }),
                element('strong', { textContent: song.title }),
                element('small', { textContent: song.artist }));
            button.addEventListener('click', () => { pick(song); refresh(); });
            return element('li', {}, button);
        }));
        if (custom && input.value.trim().length > 1) {
            const button = element('button', { type: 'button', className: 'tile tile--new' },
                element('span', { className: 'tile__blank', ariaHidden: 'true', textContent: '+' }),
                element('strong', { textContent: 'Crear la mía' }),
                element('small', { textContent: 'Con el título, la versión y la portada que quieras' }));
            button.addEventListener('click', () => custom(input.value.trim()));
            list.append(element('li', {}, button));
        }
        refresh();
        root.hidden = false;
    };

    const get = async (url) => {
        request?.abort();
        request = new AbortController();
        const { signal } = request;
        const response = await fetch(url, { signal, headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error(String(response.status));
        const { songs: found } = await response.json();
        signal.throwIfAborted();
        return found;
    };

    const home = async () => {
        try {
            hits ??= (await get(popular)).slice(0, limit);
            if (hits.length) show(hits, heading);
            else root.hidden = true;
        } catch (error) {
            // Sin éxitos queda el buscador.
            if (error.name !== 'AbortError') root.hidden = true;
        }
    };

    // `deep`: entre los millones de canciones de MusicBrainz, que tarda unos segundos.
    const find = async (deep = false) => {
        const query = input.value.trim();
        if (query.length < 2) return home();
        const before = deep ? songs.length : 0;
        if (deep) {
            more.disabled = true;
            more.textContent = status.textContent = 'Buscando en todo el catálogo…';
        }
        try {
            const found = await get(`${search}?q=${encodeURIComponent(query)}${deep ? '&todo=1' : ''}`);
            const count = found.length === 1 ? '1 canción encontrada' : `${found.length} canciones encontradas`;
            show(found, 'Resultados', found.length ? count : 'No la encontramos. Puedes crearla tú.');
            if (more) more.hidden = deep;
            // El botón desaparece: el foco pasa a la primera canción nueva.
            if (deep) list.children[Math.min(before, found.length - 1)]?.firstElementChild.focus({ preventScroll: true });
        } catch (error) {
            if (error.name === 'AbortError') return;
            if (deep && songs.length) status.textContent = note.textContent = 'El catálogo está ocupado. Prueba otra vez en un momento.';
            else show([], 'Resultados', 'El buscador no responde. Puedes crearla tú.');
        } finally {
            if (deep) {
                more.disabled = false;
                more.textContent = moreText;
            }
        }
    };
    const moreText = more?.textContent;
    more?.addEventListener('click', () => find(true));

    input?.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => find(), WAIT);
    });
    input?.value.trim() ? find() : home();

    return { refresh };
}
