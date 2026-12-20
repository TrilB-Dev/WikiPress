
/**
 * Initialize the admin tools panel.
 *
 * @since 1.0.0
 */
document.addEventListener('DOMContentLoaded', () => {
  /**
   * The root element for the admin tools panel.
   *
   * @since 1.0.0
   */
  const root = document;
  /**
   * The reset scope select element.
   *
   * @since 1.0.0
   */
  const resetScope = root.querySelector('#wikipress-reset-scope');
  /**
   * The reset plugins container element.
   *
   * @since 1.0.0
   */
  const resetPlugins = root.querySelector('#wikipress-reset-plugins');
  /**
   * Return early if the required elements are not available.
   *
   * @since 1.0.0
   */
  if (!resetScope || !resetPlugins) {
    return;
  }
  /**
   * Apply the current state of the reset scope.
   *
   * @since 1.0.0
   */
  const applyResetScopeState = () => {
    const isPluginsScope = resetScope.value === 'plugins';
    resetPlugins.hidden = !isPluginsScope;
    resetPlugins.querySelectorAll('input[type="checkbox"]').forEach((checkbox) => {
      checkbox.disabled = !isPluginsScope;
    });
  };
  /**
   * Listen for changes to the reset scope and apply the state.
   *
   * @since 1.0.0
   */
  resetScope.addEventListener('change', applyResetScopeState);
  applyResetScopeState();
});
