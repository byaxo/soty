// El fondo de toda la web: el degradado de una canción, fijo detrás del vidrio.

import { loadArt } from './art.js';
import { BRAND, assignStyles, paintGradient } from './type.js';

const calm = matchMedia('(prefers-reduced-motion: reduce)');
const DURATION = 700;

export function createWall(canvas) {
    const initial = JSON.parse(canvas.dataset.wall);
    const ctx = canvas.getContext('2d');
    let style = null;
    let run = 0;
    let calls = 0;

    const render = (next) => {
        const layer = document.createElement('canvas');
        layer.width = canvas.width;
        layer.height = canvas.height;
        paintGradient(layer.getContext('2d'), { x: 0, y: 0, w: layer.width, h: layer.height }, next);
        return layer;
    };

    const resize = () => {
        canvas.width = canvas.clientWidth;
        canvas.height = canvas.clientHeight;
        ctx.drawImage(render(style), 0, 0);
    };

    /** Pasa al degradado de una canción; sin canción, vuelve al de soty. */
    const set = async (list, index = 0) => {
        const call = ++calls;
        await loadArt(list);
        if (call !== calls) return;
        const songs = list.filter((song) => song.title);
        const song = list[index]?.title ? list[index] : songs[0];
        const next = song ? assignStyles(songs)[songs.indexOf(song)] : BRAND;
        if (style && next.stops === style.stops && next.angle === style.angle) return;
        const first = !style;
        style = next;
        if (first) {
            resize();
            canvas.classList.add('is-ready');
            return;
        }

        const id = ++run;
        const to = render(next);
        if (calm.matches) return ctx.drawImage(to, 0, 0);
        const from = document.createElement('canvas');
        from.width = canvas.width;
        from.height = canvas.height;
        from.getContext('2d').drawImage(canvas, 0, 0);
        const start = performance.now();
        const frame = (now) => {
            if (id !== run) return;
            const t = Math.min(1, Math.max(0, (now - start) / DURATION));
            ctx.globalAlpha = 1;
            ctx.drawImage(from, 0, 0);
            ctx.globalAlpha = t;
            ctx.drawImage(to, 0, 0);
            ctx.globalAlpha = 1;
            if (t < 1) requestAnimationFrame(frame);
        };
        requestAnimationFrame(frame);
    };

    set(initial.songs, initial.index);

    let width = innerWidth;
    let timer;
    addEventListener('resize', () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            // En el móvil la barra del navegador cambia el alto al desplazarse: eso no cuenta.
            if (innerWidth === width && matchMedia('(pointer: coarse)').matches) return;
            width = innerWidth;
            run++;
            if (style) resize();
        }, 120);
    });

    return { set };
}
