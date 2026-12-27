import { loadArt, spotifyUrl } from './art.js';
import { canPostStory, postStory, saveFile } from './phone.js';
import { H, TEMPLATES, W, drawStory, loadLogo } from './templates.js';
import { keyOf, loadFonts } from './type.js';

/** Como sale una historia si no se toca nada. */
export const PLAIN = { template: 'vidrio', background: 'portada', dark: false, link: true, texts: {}, widths: {} };

/** Junta las canciones con los cambios del editor. `text(clave)` da lo que se ve escrito. */
export function composeStory(kind, data, edit = PLAIN) {
    const { short } = data.period;
    const songs = {};
    data.songs.forEach((song) => {
        songs[`title:${keyOf(song)}`] = song.title;
        songs[`artist:${keyOf(song)}`] = song.artist;
    });
    const original = {
        heading: kind === 'top' ? data.period.title ?? `Mi top 5 de ${short}` : `Mi canción de ${short}`,
        word: short,
        name: data.name ?? '',
        dedication: data.dedication ?? '',
        ...songs,
    };
    // Una canción sin título no dice nada: si se borra, vuelve el suyo.
    const text = (key) => {
        const own = edit.texts[key]?.trim();
        return own || (own === undefined || key in songs ? original[key] : '');
    };
    return {
        kind,
        original,
        text,
        songs: data.songs,
        index: kind === 'top' ? 0 : data.winner - 1,
        template: edit.template in TEMPLATES ? edit.template : 'vidrio',
        background: edit.background,
        dark: edit.dark,
        photo: edit.photo,
        link: edit.link ? location.host : '',
        widths: (key) => (/[1-9]/.test(edit.widths[key] ?? '') ? edit.widths[key] : undefined),
    };
}

/** Pinta una historia en su lienzo. Si mientras carga ha dejado de hacer falta, no toca nada. */
export async function paintStory(canvas, data, { edit = PLAIN, kind = canvas.dataset.story, current = () => true } = {}) {
    const story = composeStory(kind, data, edit);
    await Promise.all([
        loadFonts(Object.keys(story.original).map(story.text).join('') + story.link),
        loadArt(data.songs, true),
        data.songs.some(spotifyUrl) && loadLogo(),
    ]);
    if (!current()) return null;
    if (canvas.width !== W) [canvas.width, canvas.height] = [W, H];
    return drawStory(canvas.getContext('2d'), story);
}

/** La historia en palabras, para quien no puede ver la imagen. */
export function describeStory(kind, data, edit) {
    const { songs, index, text } = composeStory(kind, data, edit);
    const line = (song) => `${text(`title:${keyOf(song)}`)}, de ${text(`artist:${keyOf(song)}`)}`;
    const heading = text('heading') ? `${text('heading')}: ` : '';
    if (kind === 'top') return `${heading}${songs.map((song, i) => `${i + 1}. ${line(song)}`).join('; ')}.`;
    return `${heading}${line(songs[index])}.${text('dedication') ? ` «${text('dedication')}»` : ''}`;
}

/** Botones de una historia. `refresh(data, edit)` los activa con lo último que se ha pintado; `pause()`, mientras cambia. */
export function wireStoryActions(figure, canvas) {
    const [download, post, describe] = ['download', 'post', 'describe'].map((name) => figure.querySelector(`[data-${name}]`));
    const status = figure.querySelector('[data-story-status]');
    let file = null;
    let text = '';

    download.addEventListener('click', async () => {
        status.textContent = await saveFile(file) ? 'Imagen descargada.' : 'No se ha podido guardar la imagen. Prueba otra vez.';
    });
    post.addEventListener('click', async () => {
        status.textContent = await postStory(file, post.dataset.post) ? '' : 'No se ha podido abrir Instagram. Descarga la imagen y súbela desde allí.';
    });
    describe.addEventListener('click', () => navigator.clipboard.writeText(text).then(
        () => { status.textContent = 'Texto copiado. Pégalo junto a la imagen para quien no pueda verla.'; },
        () => { status.textContent = text; },
    ));

    const pause = () => { download.disabled = post.disabled = true; };
    const refresh = (data, edit) => {
        text = describeStory(canvas.dataset.story, data, edit);
        canvas.setAttribute('aria-label', `Historia. ${text}`);
        describe.hidden = !navigator.clipboard;
        // La imagen se prepara antes de pulsar: al compartir, el navegador no deja esperar.
        canvas.toBlob((blob) => {
            file = new File([blob], canvas.dataset.filename, { type: 'image/png' });
            download.disabled = post.disabled = false;
            post.hidden = !canPostStory(file);
        }, 'image/png');
    };
    return { refresh, pause };
}
