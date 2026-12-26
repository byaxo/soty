// Lo que cambia según dónde se abra soty. En la app de Android, `sotyApp` es el puente con el móvil (ver android/).
const app = window.sotyApp;

const base64 = async (file) => {
    const url = await new Promise((resolve) => {
        const reader = new FileReader();
        reader.onload = () => resolve(reader.result);
        reader.readAsDataURL(file);
    });
    return url.slice(url.indexOf(',') + 1);
};

/** Guarda un archivo en el dispositivo. Devuelve si se ha podido. */
export async function saveFile(file) {
    if (app) return app.save(await base64(file), file.name, file.type);
    const link = document.createElement('a');
    link.href = URL.createObjectURL(file);
    link.download = file.name;
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 10_000);
    return true;
}

/** Si desde aquí se puede llegar a Instagram. En un ordenador, el menú de compartir no lo ofrece. */
export const canPostStory = (file) => Boolean(app)
    || (matchMedia('(pointer: coarse)').matches && Boolean(navigator.canShare?.({ files: [file] })));

/** La app abre Instagram con la imagen puesta. Desde el navegador solo cabe el menú de compartir del móvil. */
export async function postStory(file, appId) {
    if (app) return app.story(await base64(file), appId);
    try {
        // Con texto o con título, Instagram solo ofrece hacer un reel.
        await navigator.share({ files: [file], title: '' });
    } catch (error) {
        return error.name === 'AbortError';
    }
    return true;
}

// Desde un navegador de Android, la app es la que llega directa a la historia: se ofrece ahí.
if (!app && /Android/i.test(navigator.userAgent)) {
    document.querySelectorAll('[data-app-offer]').forEach((offer) => { offer.hidden = false; });
}
