-- Core #63, read-only. Use the private restore and the application's
-- connection settings. Adapt the cms_ prefix. Requires News and content privacy.
SELECT @@collation_connection AS session_collation,
       COLLATION(CAST(1 AS CHAR(20))) AS cast_collation;

SELECT TABLE_NAME, COLUMN_NAME, COLLATION_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND
      ((TABLE_NAME = 'cms_content_privacy' AND COLUMN_NAME = 'content_id')
       OR (TABLE_NAME = 'cms_seo_meta_keywords' AND COLUMN_NAME = 'meta_for_id'));

-- A successful query, including zero matches, checks comparison compatibility.
-- Compare counts only between identical snapshots. This is not a visibility test.
SELECT COUNT(*) AS joined_rows
FROM cms_news r
LEFT JOIN cms_content_privacy priv
  ON priv.content_id = CAST(r.id AS CHAR(20)) AND priv.content_type = 'news'
JOIN cms_seo_meta_keywords m
  ON m.meta_for_type = 'news' AND m.meta_for_id = CAST(r.id AS CHAR(20));
