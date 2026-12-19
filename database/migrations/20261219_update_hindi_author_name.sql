-- Standardize the Hindi author name in public website content.
SET NAMES utf8mb4;
SET @name_pattern = '(?:(?:श्री|डॉ[.]?)[ ]+)*प्रदीप सारंग';
SET @display_name = 'डॉ. प्रदीप सारंग';
START TRANSACTION;

UPDATE about_personal_photos
SET title = REGEXP_REPLACE(title, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    caption = REGEXP_REPLACE(caption, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    alt_text = REGEXP_REPLACE(alt_text, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    location = REGEXP_REPLACE(location, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin)
WHERE CONCAT_WS(' ', title, caption, alt_text, location) LIKE '%प्रदीप सारंग%';

UPDATE blog_categories
SET name = REGEXP_REPLACE(name, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin)
WHERE CONCAT_WS(' ', name) LIKE '%प्रदीप सारंग%';

UPDATE blogs
SET title = REGEXP_REPLACE(title, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    excerpt = REGEXP_REPLACE(excerpt, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    content = REGEXP_REPLACE(content, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    author = REGEXP_REPLACE(author, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    seo_title = REGEXP_REPLACE(seo_title, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    meta_description = REGEXP_REPLACE(meta_description, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    meta_keywords = REGEXP_REPLACE(meta_keywords, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin)
WHERE CONCAT_WS(' ', title, excerpt, content, author, seo_title, meta_description, meta_keywords) LIKE '%प्रदीप सारंग%';

UPDATE campaigns
SET title = REGEXP_REPLACE(title, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    excerpt = REGEXP_REPLACE(excerpt, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    content = REGEXP_REPLACE(content, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin)
WHERE CONCAT_WS(' ', title, excerpt, content) LIKE '%प्रदीप सारंग%';

UPDATE causes
SET title = REGEXP_REPLACE(title, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    excerpt = REGEXP_REPLACE(excerpt, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    content = REGEXP_REPLACE(content, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin)
WHERE CONCAT_WS(' ', title, excerpt, content) LIKE '%प्रदीप सारंग%';

UPDATE events
SET title = REGEXP_REPLACE(title, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    excerpt = REGEXP_REPLACE(excerpt, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    content = REGEXP_REPLACE(content, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    location = REGEXP_REPLACE(location, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin)
WHERE CONCAT_WS(' ', title, excerpt, content, location) LIKE '%प्रदीप सारंग%';

UPDATE gallery
SET title = REGEXP_REPLACE(title, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin)
WHERE CONCAT_WS(' ', title) LIKE '%प्रदीप सारंग%';

UPDATE green_gang_stickers
SET title = REGEXP_REPLACE(title, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    tagline = REGEXP_REPLACE(tagline, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin)
WHERE CONCAT_WS(' ', title, tagline) LIKE '%प्रदीप सारंग%';

UPDATE menus
SET label = REGEXP_REPLACE(label, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin)
WHERE CONCAT_WS(' ', label) LIKE '%प्रदीप सारंग%';

UPDATE newspaper_cuttings
SET title = REGEXP_REPLACE(title, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin)
WHERE CONCAT_WS(' ', title) LIKE '%प्रदीप सारंग%';

UPDATE pages
SET title = REGEXP_REPLACE(title, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    content = REGEXP_REPLACE(content, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    meta_title = REGEXP_REPLACE(meta_title, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    meta_description = REGEXP_REPLACE(meta_description, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin)
WHERE CONCAT_WS(' ', title, content, meta_title, meta_description) LIKE '%प्रदीप सारंग%';

UPDATE portfolio
SET title = REGEXP_REPLACE(title, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    description = REGEXP_REPLACE(description, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin)
WHERE CONCAT_WS(' ', title, description) LIKE '%प्रदीप सारंग%';

UPDATE seminar_settings
SET title = REGEXP_REPLACE(title, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    subtitle = REGEXP_REPLACE(subtitle, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin)
WHERE CONCAT_WS(' ', title, subtitle) LIKE '%प्रदीप सारंग%';

UPDATE settings
SET setting_value = REGEXP_REPLACE(setting_value, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin)
WHERE setting_key IN ('author_name','author_badge','author_badges_list','author_bio','author_location','author_quote','author_role','footer_text','site_name','site_title','site_tagline','meta_title','meta_description','address') AND CONCAT_WS(' ', setting_value) LIKE '%प्रदीप सारंग%';

UPDATE sliders
SET title = REGEXP_REPLACE(title, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    subtitle = REGEXP_REPLACE(subtitle, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    cta_text = REGEXP_REPLACE(cta_text, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin)
WHERE CONCAT_WS(' ', title, subtitle, cta_text) LIKE '%प्रदीप सारंग%';

UPDATE timeline
SET title = REGEXP_REPLACE(title, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    description = REGEXP_REPLACE(description, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin)
WHERE CONCAT_WS(' ', title, description) LIKE '%प्रदीप सारंग%';

UPDATE users
SET name = REGEXP_REPLACE(name, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    biography = REGEXP_REPLACE(biography, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin)
WHERE CONCAT_WS(' ', name, biography) LIKE '%प्रदीप सारंग%';

UPDATE videos
SET title = REGEXP_REPLACE(title, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    description = REGEXP_REPLACE(description, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin)
WHERE CONCAT_WS(' ', title, description) LIKE '%प्रदीप सारंग%';

UPDATE donation_settings
SET org_name = REGEXP_REPLACE(org_name, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin),
    thank_you_msg = REGEXP_REPLACE(thank_you_msg, @name_pattern COLLATE utf8mb4_bin, @display_name COLLATE utf8mb4_bin)
WHERE CONCAT_WS(' ', org_name, thank_you_msg) LIKE '%प्रदीप सारंग%';

COMMIT;
