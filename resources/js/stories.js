import { assignStyles, bodyBlock, bodyText, fillBlock, loadFonts, paintBand } from './type.js';

const W = 1080;
const H = 1920;
const M = 64;

// Instagram tapa unos 250 px arriba y 200 abajo con su propia interfaz: ahí no va texto.
const TOP = 250;
const BOTTOM = 1720;

function signature(ctx, name, ink) {
    fillBlock(ctx, 'soty', { x: M, y: BOTTOM - 46, w: 170, h: 62, ink, phase: 5.2, pitch: 1.9, upper: false });
    ctx.fillStyle = ink;
    ctx.textAlign = 'right';
    bodyText(ctx, name, W - M, BOTTOM - 4, { size: 38, maxWidth: 620 });
}

function topFive(ctx, { songs, period, name }) {
    const styles = assignStyles(songs);
    const heading = 118;
    const ends = [750, 968, 1186, 1404, H];
    let y = 0;

    songs.forEach((song, i) => {
        const first = i === 0;
        paintBand(ctx, {
            y, w: W, h: ends[i] - y, pad: M, position: i + 1, song, style: styles[i],
            size: first ? 42 : 34,
            inset: first ? TOP + heading - 40 : -14,
            outset: i === 4 ? H - BOTTOM + 66 : -14,
        });
        y = ends[i];
    });

    ctx.fillStyle = styles[0].ink;
    ctx.textAlign = 'left';
    bodyText(ctx, `Mi top 5 de ${period.short}`, M, TOP + 62, { size: 66, maxWidth: W - 2 * M });
    signature(ctx, name, styles[4].ink);
}

function winner(ctx, { songs, period, name, winner: position, dedication }) {
    const style = assignStyles(songs)[position - 1];
    const song = songs[position - 1];
    const maxWidth = W - 2 * M;

    ctx.fillStyle = style.bg;
    ctx.fillRect(0, 0, W, H);
    ctx.fillStyle = style.ink;
    ctx.textAlign = 'left';
    bodyText(ctx, `Mi canción de ${period.short}`, M, TOP + 62, { size: 66, maxWidth });

    const end = dedication ? 1190 : 1480;
    fillBlock(ctx, song.title, { x: M, y: TOP + 120, w: maxWidth, h: end - TOP - 120, ...style });
    ctx.fillStyle = style.ink;
    bodyText(ctx, song.artist, M, end + 82, { size: 62, maxWidth });
    if (dedication) bodyBlock(ctx, dedication, M, end + 140, { maxWidth, maxHeight: BOTTOM - 100 - end - 140, max: 58, min: 38 });

    signature(ctx, name, style.ink);
}

export async function paintStory(canvas, data) {
    canvas.width = W;
    canvas.height = H;
    await loadFonts(data.songs.map((song) => song.title + song.artist).join('') + data.name + (data.dedication ?? ''));
    (canvas.dataset.story === 'winner' ? winner : topFive)(canvas.getContext('2d'), data);
}

/** Botones de compartir y descargar de una historia ya pintada. */
export function wireStoryActions(figure, canvas) {
    const name = canvas.dataset.filename;
    const download = figure.querySelector('[data-download]');
    const share = figure.querySelector('[data-share]');

    canvas.toBlob((blob) => {
        const file = new File([blob], name, { type: 'image/png' });

        download.addEventListener('click', () => {
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = name;
            link.click();
            setTimeout(() => URL.revokeObjectURL(link.href), 10_000);
        });
        download.disabled = false;

        if (navigator.canShare?.({ files: [file] })) {
            share.hidden = false;
            share.addEventListener('click', () => navigator.share({ files: [file] }).catch(() => {}));
        }
    }, 'image/png');
}
