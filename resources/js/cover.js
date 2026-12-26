// Portadas propias. La foto se recorta y se comprime en el navegador: así pesa poco y pierde
// los datos ocultos que añade la cámara, como el lugar donde se hizo.

const SIDE = 800;
const MAX_BYTES = 180_000;

/** Dirección de una portada: propia sin guardar (data:), propia de la cuenta o del catálogo. */
export const coverUrl = (cover, size) => {
    if (cover.startsWith('data:')) return cover;
    return cover.startsWith('propia-') ? `/portadas/${cover}` : `/portadas/${cover}/${size}`;
};

export const isOwn = (cover) => Boolean(cover) && /^(data:|propia-)/.test(cover);

/** Lee la foto elegida y la devuelve cuadrada, en JPEG, como «data:». */
export async function readPhoto(file) {
    const source = URL.createObjectURL(file);
    try {
        const image = new Image();
        image.src = source;
        await image.decode();
        const crop = Math.min(image.naturalWidth, image.naturalHeight);
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = Math.min(SIDE, crop);
        const ctx = canvas.getContext('2d');
        // Un PNG transparente quedaría negro.
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(image, (image.naturalWidth - crop) / 2, (image.naturalHeight - crop) / 2, crop, crop, 0, 0, canvas.width, canvas.height);
        for (let quality = 0.86; quality > 0.2; quality -= 0.12) {
            const data = canvas.toDataURL('image/jpeg', quality);
            if (data.length * 0.75 <= MAX_BYTES) return data;
        }
        throw new Error('demasiado grande');
    } finally {
        URL.revokeObjectURL(source);
    }
}

/** Guarda la portada en la cuenta y devuelve su identificador. */
export async function uploadCover(data, token) {
    const bytes = Uint8Array.from(atob(data.slice(data.indexOf(',') + 1)), (char) => char.charCodeAt(0));
    const response = await fetch('/portadas', { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'image/jpeg', 'X-CSRF-TOKEN': token }, body: bytes });
    if (!response.ok) throw new Error(String(response.status));
    return (await response.json()).cover;
}

/** Prepara un botón «Poner portada». `done(data)` recibe la foto lista. */
export function wirePhoto(label, { done, failed }) {
    const input = label.querySelector('input');
    input.addEventListener('change', async () => {
        const [file] = input.files;
        input.value = '';
        if (!file) return;
        label.classList.add('is-busy');
        try {
            await done(await readPhoto(file));
        } catch {
            failed('No hemos podido usar esa foto. Prueba con otra, en JPG o PNG.');
        } finally {
            label.classList.remove('is-busy');
        }
    });
}
