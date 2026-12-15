/**
 * Galería de fotos (blv_gallery): visor a pantalla completa con <dialog>.
 * Teclado: flechas para pasar, Esc para cerrar. Sin JS, cada foto abre la
 * imagen grande en el navegador.
 */
(function () {
	'use strict';

	function init(root) {
		if (root.dataset.blvGalleryReady) {
			return;
		}
		root.dataset.blvGalleryReady = '1';

		var dialog = root.querySelector('[data-blv-gallery-dialog]');
		var items = Array.prototype.slice.call(root.querySelectorAll('[data-blv-gallery-item]'));
		if (!dialog || !items.length || typeof dialog.showModal !== 'function') {
			return;
		}
		var img = dialog.querySelector('[data-blv-gallery-img]');
		var cap = dialog.querySelector('[data-blv-gallery-caption]');
		var current = 0;
		var opener = null;

		function show(i) {
			current = (i + items.length) % items.length;
			var a = items[current];
			var thumb = a.querySelector('img');
			img.src = a.getAttribute('href');
			img.alt = thumb ? thumb.getAttribute('alt') || '' : '';
			cap.textContent = a.getAttribute('data-caption') || '';
		}

		items.forEach(function (a, i) {
			a.addEventListener('click', function (e) {
				e.preventDefault();
				opener = a;
				show(i);
				dialog.showModal();
			});
		});

		dialog.querySelector('[data-blv-gallery-close]').addEventListener('click', function () { dialog.close(); });
		dialog.querySelector('[data-blv-gallery-prev]').addEventListener('click', function () { show(current - 1); });
		dialog.querySelector('[data-blv-gallery-next]').addEventListener('click', function () { show(current + 1); });
		dialog.addEventListener('click', function (e) {
			if (e.target === dialog) {
				dialog.close();
			}
		});
		dialog.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowRight') { show(current + 1); }
			if (e.key === 'ArrowLeft') { show(current - 1); }
		});
		dialog.addEventListener('close', function () {
			img.removeAttribute('src');
			if (opener) {
				opener.focus();
			}
		});
	}

	function boot() {
		document.querySelectorAll('[data-blv-gallery]').forEach(init);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
	window.addEventListener('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/blv_gallery.default', function ($el) {
				var el = $el && $el[0] ? $el[0].querySelector('[data-blv-gallery]') : null;
				if (el) { init(el); }
			});
		}
	});
})();
