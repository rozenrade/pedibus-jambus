(function () {
    // Évite de lier deux fois les écouteurs (navigation Turbo)
    if (window.__inlineEditBound) { return; }
    window.__inlineEditBound = true;

    let pendingPhotoUrl = null;

    const toolbar = () => document.getElementById('inline-toolbar');
    const token = () => (toolbar() ? toolbar().dataset.token : '');
    const isEditing = () => document.body.classList.contains('is-editing');
    const editableFrom = (target) => (target && target.closest ? target.closest('[data-editable]') : null);

    function notify(message, isError) {
        const el = document.getElementById('inline-status');
        if (!el) { return; }
        el.textContent = message;
        el.style.color = isError ? '#dc2626' : '#16a34a';
        clearTimeout(el._timer);
        el._timer = setTimeout(() => { el.textContent = ''; }, 3000);
    }

    async function postJson(url, payload) {
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ ...payload, _token: token() }),
            });
            const data = await response.json().catch(() => ({}));
            return { ok: response.ok && data.success !== false, message: data.message || '' };
        } catch (e) {
            return { ok: false, message: 'Erreur réseau.' };
        }
    }

    function readValue(el) {
        let value = el.innerText.replace(/\u00a0/g, ' ').trim();
        if (!el.hasAttribute('data-multiline')) {
            value = value.replace(/\s*\n+\s*/g, ' ');
        }
        return value;
    }

    function setEditing(on) {
        document.body.classList.toggle('is-editing', on);

        document.querySelectorAll('[data-editable]').forEach((el) => {
            if (on) {
                el.setAttribute('contenteditable', 'plaintext-only');
                if (el.contentEditable !== 'plaintext-only') {
                    el.setAttribute('contenteditable', 'true'); // navigateurs plus anciens
                }
            } else {
                el.removeAttribute('contenteditable');
            }
        });

        const button = document.getElementById('inline-toggle');
        if (button) {
            button.textContent = on ? '✅ Terminer les modifications' : '✏️ Modifier la page';
        }
    }

    async function saveField(el) {
        const value = readValue(el);
        if (value === el.dataset.original) { return; }

        const extra = JSON.parse(el.dataset.extra || '{}');
        const result = await postJson(el.dataset.url, { ...extra, value });

        if (result.ok) {
            el.dataset.original = value;
            notify('Enregistré ✓');
        } else {
            el.textContent = el.dataset.original || '';
            notify(result.message || "Échec de l'enregistrement.", true);
        }
    }

    function reloadKeepingEditMode() {
        sessionStorage.setItem('inlineEditing', '1');
        window.location.reload();
    }

    // --- Édition du texte ---
    document.addEventListener('focusin', (e) => {
        const el = editableFrom(e.target);
        if (el && isEditing()) { el.dataset.original = readValue(el); }
    });

    document.addEventListener('focusout', (e) => {
        const el = editableFrom(e.target);
        if (el && isEditing()) { saveField(el); }
    });

    document.addEventListener('keydown', (e) => {
        const el = editableFrom(e.target);
        if (!el || !isEditing()) { return; }

        if (e.key === 'Enter' && !el.hasAttribute('data-multiline')) {
            e.preventDefault();
            el.blur();
        }
        if (e.key === 'Escape') {
            el.textContent = el.dataset.original || '';
            el.blur();
        }
    });

    // Collage en texte brut uniquement
    document.addEventListener('paste', (e) => {
        const el = editableFrom(e.target);
        if (!el || !isEditing()) { return; }

        e.preventDefault();
        const text = (e.clipboardData || window.clipboardData).getData('text/plain');
        document.execCommand('insertText', false, text);
    });

    // --- Boutons ---
    document.addEventListener('click', async (e) => {
        if (e.target.closest('#inline-toggle')) {
            setEditing(!isEditing());
            return;
        }

        const photoButton = e.target.closest('[data-photo-url]');
        if (photoButton) {
            pendingPhotoUrl = photoButton.dataset.photoUrl;
            document.getElementById('inline-photo-input').click();
            return;
        }

        const deleteButton = e.target.closest('[data-member-delete]');
        if (deleteButton) {
            if (!confirm('Supprimer définitivement ce membre ?')) { return; }
            const result = await postJson(deleteButton.dataset.memberDelete, {});
            result.ok ? reloadKeepingEditMode() : notify(result.message || 'Échec de la suppression.', true);
            return;
        }

        const addButton = e.target.closest('[data-member-add]');
        if (addButton) {
            const result = await postJson(addButton.dataset.url, { category: addButton.dataset.memberAdd });
            result.ok ? reloadKeepingEditMode() : notify(result.message || "Échec de l'ajout.", true);
        }
    });

    // --- Upload de photo ---
    document.addEventListener('change', async (e) => {
        if (e.target.id !== 'inline-photo-input' || !pendingPhotoUrl) { return; }

        const file = e.target.files[0];
        if (!file) { return; }

        const body = new FormData();
        body.append('photo', file);
        body.append('_token', token());

        notify('Envoi de la photo…');

        try {
            const response = await fetch(pendingPhotoUrl, { method: 'POST', body });
            const data = await response.json().catch(() => ({}));

            if (response.ok && data.success) {
                reloadKeepingEditMode();
            } else {
                notify(data.message || "Échec de l'envoi.", true);
            }
        } catch (err) {
            notify('Erreur réseau.', true);
        }

        e.target.value = '';
        pendingPhotoUrl = null;
    });

    // Réactive le mode édition après un rechargement volontaire
    function restoreEditMode() {
        if (toolbar() && sessionStorage.getItem('inlineEditing') === '1') {
            sessionStorage.removeItem('inlineEditing');
            setEditing(true);
        }
    }

    document.addEventListener('DOMContentLoaded', restoreEditMode);
    document.addEventListener('turbo:load', restoreEditMode);
})();