<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    nested_cpf_csv_lists
 */

/*EXTRA FUNCTIONS: json_encode*/

i_solemnly_declare(I_UNDERSTAND_SQL_INJECTION | I_UNDERSTAND_XSS | I_UNDERSTAND_PATH_INJECTION);

require_code('nested_csv');
$csv_structure = get_nested_csv_structure();

// Only pass the two columns needed for each configured relationship.
$chains = array();
foreach ($csv_structure['cpf_fields'] as $field) {
    $parent_heading = $field['csv_parent_heading'];
    if ($parent_heading === null) {
        continue;
    }
    $parent = $csv_structure['cpf_fields'][$parent_heading] ?? null;
    if ($parent === null) {
        continue;
    }

    $values = array();
    foreach ($csv_structure['csv_files'][$field['csv_filename']]['data'] as $row) {
        $value = $row[$field['csv_heading']];
        $values[$value] = ($values[$value] ?? false) || (($row['deprecated'] ?? '0') !== '1');
    }
    $pairs = array();
    foreach ($csv_structure['csv_files'][$field['csv_parent_filename']]['data'] as $row) {
        $value = $row[$field['csv_heading']];
        if ($value !== '' && $row[$parent_heading] !== '' && isset($values[$value])) {
            $pairs[] = array($row[$parent_heading], $value, !$values[$value] || (($row['deprecated'] ?? '0') === '1'));
        }
    }
    $chains[] = array(
        'parent' => $parent['possible_fields'],
        'child' => $field['possible_fields'],
        'prompt' => do_lang('SELECT_OTHER_FIRST', $parent['label']),
        'pairs' => $pairs,
    );
}

if (empty($chains)) {
    return;
}

require_code('json');
echo '(function(chains, prompt) {';
echo <<<'JS'
    function findSelect(form, names) {
        for (var i = 0; i < names.length; i++) {
            var item = form.elements.namedItem(names[i]) || form.elements.namedItem(names[i] + '[]');
            if (item && item.tagName === 'SELECT') return item;
        }
        return null;
    }

    function selected(select) {
        return Array.from(select.options).filter(function (o) {
            return o.selected && o.value !== '';
        }).map(function (o) { return o.value; });
    }

    function bind(form) {
        var links = [];
        chains.forEach(function (chain) {
            var parent = findSelect(form, chain.parent);
            var child = findSelect(form, chain.child);
            if (!parent || !child || parent === child) return;
            if (!child.csvChoices) child.csvChoices = Array.from(child.options);
            links.push({parent: parent, child: child, chain: chain});
        });

        function update(link, initial, seen) {
            var child = link.child;
            if (seen.indexOf(child) !== -1) return;
            seen.push(child);
            var parents = selected(link.parent);
            var previous = selected(child);
            var allowed = new Set();
            link.chain.pairs.forEach(function (pair) {
                if (parents.indexOf(pair[0]) !== -1 && !(pair[2] && window.handle_csv_deprecation)) {
                    allowed.add(pair[1]);
                }
            });
            child.options.length = 0;
            if (!child.multiple) child.add(new Option(parents.length ? prompt : link.chain.prompt, ''));
            child.csvChoices.forEach(function (option) {
                var keep = previous.indexOf(option.value) !== -1;
                // Keep older saved values visible on load, but clear invalid descendants on change.
                if (option.value && (allowed.has(option.value) || (initial && keep))) {
                    child.add(new Option(option.text, option.value, option.defaultSelected, keep));
                }
            });
            form.csvLinks.forEach(function (next) {
                if (next.parent === child) update(next, initial, seen);
            });
        }

        form.csvLinks = links;
        links.forEach(function (link) {
            if (link.child.csvParent === link.parent) return;
            link.child.csvParent = link.parent;
            update(link, true, []);
        });
        if (!links.length || form.csvBound) return;
        form.csvBound = true;
        form.addEventListener('change', function (event) {
            form.csvLinks.forEach(function (link) {
                if (link.parent === event.target) update(link, false, []);
            });
        });
    }

    function initialise() {
        Array.from(document.forms).forEach(bind);
        // Profile tabs may insert the fields after the page load event.
        new MutationObserver(function (records) {
            records.forEach(function (record) {
                Array.from(record.addedNodes).forEach(function (node) {
                    if (node.nodeType !== 1 || node.tagName === 'OPTION') return;
                    if (node.tagName === 'FORM') bind(node);
                    if (node.tagName === 'SELECT' && node.form) bind(node.form);
                    Array.from(node.querySelectorAll('select')).forEach(function (s) {
                        if (s.form) bind(s.form);
                    });
                });
            });
        }).observe(document.body, {childList: true, subtree: true});
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialise);
    else initialise();
JS;
echo '})(' . json_encode($chains, JSON_HEX_TAG | JSON_HEX_AMP) . ',' . json_encode(do_lang('PLEASE_SELECT'), JSON_HEX_TAG | JSON_HEX_AMP) . ');';
