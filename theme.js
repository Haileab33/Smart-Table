// Theme management — include in <head> on every page (before body renders)
(function () {
  function getPreferredTheme() {
    const saved = localStorage.getItem("theme");
    if (saved === "light" || saved === "dark") return saved;
    if (window.matchMedia("(prefers-color-scheme: dark)").matches) return "dark";
    return "light";
  }

  function applyTheme(theme) {
    document.documentElement.classList.toggle("dark-theme", theme === "dark");
    document.documentElement.dataset.theme = theme;
  }

  function updateThemeToggle() {
    const isDark = document.documentElement.classList.contains("dark-theme");
    document.querySelectorAll(".theme-toggle").forEach((btn) => {
      btn.textContent = isDark ? "☀️" : "🌙";
      btn.setAttribute(
        "aria-label",
        isDark ? "Switch to light theme" : "Switch to dark theme",
      );
      btn.setAttribute("aria-pressed", isDark ? "true" : "false");
    });
  }

  function initTheme() {
    applyTheme(getPreferredTheme());
    updateThemeToggle();
  }

  window.toggleTheme = function toggleTheme() {
    const next = document.documentElement.classList.contains("dark-theme")
      ? "light"
      : "dark";
    localStorage.setItem("theme", next);
    applyTheme(next);
    updateThemeToggle();
  };

  window.initTheme = initTheme;

  applyTheme(getPreferredTheme());

  document.addEventListener("DOMContentLoaded", updateThemeToggle);

  window
    .matchMedia("(prefers-color-scheme: dark)")
    .addEventListener("change", (e) => {
      if (!localStorage.getItem("theme")) {
        applyTheme(e.matches ? "dark" : "light");
        updateThemeToggle();
      }
    });
})();
