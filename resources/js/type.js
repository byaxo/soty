// El título es la portada: llena su espacio de borde a borde y cada letra tiene su
// propia anchura, como una onda. El degradado y la onda salen siempre del
// título y el artista.

import { artOf, tonesFor } from './art.js';
import latin from '@fontsource-variable/anybody/files/anybody-latin-standard-normal.woff2?url';
import latinExt from '@fontsource-variable/anybody/files/anybody-latin-ext-standard-normal.woff2?url';

// Todos los tonos dan al menos 4,5:1 con blanco: encima siempre va texto blanco.
export const PALETTES = [
    ['#2400a9', '#6a0a8c', '#d3182a'], // noche
    ['#003f5c', '#00695a', '#4a7a00'], // selva
    ['#6b0f2e', '#c2330a', '#a85a00'], // brasa
    ['#0a1a6b', '#0057c2', '#007a99'], // océano
    ['#4a0080', '#b0109a', '#e01a5a'], // fucsia
    ['#1b1464', '#5b3fd6', '#a53fc8'], // violeta
];
const INK = '#ffffff';
const EMPTY = { stops: ['#e9e9ee', '#e4e4ea', '#dedee6'], angle: 1.2, ink: '#56565f', plain: true };

/** El degradado de soty, para cuando todavía no hay canción. */
export const BRAND = { stops: PALETTES[0], angle: 2, ink: INK, phase: 1.2, pitch: 1.1 };

const STEPS = Array.from({ length: 11 }, (_, i) => 50 + i * 10);
const EM = 100;
const BODY = '"Hanken Grotesk Variable", system-ui, sans-serif';
const FALLBACK = '"Hanken Grotesk Variable", system-ui, sans-serif';
const fontAt = (step) => `850 ${EM}px "Anybody ${step}", ${FALLBACK}`;

// El lienzo no sabe pedir una anchura concreta de una fuente variable, así que cada
// anchura se registra como una familia propia. El archivo solo se descarga una vez.
for (const step of STEPS) {
    for (const [url, unicodeRange] of [
        [latin, 'U+0-FF, U+131, U+152-153, U+2C6, U+2DA, U+2DC, U+2013-2014, U+2018-201A, U+201C-201E, U+2022, U+2026, U+20AC'],
        [latinExt, 'U+100-130, U+132-151, U+154-24F, U+1E00-1EFF'],
    ]) {
        document.fonts.add(new FontFace(`Anybody ${step}`, `url(${url})`, { weight: '100 900', stretch: `${step}%`, unicodeRange }));
    }
}

/** Los lienzos no esperan a las fuentes: hay que cargarlas antes de medir o dibujar. */
export async function loadFonts(text = '') {
    const sample = `Aá${text}${text.toLocaleUpperCase('es')}`;
    await Promise.all([
        ...STEPS.map((step) => document.fonts.load(fontAt(step), sample)),
        document.fonts.load(`500 40px ${BODY}`, sample),
        document.fonts.load(`700 40px ${BODY}`, sample),
    ]).catch(() => {});
    glyphs.clear();
    layouts.clear();
}

function hash(text) {
    let h = 2166136261;
    for (const char of text) h = Math.imul(h ^ char.codePointAt(0), 16777619);
    return (h ^ (h >>> 15)) >>> 0;
}

export const keyOf = (song) => `${song.title}|${song.artist}`.toLowerCase().trim();

/** Reparte colores sin repetir dentro de un mismo grupo y sin depender del orden. */
export function assignStyles(songs) {
    const taken = new Set();
    const styles = new Map();

    const tones = new Map(songs.map((song) => [keyOf(song), tonesFor(song)]));
    [...tones.keys()].sort().forEach((key) => {
        const seed = hash(key);
        // Con portada, los colores son los suyos.
        if (tones.get(key)) return styles.set(key, { stops: tones.get(key), ink: INK, ...waveOf(seed) });
        let index = seed % PALETTES.length;
        for (let i = 0; i < PALETTES.length && taken.has(index); i++) index = (index + 1) % PALETTES.length;
        taken.add(index);
        styles.set(key, { stops: PALETTES[index], ink: INK, ...waveOf(seed) });
    });

    return songs.map((song) => styles.get(keyOf(song)));
}

/** Fondo para un grupo: el de la portada de la primera o, si no tiene, una paleta que nadie use. */
export function spareStyle(songs) {
    if (tonesFor(songs[0])) return assignStyles(songs)[0];
    const used = assignStyles(songs).map((style) => style.stops);
    return { ...BRAND, stops: PALETTES.find((stops) => !used.includes(stops)) ?? PALETTES[0] };
}

const waveOf = (seed) => ({ angle: 0.9 + ((seed >>> 20) % 135) / 100, phase: ((seed >>> 4) % 628) / 100, pitch: 0.55 + ((seed >>> 12) % 100) / 110 });

// --- Medidas ----------------------------------------------------------------

const probe = document.createElement('canvas').getContext('2d');
const glyphs = new Map();

// El espacio no sigue la onda: si se estrecha, las palabras se pegan.
const SPACE = { width: 34, up: 0, down: 0 };

function glyph(unit, step) {
    if (unit === ' ') return SPACE;
    const key = `${step}${unit}`;
    let box = glyphs.get(key);
    if (!box) {
        probe.font = fontAt(step);
        const m = probe.measureText(unit);
        box = { width: m.width, up: m.actualBoundingBoxAscent, down: Math.max(0, m.actualBoundingBoxDescent) };
        glyphs.set(key, box);
    }
    return box;
}

const segmenter = new Intl.Segmenter('es', { granularity: 'grapheme' });
// Árabe, devanagari y otras escrituras se rompen si se pintan letra a letra: van enteras.
const SEPARABLE = /^[\p{Script=Latin}\p{Script=Cyrillic}\p{Script=Greek}\p{Script=Han}\p{Script=Hiragana}\p{Script=Katakana}\p{Script=Hangul}\p{N}\p{P}\p{S}\p{M}\s]+$/u;
const unitsOf = (line) => (SEPARABLE.test(line) ? [...segmenter.segment(line)].map((s) => s.segment) : [line]);

/** Las letras que se pueden alargar una a una, sin los espacios. Las escrituras ligadas no se pueden separar. */
export const lettersOf = (text) => (SEPARABLE.test(text) ? unitsOf(text).filter((unit) => unit.trim()) : []);

// Lo que puede medir cada letra cuando se elige a mano, como en el logo: normal, ancha, muy ancha y estrecha.
// `wave` es su sitio en la onda de un bloque que llena su espacio; `step` y `scale`, su tamaño en una línea suelta.
export const WIDTHS = [
    { name: 'normal', wave: -0.5, step: 80, scale: 1 },
    { name: 'ancha', wave: 1.1, step: 150, scale: 1 },
    { name: 'muy ancha', wave: 1.4, step: 150, scale: 1.75 },
    { name: 'estrecha', wave: -1.4, step: 50, scale: 0.9 },
];

/** Reparte los anchos elegidos («0210») entre las letras. Los espacios no cuentan. */
const widthsFor = (widths) => {
    let next = 0;
    return (unit) => (unit.trim() ? WIDTHS[widths[next++]] ?? WIDTHS[0] : WIDTHS[0]);
};

const naturalWidth = (line) => unitsOf(line).reduce((sum, unit) => sum + glyph(unit, 100).width, 0);

/** Parte las palabras en `count` líneas lo más parejas posible. */
function split(words, count) {
    if (count === 1) return [words.join(' ')];
    let best = null;
    for (let i = 1; i <= words.length - count + 1; i++) {
        const lines = [words.slice(0, i).join(' '), ...split(words.slice(i), count - 1)];
        const widest = Math.max(...lines.map(naturalWidth));
        if (!best || widest < best.widest) best = { lines, widest };
    }
    return best.lines;
}

/** Decide en cuántas líneas va un texto para llenar w × h deformando lo menos posible. */
function compose(text, w, h) {
    const key = `${w}|${h}|${text}`;
    if (!layouts.has(key)) {
        if (layouts.size > 60) layouts.clear();
        layouts.set(key, arrange(text, w, h));
    }
    return layouts.get(key);
}

const layouts = new Map();
const MAX_WORDS = 14;

function arrange(text, w, h) {
    const words = text.trim().split(/\s+/);
    if (words.length > MAX_WORDS) words.splice(MAX_WORDS, Infinity, '…');
    let best = null;

    for (let count = 1; count <= Math.min(words.length, 5); count++) {
        const lines = split(words, count).map((line) => {
            const units = unitsOf(line);
            const boxes = units.map((unit) => glyph(unit, 100));
            const up = Math.max(...boxes.map((box) => box.up), 1);
            const down = Math.max(...boxes.map((box) => box.down));
            // Alto que tendría la línea si llenase el ancho sin deformarse.
            return { units, up, down, ideal: (w / naturalWidth(line)) * (up + down) };
        });
        const cap = Math.min(...lines.map((line) => line.ideal)) * 1.9;
        lines.forEach((line) => { line.ideal = Math.min(line.ideal, cap); });
        const total = lines.reduce((sum, line) => sum + line.ideal, 0);
        const strain = Math.abs(Math.log(h / total));
        if (!best || strain < best.strain) best = { lines, total, strain };
    }
    return best;
}

const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

/**
 * Llena el rectángulo con el texto. `swing` es cuánto varían las letras entre sí
 * y `shift` desplaza la onda: moverlos en el tiempo es la animación. Con `widths`, la anchura
 * de cada letra es la que ha elegido la persona.
 */
export function fillBlock(ctx, title, { x, y, w, h, ink, phase = 0, pitch = 0.9, swing = 38, shift = 0, upper = true, widths }) {
    const text = upper ? title.toLocaleUpperCase('es') : title;
    if (!text.trim() || w <= 0 || h <= 0) return;
    const { lines, total } = compose(text, w, h);
    const gap = Math.min(h * 0.035, 22);
    const room = h - gap * (lines.length - 1);
    let index = 0;
    const chosen = widths && widthsFor(widths);

    const rows = lines.map((line) => {
        let height = (line.ideal / total) * room;
        const picked = chosen && line.units.map(chosen);
        const wave = picked ? picked.map((width) => width.wave) : line.units.map(() => Math.sin(index++ * pitch + phase + shift));
        const scale = (i) => picked?.[i].scale ?? 1;
        const widthAt = (base) => line.units.reduce((sum, unit, i) => sum + advance(unit, base + swing * wave[i]) * scale(i), 0);

        // Anchura de letra que llena la línea; lo que falte lo pone un estirado final.
        const target = (w * (line.up + line.down)) / height;
        let low = 20;
        let high = 180;
        for (let i = 0; i < 14; i++) {
            const middle = (low + high) / 2;
            if (widthAt(middle) < target) low = middle;
            else high = middle;
        }
        const natural = widthAt(low);
        let sy = height / (line.up + line.down);
        const sx = Math.min(w / natural, sy * 2.2);
        if (sx < sy * 0.38) {
            sy = sx / 0.38;
            height = sy * (line.up + line.down);
        }
        return { ...line, wave, scale, base: low, sx, sy, height };
    });

    let top = y + (room - rows.reduce((sum, row) => sum + row.height, 0)) / 2;
    ctx.save();
    ctx.fillStyle = ink;
    ctx.textAlign = 'left';
    ctx.textBaseline = 'alphabetic';
    for (const row of rows) {
        let cursor = x;
        row.units.forEach((unit, i) => {
            const width = row.base + swing * row.wave[i];
            const step = nearest(width);
            const wanted = advance(unit, width) * row.scale(i);
            ctx.save();
            ctx.translate(cursor, top + row.up * row.sy);
            ctx.scale((row.sx * wanted) / glyph(unit, step).width || 0, row.sy);
            ctx.font = fontAt(step);
            ctx.fillText(unit, 0, 0);
            ctx.restore();
            cursor += wanted * row.sx;
        });
        top += row.height + gap;
    }
    ctx.restore();
}

const nearest = (width) => clamp(Math.round(width / 10) * 10, 50, 150);

/** Ancho de una letra en cualquier punto del eje, interpolando entre los pasos medidos. */
function advance(unit, width) {
    const at = clamp(width, 50, 150);
    const low = Math.min(140, Math.floor(at / 10) * 10);
    const a = glyph(unit, low).width;
    return a + (glyph(unit, low + 10).width - a) * ((at - low) / 10);
}

// --- Texto normal -----------------------------------------------------------

export function bodyText(ctx, text, x, y, { size, weight = 700, maxWidth }) {
    ctx.font = `${weight} ${size}px ${BODY}`;
    ctx.textBaseline = 'alphabetic';
    let shown = text;
    if (ctx.measureText(text).width > maxWidth) {
        const chars = [...text];
        do chars.pop(); while (chars.length && ctx.measureText(`${chars.join('').trimEnd()}…`).width > maxWidth);
        shown = `${chars.join('').trimEnd()}…`;
    }
    ctx.fillText(shown, x, y);
}

/** Párrafo que encoge hasta caber; devuelve la altura usada. */
export function bodyBlock(ctx, text, x, y, { maxWidth, maxHeight, max, min, weight = 500, leading = 1.2 }) {
    for (let size = max; ; size -= 2) {
        ctx.font = `${weight} ${size}px ${BODY}`;
        const lines = [''];
        for (const word of text.split(/\s+/)) {
            const next = lines.at(-1) ? `${lines.at(-1)} ${word}` : word;
            if (ctx.measureText(next).width <= maxWidth) {
                lines[lines.length - 1] = next;
                continue;
            }
            // Una palabra más larga que la línea se parte por letras.
            if (lines.at(-1)) lines.push('');
            for (const char of word) {
                if (ctx.measureText(lines.at(-1) + char).width > maxWidth) lines.push('');
                lines[lines.length - 1] += char;
            }
        }
        if (lines.length * size * leading > maxHeight && size > min) continue;
        ctx.textBaseline = 'alphabetic';
        lines.forEach((line, i) => ctx.fillText(line, x, y + size * (0.82 + i * leading)));
        return lines.length * size * leading;
    }
}

/**
 * Texto con las letras del logo y el ancho que ha elegido la persona para cada una. Encoge hasta caber en
 * `maxHeight`; con `baseline`, va en una sola línea apoyada ahí. Devuelve la altura usada.
 */
export function wideBlock(ctx, text, widths, x, y, { maxWidth, maxHeight = Infinity, max, min, leading = 1.08, align = 'left', baseline }) {
    const pick = widthsFor(widths);
    const words = text.trim().split(/\s+/).map((word) => {
        const units = unitsOf(word).map((unit) => ({ unit, ...pick(unit) }));
        return { units, width: units.reduce((sum, { unit, step, scale }) => sum + glyph(unit, step).width * scale, 0) / EM };
    });
    const space = SPACE.width / EM;
    let size = max + 2;
    let lines;
    do {
        size -= 2;
        lines = [{ words: [], width: 0 }];
        for (const word of words) {
            const line = lines.at(-1);
            const width = line.width + (line.words.length ? space : 0) + word.width;
            if (baseline === undefined && line.words.length && width * size > maxWidth) lines.push({ words: [word], width: word.width });
            else Object.assign(line, { words: [...line.words, word], width });
        }
    } while (size > min && (lines.length * size * leading > maxHeight || lines.some((line) => line.width * size > maxWidth)));

    ctx.save();
    ctx.textAlign = 'left';
    ctx.textBaseline = 'alphabetic';
    lines.forEach((line, i) => {
        // Lo que no cabe ni al tamaño mínimo se estrecha.
        const squeeze = Math.min(1, maxWidth / (line.width * size));
        const width = line.width * size * squeeze;
        let cursor = x - (align === 'center' ? width / 2 : align === 'right' ? width : 0);
        for (const word of line.words) {
            for (const { unit, step, scale } of word.units) {
                ctx.save();
                ctx.translate(cursor, baseline ?? y + size * (0.82 + i * leading));
                ctx.scale((size / EM) * scale * squeeze, size / EM);
                ctx.font = fontAt(step);
                ctx.fillText(unit, 0, 0);
                ctx.restore();
                cursor += (glyph(unit, step).width / EM) * scale * size * squeeze;
            }
            cursor += space * size * squeeze;
        }
    });
    ctx.restore();
    return lines.length * size * leading;
}

// --- Piezas -----------------------------------------------------------------

let grain;

function grainTile() {
    if (grain) return grain;
    grain = document.createElement('canvas');
    grain.width = grain.height = 256;
    const ctx = grain.getContext('2d');
    const image = ctx.createImageData(256, 256);
    for (let i = 0; i < image.data.length; i += 4) {
        image.data.fill(Math.random() * 255, i, i + 3);
        image.data[i + 3] = 255;
    }
    ctx.putImageData(image, 0, 0);
    return grain;
}

/** Degradado con grano: tres tonos en diagonal y dos focos que rompen la recta. */
export function paintGradient(ctx, { x, y, w, h }, { stops, angle, plain }) {
    const reach = Math.hypot(w, h) / 2;
    const [cx, cy] = [x + w / 2, y + h / 2];
    const [dx, dy] = [Math.cos(angle) * reach, Math.sin(angle) * reach];

    ctx.save();
    ctx.beginPath();
    ctx.rect(x, y, w, h);
    ctx.clip();
    const line = ctx.createLinearGradient(cx - dx, cy - dy, cx + dx, cy + dy);
    [0.12, 0.5, 0.85].forEach((at, i) => line.addColorStop(at, stops[i]));
    ctx.fillStyle = line;
    ctx.fillRect(x, y, w, h);
    if (!plain) {
        for (const [color, px, py, size] of [[stops[0], cx - dy * 0.75, cy + dx * 0.55, 1.05], [stops[2], cx + dy * 0.6 + dx * 0.35, cy - dx * 0.6 + dy * 0.6, 0.75]]) {
            const spot = ctx.createRadialGradient(px, py, 0, px, py, reach * size);
            spot.addColorStop(0, color);
            spot.addColorStop(1, `${color}00`);
            ctx.fillStyle = spot;
            ctx.fillRect(x, y, w, h);
        }
        ctx.globalCompositeOperation = 'soft-light';
        ctx.globalAlpha = 0.3;
        ctx.fillStyle = ctx.createPattern(grainTile(), 'repeat');
        ctx.fillRect(x, y, w, h);
    }
    ctx.restore();
}

/** Portada en (x, y): la real si está cargada y, si no, el título llenando el cuadrado. */
export function paintCover(ctx, side, song, style, { x = 0, y = 0, margin = 0.09 } = {}) {
    const art = artOf(song);
    if (art) return ctx.drawImage(art, x, y, side, side);
    const pad = side * margin;
    paintGradient(ctx, { x, y, w: side, h: side }, style);
    fillBlock(ctx, song.title, { x: x + pad, y: y + pad, w: side - 2 * pad, h: side - 2 * pad, ...style });
}

/** Una portada real: entera, sin nada encima y con las esquinas apenas redondeadas, como pide Spotify. */
export function paintArt(ctx, art, x, y, side, radius) {
    ctx.save();
    ctx.beginPath();
    ctx.roundRect(x, y, side, side, radius);
    ctx.clip();
    ctx.drawImage(art, x, y, side, side);
    ctx.restore();
}

/** Franja de un puesto: número y artista en una línea, y el título llenando el resto. */
export function paintBand(ctx, { x = 0, y, w, h, pad, size, position, song, style = EMPTY, foot = 0, bare = false }) {
    if (!bare) paintGradient(ctx, { x, y, w, h: h + 1 }, style);
    ctx.fillStyle = style.ink;
    ctx.textAlign = 'left';
    const line = y + pad * 0.62 + size * 0.75;
    bodyText(ctx, String(position), x + pad, line, { size, weight: 600, maxWidth: size * 2 });
    if (!song) return;
    bodyText(ctx, song.artist, x + pad + size * 1.15, line, { size, weight: 600, maxWidth: w - 2 * pad - size * 1.15 });
    const top = line + size * 0.5;
    fillBlock(ctx, song.title, { x: x + pad, y: top, w: w - 2 * pad, h: y + h - foot - pad * 0.72 - top, ...style });
}

/** Cartel del panel: cinco piezas apiladas, la primera más alta. */
export function paintPoster(ctx, w, h, songs) {
    const styles = assignStyles(songs.filter(Boolean));
    const gap = w * 0.014;
    const radius = w * 0.035;
    const first = h * 0.33;
    const rest = (h - first - 4 * gap) / 4;
    let next = 0;
    let y = 0;
    ctx.clearRect(0, 0, w, h);
    for (let i = 0; i < 5; i++) {
        const height = i === 0 ? first : rest;
        ctx.save();
        ctx.beginPath();
        ctx.roundRect(0, y, w, height, radius);
        ctx.clip();
        const art = songs[i] && artOf(songs[i]);
        const style = songs[i] ? styles[next++] : EMPTY;
        const inset = w * 0.022;
        const side = height - 2 * inset;
        const x = art ? inset + side : 0;
        if (art) paintGradient(ctx, { x: 0, y, w, h: height + 1 }, style);
        paintBand(ctx, { x, y, w: w - x, h: height, pad: w * 0.045, size: w * 0.034, position: i + 1, song: songs[i], style, bare: Boolean(art) });
        if (art) paintArt(ctx, art, inset, y + inset, side, w * 0.011);
        ctx.restore();
        y += height + gap;
    }
}
