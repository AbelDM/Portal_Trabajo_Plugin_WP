/**
 * Portal de trabajo — Frontend Interactive JS (Vanilla ES6+, zero jQuery).
 *
 * Handles: Toast notifications, AJAX job search & History API pagination,
 * skeleton loaders, mobile filter drawer, modals, 3-step job wizard + preview,
 * employer/candidate dashboards, internal applications + drag & drop CV,
 * job alerts modal, bookmarks + private notes, resume repeaters, and embed generator.
 *
 * @package PortalDeTrabajo
 */

(function () {
	'use strict';

	const cfg = window.pdtData || { ajaxUrl: '/wp-admin/admin-ajax.php', nonce: '', i18n: {} };

	/* -------------------------------------------------------------------------
	 * 1. Floating Toast Notification System
	 * ---------------------------------------------------------------------- */
	function ensureToastContainer() {
		let container = document.querySelector('.pdt-toast-container');
		if (!container) {
			container = document.createElement('div');
			container.className = 'pdt-toast-container';
			container.setAttribute('aria-live', 'polite');
			document.body.appendChild(container);
		}
		return container;
	}

	function showToast(message, type = 'info') {
		if (!message) return;
		const container = ensureToastContainer();
		const toast = document.createElement('div');
		toast.className = `pdt-toast pdt-toast--${type}`;
		toast.textContent = message;
		container.appendChild(toast);
		setTimeout(() => {
			toast.style.opacity = '0';
			toast.style.transform = 'translateY(8px)';
			toast.style.transition = 'all 0.2s ease';
			setTimeout(() => toast.remove(), 220);
		}, 3400);
	}

	async function postAjax(action, data) {
		const fd = data instanceof FormData ? data : new FormData();
		if (!(data instanceof FormData) && data && typeof data === 'object') {
			Object.entries(data).forEach(([k, v]) => fd.append(k, v));
		}
		fd.append('action', action);
		fd.append('nonce', cfg.nonce);

		const res = await fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: fd,
		});
		return res.json();
	}

	function buildSkeletons(count = 4) {
		let html = '';
		for (let i = 0; i < count; i++) {
			html += `
				<div class="pdt-skeleton-card" aria-hidden="true">
					<div class="pdt-skel pdt-skel--avatar"></div>
					<div style="flex:1">
						<div class="pdt-skel pdt-skel--line pdt-skel--title"></div>
						<div class="pdt-skel pdt-skel--line"></div>
						<div class="pdt-skel pdt-skel--line pdt-skel--short"></div>
					</div>
				</div>`;
		}
		return html;
	}

	/* -------------------------------------------------------------------------
	 * 2. Job Listings Directory (AJAX, Chips, Drawer, View Toggle, History API)
	 * ---------------------------------------------------------------------- */
	document.querySelectorAll('[data-pdt-jobs]').forEach((dir) => {
		const form = dir.querySelector('[data-pdt-search-form]');
		const resultsEl = dir.querySelector('[data-pdt-results]');
		const paginationEl = dir.querySelector('[data-pdt-pagination]');
		const foundEl = dir.querySelector('[data-pdt-found-count]');
		const rssEl = dir.querySelector('[data-pdt-rss-link]');
		const drawer = dir.querySelector('[data-pdt-drawer]');
		let currentPage = 1;
		let debounceTimer = null;

		const getFilters = () => {
			const fd = form ? new FormData(form) : new FormData();
			return {
				keywords: (fd.get('keywords') || '').toString().trim(),
				location: (fd.get('location') || '').toString().trim(),
				modality: (fd.get('modality') || '').toString().trim(),
				category: (fd.get('category') || '').toString().trim(),
				job_type: (fd.get('job_type') || '').toString().trim(),
				status_filter: (fd.get('status_filter') || 'open').toString().trim(),
				author: dir.dataset.author || '',
				per_page: dir.dataset.perPage || '12',
				view: dir.dataset.view || 'list',
				paged: String(currentPage),
			};
		};

		const syncUrl = (f) => {
			const url = new URL(window.location.href);
			const map = { pdt_q: f.keywords, pdt_loc: f.location, pdt_modality: f.modality, pdt_cat: f.category, pdt_type: f.job_type, pdt_status: f.status_filter === 'all' ? 'all' : '', pdt_page: Number(f.paged) > 1 ? f.paged : '' };
			Object.entries(map).forEach(([k, v]) => {
				if (v) url.searchParams.set(k, v);
				else url.searchParams.delete(k);
			});
			window.history.replaceState({}, '', url.toString());
		};

		const fetchJobs = async (page = 1) => {
			currentPage = page;
			const filters = getFilters();
			syncUrl(filters);
			if (resultsEl) resultsEl.innerHTML = buildSkeletons(4);

			try {
				const json = await postAjax('pdt_filter_jobs', filters);
				if (json.success && json.data) {
					if (resultsEl) resultsEl.innerHTML = json.data.html;
					if (paginationEl) paginationEl.innerHTML = json.data.pagination || '';
					if (foundEl) foundEl.textContent = String(json.data.found ?? 0);
					if (rssEl && json.data.rss_url) rssEl.href = json.data.rss_url;
				}
			} catch (e) {
				showToast(cfg.i18n.errorGeneric || 'Error al cargar ofertas.', 'error');
			}
		};

		if (form) {
			form.addEventListener('submit', (e) => {
				e.preventDefault();
				if (drawer) drawer.classList.remove('is-open');
				fetchJobs(1);
			});

			form.querySelectorAll('input[type="search"], input[type="text"]').forEach((inp) => {
				inp.addEventListener('input', () => {
					clearTimeout(debounceTimer);
					debounceTimer = setTimeout(() => fetchJobs(1), 380);
				});
			});

			form.querySelectorAll('select').forEach((sel) => {
				sel.addEventListener('change', () => fetchJobs(1));
			});

			form.querySelectorAll('[data-filter-modality]').forEach((chip) => {
				chip.addEventListener('click', () => {
					form.querySelectorAll('[data-filter-modality]').forEach((c) => c.classList.remove('is-active'));
					chip.classList.add('is-active');
					const hidden = form.querySelector('input[name="modality"]');
					if (hidden) hidden.value = chip.dataset.filterModality || '';
					fetchJobs(1);
				});
			});
		}

		// Mobile filter drawer
		dir.querySelector('[data-pdt-open-drawer]')?.addEventListener('click', () => drawer?.classList.add('is-open'));
		dir.querySelector('[data-pdt-close-drawer]')?.addEventListener('click', () => drawer?.classList.remove('is-open'));

		// List / Grid view toggle
		dir.querySelectorAll('[data-pdt-view]').forEach((btn) => {
			btn.addEventListener('click', () => {
				const mode = btn.dataset.pdtView || 'list';
				dir.dataset.view = mode;
				dir.querySelectorAll('[data-pdt-view]').forEach((b) => b.classList.remove('is-active'));
				btn.classList.add('is-active');
				if (resultsEl) {
					resultsEl.classList.toggle('pdt-view--grid', mode === 'grid');
					resultsEl.classList.toggle('pdt-view--list', mode === 'list');
				}
			});
		});

		// Pagination & reset filters delegation
		dir.addEventListener('click', (e) => {
			const pageBtn = e.target.closest('[data-page]');
			if (pageBtn && !pageBtn.disabled) {
				fetchJobs(parseInt(pageBtn.dataset.page, 10) || 1);
				dir.scrollIntoView({ behavior: 'smooth', block: 'start' });
			}
			if (e.target.closest('.pdt-reset-filters-btn') && form) {
				form.reset();
				const hidden = form.querySelector('input[name="modality"]');
				if (hidden) hidden.value = '';
				form.querySelectorAll('[data-filter-modality]').forEach((c, idx) => c.classList.toggle('is-active', idx === 0));
				fetchJobs(1);
			}
		});
	});

	/* -------------------------------------------------------------------------
	 * 3. Multi-Step Job Submission Wizard + Logo Upload + Live Preview
	 * ---------------------------------------------------------------------- */
	document.querySelectorAll('[data-pdt-job-wizard]').forEach((wizard) => {
		const form = wizard.querySelector('[data-pdt-wizard-form]');
		const previewStage = wizard.querySelector('[data-pdt-preview-stage]');
		const logoInput = wizard.querySelector('[data-pdt-logo-input]');
		const logoPreview = wizard.querySelector('[data-pdt-logo-preview]');

		const goToStep = (step) => {
			wizard.querySelectorAll('[data-step-panel]').forEach((p) => p.classList.toggle('is-active', p.dataset.stepPanel === String(step)));
			wizard.querySelectorAll('[data-step-indicator]').forEach((s) => s.classList.toggle('is-active', Number(s.dataset.stepIndicator) <= Number(step)));
		};

		wizard.querySelectorAll('[data-pdt-next-step]').forEach((btn) => {
			btn.addEventListener('click', () => goToStep(btn.dataset.pdtNextStep));
		});
		wizard.querySelectorAll('[data-pdt-prev-step]').forEach((btn) => {
			btn.addEventListener('click', () => goToStep(btn.dataset.pdtPrevStep));
		});

		logoInput?.addEventListener('change', async () => {
			const file = logoInput.files?.[0];
			if (!file) return;
			const maxMb = Number(cfg.logoMaxMb || 2);
			if (file.size > maxMb * 1024 * 1024) {
				showToast(cfg.i18n.fileTooLarge || 'Archivo demasiado grande.', 'error');
				logoInput.value = '';
				return;
			}
			const fd = new FormData();
			fd.append('logo', file);
			const json = await postAjax('pdt_upload_logo', fd);
			if (json.success && json.data) {
				const idInput = form.querySelector('input[name="logo_id"]');
				if (idInput) idInput.value = String(json.data.attachment_id);
				if (logoPreview) logoPreview.innerHTML = `<img src="${json.data.url}" alt="" />`;
				showToast('Logotipo cargado correctamente.', 'success');
			} else {
				showToast(json.data?.message || cfg.i18n.errorGeneric, 'error');
			}
		});

		const submitWizard = async (mode) => {
			const fd = new FormData(form);
			fd.append('submit_mode', mode);
			const json = await postAjax('pdt_submit_job', fd);
			if (!json.success) {
				showToast(json.data?.message || cfg.i18n.errorGeneric, 'error');
				return;
			}
			const jobIdInput = form.querySelector('input[name="job_id"]');
			if (jobIdInput && json.data.job_id) jobIdInput.value = String(json.data.job_id);

			if (mode === 'preview') {
				if (previewStage) previewStage.innerHTML = json.data.preview_html || '';
				goToStep(3);
			} else if (mode === 'draft') {
				showToast(json.data.message || cfg.i18n.savedDraft, 'success');
			} else {
				showToast(json.data.message || 'Oferta publicada.', 'success');
				if (json.data.url && json.data.status === 'publish') {
					setTimeout(() => { window.location.href = json.data.url; }, 1200);
				}
			}
		};

		wizard.querySelector('[data-pdt-save-draft]')?.addEventListener('click', () => submitWizard('draft'));
		wizard.querySelector('[data-pdt-preview-step]')?.addEventListener('click', () => submitWizard('preview'));
		wizard.querySelector('[data-pdt-publish-job]')?.addEventListener('click', () => submitWizard('publish'));
	});

	/* -------------------------------------------------------------------------
	 * 4. Employer Job Dashboard Actions (Renew, Duplicate, Toggle Filled, Delete)
	 * ---------------------------------------------------------------------- */
	document.addEventListener('click', async (e) => {
		const btn = e.target.closest('[data-pdt-dash-action]');
		if (!btn) return;
		const jobId = btn.dataset.jobId;
		const action = btn.dataset.pdtDashAction;
		if (action === 'delete' && !window.confirm(cfg.i18n.confirmDelete || '¿Eliminar oferta?')) return;

		const json = await postAjax('pdt_dashboard_job_action', { job_id: jobId, job_action: action });
		if (json.success) {
			showToast(json.data?.message || 'Acción completada.', 'success');
			if (action === 'delete') {
				btn.closest('tr')?.remove();
			} else {
				setTimeout(() => window.location.reload(), 700);
			}
		} else {
			showToast(json.data?.message || cfg.i18n.errorGeneric, 'error');
		}
	});

	/* -------------------------------------------------------------------------
	 * 5. Modals (Applications, Lightbox & Job Alerts) + Body Portal + Drag & Drop CV
	 * ---------------------------------------------------------------------- */
	function openPdtModal(modal, triggerBtn) {
		if (!modal) return;
		// Teleport modal to document.body so theme headers/sticky menus never overlap it.
		if (modal.parentNode !== document.body) {
			const wrap = triggerBtn?.closest('.pdt-wrap') || modal.closest('.pdt-wrap');
			if (wrap) {
				if (wrap.classList.contains('pdt-theme-dark')) modal.classList.add('pdt-theme-dark');
				else modal.classList.add('pdt-theme-light');
			}
			document.body.appendChild(modal);
		}
		modal.hidden = false;
		document.body.classList.add('pdt-modal-open');
	}

	function closePdtModal(modal) {
		if (!modal) return;
		modal.hidden = true;
		if (!document.querySelector('.pdt-modal:not([hidden])')) {
			document.body.classList.remove('pdt-modal-open');
		}
	}

	document.addEventListener('click', (e) => {
		const openBtn = e.target.closest('[data-pdt-open-modal]');
		if (openBtn) {
			const modal = document.getElementById(openBtn.dataset.pdtOpenModal);
			if (modal) {
				if (openBtn.hasAttribute('data-pdt-sync-alert-filters')) {
					const searchForm = document.querySelector('[data-pdt-search-form]');
					const alertForm = modal.querySelector('[data-pdt-alert-form]');
					if (searchForm && alertForm) {
						['keywords', 'location', 'modality', 'category'].forEach((name) => {
							const src = searchForm.querySelector(`[name="${name}"]`);
							const dst = alertForm.querySelector(`[name="${name}"]`);
							if (src && dst) dst.value = src.value;
						});
					}
				}
				openPdtModal(modal, openBtn);
			}
		}
		if (e.target.closest('[data-pdt-close-modal]')) {
			const modal = e.target.closest('.pdt-modal');
			closePdtModal(modal);
		}
	});

	document.addEventListener('keydown', (e) => {
		if (e.key === 'Escape') {
			document.querySelectorAll('.pdt-modal:not([hidden])').forEach((m) => closePdtModal(m));
		}
	});

	// Drag & drop CV visual feedback
	document.querySelectorAll('[data-pdt-file-dropzone]').forEach((zone) => {
		const input = zone.querySelector('input[type="file"]');
		const label = zone.querySelector('[data-pdt-file-label]');
		['dragenter', 'dragover'].forEach((evt) => zone.addEventListener(evt, (e) => { e.preventDefault(); zone.classList.add('is-dragover'); }));
		['dragleave', 'drop'].forEach((evt) => zone.addEventListener(evt, () => zone.classList.remove('is-dragover')));
		input?.addEventListener('change', () => {
			if (input.files?.[0] && label) label.textContent = input.files[0].name;
		});
	});

	// Submit Internal Application
	document.querySelectorAll('[data-pdt-application-form]').forEach((form) => {
		form.addEventListener('submit', async (e) => {
			e.preventDefault();
			const json = await postAjax('pdt_submit_application', new FormData(form));
			if (json.success) {
				showToast(json.data?.message || 'Postulación enviada.', 'success');
				form.reset();
				closePdtModal(form.closest('.pdt-modal'));
			} else {
				showToast(json.data?.message || cfg.i18n.errorGeneric, 'error');
			}
		});
	});

	// Employer Applications Board (status, star rating, private notes)
	document.addEventListener('change', async (e) => {
		const stSel = e.target.closest('[data-pdt-app-status]');
		if (stSel) {
			const json = await postAjax('pdt_update_application', { app_id: stSel.dataset.appId, status: stSel.value });
			showToast(json.data?.message || 'Estado actualizado.', json.success ? 'success' : 'error');
		}
	});

	document.addEventListener('click', async (e) => {
		const starBtn = e.target.closest('[data-pdt-app-rating] [data-star]');
		if (starBtn) {
			const wrap = starBtn.closest('[data-pdt-app-rating]');
			const rating = Number(starBtn.dataset.star);
			const json = await postAjax('pdt_update_application', { app_id: wrap.dataset.appId, rating: String(rating) });
			if (json.success) {
				wrap.querySelectorAll('[data-star]').forEach((s) => s.classList.toggle('is-active', Number(s.dataset.star) <= rating));
				showToast('Calificación actualizada.', 'success');
			}
		}

		const noteBtn = e.target.closest('[data-pdt-save-app-notes]');
		if (noteBtn) {
			const appId = noteBtn.dataset.appId;
			const input = document.querySelector(`[data-pdt-app-notes-input="${appId}"]`);
			const json = await postAjax('pdt_update_application', { app_id: appId, notes: input ? input.value : '' });
			showToast(json.data?.message || 'Nota guardada.', json.success ? 'success' : 'error');
		}
	});

	/* -------------------------------------------------------------------------
	 * 6. Job Alerts Modal Submission
	 * ---------------------------------------------------------------------- */
	document.querySelectorAll('[data-pdt-alert-form]').forEach((form) => {
		form.addEventListener('submit', async (e) => {
			e.preventDefault();
			const json = await postAjax('pdt_create_alert', new FormData(form));
			if (json.success) {
				showToast(json.data?.message || 'Alerta creada.', 'success');
				form.reset();
				const modal = form.closest('.pdt-modal');
				if (modal) modal.hidden = true;
			} else {
				showToast(json.data?.message || cfg.i18n.errorGeneric, 'error');
			}
		});
	});

	/* -------------------------------------------------------------------------
	 * 7. Bookmarks & Private Notes + Tabs
	 * ---------------------------------------------------------------------- */
	document.addEventListener('click', async (e) => {
		const bmBtn = e.target.closest('[data-pdt-bookmark]');
		if (bmBtn) {
			const json = await postAjax('pdt_toggle_bookmark', { post_id: bmBtn.dataset.postId });
			if (json.success && json.data) {
				showToast(json.data.message, 'success');
				if (bmBtn.dataset.removeRow === '1') {
					bmBtn.closest('[data-bookmark-row]')?.remove();
				} else {
					bmBtn.classList.toggle('is-bookmarked', !!json.data.bookmarked);
					bmBtn.setAttribute('aria-pressed', json.data.bookmarked ? 'true' : 'false');
					if (json.data.icon) bmBtn.innerHTML = json.data.icon;
				}
			} else {
				showToast(json.data?.message || cfg.i18n.errorGeneric, 'error');
			}
		}

		const bmNoteBtn = e.target.closest('[data-pdt-save-bm-note]');
		if (bmNoteBtn) {
			const postId = bmNoteBtn.dataset.postId;
			const input = document.querySelector(`[data-pdt-bm-note-input="${postId}"]`);
			const json = await postAjax('pdt_save_bookmark_note', { post_id: postId, note: input ? input.value : '' });
			showToast(json.data?.message || 'Nota guardada.', json.success ? 'success' : 'error');
		}

		const tabBtn = e.target.closest('[data-tab-target]');
		if (tabBtn) {
			const wrap = tabBtn.closest('[data-pdt-bookmarks-tabs]');
			if (!wrap) return;
			const target = tabBtn.dataset.tabTarget;
			wrap.querySelectorAll('[data-tab-target]').forEach((b) => b.classList.toggle('is-active', b === tabBtn));
			wrap.querySelectorAll('[data-tab-panel]').forEach((p) => p.classList.toggle('is-active', p.dataset.tabPanel === target));
		}
	});

	/* -------------------------------------------------------------------------
	 * 8. Resumes: Repeaters, Submission, Directory Search & Candidate Dashboard
	 * ---------------------------------------------------------------------- */
	document.addEventListener('click', (e) => {
		const addBtn = e.target.closest('[data-pdt-add-repeater]');
		if (addBtn) {
			const type = addBtn.dataset.pdtAddRepeater;
			const list = document.querySelector(`[data-pdt-repeater-list="${type}"]`);
			const first = list?.querySelector('[data-repeater-item]');
			if (list && first) {
				const clone = first.cloneNode(true);
				const idx = list.querySelectorAll('[data-repeater-item]').length;
				clone.querySelectorAll('input, textarea').forEach((el) => {
					el.value = '';
					if (el.name) el.name = el.name.replace(/\[\d+\]/, `[${idx}]`);
				});
				list.appendChild(clone);
			}
		}

		const remBtn = e.target.closest('[data-pdt-remove-repeater]');
		if (remBtn) {
			const item = remBtn.closest('[data-repeater-item]');
			const list = item?.parentElement;
			if (list && list.querySelectorAll('[data-repeater-item]').length > 1) {
				item.remove();
			}
		}
	});

	document.querySelectorAll('[data-pdt-resume-form]').forEach((form) => {
		form.addEventListener('submit', async (e) => {
			e.preventDefault();
			const json = await postAjax('pdt_submit_resume', new FormData(form));
			showToast(json.data?.message || cfg.i18n.errorGeneric, json.success ? 'success' : 'error');
		});
	});

	document.querySelectorAll('[data-pdt-resumes]').forEach((dir) => {
		const form = dir.querySelector('[data-pdt-resume-search-form]');
		const results = dir.querySelector('[data-pdt-resumes-results]');
		form?.addEventListener('submit', async (e) => {
			e.preventDefault();
			if (results) results.innerHTML = buildSkeletons(3);
			const fd = new FormData(form);
			fd.append('per_page', dir.dataset.perPage || '12');
			const json = await postAjax('pdt_filter_resumes', fd);
			if (json.success && results) results.innerHTML = json.data.html;
		});
	});

	document.addEventListener('change', async (e) => {
		const priv = e.target.closest('[data-pdt-resume-privacy]');
		if (priv) {
			const json = await postAjax('pdt_candidate_resume_action', { resume_id: priv.dataset.resumeId, resume_action: 'update_privacy', privacy: priv.value });
			showToast(json.data?.message || 'Privacidad actualizada.', json.success ? 'success' : 'error');
		}
	});

	document.addEventListener('click', async (e) => {
		const resAct = e.target.closest('[data-pdt-resume-action]');
		if (!resAct) return;
		const action = resAct.dataset.pdtResumeAction;
		if (action === 'delete' && !window.confirm('¿Seguro que deseas eliminar este currículum?')) return;
		const json = await postAjax('pdt_candidate_resume_action', { resume_id: resAct.dataset.resumeId, resume_action: action });
		if (json.success) {
			showToast(json.data?.message || 'Actualizado.', 'success');
			if (action === 'delete') resAct.closest('tr')?.remove();
			else setTimeout(() => window.location.reload(), 600);
		}
	});

	/* -------------------------------------------------------------------------
	 * 9. Embeddable Job Widget Generator (Live Preview + Copyable Snippets)
	 * ---------------------------------------------------------------------- */
	document.querySelectorAll('[data-pdt-widget-generator]').forEach((gen) => {
		const embedBase = gen.dataset.embedBase || '';
		const scriptBase = gen.dataset.scriptBase || '';
		const frame = gen.querySelector('[data-embed-live-frame]');
		const iframeOut = gen.querySelector('[data-embed-iframe-code]');
		const scriptOut = gen.querySelector('[data-embed-script-code]');

		const refresh = () => {
			const params = new URLSearchParams();
			let dataAttrs = '';
			gen.querySelectorAll('[data-embed-opt]').forEach((el) => {
				const k = el.dataset.embedOpt;
				let v = (el.value || '').trim();
				if (k === 'color') v = v.replace('#', '');
				if (v) {
					params.set(k, v);
					dataAttrs += ` data-${k}="${v}"`;
				}
			});
			const fullUrl = embedBase + (embedBase.includes('?') ? '&' : '?') + params.toString();
			if (frame) frame.src = fullUrl;
			if (iframeOut) iframeOut.value = `<iframe src="${fullUrl}" width="100%" height="460" style="border:0;border-radius:14px;" loading="lazy" title="Ofertas de empleo"></iframe>`;
			if (scriptOut) scriptOut.value = `<script async src="${scriptBase}"${dataAttrs}></script>`;
		};

		gen.querySelectorAll('[data-embed-opt]').forEach((el) => el.addEventListener('input', refresh));
		refresh();
	});

	/* -------------------------------------------------------------------------
	 * 10. Direct Checkout (Stripe) & Copy Helpers
	 * ---------------------------------------------------------------------- */
	document.addEventListener('click', async (e) => {
		const payBtn = e.target.closest('[data-pdt-direct-checkout]');
		if (payBtn) {
			const json = await postAjax('pdt_create_direct_checkout', {
				plan_name: payBtn.dataset.plan || 'Paquete',
				amount_cents: payBtn.dataset.amount || '2900',
			});
			if (json.success && json.data?.checkout_url) {
				window.location.href = json.data.checkout_url;
			} else {
				showToast(json.data?.message || cfg.i18n.errorGeneric, 'error');
			}
		}

		const copyLink = e.target.closest('[data-pdt-copy-link]');
		if (copyLink && navigator.clipboard) {
			navigator.clipboard.writeText(copyLink.dataset.pdtCopyLink || window.location.href);
			showToast(cfg.i18n.copied || 'Copiado al portapapeles.', 'success');
		}

		// Clean isolated print of ONLY the convocatoria information (ordered, no theme chrome)
		if (e.target.closest('[data-pdt-print]')) {
			const single = e.target.closest('.pdt-single-job');
			if (!single) {
				window.print();
				return;
			}
			const clone = single.cloneNode(true);
			clone.querySelectorAll(
				'.pdt-single-topbar, .pdt-share-box, .pdt-apply-trigger-wrap, .pdt-modal, .pdt-poster-thumb-btn__hint, .pdt-email-apply-box button, .pdt-terms-note, .pdt-poster-card'
			).forEach((el) => el.remove());

			const titleText = single.querySelector('.pdt-single-title')?.textContent?.trim() || document.title;
			const headerHtml = clone.querySelector('.pdt-li-header')?.outerHTML || '';
			const expiredHtml = clone.querySelector('.pdt-expired-banner')?.outerHTML || '';
			const metaCardHtml = clone.querySelector('.pdt-sidebar-meta-card')?.outerHTML || '';
			const mainBodyHtml = clone.querySelector('.pdt-li-body')?.outerHTML || '';
			const docsCardHtml = clone.querySelector('.pdt-sidebar-docs-card')?.outerHTML || '';
			const summaryCardHtml = clone.querySelector('.pdt-summary-card')?.outerHTML || '';
			const convocanteHtml = clone.querySelector('.pdt-convocante-card')?.outerHTML || '';

			const iframe = document.createElement('iframe');
			iframe.style.position = 'fixed';
			iframe.style.right = '0';
			iframe.style.bottom = '0';
			iframe.style.width = '0';
			iframe.style.height = '0';
			iframe.style.border = '0';
			document.body.appendChild(iframe);

			const doc = iframe.contentWindow?.document;
			if (doc) {
				doc.open();
				doc.write(`<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8" />
<title>${titleText.replace(/</g, '&lt;')}</title>
<style>
@page { margin: 16mm; }
* { box-sizing: border-box; }
body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; color: #1E293B; font-size: 13px; line-height: 1.55; margin: 0; padding: 0; background: #FFFFFF; }
h2, h3, h4 { color: #0F172A; margin: 0 0 8px; page-break-after: avoid; }
.pdt-single-title { font-size: 21px; font-weight: 800; margin: 8px 0 10px; }
.pdt-card-surface { border: 1px solid #CBD5E1; border-radius: 10px; padding: 14px 16px; margin-bottom: 14px; }
.pdt-li-header { position: relative; }
.pdt-li-header__org, .pdt-convocante-card__head { display: flex; align-items: center; gap: 12px; margin-bottom: 10px; }
.pdt-convocante-logo-box img { max-width: 110px; max-height: 48px; object-fit: contain; }
.pdt-li-org-name { font-weight: 700; font-size: 14px; display: block; }
.pdt-li-submeta { font-size: 12px; color: #475569; display: block; }
.pdt-li-pills, .pdt-single-hero__tags { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
.pdt-badge, .pdt-tag-pill { display: inline-flex; align-items: center; gap: 4px; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 600; border: 1px solid #CBD5E1; background: #F8FAFC; color: #1E293B; }
.pdt-badge--featured-corner { position: absolute; top: 12px; right: 14px; background: #FEF3C7; color: #92400E; border-color: #F59E0B; }
.pdt-expired-banner { padding: 10px 14px; border: 1px solid #FCA5A5; background: #FEF2F2; color: #991B1B; border-radius: 8px; margin-bottom: 14px; font-size: 12.5px; }
.pdt-summary-list { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px 16px; margin: 0; }
.pdt-summary-row { display: flex; justify-content: space-between; border-bottom: 1px solid #E2E8F0; padding-bottom: 6px; font-size: 12.5px; }
.pdt-summary-row dt { color: #475569; margin: 0; display: inline-flex; align-items: center; gap: 5px; }
.pdt-summary-row dd { margin: 0; font-weight: 700; color: #0F172A; }
.pdt-li-body { padding: 0; }
.pdt-li-section { padding: 12px 16px; border-bottom: 1px solid #E2E8F0; page-break-inside: avoid; }
.pdt-li-section:last-child { border-bottom: 0; }
.pdt-li-section__title { font-size: 14.5px; font-weight: 700; color: #0F172A; margin-bottom: 6px; }
.pdt-position-full { padding: 10px 12px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; }
.pdt-spec-label { display: block; font-size: 11px; color: #64748B; text-transform: uppercase; letter-spacing: 0.03em; }
.pdt-position-full__value { font-size: 15px; font-weight: 700; color: #0F172A; }
.pdt-deadline-highlight { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border: 1.5px solid #334155; border-radius: 8px; margin-bottom: 12px; }
.pdt-deadline-highlight__label { display: block; font-size: 10.5px; text-transform: uppercase; color: #475569; }
.pdt-deadline-highlight__date { font-size: 15px; font-weight: 800; }
.pdt-email-apply-box { display: grid; gap: 8px; }
.pdt-email-prominent, .pdt-subject-highlight { padding: 8px 10px; border: 1px solid #CBD5E1; border-radius: 6px; }
.pdt-email-prominent__link, .pdt-subject-highlight__value { font-size: 13.5px; font-weight: 700; color: #0F172A; text-decoration: none; }
.pdt-sidebar-doc-link, .pdt-btn { display: block; color: #0F172A; text-decoration: none; font-weight: 600; margin-bottom: 4px; }
.pdt-sidebar-doc-link::after { content: " (" attr(href) ")"; font-size: 11px; font-weight: 400; color: #475569; word-break: break-all; }
ul, ol { margin: 4px 0 8px 18px; padding: 0; }
svg { width: 14px; height: 14px; vertical-align: middle; }
.pdt-print-footer { margin-top: 16px; padding-top: 10px; border-top: 1px solid #CBD5E1; font-size: 11px; color: #64748B; display: flex; justify-content: space-between; }
</style>
</head>
<body>
${expiredHtml}
${headerHtml}
${metaCardHtml}
${mainBodyHtml}
${docsCardHtml}
${summaryCardHtml}
${convocanteHtml}
<div class="pdt-print-footer">
<span>${window.location.href}</span>
<span>Impreso el ${new Date().toLocaleDateString()}</span>
</div>
</body>
</html>`);
				doc.close();
				setTimeout(() => {
					iframe.contentWindow?.focus();
					iframe.contentWindow?.print();
					setTimeout(() => iframe.remove(), 1200);
				}, 250);
			}
			return;
		}

		// Share dropdown toggle
		const shareToggle = e.target.closest('[data-pdt-share-toggle]');
		if (shareToggle) {
			const wrap = shareToggle.closest('[data-pdt-share-dropdown]');
			const menu = wrap?.querySelector('[data-pdt-share-menu]');
			const wasOpen = menu && !menu.hidden;
			document.querySelectorAll('[data-pdt-share-menu]').forEach((m) => { m.hidden = true; });
			document.querySelectorAll('[data-pdt-share-toggle]').forEach((b) => b.setAttribute('aria-expanded', 'false'));
			if (menu && !wasOpen) {
				menu.hidden = false;
				shareToggle.setAttribute('aria-expanded', 'true');
			}
			return;
		}

		// Increment share counter when clicking any share menu option
		const shareAction = e.target.closest('[data-pdt-share-action]');
		if (shareAction) {
			const wrap = shareAction.closest('[data-pdt-share-dropdown]');
			const jobId = wrap?.dataset.jobId;
			document.querySelectorAll('[data-pdt-share-menu]').forEach((m) => { m.hidden = true; });
			document.querySelectorAll('[data-pdt-share-toggle]').forEach((b) => b.setAttribute('aria-expanded', 'false'));
			if (jobId) {
				postAjax('pdt_increment_share', { job_id: jobId }).then((json) => {
					if (json.success && json.data && typeof json.data.count !== 'undefined') {
						document.querySelectorAll('[data-pdt-share-count]').forEach((el) => {
							el.textContent = String(json.data.count);
						});
					}
				}).catch(() => {});
			}
		} else if (!e.target.closest('[data-pdt-share-dropdown]')) {
			document.querySelectorAll('[data-pdt-share-menu]').forEach((m) => { m.hidden = true; });
			document.querySelectorAll('[data-pdt-share-toggle]').forEach((b) => b.setAttribute('aria-expanded', 'false'));
		}

		const copyTarget = e.target.closest('[data-pdt-copy-target]');
		if (copyTarget && navigator.clipboard) {
			const el = document.querySelector(copyTarget.dataset.pdtCopyTarget);
			if (el) {
				navigator.clipboard.writeText(el.value || el.textContent || '');
				showToast(cfg.i18n.copied || 'Código copiado.', 'success');
			}
		}
	});
})();
