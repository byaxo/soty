// Portadas reales. Llegan por nuestro propio servidor (/portadas), así que el lienzo puede
// leerlas: de cada una salen los tres tonos del degradado de su canción.

import { coverUrl as url } from './cover.js';

const SMALL = 500;
const LARGE = 1000;
const loaded = new Map();
const pending = new Map();

/** Solo los identificadores de Spotify tienen 22 caracteres. */
export const spotifyUrl = ({ cover }) => (cover?.length === 22 ? `https://open.spotify.com/track/${cover}` : null);


function load(cover, size) {
    const src = url(cover, size);
    if (!pending.has(src)) {
        pending.set(src, new Promise((resolve) => {
            const image = new Image();
            image.onload = () => {
                loaded.set(src, { image, tones: size === SMALL ? tonesOf(image) : null });
                resolve();
            };
            // Sin portada, la canción se queda con su título como portada.
            image.onerror = resolve;
            image.src = src;
        }));
    }
    return pending.get(src);
}

/** Los tonos salen siempre del tamaño pequeño, para que sean iguales en la web y en la historia. */
export const loadArt = (songs, large = false) => Promise.all(songs.filter((song) => song?.cover).flatMap(({ cover }) => [
    load(cover, SMALL),
    ...(large ? [load(cover, LARGE)] : []),
]));

export const artOf = ({ cover }) => (cover ? (loaded.get(url(cover, LARGE)) ?? loaded.get(url(cover, SMALL)))?.image : undefined);
export const tonesFor = ({ cover }) => (cover ? loaded.get(url(cover, SMALL))?.tones : undefined);

// --- Tonos -------------------------------------------------------------------

// Luminancia de cada tono. El más claro da 4,8:1 con blanco: encima siempre va texto blanco.
const LEVELS = [0.022, 0.085, 0.165];
const SIDE = 32;
const BINS = 12;

function tonesOf(image) {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = SIDE;
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    ctx.drawImage(image, 0, 0, SIDE, SIDE);
    const { data } = ctx.getImageData(0, 0, SIDE, SIDE);

    const bins = Array.from({ length: BINS }, () => ({ weight: 0, x: 0, y: 0, s: 0 }));
    for (let i = 0; i < data.length; i += 4) {
        const [h, s, l] = toHsl(data[i], data[i + 1], data[i + 2]);
        // Al cuadrado: un rojo pequeño y vivo dice más de la portada que un fondo beis.
        const weight = s * s * (1 - Math.abs(2 * l - 1));
        const bin = bins[Math.floor(h * BINS) % BINS];
        bin.weight += weight;
        bin.x += Math.cos(h * 2 * Math.PI) * weight;
        bin.y += Math.sin(h * 2 * Math.PI) * weight;
        bin.s += s * weight;
    }
    const total = bins.reduce((sum, bin) => sum + bin.weight, 0);
    if (total / (SIDE * SIDE) < 0.015) return LEVELS.map((level) => atLevel(0.7, 0.06, level));

    const hues = bins.filter((bin) => bin.weight > total * 0.09)
        .sort((a, b) => b.weight - a.weight).slice(0, 3)
        .map((bin) => ({ h: (Math.atan2(bin.y, bin.x) / (2 * Math.PI) + 1) % 1, s: Math.min(0.92, bin.s / bin.weight + 0.12) }));
    // Una portada de un solo color se completa con sus tonos vecinos.
    const [main] = hues;
    while (hues.length < 3) hues.push({ h: (main.h + (hues.length === 1 ? 0.93 : 0.07)) % 1, s: main.s });

    // El color dominante va en el tono claro, que es el que más se ve.
    return [atLevel(hues[2].h, hues[2].s, LEVELS[0]), atLevel(hues[1].h, hues[1].s, LEVELS[1]), atLevel(main.h, main.s, LEVELS[2])];
}

/** Los tres tonos de un color elegido a mano, igual de oscuros que los demás para que el texto se lea. */
export function tonesOfColor(hex) {
    const [h, s] = toHsl(...[1, 3, 5].map((at) => parseInt(hex.slice(at, at + 2), 16)));
    const vivid = Math.min(0.92, s);
    return [atLevel((h + 0.93) % 1, vivid, LEVELS[0]), atLevel((h + 0.03) % 1, vivid, LEVELS[1]), atLevel(h, vivid, LEVELS[2])];
}

function toHsl(r, g, b) {
    [r, g, b] = [r / 255, g / 255, b / 255];
    const max = Math.max(r, g, b);
    const range = max - Math.min(r, g, b);
    const l = max - range / 2;
    if (!range) return [0, 0, l];
    const h = max === r ? ((g - b) / range + 6) % 6 : max === g ? (b - r) / range + 2 : (r - g) / range + 4;
    return [h / 6, range / (1 - Math.abs(2 * l - 1)), l];
}

function toRgb(h, s, l) {
    const a = s * Math.min(l, 1 - l);
    return [0, 8, 4].map((n) => {
        const k = (n + h * 12) % 12;
        return l - a * Math.max(-1, Math.min(k - 3, 9 - k, 1));
    });
}

const luminance = (rgb) => rgb.reduce((sum, v, i) => sum + (v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4) * [0.2126, 0.7152, 0.0722][i], 0);

/** Color con ese matiz y saturación, y exactamente la luminancia pedida. */
function atLevel(h, s, level) {
    // Un amarillo oscurecido se vuelve caqui: se lleva hacia el naranja.
    if (h > 0.075 && h < 0.2) h = 0.04 + (h - 0.075) * 0.25;
    let low = 0;
    let high = 1;
    for (let i = 0; i < 16; i++) {
        const middle = (low + high) / 2;
        if (luminance(toRgb(h, s, middle)) < level) low = middle;
        else high = middle;
    }
    return `#${toRgb(h, s, low).map((v) => Math.floor(v * 255).toString(16).padStart(2, '0')).join('')}`;
}
