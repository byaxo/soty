// Buscador de canciones: el campo del título propone resultados mientras se escribe.
// Sigue el patrón «combobox» de ARIA; quien prefiera escribirla a mano puede ignorarlo.

const WAIT = 260;
const narrow = matchMedia('(max-width: 60rem)');
let count = 0;

const element = (tag, properties = {}, ...children) => {
    const node = Object.assign(document.createElement(tag), properties);
    node.append(...children);
    return node;
};

/** `pick` recibe { title, artist, cover } al elegir un resultado. */
export function wireSearch(input, { search: endpoint, source }, pick) {
    const id = `resultados-${count++}`;
    const list = element('ul', { id, role: 'listbox', ariaLabel: 'Canciones encontradas' });
    const note = element('p', { role: 'status' });
    const popup = element('div', { className: 'results', hidden: true }, list, note);
    input.after(popup);
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', id);
    input.setAttribute('aria-expanded', 'false');

    let songs = [];
    let active = -1;
    let timer;
    let request;
    let page = 0;
    let left = false;

    const open = (visible) => {
        popup.hidden = !visible;
        input.setAttribute('aria-expanded', String(visible));
        if (!visible) mark(-1);
    };

    const mark = (index) => {
        active = index;
        [...list.children].forEach((item, i) => item.setAttribute('aria-selected', String(i === index)));
        const item = list.children[index];
        if (item) {
            input.setAttribute('aria-activedescendant', item.id);
            item.scrollIntoView({ block: 'nearest' });
        } else {
            input.removeAttribute('aria-activedescendant');
        }
    };

    const close = () => {
        clearTimeout(timer);
        request?.abort();
        open(false);
    };

    const choose = (index) => {
        // La última fila no es una canción: enseña más o amplía la búsqueda.
        if (index === songs.length) return left ? search(page + 1) : search(0, true);
        close();
        pick(songs[index]);
    };

    const show = (found, message, deeper = false) => {
        songs = found;
        list.replaceChildren(...songs.map((song, i) => {
            const image = element('img', { alt: '', width: 48, height: 48, src: song.cover ? `/portadas/${song.cover}/250` : '/favicon.svg' });
            image.addEventListener('error', () => { image.src = '/favicon.svg'; }, { once: true });
            return element('li', { id: `${id}-${i}`, role: 'option' }, image, element('span', {},
                element('strong', { textContent: song.title }),
                element('small', { textContent: song.album && song.album !== song.title ? `${song.artist}, en ${song.album}` : song.artist })));
        }));
        if (deeper) list.append(element('li', { id: `${id}-${songs.length}`, role: 'option', className: 'results__more', textContent: left ? 'Ver más' : '¿No es ninguna? Buscar en todo el catálogo' }));
        note.textContent = message;
        // El logo de Spotify ya dice su nombre.
        if (songs.length && source === 'Spotify') note.replaceChildren('Resultados de ', element('img', { src: '/spotify-black.svg', alt: source, width: 77, height: 21 }));
        mark(-1);
        // En el móvil el teclado ocupa media pantalla: el campo sube para que se vean los resultados.
        if (popup.hidden && narrow.matches) input.closest('.field').scrollIntoView({ block: 'start' });
        open(true);
    };

    // `from`: qué página del catálogo propio. `deep`: entre los millones de canciones de MusicBrainz, que tarda unos segundos.
    const search = async (from = 0, deep = false) => {
        if (deep) list.lastElementChild.textContent = note.textContent = 'Buscando en todo el catálogo…';
        request?.abort();
        request = new AbortController();
        const { signal } = request;
        try {
            const response = await fetch(`${endpoint}?q=${encodeURIComponent(input.value.trim())}${deep ? '&todo=1' : ''}${from ? `&pagina=${from}` : ''}`, { signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error(String(response.status));
            const { songs: added, more = false } = await response.json();
            if (signal.aborted) return;
            const before = from ? songs.length : 0;
            const found = from ? [...songs, ...added] : added;
            [page, left] = [from, more];
            show(found, found.length ? `Resultados de ${source}` : 'No la encontramos. Puedes escribirla a mano.', !deep && source === 'MusicBrainz');
            if (from) mark(before);
        } catch {
            if (!signal.aborted) show([], 'El buscador no responde. Puedes escribirla a mano.');
        }
    };

    input.addEventListener('input', () => {
        clearTimeout(timer);
        if (input.value.trim().length < 2) return close();
        timer = setTimeout(() => search(), WAIT);
    });
    input.addEventListener('keydown', (event) => {
        if (popup.hidden) return;
        const step = { ArrowDown: 1, ArrowUp: -1 }[event.key];
        const total = list.children.length;
        if (step && total) {
            event.preventDefault();
            mark(active < 0 && step < 0 ? total - 1 : (active + step + total) % total);
        } else if (event.key === 'Enter' && active >= 0) {
            event.preventDefault();
            choose(active);
        } else if (event.key === 'Escape') {
            event.preventDefault();
            close();
        }
    });
    input.addEventListener('blur', close);
    // Con «pointerdown» el campo no pierde el foco antes de elegir.
    popup.addEventListener('pointerdown', (event) => event.preventDefault());
    list.addEventListener('click', (event) => {
        const item = event.target.closest('[role="option"]');
        if (item) choose([...list.children].indexOf(item));
    });
}
