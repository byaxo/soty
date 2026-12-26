{{-- El editor de las historias. Hay uno por página y lo rellena editor.js con la historia que se abra. --}}
<dialog class="editor" data-story-editor aria-labelledby="editor-titulo">
    <div class="editor__view"><canvas class="story" width="1080" height="1920" role="img" data-preview></canvas></div>
    <div class="editor__panel">
        <header class="editor__head">
            <h2 id="editor-titulo" data-editor-title>Personaliza tu historia</h2>
            <button class="move button button--quiet" type="button" data-cancel aria-label="Cerrar sin guardar"><x-icon name="close" /></button>
        </header>
        <div class="editor__scroll" data-editor-scroll tabindex="-1">
            <fieldset class="edit-templates">
                <legend>Plantilla</legend>
                <div data-templates></div>
            </fieldset>
            <fieldset class="edit-backgrounds">
                <legend>Fondo: <span data-background-name></span></legend>
                <div>
                    <div data-backgrounds></div>
                    <label class="edit-colour"><input type="color" value="#7a1fd1" data-colour><span>Tu color</span></label>
                    <label class="edit-photo"><input class="sr-only" type="file" accept="image/*" data-background-photo><x-icon name="image" /><span>Tu foto</span></label>
                </div>
                <small>La foto no sale de tu dispositivo. Dura hasta que cierres la página.</small>
            </fieldset>
            <fieldset class="edit-glass" data-glass>
                <legend>Vidrio</legend>
                <label class="pick"><input type="radio" name="glass" value="claro"><span>Claro</span></label>
                <label class="pick"><input type="radio" name="glass" value="oscuro"><span>Oscuro</span></label>
            </fieldset>
            <fieldset class="edit-texts">
                <legend>Textos</legend>
                <p class="hint">Con «Alargar» eliges el ancho de cada letra, como en el logo de soty: tócala varias veces.</p>
                <div data-fields></div>
                <label class="pick"><input type="checkbox" data-link><span>Enseñar {{ request()->getHttpHost() }}</span></label>
            </fieldset>
        </div>
        <footer class="editor__foot">
            <button class="button" type="button" data-finish>Guardar cambios</button>
            <button class="button button--quiet" type="button" data-restore>Volver al original</button>
        </footer>
        <p class="sr-only" role="status" data-editor-live></p>
    </div>
    <template data-field-template>
        <div class="field edit-field">
            <label></label>
            <div>
                <input class="input" autocomplete="off" data-short>
                <textarea class="input" rows="2" data-long></textarea>
                <button class="edit-stretch" type="button" aria-expanded="false" data-stretch><span aria-hidden="true">Alargar</span></button>
            </div>
            <div class="edit-letters" role="group" data-letters hidden></div>
        </div>
    </template>
</dialog>
