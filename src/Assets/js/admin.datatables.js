/**
 * Admin DataTables initialization script
 * 
 * @since 1.0.0
 */
import DataTable from 'datatables.net-bs5';
import 'datatables.net-autofill-bs5';
import 'datatables.net-buttons-bs5';
import 'datatables.net-colreorder-bs5';
import 'datatables.net-columncontrol-bs5';
import DateTime from 'datatables.net-datetime';
import 'datatables.net-fixedcolumns-bs5';
import 'datatables.net-fixedheader-bs5';
import 'datatables.net-keytable-bs5';
import 'datatables.net-responsive-bs5';
import 'datatables.net-rowgroup-bs5';
import 'datatables.net-rowreorder-bs5';
import 'datatables.net-scroller-bs5';
import 'datatables.net-searchbuilder-bs5';
//import 'datatables.net-select-bs5';

const instances = new WeakMap();

function parseOptions(element) {
    const raw = element.dataset.wikipressDatatableOptions
        || element.dataset.wikipressDatatablesOptions;

    if (!raw) {
        return {};
    }

    try {
        return JSON.parse(raw);
    } catch (error) {
        console.error('[wikipress] Invalid DataTables options', {
            table: element.id || element,
            error,
        });
        return {};
    }
}

function initializeTable(element) {
    if (!(element instanceof HTMLTableElement)) {
        console.error('[wikipress] DataTables target is not a table', element);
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
            'childRows',
            'server_config',
            'handler',
            'nonce_action',
            'nonce_name',
            'capability',
            'responsive',
            'rowGroup',
            'columnControl',
            'searchBuilder',
            'rowReorder',
            'fixedHeader',
            'fixedColumns',
            'colReorder',
            'keyTable',
            'scroller',
        ].forEach((key) => {
            delete browserOptions[key];
        });

        const instance = new DataTable(element, browserOptions);
        instances.set(element, instance);
        bindAvailabilityFilter(element, instance);
        element.dispatchEvent(new CustomEvent('wikipress:datatables:initialized', {
            detail: { instance, table: element },
        }));
        return instance;
    } catch (error) {
        console.error('[wikipress] DataTable initialization failed', {
            table: element.id || element,
            options,
            error,
        });
        element.classList.add('wikipress-datatables-error');
        return null;
    }
}

function bindAvailabilityFilter(element, instance) {
    const pane = element.closest('.tab-pane');
    const filter = pane?.querySelector('select[name$="_available_filter"]');
    if (!filter) {
        return;
    }

    const headers = Array.from(element.querySelectorAll('thead th'));
    const availableIndex = headers.findIndex((header) => header.dataset.field === 'available');
    if (availableIndex < 0) {
        return;
    }

    const applyFilter = () => {
        const selected = filter.value ? String(filter.value) : '';
        const moduleLabel = selected
            ? String(filter.selectedOptions?.[0]?.textContent || '').trim()
            : '';
        instance.column(availableIndex).search(moduleLabel, false, true, true).draw();
    };

    filter.addEventListener('change', applyFilter);
    filter.addEventListener('changed.bs.select', applyFilter);
}

function initializeAll(root = document) {
    root.querySelectorAll('table[data-wikipress-datatable="true"]').forEach((element) => {
        if (element.dataset.wikipressDatatableLazy === 'true') {
            return;
        }
        initializeTable(element);
    });
}

document.addEventListener('shown.bs.collapse', (event) => {
    event.target.querySelectorAll(
        'table[data-wikipress-datatable="true"][data-wikipress-datatable-lazy="true"]',
    ).forEach((element) => {
        initializeTable(element);
    });
});

window.wikipressDataTables = Object.freeze({
    initializeAll,
    initializeTable,
    getInstance(element) {
        return instances.get(element) || null;
    },
});

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initializeAll());
} else {
    initializeAll();
}