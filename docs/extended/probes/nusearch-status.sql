-- NuSearch v2, MySQL/MariaDB. Run in the selected site database.
-- Replace cms_ throughout with the installation's literal table prefix.
-- Single database example. No source text, tokens, or search terms are returned.
SELECT
    DATABASE() AS site_database,
    COALESCE(MAX(CASE WHEN the_name = 'last_composr_fulltext_indexer_v2_time'
        THEN CAST(the_value AS UNSIGNED) END), 0) AS cursor_epoch,
    MAX(CASE WHEN the_name = 'nusearch_v2_in_progress' THEN 1 ELSE 0 END) AS marker_present,
    MAX(CASE WHEN the_name = 'nusearch_v2_in_progress'
        THEN UNIX_TIMESTAMP() - date_and_time END) AS marker_age_s
FROM cms_values_elective
WHERE the_name IN ('last_composr_fulltext_indexer_v2_time', 'nusearch_v2_in_progress');

SELECT
    COUNT(*) AS prefix_rows,
    COUNT(CASE WHEN the_name REGEXP '^nusearchtrans[1-9][0-9]*$' THEN 1 END) AS queued_ids,
    UNIX_TIMESTAMP() - MIN(date_and_time) AS oldest_prefix_age_s
FROM cms_values_elective
WHERE the_name LIKE 'nusearchtrans%';

SELECT TABLE_NAME, ENGINE, TABLE_ROWS, DATA_LENGTH, INDEX_LENGTH, DATA_FREE
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (
    'cms_ce_v2_fulltext_index', 'cms_cpages_v2_fulltext_index',
    'cms_f_p_v2_fulltext_index', 'cms_f_pt_v2_fulltext_index',
    'cms_ft_index_commonality'
)
ORDER BY TABLE_NAME;
