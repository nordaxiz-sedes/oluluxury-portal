/* OLH Portal — admin UI behavior. Vanilla JS, no dependencies.
 * Provides: drag-drop upload, media picker (iframe-based), gallery reorder,
 * collection-item reorder via drag-drop, single-select / multi-select picker.
 */
(function () {
    'use strict';

    var BASE = (function () {
        // Derive portal base URL from this script's src
        var s = document.currentScript || (function () {
            var all = document.getElementsByTagName('script');
            return all[all.length - 1];
        })();
        var src = s && s.src ? s.src : '';
        return src.replace(/\/public\/js\/portal\.js.*$/, '');
    })();

    function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
    function csrf() { var el = document.getElementById('csrf-token'); return el ? el.value : ''; }

    // ===================================================================
    // DROPZONE — works on both the media library page and inside the picker
    // ===================================================================
    function initDropzone(zone) {
        var input = zone.querySelector('[data-dropzone-input]');
        var browseBtn = zone.querySelector('[data-dropzone-browse]');
        var progress = zone.querySelector('[data-dropzone-progress]');

        ['dragenter', 'dragover'].forEach(function (ev) {
            zone.addEventListener(ev, function (e) {
                e.preventDefault(); e.stopPropagation();
                zone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            zone.addEventListener(ev, function (e) {
                e.preventDefault(); e.stopPropagation();
                zone.classList.remove('is-dragover');
            });
        });
        zone.addEventListener('drop', function (e) {
            var files = e.dataTransfer && e.dataTransfer.files;
            if (files && files.length) uploadFiles(files, zone, progress);
        });
        if (browseBtn) browseBtn.addEventListener('click', function () { input.click(); });
        if (input) input.addEventListener('change', function () {
            if (input.files && input.files.length) uploadFiles(input.files, zone, progress);
        });
    }

    function uploadFiles(files, zone, progressEl) {
        var fd = new FormData();
        for (var i = 0; i < files.length; i++) fd.append('files[]', files[i]);

        if (progressEl) {
            progressEl.hidden = false;
            progressEl.textContent = 'Uploading ' + files.length + ' file' + (files.length === 1 ? '' : 's') + '…';
        }

        fetch(BASE + '/media/upload', {
            method: 'POST',
            headers: { 'X-CSRF-Token': csrf() },
            body: fd,
            credentials: 'same-origin'
        }).then(function (r) { return r.json(); }).then(function (res) {
            if (!res.ok) {
                if (progressEl) progressEl.textContent = 'Upload failed: ' + (res.error || 'unknown');
                return;
            }
            var failed = res.results.filter(function (x) { return !x.ok; });
            var added = res.results.filter(function (x) { return x.ok; });

            // If we're on the picker page, append the newly uploaded tiles to the grid
            var grid = document.querySelector('[data-picker-grid]') || document.querySelector('[data-media-grid]');
            if (grid) {
                added.forEach(function (m) {
                    if (grid.querySelector('[data-id="' + m.id + '"]')) return;
                    var tile = document.createElement('div');
                    var isLib = grid.hasAttribute('data-media-grid');
                    tile.className = isLib ? 'media-card' : 'media-tile media-picker-tile';
                    tile.setAttribute('data-id', m.id);
                    if (isLib) {
                        tile.innerHTML = '<div class="media-card-thumb"><img src="' + m.thumb_url + '" alt=""></div>' +
                                         '<div class="media-card-body"><div class="media-card-name">' + escapeHtml(m.name) + '</div>' +
                                         '<div class="media-card-meta">' + (m.width || '?') + '&times;' + (m.height || '?') + ' &middot; ' +
                                         Math.round((m.byte_size || 0) / 1024) + ' KB</div></div>';
                    } else {
                        tile.innerHTML = '<img src="' + m.thumb_url + '" alt="">';
                        tile.addEventListener('click', function () { tile.classList.toggle('is-selected'); });
                    }
                    grid.insertBefore(tile, grid.firstChild);
                });
            }

            if (progressEl) {
                if (failed.length) {
                    progressEl.textContent = 'Uploaded ' + added.length + ', failed ' + failed.length + ': ' +
                                             failed.map(function (f) { return f.name + ' (' + f.error + ')'; }).join('; ');
                } else {
                    progressEl.textContent = 'Uploaded ' + added.length + ' image' + (added.length === 1 ? '' : 's') + '. (Dedup may keep originals.)';
                }
            }

            // Refresh library page if no progress element (so user sees changes)
            if (!progressEl) location.reload();
        }).catch(function (err) {
            if (progressEl) progressEl.textContent = 'Upload error: ' + err.message;
        });
    }

    function escapeHtml(s) {
        return (s == null ? '' : String(s)).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    // ===================================================================
    // MEDIA PICKER — opens an iframe with media library in selection mode
    // ===================================================================
    var pickerState = { active: null }; // { field, multi, inputEl, previewEl }

    function initMediaFields() {
        $$('[data-media-field]').forEach(function (host) {
            var openBtn = host.querySelector('[data-media-open]');
            var clearBtn = host.querySelector('[data-media-clear]');
            var input = host.querySelector('[data-media-input]');
            var field = host.getAttribute('data-field');
            var multi = host.getAttribute('data-multi') === '1';

            if (openBtn) openBtn.addEventListener('click', function () { openPicker(host, field, multi, input); });
            if (clearBtn) clearBtn.addEventListener('click', function () {
                input.value = multi ? '' : '0';
                var prev = host.querySelector('[data-media-preview]');
                if (prev) prev.innerHTML = '<div class="media-tile media-tile-empty">No image selected</div>';
                clearBtn.remove();
            });

            // Wire removal buttons for existing gallery tiles
            host.querySelectorAll('[data-media-remove]').forEach(function (rm) {
                rm.addEventListener('click', function () {
                    var tile = rm.closest('[data-media-id]');
                    if (!tile) return;
                    tile.remove();
                    syncGalleryInput(host);
                });
            });

            // Drag-reorder within an existing gallery
            var gallery = host.querySelector('[data-media-gallery]');
            if (gallery) initListReorder(gallery, function () { syncGalleryInput(host); });

            // Direct upload onto a gallery field (drop OR "Upload new" button)
            if (host.hasAttribute('data-direct-upload')) initDirectGalleryUpload(host);
        });
    }

    function initDirectGalleryUpload(host) {
        var directBrowse = host.querySelector('[data-media-direct-browse]');
        var directInput  = host.querySelector('[data-media-direct-input]');

        if (directBrowse && directInput) {
            directBrowse.addEventListener('click', function () { directInput.click(); });
            directInput.addEventListener('change', function () {
                if (directInput.files && directInput.files.length) uploadIntoGallery(host, directInput.files);
            });
        }

        // Drop zone
        ['dragenter', 'dragover'].forEach(function (ev) {
            host.addEventListener(ev, function (e) {
                if (!e.dataTransfer || !e.dataTransfer.types || !Array.prototype.includes.call(e.dataTransfer.types, 'Files')) return;
                e.preventDefault(); e.stopPropagation();
                host.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            host.addEventListener(ev, function (e) {
                e.preventDefault(); e.stopPropagation();
                host.classList.remove('is-dragover');
            });
        });
        host.addEventListener('drop', function (e) {
            var files = e.dataTransfer && e.dataTransfer.files;
            if (files && files.length) uploadIntoGallery(host, files);
        });
    }

    function uploadIntoGallery(host, files) {
        var fd = new FormData();
        for (var i = 0; i < files.length; i++) fd.append('files[]', files[i]);

        host.classList.add('is-uploading');
        fetch(BASE + '/media/upload', {
            method: 'POST',
            headers: { 'X-CSRF-Token': csrf() },
            body: fd,
            credentials: 'same-origin'
        }).then(function (r) { return r.json(); }).then(function (res) {
            host.classList.remove('is-uploading');
            if (!res.ok) return;
            var gallery = host.querySelector('[data-media-gallery]');
            if (!gallery) return;
            res.results.forEach(function (m) {
                if (!m.ok) return;
                if (gallery.querySelector('[data-media-id="' + m.id + '"]')) return;
                var tile = document.createElement('div');
                tile.className = 'media-tile is-selected';
                tile.setAttribute('data-media-id', m.id);
                tile.setAttribute('draggable', 'true');
                tile.innerHTML = '<img src="' + m.thumb_url + '" alt=""><button type="button" class="media-tile-remove" data-media-remove aria-label="Remove">&times;</button>';
                tile.querySelector('[data-media-remove]').addEventListener('click', function () {
                    tile.remove(); syncGalleryInput(host);
                });
                gallery.appendChild(tile);
            });
            syncGalleryInput(host);
        }).catch(function () { host.classList.remove('is-uploading'); });
    }

    function syncGalleryInput(host) {
        var input = host.querySelector('[data-media-input]');
        var ids = $$('[data-media-id]', host).map(function (el) { return el.getAttribute('data-media-id'); });
        if (input) input.value = ids.join(',');
    }

    function openPicker(host, field, multi, inputEl) {
        var overlay = document.getElementById('picker-overlay');
        var frame = document.getElementById('picker-frame');
        if (!overlay || !frame) return;
        pickerState.active = { host: host, field: field, multi: multi, inputEl: inputEl };
        var url = BASE + '/media/picker?field=' + encodeURIComponent(field) + (multi ? '&multi=1' : '');
        frame.src = url;
        overlay.hidden = false;
        document.body.classList.add('picker-open');
    }

    function closePicker() {
        var overlay = document.getElementById('picker-overlay');
        var frame = document.getElementById('picker-frame');
        if (overlay) overlay.hidden = true;
        if (frame) frame.src = 'about:blank';
        document.body.classList.remove('picker-open');
        pickerState.active = null;
    }

    // Bridge from iframe (picker.php) back to parent
    window.addEventListener('message', function (e) {
        if (!e.data || e.data.kind !== 'olh-picker-result') return;
        var st = pickerState.active;
        if (!st) return;
        var ids = e.data.ids || [];
        if (st.multi) {
            st.inputEl.value = ids.join(',');
            // Rebuild the gallery preview from chosen IDs (fetch thumb URLs from data passed back)
            var gallery = st.host.querySelector('[data-media-gallery]');
            if (gallery) {
                gallery.innerHTML = '';
                (e.data.items || []).forEach(function (m) {
                    var tile = document.createElement('div');
                    tile.className = 'media-tile is-selected';
                    tile.setAttribute('data-media-id', m.id);
                    tile.setAttribute('draggable', 'true');
                    tile.innerHTML = '<img src="' + m.thumb_url + '" alt=""><button type="button" class="media-tile-remove" aria-label="Remove">&times;</button>';
                    gallery.appendChild(tile);
                });
                gallery.querySelectorAll('.media-tile-remove').forEach(function (rm) {
                    rm.addEventListener('click', function () {
                        rm.closest('[data-media-id]').remove();
                        syncGalleryInput(st.host);
                    });
                });
                initListReorder(gallery, function () { syncGalleryInput(st.host); });
            }
        } else {
            var first = (e.data.items || [])[0];
            st.inputEl.value = first ? String(first.id) : '0';
            var prev = st.host.querySelector('[data-media-preview]');
            if (prev) {
                prev.innerHTML = first
                    ? '<div class="media-tile is-selected"><img src="' + first.thumb_url + '" alt=""></div>'
                    : '<div class="media-tile media-tile-empty">No image selected</div>';
            }
        }
        closePicker();
    });

    // Picker page — runs inside the iframe
    function initPickerWindow() {
        $$('[data-dropzone]').forEach(initDropzone);

        var grid = document.querySelector('[data-picker-grid]');
        if (!grid) return;
        var multi = grid.getAttribute('data-multi') === '1';

        grid.addEventListener('click', function (e) {
            var tile = e.target.closest('.media-picker-tile');
            if (!tile) return;
            if (multi) {
                tile.classList.toggle('is-selected');
            } else {
                $$('.media-picker-tile.is-selected', grid).forEach(function (t) { t.classList.remove('is-selected'); });
                tile.classList.add('is-selected');
            }
        });

        var closeBtn = document.querySelector('[data-picker-close]');
        if (closeBtn) closeBtn.addEventListener('click', function () { post([]); });

        var confirmBtn = document.querySelector('[data-picker-confirm]');
        if (confirmBtn) confirmBtn.addEventListener('click', function () {
            var selected = $$('.media-picker-tile.is-selected', grid);
            var items = selected.map(function (t) {
                var img = t.querySelector('img');
                return { id: parseInt(t.getAttribute('data-id'), 10), thumb_url: img ? img.src : '' };
            });
            post(items);
        });

        function post(items) {
            window.parent.postMessage({
                kind: 'olh-picker-result',
                ids: items.map(function (m) { return m.id; }),
                items: items
            }, '*');
        }
    }

    // ===================================================================
    // LIST REORDER — works on any element with data-reorder-list, draggable children
    // ===================================================================
    function initListReorder(list, onChange) {
        var dragged = null;

        list.addEventListener('dragstart', function (e) {
            var li = e.target.closest('[draggable="true"]');
            if (!li || !list.contains(li)) return;
            dragged = li;
            li.classList.add('is-dragging');
            try { e.dataTransfer.setData('text/plain', li.getAttribute('data-id') || ''); } catch (_) {}
        });
        list.addEventListener('dragover', function (e) {
            if (!dragged) return;
            e.preventDefault();
            var over = e.target.closest('[draggable="true"]');
            if (!over || over === dragged) return;
            var rect = over.getBoundingClientRect();
            var before = (e.clientY - rect.top) < rect.height / 2;
            if (before) over.parentNode.insertBefore(dragged, over);
            else over.parentNode.insertBefore(dragged, over.nextSibling);
        });
        list.addEventListener('dragend', function () {
            if (!dragged) return;
            dragged.classList.remove('is-dragging');
            dragged = null;
            if (typeof onChange === 'function') onChange();
        });
    }

    function initItemReorder() {
        $$('[data-reorder-list]').forEach(function (list) {
            var url = list.getAttribute('data-reorder-url');
            var blockId = list.getAttribute('data-block-id');
            initListReorder(list, function () {
                var ids = $$('[data-id]', list).map(function (el) { return el.getAttribute('data-id'); });
                var fd = new FormData();
                fd.append('_csrf', csrf());
                fd.append('block_id', blockId);
                ids.forEach(function (id) { fd.append('order[]', id); });
                fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        if (!res.ok) console.warn('reorder failed', res);
                    });
            });
        });
    }

    // ===================================================================
    // PASSWORD TOGGLE
    // ===================================================================
    function initPasswordToggles() {
        $$('[data-password-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var wrap = btn.closest('.password-field');
                if (!wrap) return;
                var input = wrap.querySelector('input');
                if (!input) return;
                if (input.type === 'password') {
                    input.type = 'text';
                    btn.setAttribute('aria-label', 'Hide password');
                    btn.classList.add('is-revealed');
                } else {
                    input.type = 'password';
                    btn.setAttribute('aria-label', 'Show password');
                    btn.classList.remove('is-revealed');
                }
            });
        });
    }

    // ===================================================================
    // RICH TEXT EDITOR (tiny inline toolbar: bold / italic / link / unlink)
    // ===================================================================
    function initRichText() {
        $$('[data-rich-text]').forEach(function (host) {
            var editor = host.querySelector('[data-rich-editor]');
            var sink   = host.querySelector('[data-rich-sink]');
            if (!editor || !sink) return;

            // Placeholder behavior — show when empty
            function refreshEmpty() {
                var txt = (editor.innerText || '').trim();
                if (txt === '') editor.classList.add('is-empty');
                else editor.classList.remove('is-empty');
            }
            refreshEmpty();

            // Sync editor → hidden textarea (form submit reads from textarea)
            function sync() {
                sink.value = editor.innerHTML;
                refreshEmpty();
            }
            editor.addEventListener('input',  sync);
            editor.addEventListener('blur',   sync);
            editor.addEventListener('paste',  function (e) {
                // Plain-text paste only — strips any markup pasted from Word etc.
                e.preventDefault();
                var text = (e.clipboardData || window.clipboardData).getData('text/plain');
                document.execCommand('insertText', false, text);
            });

            host.querySelectorAll('[data-rich-cmd]').forEach(function (btn) {
                btn.addEventListener('mousedown', function (e) { e.preventDefault(); });
                btn.addEventListener('click', function () {
                    editor.focus();
                    runCmd(btn.getAttribute('data-rich-cmd'), editor);
                    sync();
                });
            });

            editor.addEventListener('keydown', function (e) {
                if (!(e.ctrlKey || e.metaKey)) return;
                var k = e.key.toLowerCase();
                if (k === 'b' || k === 'i' || k === 'k') {
                    e.preventDefault();
                    runCmd(k === 'b' ? 'bold' : (k === 'i' ? 'italic' : 'link'), editor);
                    sync();
                }
            });
        });
    }

    function runCmd(cmd, editor) {
        if (cmd === 'bold' || cmd === 'italic') {
            document.execCommand(cmd, false);
            return;
        }
        if (cmd === 'link') {
            var url = prompt('Link URL (https://… or contact.html)');
            if (url) document.execCommand('createLink', false, url);
            return;
        }
        if (cmd === 'unlink') {
            document.execCommand('unlink', false);
            return;
        }
    }

    // ===================================================================
    // CONFIRM-ON-SUBMIT (CSP-safe replacement for inline onsubmit handlers)
    // ===================================================================
    function initConfirmForms() {
        $$('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                var msg = form.getAttribute('data-confirm') || 'Are you sure?';
                if (!window.confirm(msg)) e.preventDefault();
            });
        });
    }

    // ===================================================================
    // INIT
    // ===================================================================
    function init() {
        $$('[data-dropzone]').forEach(initDropzone);
        initMediaFields();
        initItemReorder();
        initPasswordToggles();
        initRichText();
        initConfirmForms();

        // Mark active nav link
        var path = window.location.pathname;
        $$('.nav-item').forEach(function (a) {
            var href = a.getAttribute('href') || '';
            try {
                var u = new URL(href, window.location.origin);
                if (u.pathname === path || (u.pathname !== BASE.replace(/^https?:\/\/[^\/]+/, '') + '/' && path.indexOf(u.pathname) === 0)) {
                    a.classList.add('is-active');
                }
            } catch (_) {}
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    // Public surface
    window.OLH = {
        initPickerWindow: initPickerWindow
    };
})();
