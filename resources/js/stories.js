import { artOf, loadArt, spotifyUrl } from './art.js';
import { paintGlass } from './glass.js';
import { canPostStory, postStory, saveFile } from './phone.js';
import { assignStyles, bodyBlock, bodyText, fillBlock, loadFonts, paintArt, paintBand, paintCover, paintGradient, spareStyle } from './type.js';

const W = 1080;
const H = 1920;
const M = 72;

// Instagram tapa unos 250 px arriba y 200 abajo con su propia interfaz: ahí no va texto.
const TOP = 250;
const BOTTOM = 1720;

// En una pantalla de 360 puntos, los 4 px de esquina que pide Spotify.
const CORNER = 12;

const logo = new Image();
const loadLogo = () => {
    logo.src ||= '/spotify-white.svg';
    return logo.decode().catch(() => {});
};

function frame(ctx, style, heading, name, credit) {
    paintGradient(ctx, { x: 0, y: 0, w: W, h: H }, style);
    ctx.fillStyle = style.ink;
    ctx.textAlign = 'left';
    bodyText(ctx, heading, M, TOP + 58, { size: 66, weight: 600, maxWidth: W - 2 * M - (credit ? 290 : 0) });
    if (credit) ctx.drawImage(logo, W - M - 230, TOP + 4, 230, 63);
    fillBlock(ctx, 'soty', { x: M, y: BOTTOM - 46, w: 170, h: 62, ink: style.ink, phase: 5.2, pitch: 1.9, upper: false });
    ctx.textAlign = 'right';
    ctx.fillStyle = style.ink;
    bodyText(ctx, name, W - M, BOTTOM - 4, { size: 38, weight: 600, maxWidth: 620 });
    ctx.textAlign = 'left';
}

/** Recorta con esquinas redondeadas mientras dura `draw`. */
function rounded(ctx, x, y, w, h, radius, draw) {
    ctx.save();
    ctx.beginPath();
    ctx.roundRect(x, y, w, h, radius);
    ctx.clip();
    draw();
    ctx.restore();
}

/** La número 1 en grande y las otras cuatro en una placa de vidrio que la pisa. */
function topFive(ctx, { songs, period, name }) {
    const styles = assignStyles(songs);
    const art = artOf(songs[0]);
    frame(ctx, spareStyle(songs), `Mi top 5 de ${period.short}`, name, songs.some(spotifyUrl));

    const cover = { x: M, y: TOP + 112, w: W - 2 * M, h: art ? 560 : 590 };
    if (art) {
        paintArt(ctx, art, cover.x, cover.y, cover.h, CORNER);
        const x = cover.x + cover.h + 40;
        const maxWidth = W - M - x;
        ctx.fillStyle = '#fff';
        bodyText(ctx, '1', x, cover.y + 128, { size: 170, weight: 600, maxWidth });
        const used = bodyBlock(ctx, songs[0].title, x, cover.y + 176, { maxWidth, maxHeight: 250, max: 64, min: 36, weight: 700, leading: 1.08 });
        bodyText(ctx, songs[0].artist, x, cover.y + 176 + used + 46, { size: 40, weight: 500, maxWidth });
    } else rounded(ctx, cover.x, cover.y, cover.w, cover.h, 56, () => {
        paintBand(ctx, { ...cover, pad: 52, size: 42, position: 1, song: songs[0], style: styles[0], foot: 40 });
    });

    // Sobre las letras el vidrio pisa; sobre una portada real, no.
    const slab = { x: 40, y: cover.y + cover.h + (art ? 32 : -46), w: W - 80, radius: 68 };
    slab.h = BOTTOM - 102 - slab.y;
    paintGlass(ctx, slab);
    const row = (slab.h - 56) / 4;
    const side = Math.min(132, row - 24);
    songs.slice(1).forEach((song, i) => {
        const y = slab.y + 28 + i * row;
        const [cx, cy] = [slab.x + 118, y + (row - side) / 2];
        if (artOf(song)) paintArt(ctx, artOf(song), cx, cy, side, CORNER);
        else rounded(ctx, cx, cy, side, side, 30, () => paintCover(ctx, side, song, styles[i + 1], cx, cy));
        ctx.fillStyle = '#000';
        const text = cx + side + 34;
        const maxWidth = slab.x + slab.w - 40 - text;
        bodyText(ctx, String(i + 2), slab.x + 50, y + row / 2 + 20, { size: 56, weight: 600, maxWidth: 60 });
        bodyText(ctx, song.title, text, y + row / 2 - 6, { size: 50, weight: 700, maxWidth });
        bodyText(ctx, song.artist, text, y + row / 2 + 44, { size: 38, weight: 500, maxWidth });
    });
}

/** La portada (o el título a toda página, si no la hay) y una placa de vidrio. */
function winner(ctx, { songs, period, name, winner: position, dedication }) {
    const style = assignStyles(songs)[position - 1];
    const song = songs[position - 1];
    const art = artOf(song);
    const top = TOP + 112;
    const slab = { x: 40, w: W - 80, radius: 68 };
    const pad = 56;
    const maxWidth = slab.w - 2 * pad;
    frame(ctx, style, `Mi canción de ${period.short}`, name, spotifyUrl(song));

    if (art) {
        const side = dedication ? 800 : W - 2 * M;
        paintArt(ctx, art, (W - side) / 2, top, side, CORNER);
        slab.y = top + side + 32;
    } else {
        slab.y = BOTTOM - 104 - (dedication ? 420 : 190);
        fillBlock(ctx, song.title, { x: M, y: top, w: W - 2 * M, h: slab.y + 12 - top, ...style });
    }
    slab.h = BOTTOM - 104 - slab.y;
    paintGlass(ctx, slab);

    ctx.fillStyle = '#000';
    let y = slab.y + 48;
    if (art) y += bodyBlock(ctx, song.title, slab.x + pad, y, { maxWidth, maxHeight: 136, max: 68, min: 40, weight: 700, leading: 1.08 }) + 4;
    bodyText(ctx, song.artist, slab.x + pad, y + (art ? 44 : 64), { size: art ? 44 : 58, weight: art ? 500 : 700, maxWidth });
    y += art ? 78 : 100;
    if (dedication) bodyBlock(ctx, dedication, slab.x + pad, y, { maxWidth, maxHeight: slab.y + slab.h - 36 - y, max: 52, min: 30 });
}

export async function paintStory(canvas, data) {
    canvas.width = W;
    canvas.height = H;
    await Promise.all([
        loadFonts(data.songs.map((song) => song.title + song.artist).join('') + data.name + (data.dedication ?? '')),
        loadArt(data.songs, true),
        data.songs.some(spotifyUrl) && loadLogo(),
    ]);
    (canvas.dataset.story === 'winner' ? winner : topFive)(canvas.getContext('2d'), data);
}

/** La historia en palabras, para quien no puede ver la imagen. */
export function describeStory(kind, { songs, period, winner: position, dedication }) {
    const line = ({ title, artist }) => `${title}, de ${artist}`;
    if (kind === 'top') return `Mi top 5 de ${period.short}: ${songs.map((song, i) => `${i + 1}. ${line(song)}`).join('; ')}.`;
    return `Mi canción de ${period.short}: ${line(songs[position - 1])}.${dedication ? ` «${dedication}»` : ''}`;
}

/** Botones de una historia. `refresh(data)` los activa con lo último que se ha pintado; `pause()`, mientras cambia. */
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
    const refresh = (data) => {
        text = describeStory(canvas.dataset.story, data);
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
