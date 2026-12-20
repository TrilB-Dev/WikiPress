document.addEventListener('DOMContentLoaded', () => {
  /**
   * Initialize the admin settings panel.
   *
   * @since 1.0.0
   */
  const root = document;
  /**
   * The root element for the admin settings panel.
   *
   * @since 1.0.0
   */
  const panel = root.querySelector('#wikipress-settings-panel');
  /**
   * The configuration for the admin settings tabs.
   *
   * @since 1.0.0
   */
  const config = window.wikipressSettingsTabs;
  /**
   * Return early if the panel or configuration is not available.
   *
   * @since 1.0.0
   */
  if (!panel || !config) return;
  /**
   * Get the value of a field by its name within a given scope.
   *
   * @param {string} name - The name of the field.
   * @param {HTMLElement} [scope=root] - The scope to search within.
   * @returns {string} The value of the field.
   * @since 1.0.0
   */
  const fieldValue = (name, scope = root) => {
    const source = scope || root;
    const candidates = source.querySelectorAll('[name]');
    const match = Array.from(candidates).find((field) => {
      const fieldName = field.getAttribute('name') || '';
      return fieldName === name || fieldName === `settings[${name}]`;
    }) || Array.from(root.querySelectorAll('[name]')).find((field) => {
      const fieldName = field.getAttribute('name') || '';
      return fieldName === name || fieldName === `settings[${name}]`;
    });

    if (!match) return '';
    if (match.type === 'checkbox') return match.checked ? '1' : '0';
    if (match.type === 'radio') {
      const checked = (scope || root).querySelectorAll(`input[name="${match.name}"]:checked`)[0] || root.querySelectorAll(`input[name="${match.name}"]:checked`)[0];
      return checked ? checked.value : '';
    }
    return match.value;
  };
  /**
   * Check if a condition matches within a given scope.
   *
   * @param {Object} condition - The condition to check.
   * @param {HTMLElement} [scope=root] - The scope to search within.
   * @returns {boolean} True if the condition matches, false otherwise.
   * @since 1.0.0
   */
  const conditionMatches = (condition, scope = root) => {
    if (!condition || typeof condition !== 'object') return true;
    return Object.entries(condition).every(([key, expected]) => {
      const actual = String(fieldValue(key, scope) ?? '');
      const target = Array.isArray(expected) ? expected.map(String) : String(expected ?? '');
      if (Array.isArray(expected)) return target.includes(actual);
      return actual === target;
    });
  };
  /**
   * Update the visibility and required state of conditional fields.
   *
   * @since 1.0.0
   */
  const updateConditionalFields = () => {
    root.querySelectorAll('[data-wikipress-visible-when], [data-wikipress-required-when]').forEach((field) => {
      const visibleRule = field.dataset.wikipressVisibleWhen ? JSON.parse(field.dataset.wikipressVisibleWhen) : null;
      const requiredRule = field.dataset.wikipressRequiredWhen ? JSON.parse(field.dataset.wikipressRequiredWhen) : null;
      const visible = (!visibleRule || conditionMatches(visibleRule, field.closest('form') || root)) && (!requiredRule || conditionMatches(requiredRule, field.closest('form') || root));
      field.hidden = !visible;
      field.style.display = visible ? '' : 'none';
      field.querySelectorAll('input, select, textarea, button').forEach((element) => {
        if (element === field) return;
        element.disabled = !visible;
      });
    });
  };
  /**
   * Get the current state from the URL hash or panel dataset.
   *
   * @returns {Object} The current state with tab and section properties.
   * @since 1.0.0
   */
  const stateFromHash = () => {
    const hash = window.location.hash.replace(/^#/, '') || panel.dataset.currentTab || 'general';
    if (hash.indexOf('layout-') === 0) return { tab: 'layout', section: hash.replace('layout-', '') || 'general' };
    return { tab: hash, section: 'general' };
  };
  /**
   * Set the active tab and section.
   *
   * @param {string} tab - The tab to activate.
   * @param {string} section - The section to activate.
   * @since 1.0.0
   */
  const setActive = (tab, section) => {
    root.querySelectorAll('[data-wikipress-settings-tab]').forEach((link) => {
      const active = link.dataset.wikipressSettingsTab === tab && (!link.dataset.wikipressSettingsSection || link.dataset.wikipressSettingsSection === section);
      link.classList.toggle('active', active);
      link.setAttribute('aria-selected', active ? 'true' : 'false');
      if (active) link.setAttribute('aria-current', 'page');
      else link.removeAttribute('aria-current');
    });
  };
  /**
   * Bind event listeners to forms for conditional fields and submit handling.
   *
   * @since 1.0.0
   */
  const bindForms = () => root.querySelectorAll('.wikipress-settings-form, .wikipress-import-form').forEach((form) => {
    form.addEventListener('submit', () => {
      const submit = form.querySelector('[type="submit"]');
      if (submit) submit.disabled = true;
    });
    form.querySelectorAll('input, select, textarea').forEach((input) => {
      input.addEventListener('change', updateConditionalFields);
      input.addEventListener('input', updateConditionalFields);
    });
  });
  /**
   * Activate a layout tab.
   *
   * @param {HTMLElement} button - The button element that triggers the tab.
   * @since 1.0.0
   */
  const activateLayoutTab = (button) => {
    const target = root.querySelector(button.dataset.bsTarget);
    if (!target) return;

    const current = root.querySelector('#wikipress-layout-tab .nav-link.active');
    const currentPane = root.querySelector('#wikipress-layout-tab-content .tab-pane.active');
    if (current === button && currentPane === target) return;

    root.querySelectorAll('#wikipress-layout-tab .nav-link').forEach((tab) => {
      const active = tab === button;
      tab.classList.toggle('active', active);
      tab.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    if (currentPane) {
      currentPane.classList.remove('show');
      window.setTimeout(() => currentPane.classList.remove('active'), 150);
    }

    target.classList.add('active');
    requestAnimationFrame(() => target.classList.add('show'));
  };
  /**
   * Bind child rows within a table.
   *
   * @param {HTMLElement} element - The table element containing child rows.
   * @param {Object} instance - The DataTables instance.
   * @param {Object} childRows - The child rows configuration.
   * @since 1.0.0
   */
  const loadTab = (tab, section, updateHash = true) => {
    const currentContent = panel.querySelector('.wikipress-settings-tab-content');
    if (currentContent) currentContent.classList.add('is-loading');
    panel.setAttribute('aria-busy', 'true');
    const body = new URLSearchParams({ action: 'wikipress_load_settings_tab', nonce: config.nonce, tab, layout_section: section });
    fetch(config.ajaxUrl, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body })
      .then((response) => response.json())
      .then((response) => {
        if (!response.success || !response.data.html) throw new Error('Unable to load settings tab');
        panel.innerHTML = response.data.html;
        panel.dataset.currentTab = response.data.tab;
        panel.dataset.currentSection = response.data.layout_section;
        setActive(response.data.tab, response.data.layout_section);
        if (updateHash) window.history.pushState({}, '', `${window.location.pathname}${window.location.search}#${response.data.tab === 'layout' ? `layout-${response.data.layout_section}` : response.data.tab}`);
        bindForms();
        const nextContent = panel.querySelector('.wikipress-settings-tab-content');
        if (nextContent) requestAnimationFrame(() => nextContent.classList.remove('is-loading'));
      })
      .catch(() => { panel.classList.remove('is-loading'); })
      .finally(() => panel.removeAttribute('aria-busy'));
  };
  /**
   * Handle click events for layout tabs and settings tabs.
   *
   * @since 1.0.0
   */
  root.addEventListener('click', (event) => {
    const layoutButton = event.target.closest?.('[data-wikipress-layout-tab]');
    if (layoutButton) {
      event.preventDefault();
      activateLayoutTab(layoutButton);
      window.history.pushState({}, '', `${window.location.pathname}${window.location.search}#layout-${layoutButton.dataset.wikipressLayoutTab}`);
      panel.dataset.currentTab = 'layout';
      panel.dataset.currentSection = layoutButton.dataset.wikipressLayoutTab;
      return;
    }

    const link = event.target.closest?.('#wikipress-settings-panel [data-wikipress-settings-tab]');
    if (!link) return;
    event.preventDefault();
    event.stopPropagation();
    loadTab(link.dataset.wikipressSettingsTab, link.dataset.wikipressSettingsSection || 'general');
  }, true);
  /**
   * Navigate to the appropriate tab based on the URL hash.
   *
   * @since 1.0.0
   */
  const navigateFromHash = () => {
    const state = stateFromHash();
    if ('layout' === state.tab) {
      const button = root.querySelector(`[data-wikipress-layout-tab="${state.section}"]`);
      if (button) {
        activateLayoutTab(button);
        panel.dataset.currentTab = 'layout';
        panel.dataset.currentSection = state.section;
      }
      return;
    }
    loadTab(state.tab, state.section, false);
  };
  /**
   * Handle browser navigation events to update the active tab.
   *
   * @since 1.0.0
   */
  window.addEventListener('popstate', navigateFromHash);
  /**
   * Handle hash change events to update the active tab.
   *
   * @since 1.0.0
   */
  window.addEventListener('hashchange', navigateFromHash);
  /**
   * Initialize the settings panel based on the current URL hash.
   *
   * @since 1.0.0
   */
  const initial = stateFromHash();
  /**
   * Set the active tab and section based on the initial state.
   *
   * @since 1.0.0
   */
  setActive(initial.tab, initial.section);
  /**
   * Activate the layout tab if the initial tab is 'layout'.
   *
   * @since 1.0.0
   */
  if ('layout' === initial.tab) {
    const button = root.querySelector(`[data-wikipress-layout-tab="${initial.section}"]`);
    if (button) activateLayoutTab(button);
  }
  /**
   * Load the tab specified in the URL hash if it is not the layout tab and differs from the current tab.
   *
   * @since 1.0.0
   */
  if (window.location.hash && 'layout' !== initial.tab && (initial.tab !== panel.dataset.currentTab || initial.section !== panel.dataset.currentSection)) loadTab(initial.tab, initial.section, false);
  updateConditionalFields();
  bindForms();
  updateConditionalFields();
});