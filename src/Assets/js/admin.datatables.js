/**
 * Admin DataTables initialization script
 * 
 * @since 1.0.0
 */
import DataTable from 'datatables.net-bs5';
import 'datatables.net-responsive-bs5';
import 'datatables.net-select-bs5';

const instances = new WeakMap();
const selections = new WeakMap();
/**
 * Parse the DataTables options from the element's dataset.
 *
 * @param {HTMLElement} element - The table element.
 * @returns {Object} The parsed options.
 * @since 1.0.0
 */
function parseOptions(element) {
  const raw = element.dataset.wikipressDatatableOptions
    || element.dataset.wikipressDatatablesOptions;

  if (!raw) {
    return {};
  }

  try {
    return JSON.parse(raw);
  } catch (error) {
    console.error('[WikiPress] Invalid DataTables options', {
      table: element.id || element,
      error,
    });
    return {};
  }
}
/**
 * Normalize the row group configuration.
 *
 * @param {Object|boolean|string|number} rowGroup - The row group configuration.
 * @returns {Object|null} The normalized row group configuration or null if invalid.
 * @since 1.0.0
 */
function normalizeRowGroup(rowGroup) {
  if (!rowGroup) {
    return null;
  }

  let normalized;
  if (rowGroup === true) {
    normalized = { dataSrc: 0 };
  } else if (typeof rowGroup === 'string' || typeof rowGroup === 'number') {
    normalized = { dataSrc: rowGroup };
  } else if (Array.isArray(rowGroup)) {
    normalized = { dataSrc: rowGroup };
  } else if (typeof rowGroup === 'object') {
    normalized = { ...rowGroup };
  } else {
    return null;
  }

  delete normalized.serverField;

  const renderers = {
    name(rows, group) {
      return String(group);
    },
    count(rows) {
      return `${rows.count()} ${rows.count() === 1 ? 'folder' : 'folders'}`;
    },
    name_count(rows, group) {
      return `${group} (${rows.count()})`;
    },
  };

  ['startRender', 'endRender'].forEach((key) => {
    if (typeof normalized[key] === 'string') {
      const renderer = renderers[normalized[key]];
      if (renderer) {
        normalized[key] = renderer;
      } else {
        delete normalized[key];
      }
    } else if (normalized[key] !== null && typeof normalized[key] !== 'function') {
      delete normalized[key];
    }
  });

  return normalized;
}

/**
 * Normalize the child rows configuration.
 *
 * @param {Object|boolean} childRows - The child rows configuration.
 * @returns {Object|null} The normalized child rows configuration or null if invalid.
 * @since 1.0.0
 */
function normalizeChildRows(childRows) {
  if (!childRows) {
    return null;
  }
  if (typeof childRows === 'boolean') {
    return childRows ? { parentField: 'parent', childrenField: 'children', expanded: false } : null;
  }
  if (typeof childRows !== 'object') {
    return null;
  }
  return {
    parentField: typeof childRows.parentField === 'string' ? childRows.parentField : 'parent',
    childrenField: typeof childRows.childrenField === 'string' ? childRows.childrenField : 'children',
    expanded: childRows.expanded === true,
  };
}
/**
 * Format the child rows into HTML markup.
 *
 * @param {Array} children - The child rows data.
 * @param {string} childrenField - The field name for child rows.
 * @param {number} [depth=0] - The current depth level.
 * @returns {string|null} The formatted child rows markup or null if no children.
 * @since 1.0.0
 */
function formatChildRows(children, childrenField, depth = 0) {
  if (!Array.isArray(children) || !children.length) {
    return null;
  }

  const rows = [];
  const flatten = (items, level) => {
    items.forEach((child) => {
      const name = child.name || '';
      const slug = child.slug || '';
      const count = child.count ?? '';
      const actions = child.actions || '';
      rows.push(
        `<tr class="wikipress-child-row" data-depth="${level}">` +
        `<td></td>` +
        `<td></td>` +
        `<td style="padding-left:${16 + level * 24}px"><div class="fw-semibold">${name}</div></td>` +
        `<td>${slug}</td>` +
        `<td>${child.parent_name || ''}</td>` +
        `<td>${count}</td>` +
        `<td class="text-end">${actions}</td>` +
        `</tr>`
      );
      flatten(child[childrenField] || [], level + 1);
    });
  };
  flatten(children, depth);
  return `<table class="table table-borderless table-sm mb-0"><tbody>${rows.join('')}</tbody></table>`;
}
/**
 * Bind the child rows toggle functionality to the table element.
 *
 * @param {HTMLElement} element - The table element.
 * @param {Object} instance - The DataTables instance.
 * @param {Object|null} childRows - The normalized child rows configuration.
 * @since 1.0.0
 */
function bindChildRows(element, instance, childRows) {
  if (!childRows) {
    return;
  }

  element.addEventListener('click', (event) => {
    const control = event.target.closest('[data-wikipress-child-control]');
    if (!control) {
      return;
    }

    event.preventDefault();
    const tr = control.closest('tr');
    if (!tr) {
      return;
    }

    const row = instance.row(tr);
    if (row.child.isShown()) {
      row.child.hide();
      tr.classList.remove('shown');
      control.querySelector('[aria-hidden]')?.replaceChildren(document.createTextNode('+'));
      control.setAttribute('aria-expanded', 'false');
      return;
    }

    const data = row.data();
    const children = data?.[childRows.childrenField] || [];
    const childMarkup = formatChildRows(children, childRows.childrenField);
    if (!childMarkup) {
      return;
    }

    row.child(childMarkup, 'wikipress-child-row-wrapper').show();
    tr.classList.add('shown');
    control.querySelector('[aria-hidden]')?.replaceChildren(document.createTextNode('-'));
    control.setAttribute('aria-expanded', 'true');
  });

  if (childRows.expanded) {
    instance.rows().every(function () {
      const row = this;
      const data = row.data();
      const children = data?.[childRows.childrenField] || [];
      const childMarkup = formatChildRows(children, childRows.childrenField);
      if (childMarkup) {
        row.child(childMarkup, 'wikipress-child-row-wrapper').show();
      }
    });
  }
}
/**
 * Initialize a DataTable for the given table element.
 *
 * @param {HTMLElement} element - The table element.
 * @returns {Object|null} The DataTables instance or null if initialization failed.
 * @since 1.0.0
 */
function initializeTable(element) {
  if (!(element instanceof HTMLTableElement)) {
    console.error('[WikiPress] DataTables target is not a table', element);
    return null;
  }

  if (instances.has(element)) {
    return instances.get(element);
  }

  const options = parseOptions(element);
  if (!options) {
    return null;
  }

  try {
    const browserOptions = { ...options };
    [
      'source',
      'taxonomy',
      'post_type',
      'post_status',
      'hide_empty',
      'meta_search_keys',
      'query_args',
      'table',
      'primary_key',
      'joins',
      'where',
      'row_callback',
      'row_group',
      'child_rows',
      'server_config',
      'handler',
      'nonce_action',
      'nonce_name',
      'capability',
    ].forEach((key) => {
      delete browserOptions[key];
    });

    const rowGroup = normalizeRowGroup(browserOptions.rowGroup);
    if (rowGroup) {
      browserOptions.rowGroup = rowGroup;
    } else {
      delete browserOptions.rowGroup;
    }

    const childRows = normalizeChildRows(browserOptions.childRows);
    if (!childRows) {
      delete browserOptions.childRows;
    } else {
      browserOptions.childRows = childRows;
    }

    const instance = new DataTable(element, browserOptions);
    instances.set(element, instance);
    selections.set(element, new Set());
    bindCheckboxSelection(element, instance);
    bindChildRows(element, instance, childRows);
    element.dispatchEvent(new CustomEvent('wikipress:datatables:initialized', {
      detail: { instance, table: element },
    }));
    return instance;
  } catch (error) {
    console.error('[WikiPress] DataTable initialization failed', {
      table: element.id || element,
      options,
      error,
    });
    element.classList.add('wikipress-datatables-error');
    return null;
  }
}
/**
 * Bind the checkbox selection functionality to the table element.
 *
 * @param {HTMLElement} element - The table element.
 * @param {Object} instance - The DataTables instance.
 * @since 1.0.0
 */
function bindCheckboxSelection(element, instance) {
  if (!element.querySelector('.wikipress-select-all')) {
    return;
  }

  const selected = selections.get(element) || new Set();
  selections.set(element, selected);

  const dispatchSelection = () => {
    element.dispatchEvent(new CustomEvent('wikipress:datatables:selectionchange', {
      detail: {
        instance,
        table: element,
        ids: Array.from(selected),
      },
    }));
  };

  const syncCheckboxes = () => {
    const checkboxes = Array.from(element.querySelectorAll('tbody .wikipress-row-checkbox'));
    checkboxes.forEach((checkbox) => {
      checkbox.checked = selected.has(String(checkbox.value || '').trim());
    });
    const header = element.querySelector('thead .wikipress-select-all');
    if (header) {
      header.checked = checkboxes.length > 0 && checkboxes.every((checkbox) => checkbox.checked);
      header.indeterminate = !header.checked && checkboxes.some((checkbox) => checkbox.checked);
    }
  };

  element.addEventListener('change', (event) => {
    const checkbox = event.target.closest('.wikipress-row-checkbox');
    if (checkbox) {
      const id = String(checkbox.value || '').trim();
      if (checkbox.checked) {
        selected.add(id);
      } else {
        selected.delete(id);
      }
      const row = checkbox.closest('tr');
      if (row && instance.row) {
        checkbox.checked ? instance.row(row).select() : instance.row(row).deselect();
      }
      syncCheckboxes();
      dispatchSelection();
      return;
    }

    const header = event.target.closest('.wikipress-select-all');
    if (header) {
      element.querySelectorAll('tbody .wikipress-row-checkbox').forEach((checkbox) => {
        const id = String(checkbox.value || '').trim();
        checkbox.checked = header.checked;
        checkbox.checked ? selected.add(id) : selected.delete(id);
        const row = checkbox.closest('tr');
        if (row && instance.row) {
          checkbox.checked ? instance.row(row).select() : instance.row(row).deselect();
        }
      });
      header.indeterminate = false;
      dispatchSelection();
    }
  });

  instance.on('draw', syncCheckboxes);
  syncCheckboxes();
}
/**
 * Initialize all DataTables within the given root element.
 *
 * @param {HTMLElement} [root=document] - The root element to search for tables.
 * @since 1.0.0
 */
function initializeAll(root = document) {
  root.querySelectorAll('table[data-wikipress-datatable="true"]').forEach((element) => {
    initializeTable(element);
  });
}
/**
 * The global WikiPressDataTables object.
 *
 * @since 1.0.0
 */
window.WikiPressDataTables = Object.freeze({
  initializeAll,
  initializeTable,
  getInstance(element) {
    return instances.get(element) || null;
  },
  getSelectedIds(element) {
    return element ? Array.from(selections.get(element) || []) : [];
  },
  clearSelection(element) {
    if (!element) {
      return;
    }
    selections.get(element)?.clear();
    element.querySelectorAll('.wikipress-row-checkbox').forEach((checkbox) => {
      checkbox.checked = false;
    });
    const header = element.querySelector('thead .wikipress-select-all');
    if (header) {
      header.checked = false;
      header.indeterminate = false;
    }
  },
});
/**
 * Automatically initialize all DataTables on page load.
 *
 * @since 1.0.0
 */
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => initializeAll());
} else {
  initializeAll();
}