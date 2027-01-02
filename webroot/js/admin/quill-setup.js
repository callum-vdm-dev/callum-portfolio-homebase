document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-quill-editor]').forEach(function (editorEl) {
        const editorId = editorEl.id;
        const toolbarId = editorEl.getAttribute('data-toolbar-id');
        const fieldId = editorEl.getAttribute('data-field-id');
        const uploadUrl = editorEl.getAttribute('data-upload-url');

        if (!editorId || !toolbarId || !fieldId || typeof Quill === 'undefined') {
            return;
        }

        const quill = new Quill('#' + editorId, {
            theme: 'snow',
            placeholder: 'Compose your post...',
            modules: {
                syntax: true,
                toolbar: {
                    container: '#' + toolbarId,
                    handlers: {
                        image: function () {
                            const input = document.createElement('input');
                            input.setAttribute('type', 'file');
                            input.setAttribute('accept', 'image/*');
                            input.click();

                            input.onchange = async () => {
                                const file = input.files[0];
                                if (!file || !uploadUrl) {
                                    return;
                                }

                                const formData = new FormData();
                                formData.append('image', file);

                                try {
                                    const csrfMeta = document.querySelector('meta[name="csrfToken"]');
                                    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
                                    const res = await fetch(uploadUrl, {
                                        method: 'POST',
                                        headers: {
                                            'X-CSRF-Token': csrfToken
                                        },
                                        body: formData
                                    });

                                    const data = await res.json();
                                    if (data.url) {
                                        const range = quill.getSelection(true);
                                        quill.insertEmbed(range.index, 'image', data.url);
                                    } else {
                                        alert('Upload failed');
                                    }
                                } catch (e) {
                                    alert('Upload error');
                                    console.error(e);
                                }
                            };
                        }
                    }
                }
            }
        });

        const hiddenInput = document.getElementById(fieldId);
        if (!hiddenInput) {
            return;
        }

        if (hiddenInput.value) {
            quill.clipboard.dangerouslyPasteHTML(hiddenInput.value);
        }

        const getEditorHtml = function () {
            if (typeof quill.getSemanticHTML === 'function') {
                return quill.getSemanticHTML();
            }

            return quill.root.innerHTML;
        };

        quill.on('text-change', function () {
            hiddenInput.value = getEditorHtml();
        });

        const form = hiddenInput.closest('form');
        if (form) {
            form.addEventListener('submit', function () {
                hiddenInput.value = getEditorHtml();
            });
        }
    });
});
