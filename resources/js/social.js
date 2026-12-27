// Lo que se mueve en «Editar perfil»: la foto y la canción. Y copiar el enlace al perfil propio.

import { uploadCover, wirePhoto } from './cover.js';
import { wireSearch } from './search.js';

export function wireSocial({ wall }) {
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.hidden = !navigator.clipboard;
        const label = button.textContent;
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(new URL(button.dataset.copy, location.href).href);
                button.textContent = 'Enlace copiado';
            } catch {
                button.textContent = 'No se ha podido copiar';
            }
            setTimeout(() => { button.textContent = label; }, 2500);
        });
    });

    const form = document.querySelector('[data-profile]');
    if (!form) return;
    const part = (name) => form.querySelector(`[data-${name}]`);

    // --- Foto ---
    const [image, none, avatar, remove, status] = ['avatar-image', 'avatar-none', 'avatar-input', 'avatar-remove', 'avatar-status'].map(part);
    const label = part('avatar-photo').querySelector('[data-photo-text]');
    const show = (id, source) => {
        avatar.value = id;
        image.hidden = remove.hidden = !id;
        none.hidden = Boolean(id);
        if (id) image.src = source;
        label.textContent = id ? 'Cambiar foto' : 'Poner foto';
    };
    show(avatar.value, image.src);
    wirePhoto(part('avatar-photo'), {
        done: async (data) => {
            show(await uploadCover(data, form.querySelector('[name="_token"]').value), data);
            status.textContent = 'Foto lista. Pulsa «Guardar perfil» para ponerla.';
        },
        failed: (message) => { status.textContent = message; },
    });
    remove.addEventListener('click', () => {
        show('');
        status.textContent = 'Sin foto. Pulsa «Guardar perfil» para quitarla.';
        part('avatar-photo').querySelector('input').focus();
    });

    // --- Canción de perfil ---
    const [title, artist, cover, chosen] = ['anthem', 'anthem-artist', 'anthem-cover', 'anthem-status'].map(part);
    // Lo que se escribe después de elegir ya no es esa canción.
    title.addEventListener('input', () => {
        artist.value = cover.value = '';
        chosen.textContent = title.value.trim() ? 'Elígela en la lista.' : 'Sin canción de perfil.';
        if (!title.value.trim()) wall.set([]);
    });
    wireSearch(title, title.dataset, (song) => {
        [title.value, artist.value, cover.value] = [song.title, song.artist, song.cover ?? ''];
        chosen.textContent = `De ${song.artist}. Sus colores tiñen tu perfil.`;
        wall.set([song]);
    });
}
