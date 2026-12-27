// La pila de tops de Social: un disco por cada top hecho, visto por el lomo. El más antiguo, abajo.
// Más tops, pila más alta: la altura es la clasificación.

import { artOf } from './art.js';
import { assignStyles, bodyText, fillBlock, paintGradient } from './type.js';

const TALLEST = matchMedia('(max-width: 52rem)').matches ? 340 : 500;
const THICKEST = 34;
/** Por debajo de esto el título no se lee: el lomo va solo con su color. */
const READABLE = 16;

/** Alto de la pila en píxeles de pantalla, para que la más alta quepa y las demás guarden proporción. */
export const pileHeight = (count, most) => Math.round(count * Math.min(THICKEST, TALLEST / Math.max(most, 1)));

export function paintPile(ctx, w, h, songs, ratio) {
    const slot = h / songs.length;
    const gap = Math.min(2 * ratio, slot * 0.12);
    const thick = slot - gap;
    const styles = assignStyles(songs.filter(Boolean));
    let next = 0;
    ctx.clearRect(0, 0, w, h);
    songs.forEach((song, i) => {
        const y = h - (i + 1) * slot + gap;
        // Nadie apila perfecto: cada disco sobresale un poco a un lado.
        const nudge = Math.sin(i * 2.4 + songs.length) * w * 0.018;
        const inset = w * 0.02;
        const [x, wide] = [inset + nudge, w - 2 * inset];
        ctx.save();
        ctx.beginPath();
        ctx.roundRect(x, y, wide, thick, Math.min(5 * ratio, thick * 0.28));
        ctx.clip();
        if (!song) {
            // De un perfil privado solo se sabe cuántos hay.
            ctx.fillStyle = 'rgb(255 255 255 / 0.2)';
            ctx.fillRect(x, y, wide, thick);
        } else {
            const style = styles[next++];
            paintGradient(ctx, { x, y, w: wide, h: thick }, style);
            const art = artOf(song);
            const side = art ? thick : 0;
            if (art) ctx.drawImage(art, x, y, side, side);
            if (thick >= READABLE * ratio) {
                const pad = thick * 0.26;
                const room = wide - side - 2 * pad;
                ctx.fillStyle = style.ink;
                // En una pila estrecha, un título largo en letras anchas no se leería.
                if (room > thick * 7) fillBlock(ctx, song.title, { ...style, x: x + side + pad, y: y + pad, w: Math.min(room, thick * (1.5 + song.title.length * 0.62)), h: thick - 2 * pad, swing: 26 });
                else bodyText(ctx, song.title, x + side + pad * 0.8, y + thick * 0.68, { size: thick * 0.56, weight: 650, maxWidth: room });
            }
        }
        // El canto de arriba coge la luz, como el resto del vidrio.
        ctx.fillStyle = 'rgb(255 255 255 / 0.28)';
        ctx.fillRect(x, y, wide, Math.max(1, ratio));
        ctx.restore();
    });
}
