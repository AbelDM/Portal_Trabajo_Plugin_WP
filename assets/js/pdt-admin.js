/**
 * Portal de trabajo — Admin Micro-Interactions JS
 *
 * Handles shortcode copy buttons in the Usage Guide and dynamic row controls
 * (add, move up/down, remove) in the Application Form Editor.
 *
 * @package PortalDeTrabajo
 */

(function () {
	'use strict';

	// 1. Copy shortcode buttons in Guide tab
	document.addEventListener('click', (e) => {
		const btn = e.target.closest('.pdt-copy-btn');
		if (!btn || !navigator.clipboard) return;
		const text = btn.dataset.copy || '';
		if (!text) return;

		navigator.clipboard.writeText(text).then(() => {
			const original = btn.textContent;
			btn.textContent = '¡Copiado!';
			setTimeout(() => {
				btn.textContent = original;
			}, 1600);
		});
	});

	// 2. Module toggle visual state
	document.addEventListener('change', (e) => {
		const cb = e.target.closest('.pdt-switch input[type="checkbox"]');
		if (!cb) return;
		cb.closest('.pdt-module-card')?.classList.toggle('is-enabled', cb.checked);
	});

	// 3. Application Form Editor dynamic fields
	const tbody = document.querySelector('[data-pdt-fields-body]');
	const addBtn = document.querySelector('[data-pdt-add-field]');

	function reindexRows() {
		if (!tbody) return;
		tbody.querySelectorAll('tr[data-field-row]').forEach((row, idx) => {
			row.querySelectorAll('input, select').forEach((el) => {
				if (el.name) {
					el.name = el.name.replace(/fields\[\d+\]/, `fields[${idx}]`);
				}
			});
		});
	}

	if (addBtn && tbody) {
		addBtn.addEventListener('click', () => {
			const idx = tbody.querySelectorAll('tr[data-field-row]').length;
			const tr = document.createElement('tr');
			tr.setAttribute('data-field-row', '');
			tr.innerHTML = `
				<td>
					<button type="button" class="button button-small" data-move-up>&uarr;</button>
					<button type="button" class="button button-small" data-move-down>&darr;</button>
				</td>
				<td><input type="text" name="fields[${idx}][label]" value="" class="regular-text" placeholder="Ej. Pretensión salarial" required /></td>
				<td><input type="text" name="fields[${idx}][key]" value="" class="small-text code" placeholder="auto" /></td>
				<td>
					<select name="fields[${idx}][type]">
						<option value="text">Texto</option>
						<option value="email">Correo</option>
						<option value="tel">Teléfono</option>
						<option value="url">URL</option>
						<option value="textarea">Área de texto</option>
						<option value="select">Lista desplegable</option>
					</select>
				</td>
				<td>
					<input type="text" name="fields[${idx}][placeholder]" value="" class="regular-text" placeholder="Placeholder" />
					<input type="text" name="fields[${idx}][options]" value="" class="regular-text" placeholder="Opciones (solo select): Op1, Op2" style="margin-top:4px;" />
				</td>
				<td style="text-align:center;"><input type="checkbox" name="fields[${idx}][required]" value="1" /></td>
				<td><button type="button" class="button button-link-delete" data-remove-row>Quitar</button></td>
			`;
			tbody.appendChild(tr);
		});

		tbody.addEventListener('click', (e) => {
			const row = e.target.closest('tr[data-field-row]');
			if (!row) return;

			if (e.target.closest('[data-remove-row]')) {
				row.remove();
				reindexRows();
			} else if (e.target.closest('[data-move-up]') && row.previousElementSibling) {
				tbody.insertBefore(row, row.previousElementSibling);
				reindexRows();
			} else if (e.target.closest('[data-move-down]') && row.nextElementSibling) {
				tbody.insertBefore(row.nextElementSibling, row);
				reindexRows();
			}
		});
	}

	// 4. WordPress Media Library uploader for Convocatoria Image metabox
	document.addEventListener('click', (e) => {
		const uploadBtn = e.target.closest('[data-pdt-media-upload]');
		if (uploadBtn && window.wp && window.wp.media) {
			e.preventDefault();
			const inputSel = uploadBtn.dataset.pdtMediaUpload;
			const previewSel = uploadBtn.dataset.pdtMediaPreview;
			const inputEl = document.querySelector(inputSel);
			const previewEl = document.querySelector(previewSel);
			const removeBtn = uploadBtn.parentElement?.querySelector('[data-pdt-media-remove]');

			const frame = window.wp.media({
				title: 'Seleccionar imagen de la convocatoria',
				button: { text: 'Usar esta imagen' },
				library: { type: 'image' },
				multiple: false,
			});

			frame.on('select', () => {
				const attachment = frame.state().get('selection').first().toJSON();
				if (inputEl) inputEl.value = String(attachment.id);
				const url = attachment.sizes?.medium?.url || attachment.url;
				if (previewEl) {
					previewEl.innerHTML = `<img src="${url}" alt="" style="max-width:340px;max-height:180px;border-radius:8px;border:1px solid #CBD5E1;display:block;" />`;
				}
				if (removeBtn) removeBtn.style.display = 'inline-block';
			});

			frame.open();
		}

		const removeBtn = e.target.closest('[data-pdt-media-remove]');
		if (removeBtn) {
			e.preventDefault();
			const inputEl = document.querySelector(removeBtn.dataset.pdtMediaRemove);
			const previewEl = document.querySelector(removeBtn.dataset.pdtMediaPreview);
			if (inputEl) inputEl.value = '0';
			if (previewEl) previewEl.innerHTML = '';
			removeBtn.style.display = 'none';
		}

		// 5. TDR & Documents repeater (Add / Upload via wp.media / Remove)
		const addDocBtn = e.target.closest('[data-pdt-add-doc]');
		if (addDocBtn) {
			e.preventDefault();
			const list = document.querySelector('[data-pdt-docs-list]');
			if (!list) return;
			const idx = list.querySelectorAll('[data-pdt-doc-row]').length;
			const row = document.createElement('div');
			row.className = 'pdt-doc-row';
			row.setAttribute('data-pdt-doc-row', '');
			row.style.cssText = 'display:grid;grid-template-columns:1fr 1.4fr auto auto;gap:8px;align-items:center;margin-bottom:8px;';
			row.innerHTML = `
				<input type="text" name="pdt_docs[${idx}][title]" value="" placeholder="Ej. TDR - Términos de Referencia" />
				<input type="url" name="pdt_docs[${idx}][url]" value="" placeholder="https://... (PDF, DOCX, XLS)" data-pdt-doc-url />
				<button type="button" class="button button-secondary" data-pdt-doc-upload>Subir / Elegir</button>
				<button type="button" class="button button-link-delete" data-pdt-doc-remove>Quitar</button>
			`;
			list.appendChild(row);
		}

		const docUploadBtn = e.target.closest('[data-pdt-doc-upload]');
		if (docUploadBtn && window.wp && window.wp.media) {
			e.preventDefault();
			const row = docUploadBtn.closest('[data-pdt-doc-row]');
			const urlInput = row?.querySelector('[data-pdt-doc-url]');
			const titleInput = row?.querySelector('input[type="text"]');
			const frame = window.wp.media({
				title: 'Seleccionar documento (TDR, Bases, Anexo, PDF)',
				button: { text: 'Adjuntar documento' },
				multiple: false,
			});
			frame.on('select', () => {
				const file = frame.state().get('selection').first().toJSON();
				if (urlInput) urlInput.value = file.url || '';
				if (titleInput && !titleInput.value.trim()) titleInput.value = file.title || file.filename || '';
			});
			frame.open();
		}

		const docRemoveBtn = e.target.closest('[data-pdt-doc-remove]');
		if (docRemoveBtn) {
			e.preventDefault();
			const row = docRemoveBtn.closest('[data-pdt-doc-row]');
			const list = row?.parentElement;
			if (row && list) {
				if (list.querySelectorAll('[data-pdt-doc-row]').length > 1) {
					row.remove();
				} else {
					row.querySelectorAll('input').forEach((i) => { i.value = ''; });
				}
			}
		}

		// 6. Extra Link Buttons repeater
		if (e.target.closest('[data-pdt-add-link]')) {
			e.preventDefault();
			const list = document.querySelector('[data-pdt-links-list]');
			if (!list) return;
			const idx = list.querySelectorAll('[data-pdt-link-row]').length;
			const row = document.createElement('div');
			row.setAttribute('data-pdt-link-row', '');
			row.style.cssText = 'display:grid;grid-template-columns:1fr 1.5fr auto;gap:8px;align-items:center;margin-bottom:8px;';
			row.innerHTML = `
				<input type="text" name="pdt_extra_links[${idx}][label]" value="" placeholder="Texto del botón (Ej. Ver Bases)" />
				<input type="url" name="pdt_extra_links[${idx}][url]" value="" placeholder="https://..." />
				<button type="button" class="button button-link-delete" data-pdt-generic-remove>Quitar</button>
			`;
			list.appendChild(row);
		}

		// 7. Manual Custom Fields repeater (with rich text editor for bold & lists)
		if (e.target.closest('[data-pdt-add-custom-field]')) {
			e.preventDefault();
			const list = document.querySelector('[data-pdt-custom-fields-list]');
			if (!list) return;
			const idx = list.querySelectorAll('[data-pdt-cf-row]').length;
			const row = document.createElement('div');
			row.setAttribute('data-pdt-cf-row', '');
			row.style.cssText = 'padding:12px;background:#FFFFFF;border:1px solid #CBD5E1;border-radius:8px;margin-bottom:10px;';
			row.innerHTML = `
				<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px;">
					<input type="text" name="pdt_custom_fields[${idx}][label]" value="" placeholder="Título de la sección o campo (Ej. Beneficios / Cronograma)" style="flex:1;" />
					<button type="button" class="button button-link-delete" data-pdt-generic-remove>Quitar</button>
				</div>
				<div class="pdt-mini-toolbar" style="display:flex;gap:4px;margin-bottom:6px;">
					<button type="button" class="button button-small" data-pdt-exec="bold"><strong>B</strong></button>
					<button type="button" class="button button-small" data-pdt-exec="italic"><em>I</em></button>
					<button type="button" class="button button-small" data-pdt-exec="insertUnorderedList">&bull; Lista</button>
					<button type="button" class="button button-small" data-pdt-exec="insertOrderedList">1. Numerada</button>
				</div>
				<div class="pdt-mini-editor" contenteditable="true" data-pdt-rich-editor style="min-height:74px;padding:8px 10px;border:1px solid #CBD5E1;border-radius:6px;background:#FFF;line-height:1.5;"></div>
				<textarea name="pdt_custom_fields[${idx}][value]" data-pdt-rich-hidden style="display:none;"></textarea>
			`;
			list.appendChild(row);
		}

		// Mini rich-text toolbar commands
		const execBtn = e.target.closest('[data-pdt-exec]');
		if (execBtn) {
			e.preventDefault();
			const row = execBtn.closest('[data-pdt-cf-row]');
			const editor = row?.querySelector('[data-pdt-rich-editor]');
			const hidden = row?.querySelector('[data-pdt-rich-hidden]');
			if (editor) {
				editor.focus();
				document.execCommand(execBtn.dataset.pdtExec, false, null);
				if (hidden) hidden.value = editor.innerHTML;
			}
		}

		const genRemove = e.target.closest('[data-pdt-generic-remove]');
		if (genRemove) {
			e.preventDefault();
			const row = genRemove.closest('[data-pdt-cf-row], [data-pdt-link-row]') || genRemove.parentElement;
			const list = row?.parentElement;
			if (row && list) {
				if (list.children.length > 1) row.remove();
				else {
					row.querySelectorAll('input, textarea').forEach((i) => { i.value = ''; });
					row.querySelectorAll('[data-pdt-rich-editor]').forEach((ed) => { ed.innerHTML = ''; });
				}
			}
		}
	});

	// Sync rich custom field editors on input and form submit
	document.addEventListener('input', (e) => {
		const editor = e.target.closest('[data-pdt-rich-editor]');
		if (editor) {
			const hidden = editor.closest('[data-pdt-cf-row]')?.querySelector('[data-pdt-rich-hidden]');
			if (hidden) hidden.value = editor.innerHTML;
		}
	});

	document.addEventListener('submit', () => {
		document.querySelectorAll('[data-pdt-cf-row]').forEach((row) => {
			const editor = row.querySelector('[data-pdt-rich-editor]');
			const hidden = row.querySelector('[data-pdt-rich-hidden]');
			if (editor && hidden) hidden.value = editor.innerHTML;
		});
	});
})();
