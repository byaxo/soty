// Rejilla de portadas para elegir tocando: éxitos para empezar y, al buscar, los resultados.

import { spotifyUrl } from './art.js';

const WAIT = 300;

const element = (tag, properties = {}, ...children) => {
    const node = Object.assign(document.createElement(tag), properties);
    node.append(...children);
    return node;
};

export const sameSong = (a, b) => a.title === b.title && a.artist === b.artist;

/** `pick(song)` se llama al tocar una portada; `picked(song)` dice qué puesto ocupa, o 0. */
export function wireTiles(root, { pick, picked = () => 0, input = null, limit = 24 }) {
    const { popular, search, source } = root.dataset;
    const [list, title, status, note] = ['list', 'title', 'status', 'note'].map((name) => root.querySelector(`[data-tiles-${name}]`));
    const heading = title.textContent;
    let hits = null;
    let songs = [];
    let request;
    let timer;

    const refresh = () => [...list.children].forEach((item, i) => {
        const place = picked(songs[i]);
        const button = item.firstElementChild;
        button.setAttribute('aria-pressed', String(place > 0));
        button.querySelector('.tile__place').textContent = place || '';
    });

    const show = (found, name, message = '') => {
        songs = found;
        title.textContent = name;
        status.textContent = message;
        note.textContent = found.length ? `Canciones y portadas de ${source}` : message;
        if (found.some(spotifyUrl)) note.replaceChildren('Canciones y portadas de ', element('img', { src: '/spotify-black.svg', alt: source, width: 77, height: 21 }));
        list.replaceChildren(...found.map((song) => {
            const button = element('button', { type: 'button', className: 'tile' },
                element('img', { alt: '', width: 250, height: 250, loading: 'lazy', decoding: 'async', src: song.cover ? `/portadas/${song.cover}/250` : '/favicon.svg' }),
                element('span', { className: 'tile__place', ariaHidden: 'true' }),
                element('strong', { textContent: song.title }),
                element('small', { textContent: song.artist }));
            button.addEventListener('click', () => { pick(song); refresh(); });
            return element('li', {}, button);
        }));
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

    const find = async () => {
        const query = input.value.trim();
        if (query.length < 2) return home();
        try {
            const found = await get(`${search}?q=${encodeURIComponent(query)}`);
            const count = found.length === 1 ? '1 canción encontrada' : `${found.length} canciones encontradas`;
            show(found, 'Resultados', found.length ? count : 'No la encontramos. Puedes escribirla a mano, aquí debajo.');
        } catch (error) {
            if (error.name !== 'AbortError') show([], 'Resultados', 'El buscador no responde. Puedes escribirla a mano, aquí debajo.');
        }
    };

    input?.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(find, WAIT);
    });
    input?.value.trim() ? find() : home();

    return { refresh };
}
