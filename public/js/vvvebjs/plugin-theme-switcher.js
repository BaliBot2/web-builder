/**
 * Multi-Theme Switcher Plugin for VvvebCMS Builder
 *
 * Swaps theme.css in the editor iframe while keeping page content intact.
 * Templates are loaded from window.templatesBaseUrl (default: /templates/).
 * Active theme persists across page loads via localStorage.
 *
 * Usage: loaded automatically by editor.html.
 * API:  Vvveb.ThemeSwitcher.switchTheme('classic')
 */

(function () {
  'use strict';

  // Configurable base URL — set this before the script loads to override.
  // Should point to the directory that contains modern/, classic/, chic/, etc.
  window.templatesBaseUrl = window.templatesBaseUrl || '/templates/';

  const STORAGE_KEY = 'vvveb-active-theme';

  const THEMES = [
    {
      id: 'modern',
      name: 'Modern',
      note: 'Archivo Black / Inter',
      description: 'Confident, minimal, tech-forward. Sans-serif throughout.',
      fonts: { display: 'Archivo Black', body: 'Inter' },
      swatch: '#2563EB',
    },
    {
      id: 'classic',
      name: 'Classic',
      note: 'Playfair Display / Inter',
      description: 'Warm heritage aesthetic. Best for traditional studios.',
      fonts: { display: 'Playfair Display', body: 'Inter' },
      swatch: '#8B3A0F',
    },
    {
      id: 'minimalist',
      name: 'Minimalist',
      note: 'Inter only',
      description: 'Clean white/black monochrome. Maximum whitespace.',
      fonts: { display: 'Inter', body: 'Inter' },
      swatch: '#111111',
    },
    {
      id: 'chic',
      name: 'Chic',
      note: 'Bodoni Moda / Inter',
      description: 'Magazine editorial voice. High contrast.',
      fonts: { display: 'Bodoni Moda', body: 'Inter' },
      swatch: '#C8A96A',
    },
    {
      id: 'rustic',
      name: 'Rustic',
      note: 'Fraunces / EB Garamond',
      description: 'Artisanal warmth. Earthy tones and serif display.',
      fonts: { display: 'Fraunces', body: 'EB Garamond' },
      swatch: '#7B4C2E',
    },
    {
      id: 'opulent',
      name: 'Opulent',
      note: 'Playfair Display / EB Garamond',
      description: 'Emerald & gold luxury aesthetic.',
      fonts: { display: 'Playfair Display', body: 'EB Garamond' },
      swatch: '#C8A962',
    },
    {
      id: 'futuristic',
      name: 'Futuristic',
      note: 'Space Grotesk / JetBrains Mono',
      description: 'Dark tech aesthetic with cyan accents.',
      fonts: { display: 'Space Grotesk', body: 'JetBrains Mono' },
      swatch: '#00E5FF',
    },
  ];

  // -------------------------------------------------------------------------
  // ThemeSwitcher
  // -------------------------------------------------------------------------
  Vvveb.ThemeSwitcher = {
    themes: THEMES,
    currentThemeId: null,

    init: function () {
      this.currentThemeId = localStorage.getItem(STORAGE_KEY) || THEMES[0].id;
      this._renderDropdown();
      this._bindGlobalEvents();

      // Apply saved theme whenever the iframe (re)loads
      window.addEventListener('vvveb.iframe.loaded', () => {
        this.applyCurrentTheme();
      });
    },

    // Build the theme option list inside #theme-switcher-dropdown
    _renderDropdown: function () {
      const container = document.getElementById('theme-switcher-dropdown');
      if (!container) return;

      container.innerHTML = THEMES.map(t => `
        <button
          class="dropdown-item theme-option d-flex align-items-center gap-2 py-2 ${t.id === this.currentThemeId ? 'active' : ''}"
          data-theme-id="${t.id}"
          title="${t.description}"
          type="button"
        >
          <span
            class="theme-swatch flex-shrink-0"
            style="width:14px;height:14px;border-radius:50%;background:${t.swatch};border:2px solid rgba(0,0,0,.15);display:inline-block;"
          ></span>
          <span class="flex-grow-1 text-start lh-1">
            <strong class="d-block" style="font-size:.8rem">${t.name}</strong>
            <small class="text-muted" style="font-size:.7rem">${t.note}</small>
          </span>
          ${t.id === this.currentThemeId ? '<i class="la la-check ms-auto text-primary"></i>' : '<span class="ms-auto" style="width:14px"></span>'}
        </button>`).join('');

      this._updateLabel();
    },

    _updateLabel: function () {
      const label = document.getElementById('theme-switcher-label');
      if (!label) return;
      const theme = THEMES.find(t => t.id === this.currentThemeId);
      if (theme) label.textContent = theme.name;
    },

    _bindGlobalEvents: function () {
      document.addEventListener('click', function (e) {
        const btn = e.target.closest('.theme-option[data-theme-id]');
        if (!btn) return;
        Vvveb.ThemeSwitcher.switchTheme(btn.dataset.themeId);
        e.preventDefault();
      });
    },

    // ------------------------------------------------------------------
    // Core: swap theme.css in the iframe, leave HTML untouched
    // ------------------------------------------------------------------
    switchTheme: function (themeId) {
      const theme = THEMES.find(t => t.id === themeId);
      if (!theme) {
        console.warn('[ThemeSwitcher] Unknown theme:', themeId);
        return;
      }

      this.currentThemeId = themeId;
      localStorage.setItem(STORAGE_KEY, themeId);

      // Refresh dropdown UI
      this._renderDropdown();

      const iframe = document.getElementById('iframe1');
      if (!iframe) return;

      const doc = iframe.contentDocument || iframe.contentWindow?.document;
      if (!doc) return;

      this._swapThemeCSS(doc, theme);
      this._swapFonts(doc, theme);

      window.dispatchEvent(
        new CustomEvent('vvveb.themeChanged', { detail: { themeId, theme } })
      );
    },

    applyCurrentTheme: function () {
      if (this.currentThemeId) {
        this.switchTheme(this.currentThemeId);
      }
    },

    // Replace the theme.css <link> in the iframe document
    _swapThemeCSS: function (doc, theme) {
      const cssUrl = window.templatesBaseUrl + theme.id + '/theme.css';

      // Try to find an existing theme link (marked by us, or href contains theme.css)
      let link = doc.querySelector('link[data-vvveb-theme-css]')
        || doc.querySelector('link[href*="theme.css"]');

      if (link) {
        link.setAttribute('data-vvveb-theme-css', 'true');
        // Force reload by appending a cache-bust only when href changes
        if (link.getAttribute('href') !== cssUrl) {
          link.href = cssUrl + '?v=' + Date.now();
        }
      } else {
        link = doc.createElement('link');
        link.rel = 'stylesheet';
        link.setAttribute('data-vvveb-theme-css', 'true');
        link.href = cssUrl;
        doc.head.appendChild(link);
      }
    },

    // Swap the Google Fonts <link> for the new theme's typefaces
    _swapFonts: function (doc, theme) {
      const families = [...new Set([theme.fonts.display, theme.fonts.body].filter(Boolean))];
      if (!families.length) return;

      const familyParam = families.map(f => encodeURIComponent(f)).join('&family=');
      const fontUrl = `https://fonts.googleapis.com/css2?family=${familyParam}&display=swap`;

      let link = doc.querySelector('link[data-vvveb-theme-fonts]')
        || doc.querySelector('link[href*="fonts.googleapis.com"]');

      if (link) {
        link.setAttribute('data-vvveb-theme-fonts', 'true');
        link.href = fontUrl;
      } else {
        link = doc.createElement('link');
        link.rel = 'stylesheet';
        link.setAttribute('data-vvveb-theme-fonts', 'true');
        link.href = fontUrl;
        doc.head.insertBefore(link, doc.head.firstChild);
      }
    },

    // Inject CSS variable overrides from a theme's :root into the iframe.
    // Call this if you want to push VvvebCMS CSS variable edits across themes.
    injectVariables: function (vars) {
      const iframe = document.getElementById('iframe1');
      if (!iframe) return;
      const doc = iframe.contentDocument || iframe.contentWindow?.document;
      if (!doc) return;

      let style = doc.getElementById('vvveb-theme-vars');
      if (!style) {
        style = doc.createElement('style');
        style.id = 'vvveb-theme-vars';
        doc.head.appendChild(style);
      }

      const declarations = Object.entries(vars)
        .map(([k, v]) => `  ${k}: ${v};`)
        .join('\n');
      style.textContent = `:root {\n${declarations}\n}`;
    },
  };

  // Auto-init after DOM is ready and Vvveb builder exists
  function tryInit() {
    if (typeof Vvveb !== 'undefined' && Vvveb.ThemeSwitcher) {
      Vvveb.ThemeSwitcher.init();
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', tryInit);
  } else {
    tryInit();
  }
})();
