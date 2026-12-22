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

/**
 * Standard code module initialisation function.
 *
 * @ignore
 */
function init__nested_csv()
{
    require_lang('nested_csv');
    require_code('fields');
}

/**
 * Resolve a list definition against the files already read for this request.
 * The optional parent file is the link table, so it must contain both headings.
 */
function nested_csv_field_spec($field, $files)
{
    $parts = array_map('trim', explode('|', $field['cf_default']));
    $file = $parts[0];
    if (!in_array(count($parts), array(1, 2, 4), true) || !isset($files[$file])) {
        return null;
    }
    $headings = $files[$file]['headings'];
    $heading = $parts[1] ?? option_value_from_field_array($field, 'csv_heading', '');
    if (count($parts) == 1 && $heading === '') {
        $heading = $headings[0] ?? '';
    }
    if (!is_string($heading) || $heading === '' || !in_array($heading, $headings, true)) {
        return null;
    }
    if (count($parts) == 4) {
        $links = $files[$parts[2]]['headings'] ?? array();
        if ($parts[3] === '' || $parts[3] === $heading || !in_array($parts[3], $links, true) || !in_array($heading, $links, true)) {
            return null;
        }
    }
    return array(
        'csv_filename' => $file,
        'csv_heading' => $heading,
        'csv_parent_filename' => $parts[2] ?? null,
        'csv_parent_heading' => $parts[3] ?? null,
    );
}

/**
 * Attach relationship data only to a rendered child control. Global theme
 * scripts may be cached before any fields exist or after a CSV changes.
 */
function nested_csv_list_metadata($definition, $list)
{
    $csv_structure = get_nested_csv_structure();
    $field = nested_csv_field_spec($definition, $csv_structure['csv_files']);
    $parent_heading = $field['csv_parent_heading'] ?? null;
    if ($parent_heading === null) {
        return;
    }
    $parent = $csv_structure['cpf_fields'][$parent_heading] ?? null;
    if ($parent === null) {
        return;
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
    require_code('json');
    $chain = array(
        'parent' => $parent['possible_fields'],
        'prompt' => do_lang('SELECT_OTHER_FIRST', $parent['label']),
        'select' => do_lang('PLEASE_SELECT'),
        'pairs' => $pairs,
    );
    $list->attach(make_string_tempcode('<template data-csv-chain="' . escape_html(json_encode($chain)) . '"></template>'));
}

/**
 * Get the CSV/CPF structure for the site.
 *
 * @return array Structured data about CSV files/CPFs
 */
function get_nested_csv_structure()
{
    static $csv_structure = array();
    if ($csv_structure !== array()) {
        return $csv_structure;
    }

    if (get_forum_type() == 'cns') {
        require_code('cns_members');
        require_code('cns_groups');

        $_custom_fields = cns_get_all_custom_fields_match(cns_get_all_default_groups(true));
    } else {
        $_custom_fields = array();
    }

    $csv_files = array();
    if (file_exists(get_custom_file_base() . '/private_data')) {
        $dh = @opendir(get_custom_file_base() . '/private_data');
        while ($dh !== false && ($csv_filename = readdir($dh)) !== false) {
            if (strtolower(substr($csv_filename, -4)) != '.csv' || !is_file(get_custom_file_base() . '/private_data/' . $csv_filename)) {
                continue;
            }

            $myfile = @fopen(get_custom_file_base() . '/private_data/' . $csv_filename, 'rb');
            if ($myfile === false) {
                continue;
            }

            $header_row = fgetcsv($myfile, 10000, escape: '\\');

            if ($header_row !== false) {
                // Initialise data for this forthcoming $csv_files entry
                $csv_file = array();
                $csv_file['headings'] = array();    // Unordered headings                               ?=>heading
                $csv_file['data'] = array();        // Array of rows                                    ?=>array(cols,col2,col3,...)

                // Fill out 'headings'
                $header_row = array_map('trim', $header_row);
                $header_row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header_row[0]);
                if (in_array('', $header_row, true) || count(array_unique($header_row)) != count($header_row)) {
                    fclose($myfile);
                    continue;
                }
                $csv_file['headings'] = $header_row;

                // Fill out 'data' and 'lists'
                $vl_temp = fgetcsv($myfile, 10000, escape: '\\');
                if ($vl_temp !== false) {
                    $vl_temp = array_map('trim', $vl_temp);
                }
                while ($vl_temp !== false) { // If there's nothing past the headings this loop never executes
                    while (count($vl_temp) < count($header_row)) {
                        $vl_temp[] = ''; // Pad out row to be complete
                    }

                    $new_entry = array();
                    foreach ($header_row as $j => $heading) {
                        $new_entry[$heading] = $vl_temp[$j];
                    }
                    $csv_file['data'][] = $new_entry;

                    $vl_temp = fgetcsv($myfile, 10000, escape: '\\');
                    if ($vl_temp !== false) {
                        $vl_temp = array_map('trim', $vl_temp);
                    }
                }

                $csv_files[$csv_filename] = $csv_file;
            }

            fclose($myfile);
        }
        if ($dh !== false) {
            closedir($dh);
        }
    }
    $csv_structure['csv_files'] = $csv_files;

    $cpf_fields = array();
    foreach ($_custom_fields as $custom_field) {
        if (!in_array($custom_field['cf_type'], array('list', 'list_multi'), true)) {
            continue;
        }
        $spec = nested_csv_field_spec($custom_field, $csv_files);
        if ($spec === null) {
            continue;
        }
        $heading = $spec['csv_heading'];
        // Preserve the original heading lookup and keep additional controls distinct.
        $id = 'field_' . strval($custom_field['id']);
        $key = isset($cpf_fields[$heading]) ? $id : $heading;
        $cpf_fields[$key] = $spec + array(
            'id' => $custom_field['id'],
            'label' => get_translated_text($custom_field['cf_name'], $GLOBALS['FORUM_DB']),
            'possible_fields' => array($id, $heading),
        );
    }
    $csv_structure['cpf_fields'] = $cpf_fields;

    return $csv_structure;
}

/**
 * Query the CSV files.
 *
 * @param  ID_TEXT $csv_file Filename
 * @param  ?ID_TEXT $known_field_key Name of field we know (null: we know nothing special - i.e. no filtering)
 * @param  ?ID_TEXT $known_field_value Value of field we know (null: we know nothing special - i.e. no filtering)
 * @param  ?ID_TEXT $desired_field Name of field we want (null: all fields in an array)
 * @return array List of possibilities
 */
function get_csv_data_values($csv_file, $known_field_key = null, $known_field_value = null, $desired_field = null)
{
    $map = array();
    if ((!is_null($known_field_key)) && (!is_null($known_field_value))) {
        $map[$known_field_key] = $known_field_value;
    }
    return get_csv_data_values__and($csv_file, $map, $desired_field);
}

/**
 * Query the CSV files for multiple matching constraints at once.
 *
 * @param  ID_TEXT $csv_file Filename
 * @param  array $map Map of ANDd constraints
 * @param  ?ID_TEXT $desired_field Name of field we want (null: all fields in an array)
 * @return array List of possibilities
 */
function get_csv_data_values__and($csv_file, $map, $desired_field = null)
{
    $results = array();
    $csv_structure = get_nested_csv_structure();
    foreach ($csv_structure['csv_files'][$csv_file]['data'] as $row) {
        $okay = true;
        foreach ($map as $where_key => $where_value) {
            if ($row[$where_key] != $where_value) {
                $okay = false;
                break;
            }
        }
        if ($okay) {
            $results[] = is_null($desired_field) ? $row : $row[$desired_field];
        }
    }
    if ($desired_field === null) {
        $seen = array();
        foreach ($results as $key => $row) {
            $signature = serialize($row);
            if (isset($seen[$signature])) {
                unset($results[$key]);
            } else {
                $seen[$signature] = true;
            }
        }
        return $results;
    }
    return array_unique($results);
}

/**
 * Get member CPFs against CSV headings.
 *
 * @param  MEMBER $member_id Member ID
 * @return array Map of settings
 */
function get_members_csv_data_values($member_id)
{
    require_code('cns_members');
    $member_row = cns_get_custom_field_mappings($member_id);

    $out = array();

    $csv_structure = get_nested_csv_structure();
    foreach ($csv_structure['cpf_fields'] as $cpf_field) {
        $cpf_value = $member_row['field_' . strval($cpf_field['id'])];
        if (is_string($cpf_value)) {
            $out[$cpf_field['csv_heading']] = trim($cpf_value);
        }
    }

    return $out;
}
