// La "galleta": la etiqueta central de un single. Cada canción tiene siempre la misma,
// porque el color y el dibujo salen de su título y su artista.

const PALETTES = [
    { bg: '#ff4a1c', art: '#f7c6d9', ink: '#3a0a1f' }, // tomate
    { bg: '#2a3fe5', art: '#f4b400', ink: '#ffffff' }, // cobalto
    { bg: '#f4b400', art: '#ff4a1c', ink: '#3a0a1f' }, // mostaza
    { bg: '#0c6a45', art: '#f7c6d9', ink: '#ffffff' }, // botella
    { bg: '#a9cdf7', art: '#2a3fe5', ink: '#3a0a1f' }, // celeste
    { bg: '#7a1240', art: '#ff8a5c', ink: '#ffffff' }, // burdeos
];

const VINYL = '#220512';
const GROOVE = '#3d1226';
const WIDTHS = [150, 125, 100, 75, 50];
const BODY = '"Hanken Grotesk Variable", system-ui, sans-serif';

const display = (width) => `"Anybody ${width}", "Hanken Grotesk Variable", system-ui, sans-serif`;

function hash(text) {
    let h = 2166136261;
    for (const char of text) h = Math.imul(h ^ char.codePointAt(0), 16777619);
    return (h ^ (h >>> 15)) >>> 0;
}

const keyOf = (song) => `${song.title}|${song.artist}`.toLowerCase().trim();

/** Reparte colores sin repetir dentro de un mismo grupo y sin depender del orden. */
export function assignStyles(songs) {
    const taken = new Set();
    const styles = new Map();

    [...new Set(songs.map(keyOf))].sort().forEach((key) => {
        const seed = hash(key);
        let index = seed % PALETTES.length;
        for (let i = 0; i < PALETTES.length && taken.has(index); i++) index = (index + 1) % PALETTES.length;
        taken.add(index);
        styles.set(key, { ...PALETTES[index], pattern: (seed >>> 8) % PATTERNS.length });
    });

    return songs.map((song) => styles.get(keyOf(song)));
}

/** Los lienzos no esperan a las fuentes: hay que cargarlas antes de medir o dibujar. */
export function loadFonts(text = 'Aá') {
    return Promise.all([
        ...WIDTHS.map((width) => document.fonts.load(`800 40px "Anybody ${width}"`, text)),
        document.fonts.load('500 40px "Hanken Grotesk Variable"', text),
        document.fonts.load('700 40px "Hanken Grotesk Variable"', text),
    ]).catch(() => {});
}

function wrap(ctx, text, maxWidth) {
    const lines = [];
    let line = '';
    for (const word of text.split(/\s+/)) {
        const next = line ? `${line} ${word}` : word;
        if (line && ctx.measureText(next).width > maxWidth) {
            lines.push(line);
            line = word;
        } else {
            line = next;
        }
    }
    return line ? [...lines, line] : lines;
}

function ellipsize(ctx, text, maxWidth) {
    if (ctx.measureText(text).width <= maxWidth) return text;
    const chars = [...text];
    while (chars.length && ctx.measureText(`${chars.join('').trimEnd()}…`).width > maxWidth) chars.pop();
    return `${chars.join('').trimEnd()}…`;
}

/**
 * Busca el cuerpo más grande que cabe y, dentro de él, la letra más ancha:
 * los títulos cortos se estiran y los largos se condensan.
 */
export function fitDisplay(ctx, text, { maxWidth, maxLines, max, min, weight = 800, leading = 1.02 }) {
    for (let size = max; size >= min; size -= Math.max(1, max * 0.04)) {
        for (const width of WIDTHS) {
            const font = `${weight} ${size}px ${display(width)}`;
            ctx.font = font;
            const lines = wrap(ctx, text, maxWidth);
            if (lines.length <= maxLines && lines.every((line) => ctx.measureText(line).width <= maxWidth)) {
                return { font, lines, size, height: lines.length * size * leading, leading };
            }
        }
    }

    const font = `${weight} ${min}px ${display(50)}`;
    ctx.font = font;
    const all = wrap(ctx, text, maxWidth);
    const lines = all.slice(0, maxLines);
    if (all.length > maxLines) lines[maxLines - 1] = `${lines[maxLines - 1]} ${all.slice(maxLines).join(' ')}`;
    return {
        font,
        lines: lines.map((line) => ellipsize(ctx, line, maxWidth)),
        size: min,
        height: lines.length * min * leading,
        leading,
    };
}

/** Pinta un bloque ya medido; `y` es el borde superior. */
export function paintLines(ctx, block, x, y) {
    ctx.font = block.font;
    ctx.textBaseline = 'middle';
    block.lines.forEach((line, i) => ctx.fillText(line, x, y + block.size * block.leading * (i + 0.5)));
    return y + block.height;
}

export function paintBody(ctx, text, x, y, { size, weight = 500, maxWidth }) {
    ctx.font = `${weight} ${size}px ${BODY}`;
    ctx.textBaseline = 'middle';
    ctx.fillText(ellipsize(ctx, text, maxWidth), x, y);
}

const PATTERNS = [
    function rays(ctx, r) {
        const n = 11;
        for (let i = 0; i < n; i += 2) {
            ctx.beginPath();
            ctx.moveTo(0, 0);
            ctx.arc(0, 0, r * 1.1, Math.PI + (i * Math.PI) / n, Math.PI + ((i + 1) * Math.PI) / n);
            ctx.fill();
        }
    },
    function arcs(ctx, r) {
        ctx.lineWidth = r * 0.1;
        for (let radius = 0.4; radius < 1; radius += 0.2) {
            ctx.beginPath();
            ctx.arc(0, 0, r * radius, Math.PI, 0);
            ctx.stroke();
        }
    },
    function bars(ctx, r) {
        const n = 11;
        const w = (2 * r) / n;
        for (let i = 0; i < n; i += 2) ctx.fillRect(-r + i * w, -r, w, r);
    },
    function checks(ctx, r) {
        const s = r / 4;
        for (let row = 0; row < 4; row++) {
            for (let col = row % 2; col < 8; col += 2) ctx.fillRect(-r + col * s, -r + row * s, s, s);
        }
    },
    function sun(ctx, r) {
        ctx.fillRect(-r, -r, 2 * r, r);
        ctx.globalCompositeOperation = 'destination-out';
        ctx.beginPath();
        ctx.arc(-r * 0.42, 0, r * 0.62, 0, Math.PI * 2);
        ctx.fill();
    },
    function steps(ctx, r) {
        const n = 6;
        const w = (2 * r) / n;
        // Un solo trazado: con rectángulos sueltos se ven las juntas.
        ctx.beginPath();
        ctx.moveTo(-r, 0);
        for (let i = 0; i < n; i++) {
            ctx.lineTo(-r + i * w, (-r * (i + 1)) / n);
            ctx.lineTo(-r + (i + 1) * w, (-r * (i + 1)) / n);
        }
        ctx.lineTo(r, 0);
        ctx.fill();
    },
];

function paintArt(ctx, x, y, r, style) {
    // El dibujo va en su propio lienzo para poder recortarlo sin tocar lo de debajo.
    const side = Math.max(2, Math.ceil(r * 2));
    const layer = document.createElement('canvas');
    layer.width = side;
    layer.height = side;
    const art = layer.getContext('2d');
    art.translate(side / 2, side / 2);
    art.beginPath();
    art.rect(-r, -r, 2 * r, r);
    art.clip();
    art.fillStyle = art.strokeStyle = style.art;
    PATTERNS[style.pattern](art, r);
    ctx.drawImage(layer, x - side / 2, y - side / 2);
}

/** `vinyl`: qué parte del radio ocupa la etiqueta; el resto es el borde negro. */
export function drawDisc(ctx, { x, y, r, song, style, vinyl, text = false, hole = '#f7c6d9' }) {
    const label = r * vinyl;

    ctx.fillStyle = VINYL;
    ctx.beginPath();
    ctx.arc(x, y, r, 0, Math.PI * 2);
    ctx.fill();
    ctx.strokeStyle = GROOVE;
    ctx.lineWidth = Math.max(1, r * 0.003);
    for (let g = label * 1.08; g < r * 0.97; g += r * 0.022) {
        ctx.beginPath();
        ctx.arc(x, y, g, 0, Math.PI * 2);
        ctx.stroke();
    }

    ctx.save();
    ctx.beginPath();
    ctx.arc(x, y, label, 0, Math.PI * 2);
    ctx.clip();
    ctx.fillStyle = style.bg;
    ctx.fillRect(x - label, y - label, label * 2, label * 2);
    paintArt(ctx, x, y, label, style);

    if (text) {
        ctx.fillStyle = style.ink;
        ctx.textAlign = 'center';
        const title = fitDisplay(ctx, song.title, {
            maxWidth: label * 1.46, maxLines: 2, max: label * 0.25, min: label * 0.12,
        });
        // Título y artista centrados en la media luna que queda bajo el agujero.
        const top = y + label * 0.29 + (label * 0.42 - title.height) / 2;
        const bottom = paintLines(ctx, title, x, top);
        paintBody(ctx, song.artist, x, Math.max(bottom + label * 0.075, y + label * 0.7), {
            size: label * 0.09, weight: 700, maxWidth: label * 1.05,
        });
    }
    ctx.restore();

    ctx.fillStyle = hole;
    ctx.beginPath();
    ctx.arc(x, y, label * (text ? 0.17 : 0.24), 0, Math.PI * 2);
    ctx.fill();
}
