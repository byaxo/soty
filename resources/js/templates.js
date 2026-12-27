// Las plantillas de las historias. Cada una sabe pintar el top 5 y la canción del año, y todas
// escriben con la misma pluma: así cualquier texto se puede cambiar y alargar en cualquiera.

import { artOf, spotifyUrl, tonesOfColor } from './art.js';
import { paintGlass } from './glass.js';
import { PALETTES, assignStyles, bodyBlock, bodyText, fillBlock, keyOf, paintArt, paintBand, paintCover, paintGradient, spareStyle, wideBlock } from './type.js';

export const W = 1080;
export const H = 1920;
const M = 72;

// Instagram tapa unos 250 px arriba y 200 abajo con su propia interfaz: ahí no va texto.
const TOP = 250;
const BOTTOM = 1720;
// En las plantillas con el logo en el centro, lo demás acaba aquí.
const END = BOTTOM - 206;

// En una pantalla de 360 puntos, los 4 px de esquina que pide Spotify.
const CORNER = 12;

const logo = new Image();
export const loadLogo = () => {
    logo.src ||= '/spotify-white.svg';
    return logo.decode().catch(() => {});
};

/** Recorta con esquinas redondeadas mientras dura `draw`. */
function rounded(ctx, x, y, w, h, radius, draw) {
    ctx.save();
    ctx.beginPath();
    ctx.roundRect(x, y, w, h, radius);
    ctx.clip();
    draw();
    ctx.restore();
}

/**
 * Escribe los textos de una historia por su clave, con el ancho de letra que tenga cada uno,
 * y apunta en `spots` dónde ha quedado: al tocarlo en el editor se abre su campo.
 */
function penFor(ctx, { text, widths }) {
    const spots = [];
    const mark = (key, x, y, w, h) => {
        const left = ctx.textAlign === 'center' ? x - w / 2 : ctx.textAlign === 'right' ? x - w : x;
        spots.push({ key, x: left, y, w, h });
    };
    return {
        spots,
        mark,
        line(key, x, y, { size, weight, maxWidth }) {
            if (!text(key)) return;
            mark(key, x, y - size, maxWidth, size * 1.3);
            if (widths(key)) wideBlock(ctx, text(key), widths(key), x, 0, { maxWidth, max: size, min: size * 0.45, align: ctx.textAlign, baseline: y });
            else bodyText(ctx, text(key), x, y, { size, weight, maxWidth });
        },
        block(key, x, y, options) {
            if (!text(key)) return 0;
            const used = widths(key)
                ? wideBlock(ctx, text(key), widths(key), x, y, { ...options, align: ctx.textAlign })
                : bodyBlock(ctx, text(key), x, y, options);
            mark(key, x, y, options.maxWidth, used);
            return used;
        },
        /** El texto de borde a borde, con las letras del logo. */
        fill(key, rect, style) {
            fillBlock(ctx, text(key), { ...rect, ...style, widths: widths(key) });
            spots.push({ key, ...rect });
        },
    };
}

// --- Fondo y pie -------------------------------------------------------------

/** Si el fondo puede ser la portada desenfocada. Spotify no deja tocar las suyas. */
export const canBlur = (song) => Boolean(artOf(song)) && !spotifyUrl(song);

const spread = (source, w, h) => {
    const canvas = Object.assign(document.createElement('canvas'), { width: w, height: h });
    const scale = Math.max(w / source.width, h / source.height);
    const [sw, sh] = [w / scale, h / scale];
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(source, (source.width - sw) / 2, (source.height - sh) / 2, sw, sh, 0, 0, w, h);
    return canvas;
};

/** Cuánto hay que oscurecer una imagen para que el blanco se lea hasta en su zona más clara. */
function shadeFor(source) {
    const { data } = spread(source, 18, 32).getContext('2d').getImageData(0, 0, 18, 32);
    let light = 0;
    for (let i = 0; i < data.length; i += 4) {
        const [r, g, b] = [0, 1, 2].map((at) => (data[i + at] / 255) ** 2.2);
        light = Math.max(light, 0.2126 * r + 0.7152 * g + 0.0722 * b);
    }
    return light > 0.17 ? 1 - (0.17 / light) ** (1 / 2.2) : 0;
}

function backdrop(ctx, { background, photo, song, style }) {
    const blurred = background === 'borrosa' && canBlur(song);
    if (!blurred && !(background === 'foto' && photo)) return paintGradient(ctx, { x: 0, y: 0, w: W, h: H }, style);

    let image = photo;
    if (blurred) {
        // Reducir y ampliar a pasos desenfoca igual en todos los navegadores.
        image = spread(squareOf(artOf(song)), 18, 32);
        for (const side of [36, 72, 144, 288, 576]) image = spread(image, side, (side * 16) / 9);
    }
    ctx.drawImage(spread(image, W, H), 0, 0);
    ctx.fillStyle = `rgb(8 4 20 / ${shadeFor(image)})`;
    ctx.fillRect(0, 0, W, H);
}

function squareOf(image) {
    const canvas = Object.assign(document.createElement('canvas'), { width: 128, height: 128 });
    canvas.getContext('2d').drawImage(image, 0, 0, 128, 128);
    return canvas;
}

function heading(ctx, pen, { credit }) {
    ctx.fillStyle = '#fff';
    ctx.textAlign = 'left';
    pen.line('heading', M, TOP + 58, { size: 66, weight: 600, maxWidth: W - 2 * M - (credit ? 290 : 0) });
    if (credit) ctx.drawImage(logo, W - M - 230, TOP + 4, 230, 63);
}

const wordmark = (ctx, x, y, w, h) => fillBlock(ctx, 'soty', { x, y, w, h, ink: '#fff', phase: 5.2, pitch: 1.9, upper: false });

/** El pie de siempre: el logo a la izquierda y, enfrente, la web con quien firma encima. */
function sideFoot(ctx, pen, { link, text }) {
    wordmark(ctx, M, BOTTOM - 46, 170, 62);
    ctx.fillStyle = '#fff';
    ctx.textAlign = 'right';
    pen.line('name', W - M, link ? BOTTOM - 40 : BOTTOM - 4, { size: 38, weight: 600, maxWidth: 620 });
    if (link) bodyText(ctx, link, W - M, BOTTOM + (text('name') ? 8 : -4), { size: text('name') ? 34 : 38, weight: text('name') ? 500 : 600, maxWidth: 620 });
    ctx.textAlign = 'left';
}

/** El logo en el centro, la web debajo y la firma encima: una columna que cierra la historia. */
function centreFoot(ctx, pen, { link, text }) {
    const lift = link ? 58 : 0;
    ctx.fillStyle = '#fff';
    ctx.textAlign = 'center';
    if (text('name')) pen.line('name', W / 2, BOTTOM - lift - 88, { size: 36, weight: 500, maxWidth: 760 });
    wordmark(ctx, W / 2 - 104, BOTTOM - lift - 62, 208, 74);
    if (link) bodyText(ctx, link, W / 2, BOTTOM + 2, { size: 36, weight: 600, maxWidth: 800 });
    ctx.textAlign = 'left';
}

// --- Piezas ------------------------------------------------------------------

const title = (song) => `title:${keyOf(song)}`;
const artist = (song) => `artist:${keyOf(song)}`;

/** La portada real o, si no la hay, el título llenando el cuadrado. */
function cover(ctx, story, index, x, y, side, radius = 30) {
    const song = story.songs[index];
    if (artOf(song)) return paintArt(ctx, artOf(song), x, y, side, CORNER);
    rounded(ctx, x, y, side, side, radius, () => paintCover(ctx, side, { title: story.text(title(song)) }, { ...story.styles[index], widths: story.widths(title(song)) }, { x, y }));
}

/** Placa de vidrio. Deja puesta la tinta que se lee encima. */
function slab(ctx, story, rect) {
    paintGlass(ctx, { ...rect, dark: story.dark });
    ctx.fillStyle = story.dark ? '#fff' : '#000';
    ctx.textAlign = 'left';
}

/** Número, portada, título y artista en una fila. */
function row(ctx, pen, story, index, { x, y, w, h, size = 50, side = Math.min(132, h - 24) }) {
    const song = story.songs[index];
    const ink = ctx.fillStyle;
    cover(ctx, story, index, x + 78, y + (h - side) / 2, side);
    ctx.fillStyle = ink;
    const text = x + 78 + side + 34;
    const maxWidth = x + w - text;
    bodyText(ctx, String(index + 1), x + 10, y + h / 2 + 20, { size: size + 6, weight: 600, maxWidth: 60 });
    pen.line(title(song), text, y + h / 2 - 6, { size, weight: 700, maxWidth });
    pen.line(artist(song), text, y + h / 2 + 44, { size: size - 12, weight: 500, maxWidth });
}

/** Título, artista y dedicatoria seguidos, dentro de una caja. */
function words(pen, story, { x, y, w, h, size = 68 }) {
    const song = story.songs[story.index];
    let at = y;
    at += pen.block(title(song), x, at, { maxWidth: w, maxHeight: size * 2.1, max: size, min: size * 0.55, weight: 700, leading: 1.08 }) + 4;
    pen.line(artist(song), x, at + 44, { size: 44, weight: 500, maxWidth: w });
    at += 78;
    pen.block('dedication', x, at, { maxWidth: w, maxHeight: y + h - at, max: 52, min: 30 });
}

// --- Vidrio: la plantilla de siempre --------------------------------------------

const glass = {
    name: 'Vidrio',
    side: true,
    /** La número 1 en grande y las otras cuatro en una placa de vidrio que la pisa. */
    top(ctx, pen, story) {
        const [first] = story.songs;
        const art = artOf(first);
        const box = { x: M, y: TOP + 112, w: W - 2 * M, h: art ? 560 : 590 };
        if (art) {
            paintArt(ctx, art, box.x, box.y, box.h, CORNER);
            const x = box.x + box.h + 40;
            const maxWidth = W - M - x;
            ctx.fillStyle = '#fff';
            bodyText(ctx, '1', x, box.y + 128, { size: 170, weight: 600, maxWidth });
            const used = pen.block(title(first), x, box.y + 176, { maxWidth, maxHeight: 250, max: 64, min: 36, weight: 700, leading: 1.08 });
            pen.line(artist(first), x, box.y + 176 + used + 46, { size: 40, weight: 500, maxWidth });
        } else rounded(ctx, box.x, box.y, box.w, box.h, 56, () => band(ctx, pen, story, 0, { ...box, pad: 52, size: 42, foot: 40 }));

        // Sobre las letras el vidrio pisa; sobre una portada real, no.
        const plate = { x: 40, y: box.y + box.h + (art ? 32 : -46), w: W - 80, radius: 68 };
        plate.h = BOTTOM - 102 - plate.y;
        slab(ctx, story, plate);
        const h = (plate.h - 56) / 4;
        for (let i = 1; i < 5; i++) row(ctx, pen, story, i, { x: plate.x + 40, y: plate.y + 28 + (i - 1) * h, w: plate.w - 80, h });
    },
    /** La portada (o el título a toda página, si no la hay) y una placa de vidrio. */
    winner(ctx, pen, story) {
        const song = story.songs[story.index];
        const art = artOf(song);
        const dedication = story.text('dedication');
        const top = TOP + 112;
        const plate = { x: 40, w: W - 80, radius: 68 };
        const pad = 56;
        const maxWidth = plate.w - 2 * pad;
        if (art) {
            const side = dedication ? 800 : W - 2 * M;
            paintArt(ctx, art, (W - side) / 2, top, side, CORNER);
            plate.y = top + side + 32;
        } else {
            plate.y = BOTTOM - 104 - (dedication ? 420 : 190);
            pen.fill(title(song), { x: M, y: top, w: W - 2 * M, h: plate.y + 12 - top }, story.styles[story.index]);
        }
        plate.h = BOTTOM - 104 - plate.y;
        slab(ctx, story, plate);
        const box = { x: plate.x + pad, y: plate.y + 48, w: maxWidth, h: plate.h - 84 };
        if (art) return words(pen, story, box);
        pen.line(artist(song), box.x, box.y + 64, { size: 58, weight: 700, maxWidth });
        pen.block('dedication', box.x, box.y + 100, { maxWidth, maxHeight: box.h - 100, max: 52, min: 30 });
    },
};

/** Franja de un puesto, con el título llenándola. */
function band(ctx, pen, story, index, { x, y, w, h, bare = false, ...rest }) {
    const song = story.songs[index];
    const shown = { title: story.text(title(song)), artist: story.text(artist(song)) };
    paintBand(ctx, { x, y, w, h, ...rest, position: index + 1, song: shown, style: { ...story.styles[index], widths: story.widths(title(song)) }, bare });
    pen.spots.push({ key: title(song), x, y: y + 60, w, h: h - 60 }, { key: artist(song), x, y, w, h: 60 });
}

// --- Cartel: los títulos lo llenan todo -------------------------------------------

const poster = {
    name: 'Cartel',
    top(ctx, pen, story) {
        const gap = 14;
        const [x, w] = [40, W - 80];
        let y = TOP + 104;
        const room = END - y;
        const first = room * 0.3;
        const rest = (room - first - 4 * gap) / 4;
        for (let i = 0; i < 5; i++) {
            const h = i ? rest : first;
            const art = artOf(story.songs[i]);
            const inset = 18;
            const side = h - 2 * inset;
            rounded(ctx, x, y, w, h, 40, () => {
                if (art) paintGradient(ctx, { x, y, w, h: h + 1 }, story.styles[i]);
                const shift = art ? inset + side : 0;
                band(ctx, pen, story, i, { x: x + shift, y, w: w - shift, h, pad: 34, size: 36, bare: Boolean(art) });
                if (art) paintArt(ctx, art, x + inset, y + inset, side, CORNER);
            });
            y += h + gap;
        }
    },
    winner(ctx, pen, story) {
        const song = story.songs[story.index];
        const art = artOf(song);
        const foot = 300;
        const y = END - foot;
        pen.fill(title(song), { x: M, y: TOP + 118, w: W - 2 * M, h: y - 60 - TOP - 118 }, { ...story.styles[story.index], ink: '#fff' });
        if (art) cover(ctx, story, story.index, M, y, foot);
        const x = art ? M + foot + 40 : M;
        const maxWidth = W - M - x;
        ctx.fillStyle = '#fff';
        const used = pen.block(artist(song), x, y, { maxWidth, maxHeight: 120, max: 60, min: 34, weight: 700, leading: 1.1 }) + 16;
        pen.block('dedication', x, y + used, { maxWidth, maxHeight: foot - used, max: 48, min: 28 });
    },
};

// --- Rótulo: una palabra gigante detrás del vidrio ----------------------------------

const sign = {
    name: 'Rótulo',
    word: true,
    top(ctx, pen, story) {
        const y = TOP + 104;
        pen.fill('word', { x: 40, y, w: W - 80, h: 560 }, { ...story.style, ink: '#fff' });
        // El vidrio pisa los pies de las letras: ahí se ve cómo las dobla.
        const plate = { x: 40, y: y + 470, w: W - 80, radius: 68 };
        plate.h = END - plate.y;
        slab(ctx, story, plate);
        const h = (plate.h - 40) / 5;
        for (let i = 0; i < 5; i++) row(ctx, pen, story, i, { x: plate.x + 40, y: plate.y + 20 + i * h, w: plate.w - 80, h, size: 46, side: h - 22 });
    },
    winner(ctx, pen, story) {
        const y = TOP + 104;
        const dedication = story.text('dedication');
        const side = 330;
        const plate = { x: 40, w: W - 80, h: side + 96 + (dedication ? 190 : 0), radius: 68 };
        plate.y = END - plate.h;
        pen.fill('word', { x: 40, y, w: W - 80, h: plate.y + 110 - y }, { ...story.style, ink: '#fff' });
        slab(ctx, story, plate);
        const ink = ctx.fillStyle;
        const song = story.songs[story.index];
        const [x, top] = [plate.x + 48, plate.y + 48];
        cover(ctx, story, story.index, x, top, side);
        ctx.fillStyle = ink;
        const text = x + side + 44;
        const maxWidth = plate.x + plate.w - 48 - text;
        const used = pen.block(title(song), text, top, { maxWidth, maxHeight: 210, max: 84, min: 42, weight: 700, leading: 1.05 }) + 12;
        pen.block(artist(song), text, top + used, { maxWidth, maxHeight: side - used, max: 46, min: 30, weight: 500 });
        pen.block('dedication', x, top + side + 30, { maxWidth: plate.w - 96, maxHeight: 150, max: 50, min: 30 });
    },
};

// --- Portadas: mandan las imágenes -------------------------------------------------

const covers = {
    name: 'Portadas',
    top(ctx, pen, story) {
        const gap = 22;
        const unit = (W - 2 * M - 2 * gap) / 3;
        const step = unit + gap;
        const y = TOP + 104;
        cover(ctx, story, 0, M, y, unit * 2 + gap, 44);
        [[2, 0], [2, 1], [0, 2], [1, 2]].forEach(([column, line], i) => cover(ctx, story, i + 1, M + column * step, y + line * step, unit));
        // El hueco que queda lo llena un 5 con las letras del logo.
        const [x, last] = [M + 2 * step, y + 2 * step];
        fillBlock(ctx, 'top 5', { x: x + 14, y: last + 14, w: unit - 28, h: unit - 28, ink: '#fff', phase: 5.2, pitch: 1.9, upper: false });
        ctx.fillStyle = '#fff';
        const list = y + 3 * step + 6;
        const h = (END - list) / 5;
        story.songs.forEach((song, i) => {
            const base = list + (i + 1) * h - 12;
            bodyText(ctx, String(i + 1), M, base, { size: 37, weight: 600, maxWidth: 50 });
            pen.line(title(song), M + 48, base, { size: 37, weight: 700, maxWidth: 420 });
            ctx.textAlign = 'right';
            pen.line(artist(song), W - M, base, { size: 34, weight: 500, maxWidth: 450 });
            ctx.textAlign = 'left';
        });
    },
    winner(ctx, pen, story) {
        const song = story.songs[story.index];
        const dedication = story.text('dedication');
        const y = TOP + 104;
        const side = dedication ? 780 : 900;
        cover(ctx, story, story.index, (W - side) / 2, y, side, 44);
        const box = { x: M, y: y + side + 44, w: W - 2 * M, h: dedication ? 150 : 220 };
        pen.fill(title(song), box, { ...story.styles[story.index], ink: '#fff' });
        ctx.fillStyle = '#fff';
        ctx.textAlign = 'center';
        const base = box.y + box.h + 62;
        pen.line(artist(song), W / 2, base, { size: 50, weight: 600, maxWidth: W - 2 * M });
        pen.block('dedication', W / 2, base + 24, { maxWidth: W - 2 * M, maxHeight: END - base - 24, max: 42, min: 28 });
        ctx.textAlign = 'left';
    },
};

// --- Disco: un vinilo con la portada en la galleta ------------------------------------

function vinyl(ctx, story, index, cx, cy, radius) {
    const { stops } = story.styles[index];
    ctx.save();
    ctx.shadowColor = 'rgb(0 0 0 / 0.5)';
    ctx.shadowBlur = 70;
    ctx.shadowOffsetY = 24;
    ctx.fillStyle = '#0b0a10';
    ctx.beginPath();
    ctx.arc(cx, cy, radius, 0, 2 * Math.PI);
    ctx.fill();
    ctx.restore();

    ctx.save();
    ctx.beginPath();
    ctx.arc(cx, cy, radius, 0, 2 * Math.PI);
    ctx.clip();
    // Dos reflejos enfrentados, teñidos con los colores de la canción.
    for (const turn of [-0.7, -0.7 + Math.PI]) {
        for (let i = 0; i < 26; i++) {
            const spread = 0.42 * (1 - i / 26);
            ctx.globalAlpha = 0.032;
            ctx.fillStyle = i < 12 ? stops[2] : '#fff';
            ctx.beginPath();
            ctx.moveTo(cx, cy);
            ctx.arc(cx, cy, radius, turn - spread, turn + spread);
            ctx.fill();
        }
    }
    ctx.globalAlpha = 1;
    // Surcos; cada cierto trecho, el hueco entre dos canciones.
    for (let r = radius - 10, i = 0; r > radius * 0.4; r -= 5, i++) {
        ctx.strokeStyle = i % 21 === 20 ? 'rgb(0 0 0 / 0.9)' : `rgb(255 255 255 / ${0.05 + 0.05 * Math.abs(Math.sin(i * 1.7))})`;
        ctx.lineWidth = i % 21 === 20 ? 6 : 1.5;
        ctx.beginPath();
        ctx.arc(cx, cy, r, 0, 2 * Math.PI);
        ctx.stroke();
    }
    ctx.restore();

    const label = radius * 0.36;
    const song = story.songs[index];
    ctx.save();
    ctx.beginPath();
    ctx.arc(cx, cy, label, 0, 2 * Math.PI);
    ctx.clip();
    // Spotify no deja recortar sus portadas: ahí la galleta lleva los colores.
    if (artOf(song) && !spotifyUrl(song)) ctx.drawImage(artOf(song), cx - label, cy - label, label * 2, label * 2);
    else paintGradient(ctx, { x: cx - label, y: cy - label, w: label * 2, h: label * 2 }, story.styles[index]);
    ctx.restore();
    ctx.fillStyle = '#0b0a10';
    ctx.beginPath();
    ctx.arc(cx, cy, radius * 0.028, 0, 2 * Math.PI);
    ctx.fill();
}

const record = {
    name: 'Disco',
    top(ctx, pen, story) {
        vinyl(ctx, story, 0, W / 2, TOP + 104 + 470, 470);
        const plate = { x: 40, y: TOP + 104 + 560, w: W - 80, radius: 68 };
        plate.h = END - plate.y;
        slab(ctx, story, plate);
        const h = (plate.h - 40) / 5;
        for (let i = 0; i < 5; i++) row(ctx, pen, story, i, { x: plate.x + 40, y: plate.y + 20 + i * h, w: plate.w - 80, h, size: 44, side: h - 22 });
    },
    winner(ctx, pen, story) {
        const dedication = story.text('dedication');
        vinyl(ctx, story, story.index, W / 2, TOP + 104 + 468, 468);
        const plate = { x: 40, w: W - 80, h: dedication ? 400 : 270, radius: 68 };
        plate.y = END - plate.h;
        slab(ctx, story, plate);
        words(pen, story, { x: plate.x + 56, y: plate.y + 44, w: plate.w - 112, h: plate.h - 76 });
    },
};

export const TEMPLATES = { vidrio: glass, cartel: poster, rotulo: sign, portadas: covers, disco: record };

// --- Entrada -----------------------------------------------------------------------

export const FONDOS = { noche: 0, oceano: 3, violeta: 5, fucsia: 4, brasa: 2, selva: 1 };

/** Los colores del fondo elegido, sobre el degradado que le tocaría a la historia. */
export function tint(style, background) {
    if (background in FONDOS) return { ...style, stops: PALETTES[FONDOS[background]] };
    return /^#[0-9a-f]{6}$/i.test(background) ? { ...style, stops: tonesOfColor(background) } : style;
}

/** Pinta la historia entera y devuelve dónde ha quedado cada texto. */
export function drawStory(ctx, story) {
    const { kind, songs, index } = story;
    const styles = assignStyles(songs);
    const own = kind === 'top' ? spareStyle(songs) : styles[index];
    const style = tint(own, story.background);
    const template = TEMPLATES[story.template] ?? glass;
    const full = {
        ...story,
        styles,
        style,
        song: songs[index],
        credit: kind === 'top' ? songs.some(spotifyUrl) : Boolean(spotifyUrl(songs[index])),
    };
    const pen = penFor(ctx, story);
    backdrop(ctx, full);
    heading(ctx, pen, full);
    template[kind](ctx, pen, full);
    // Al final, para que la sombra del vidrio no lo apague.
    if (template.side) sideFoot(ctx, pen, full);
    else centreFoot(ctx, pen, full);
    return pen.spots;
}
