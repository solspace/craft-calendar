(function () {
  'use strict';

  var storageKey = 'calendar-demo-theme';
  var modes = ['light', 'dark', 'auto'];
  var systemTheme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)');
  var selectedTheme = 'auto';

  try {
    var savedTheme = window.localStorage.getItem(storageKey);
    if (modes.indexOf(savedTheme) !== -1) selectedTheme = savedTheme;
  } catch (error) {
    // Storage may be unavailable in private browsing or restricted contexts.
  }

  function applyTheme() {
    var resolvedTheme = selectedTheme === 'auto'
      ? (systemTheme && systemTheme.matches ? 'dark' : 'light')
      : selectedTheme;

    document.documentElement.setAttribute('data-bs-theme', resolvedTheme);
    var themeColor = document.querySelector('meta[name="theme-color"]');
    if (themeColor) {
      themeColor.setAttribute('content', resolvedTheme === 'dark' ? (themeColor.dataset.darkColor || '#212529') : '#ffffff');
    }
  }

  applyTheme();

  function updateControls() {
    document.querySelectorAll('[data-theme-current]').forEach(function (label) {
      label.hidden = label.dataset.themeCurrent !== selectedTheme;
    });
    document.querySelectorAll('[data-theme-choice]').forEach(function (choice) {
      choice.setAttribute('aria-pressed', String(choice.dataset.themeChoice === selectedTheme));
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    updateControls();
    document.querySelectorAll('[data-theme-choice]').forEach(function (choice) {
      choice.addEventListener('click', function () {
        selectedTheme = choice.dataset.themeChoice;
        try {
          window.localStorage.setItem(storageKey, selectedTheme);
        } catch (error) {
          // Theme switching still works without storage.
        }
        applyTheme();
        updateControls();
      });
    });
  });

  if (systemTheme) {
    var onSystemChange = function () {
      if (selectedTheme === 'auto') applyTheme();
    };
    if (systemTheme.addEventListener) systemTheme.addEventListener('change', onSystemChange);
    else if (systemTheme.addListener) systemTheme.addListener(onSystemChange);
  }
}());
