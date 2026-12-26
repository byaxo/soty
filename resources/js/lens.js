// Refracción en el borde de las piezas de vidrio claro (menú y barra de la portada).
// Solo Chromium admite filtros SVG en backdrop-filter, y los demás aceptan la regla sin
// pintar nada: por eso se mira el motor. El resto se queda con el desenfoque del CSS.

const NS = 'http://www.w3.org/2000/svg';
const BEZEL = 22;
const STRENGTH = 46;

const chromium = navigator.userAgentData?.brands.some(({ brand }) => brand === 'Chromium') ?? false;

const node = (name, attributes, ...children) => {
    const element = document.createElementNS(NS, name);
    Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, value));
    element.append(...children);
    return element;
};

/** Mapa de desplazamiento: neutro en el centro y hacia dentro según se acerca al borde. */
function drawMap(w, h, radius) {
    const canvas = document.createElement('canvas');
    canvas.width = w;
    canvas.height = h;
    const ctx = canvas.getContext('2d');
    const image = ctx.createImageData(w, h);

    for (let y = 0; y < h; y++) {
        for (let x = 0; x < w; x++) {
            const px = x + 0.5 - w / 2;
            const py = y + 0.5 - h / 2;
            const qx = Math.abs(px) - (w / 2 - radius);
            const qy = Math.abs(py) - (h / 2 - radius);
            const corner = Math.hypot(Math.max(qx, 0), Math.max(qy, 0));
            const depth = radius - corner - Math.min(Math.max(qx, qy), 0);
            const push = Math.max(0, 1 - depth / BEZEL) ** 2;
            let nx = 0;
            let ny = 0;
            if (qx > 0 && qy > 0) [nx, ny] = [qx / corner, qy / corner];
            else if (qx > qy) nx = 1;
            else ny = 1;
            const i = (y * w + x) * 4;
            image.data[i] = 128 - 127 * push * nx * Math.sign(px);
            image.data[i + 1] = 128 - 127 * push * ny * Math.sign(py);
            image.data[i + 2] = 128;
            image.data[i + 3] = 255;
        }
    }
    ctx.putImageData(image, 0, 0);
    return canvas.toDataURL();
}

export function wireLenses(elements) {
    if (!chromium || matchMedia('(prefers-reduced-transparency: reduce)').matches) return;

    const defs = node('svg', { width: 0, height: 0, 'aria-hidden': 'true', class: 'lens-defs' });
    document.body.append(defs);

    elements.forEach((element, index) => {
        let last = '';
        new ResizeObserver(() => {
            const w = Math.round(element.offsetWidth);
            const h = Math.round(element.offsetHeight);
            if (!w || !h || last === `${w}x${h}`) return;
            last = `${w}x${h}`;
            const id = `lens-${index}`;
            const radius = Math.min(parseFloat(getComputedStyle(element).borderRadius) || 0, w / 2, h / 2);
            const area = { x: 0, y: 0, width: w, height: h };
            document.getElementById(id)?.remove();
            defs.append(node('filter', { id, ...area, filterUnits: 'userSpaceOnUse', primitiveUnits: 'userSpaceOnUse', 'color-interpolation-filters': 'sRGB' },
                node('feImage', { ...area, href: drawMap(w, h, radius), result: 'map', preserveAspectRatio: 'none' }),
                node('feGaussianBlur', { in: 'SourceGraphic', stdDeviation: 2.5, result: 'soft' }),
                node('feDisplacementMap', { in: 'soft', in2: 'map', scale: STRENGTH * 2, xChannelSelector: 'R', yChannelSelector: 'G' }),
            ));
            element.style.setProperty('--lens', `url(#${id})`);
            element.classList.add('has-lens');
        }).observe(element);
    });
}
