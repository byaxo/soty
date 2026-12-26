import { assignStyles, drawDisc, fitDisplay, loadFonts, paintBody, paintLines } from './label.js';

const W = 1080;
const H = 1920;
const M = 84;
const INK = '#3a0a1f';
const PINK = '#f7c6d9';

// Instagram tapa unos 250 px arriba y 200 abajo con su propia interfaz: ahí no va texto.

function signature(ctx, name, color) {
    ctx.fillStyle = color;
    ctx.textAlign = 'left';
    paintLines(ctx, fitDisplay(ctx, 'soty', { maxWidth: 300, maxLines: 1, max: 64, min: 64 }), M, 1692);
    ctx.textAlign = 'right';
    paintBody(ctx, name, W - M, 1726, { size: 38, weight: 700, maxWidth: 560 });
}

function topFive(ctx, { songs, period, name }) {
    const styles = assignStyles(songs);

    ctx.fillStyle = PINK;
    ctx.fillRect(0, 0, W, H);

    ctx.fillStyle = INK;
    ctx.textAlign = 'left';
    const heading = fitDisplay(ctx, `Mi top 5 de ${period.short}`, { maxWidth: W - 2 * M, maxLines: 1, max: 120, min: 40 });
    paintLines(ctx, heading, M, 330 - heading.height / 2);

    let y = 430;
    songs.forEach((song, i) => {
        const style = styles[i];
        const first = i === 0;
        const h = first ? 390 : 205;
        const r = first ? 330 : 88;

        ctx.save();
        ctx.beginPath();
        ctx.rect(0, y, W, h + 1);
        ctx.clip();
        ctx.fillStyle = style.bg;
        ctx.fillRect(0, y, W, h + 1);
        drawDisc(ctx, { x: W - (first ? 60 : M + r), y: y + h / 2, r, song, style, vinyl: first ? 0.6 : 0.74, hole: style.bg });

        ctx.fillStyle = style.ink;
        ctx.textAlign = 'left';
        ctx.font = `800 ${first ? 150 : 84}px "Anybody 100", sans-serif`;
        ctx.textBaseline = 'middle';
        ctx.fillText(String(i + 1), M, y + h / 2);

        const x = first ? 230 : 190;
        const maxWidth = W - x - (first ? 420 : 290);
        const artist = first ? 42 : 32;
        const title = fitDisplay(ctx, song.title, { maxWidth, maxLines: 2, max: first ? 92 : 58, min: first ? 48 : 34 });
        const gap = first ? 22 : 12;
        const top = y + (h - title.height - gap - artist) / 2;
        const bottom = paintLines(ctx, title, x, top);
        paintBody(ctx, song.artist, x, bottom + gap + artist / 2, { size: artist, weight: 600, maxWidth });
        ctx.restore();

        y += h;
    });

    signature(ctx, name, INK);
}

function winner(ctx, { songs, period, name, winner: position, dedication }) {
    const style = assignStyles(songs)[position - 1];
    const song = songs[position - 1];

    ctx.fillStyle = style.bg;
    ctx.fillRect(0, 0, W, H);
    drawDisc(ctx, { x: W / 2, y: 470, r: 740, song, style, vinyl: 0.67, text: true, hole: style.bg });

    ctx.fillStyle = style.ink;
    ctx.textAlign = 'left';
    const heading = fitDisplay(ctx, `Mi canción de ${period.short}`, { maxWidth: W - 2 * M, maxLines: dedication ? 1 : 2, max: dedication ? 74 : 150, min: 40 });
    const y = paintLines(ctx, heading, M, 1250);

    if (dedication) {
        const phrase = fitBody(ctx, `«${dedication}»`, { maxWidth: W - 2 * M, maxHeight: 1660 - y - 40, max: 64, min: 38 });
        paintLines(ctx, phrase, M, y + 40);
    }

    signature(ctx, name, style.ink);
}

function fitBody(ctx, text, { maxWidth, maxHeight, max, min }) {
    const leading = 1.22;
    for (let size = max; ; size -= 2) {
        const font = `500 ${size}px "Hanken Grotesk Variable", system-ui, sans-serif`;
        ctx.font = font;
        const lines = [''];
        // Se parte por caracteres solo si una palabra no cabe entera en la línea.
        for (const word of text.split(/\s+/)) {
            const next = lines.at(-1) ? `${lines.at(-1)} ${word}` : word;
            if (ctx.measureText(next).width <= maxWidth) {
                lines[lines.length - 1] = next;
                continue;
            }
            if (lines.at(-1)) lines.push('');
            for (const char of word) {
                if (ctx.measureText(lines.at(-1) + char).width > maxWidth) lines.push('');
                lines[lines.length - 1] += char;
            }
        }
        const height = lines.length * size * leading;
        if (height <= maxHeight || size <= min) return { font, lines, size, height, leading };
    }
}

export async function paintStory(canvas, data) {
    canvas.width = W;
    canvas.height = H;
    await loadFonts(data.songs.map((song) => song.title + song.artist).join('') + data.name + (data.dedication ?? ''));
    const ctx = canvas.getContext('2d');
    (canvas.dataset.story === 'winner' ? winner : topFive)(ctx, data);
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
