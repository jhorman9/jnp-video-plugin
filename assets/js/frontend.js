'use strict';

(function () {
  /**
   * Normaliza texto para búsquedas sin distinguir mayúsculas ni acentos.
   *
   * @param {string} value Texto original.
   * @returns {string}
   */
  function normalizeText(value) {
    var text = String(value || '').toLowerCase().trim();

    if (typeof text.normalize === 'function') {
      text = text.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    return text;
  }

  /**
   * Sincroniza el buscador con la query string sin recargar la página.
   *
   * @param {string} queryKey Nombre del parámetro.
   * @param {string} value Valor buscado.
   */
  function updateUrl(queryKey, value) {
    if (!window.history || !window.history.replaceState) {
      return;
    }

    var url = new URL(window.location.href);

    if (value) {
      url.searchParams.set(queryKey, value);
    } else {
      url.searchParams.delete(queryKey);
    }

    window.history.replaceState({}, '', url.toString());
  }

  /**
   * Inicializa una galería independiente.
   *
   * @param {HTMLElement} gallery Galería encontrada.
   */
  function initGallery(gallery) {
    var form = gallery.querySelector('.jnp-video-gallery__search');
    var input = gallery.querySelector('.jnp-video-gallery__search-input');
    var cards = Array.prototype.slice.call(
      gallery.querySelectorAll('.jnp-video-card')
    );
    var emptyMessage = gallery.querySelector('.jnp-video-gallery__empty');
    var queryKey = gallery.getAttribute('data-query-key') || 'video_busqueda';
    var debounceTimer = null;

    if (!input || !cards.length) {
      return;
    }

    function filterVideos(syncUrl) {
      var rawSearch = input.value.trim();
      var search = normalizeText(rawSearch);
      var visibleCount = 0;

      cards.forEach(function (card) {
        var title = normalizeText(card.getAttribute('data-video-title'));
        var isVisible = !search || title.indexOf(search) !== -1;

        card.hidden = !isVisible;

        if (isVisible) {
          visibleCount += 1;
        }
      });

      if (emptyMessage) {
        emptyMessage.hidden = visibleCount !== 0;
      }

      if (syncUrl) {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(function () {
          updateUrl(queryKey, rawSearch);
        }, 180);
      }
    }

    if (form) {
      form.addEventListener('submit', function (event) {
        event.preventDefault();
        filterVideos(true);
      });
    }

    input.addEventListener('input', function () {
      filterVideos(true);
    });

    input.addEventListener('search', function () {
      filterVideos(true);
    });

    filterVideos(false);
  }

  function boot() {
    document.querySelectorAll('.jnp-video-gallery').forEach(initGallery);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
