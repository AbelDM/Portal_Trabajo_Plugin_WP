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
})();
