// El top 5 de quien no tiene cuenta. Solo vive en su navegador; no se envía a ningún sitio
// hasta que esa persona lo guarda en su cuenta.

const KEY = 'soty-top';
const EMPTY = { songs: [], winner: 0, dedication: '', name: '' };
let memory = null;

export function readDraft() {
    try {
        const draft = JSON.parse(localStorage.getItem(KEY));
        const songs = (draft?.songs ?? []).filter((song) => song?.title && song?.artist).slice(0, 5)
            .map(({ title, artist, cover }) => ({ title: String(title), artist: String(artist), cover: cover ? String(cover) : null }));
        return { ...EMPTY, ...draft, songs };
    } catch {
        return memory ?? { ...EMPTY };
    }
}

export function saveDraft(draft) {
    memory = draft;
    try {
        localStorage.setItem(KEY, JSON.stringify(draft));
    } catch {
        // Navegación privada o sin espacio: dura lo que dure la página.
    }
}

export function clearDraft() {
    memory = null;
    try {
        localStorage.removeItem(KEY);
    } catch {
        // Nada que borrar.
    }
}
