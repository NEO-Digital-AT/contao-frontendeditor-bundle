SET NAMES utf8mb4;
-- Included elements: three text elements stored on a hidden page (German "Bausteine", English "Blocks"), shown on the
-- offer pages by an HTML module whose code includes them with {{insert_content::…}}, the German ones in German and the
-- English ones in English ({{iflng}}). The boxes of the two pages are not linked: the language view links them itself.
SET @de = (SELECT id FROM tl_page WHERE alias = 'beispiel' AND type = 'root');
SET @en = (SELECT id FROM tl_page WHERE alias = 'example' AND type = 'root');
DELETE c FROM tl_content c JOIN tl_article a ON a.id = c.pid AND c.ptable = 'tl_article' JOIN tl_page p ON p.id = a.pid WHERE p.alias IN ('bausteine', 'blocks');
DELETE a FROM tl_article a JOIN tl_page p ON p.id = a.pid WHERE p.alias IN ('bausteine', 'blocks');
DELETE FROM tl_page WHERE alias IN ('bausteine', 'blocks');
DELETE FROM tl_neo_fe_pairing WHERE ptable = 'tl_article' AND (main_article NOT IN (SELECT id FROM tl_article) OR target_article NOT IN (SELECT id FROM tl_article));
INSERT INTO tl_page (pid, sorting, tstamp, title, alias, type, published, hide, robots) VALUES (@de, 1024, UNIX_TIMESTAMP(), 'Bausteine', 'bausteine', 'regular', 1, 1, 'noindex,nofollow');
SET @de_blocks = LAST_INSERT_ID();
INSERT INTO tl_page (pid, sorting, tstamp, title, alias, type, published, hide, robots, languageMain) VALUES (@en, 1024, UNIX_TIMESTAMP(), 'Blocks', 'blocks', 'regular', 1, 1, 'noindex,nofollow', @de_blocks);
SET @en_blocks = LAST_INSERT_ID();
INSERT INTO tl_article (pid, sorting, tstamp, title, alias, inColumn, published) VALUES (@de_blocks, 128, UNIX_TIMESTAMP(), 'Drei Vorteile', 'drei-vorteile', 'main', 1);
SET @da = LAST_INSERT_ID();
INSERT INTO tl_article (pid, sorting, tstamp, title, alias, inColumn, published, languageMain) VALUES (@en_blocks, 128, UNIX_TIMESTAMP(), 'Three advantages', 'three-advantages', 'main', 1, @da);
SET @ea = LAST_INSERT_ID();
INSERT INTO tl_content (pid, ptable, sorting, tstamp, type, headline, text) VALUES (@da, 'tl_article', 128, UNIX_TIMESTAMP(), 'text', 'a:2:{s:4:"unit";s:2:"h3";s:5:"value";s:11:"Ruhige Lage";}', '<p>Kein Durchgangsverkehr, nur der See und der Wald.</p>');
SET @d1 = LAST_INSERT_ID();
INSERT INTO tl_content (pid, ptable, sorting, tstamp, type, headline, text) VALUES (@da, 'tl_article', 256, UNIX_TIMESTAMP(), 'text', 'a:2:{s:4:"unit";s:2:"h3";s:5:"value";s:15:"Terrasse am See";}', '<p>Frühstück mit Blick auf das Wasser.</p>');
SET @d2 = LAST_INSERT_ID();
INSERT INTO tl_content (pid, ptable, sorting, tstamp, type, headline, text) VALUES (@da, 'tl_article', 384, UNIX_TIMESTAMP(), 'text', 'a:2:{s:4:"unit";s:2:"h3";s:5:"value";s:10:"Fahrräder";}', '<p>Zwei Räder stehen für Ausflüge bereit.</p>');
SET @d3 = LAST_INSERT_ID();
INSERT INTO tl_content (pid, ptable, sorting, tstamp, type, headline, text) VALUES (@ea, 'tl_article', 128, UNIX_TIMESTAMP(), 'text', 'a:2:{s:4:"unit";s:2:"h3";s:5:"value";s:14:"Quiet location";}', '<p>No through traffic, just the lake and the forest.</p>');
SET @e1 = LAST_INSERT_ID();
INSERT INTO tl_content (pid, ptable, sorting, tstamp, type, headline, text) VALUES (@ea, 'tl_article', 256, UNIX_TIMESTAMP(), 'text', 'a:2:{s:4:"unit";s:2:"h3";s:5:"value";s:19:"Terrace by the lake";}', '<p>Breakfast with a view of the water.</p>');
SET @e2 = LAST_INSERT_ID();
INSERT INTO tl_content (pid, ptable, sorting, tstamp, type, headline, text) VALUES (@ea, 'tl_article', 384, UNIX_TIMESTAMP(), 'text', 'a:2:{s:4:"unit";s:2:"h3";s:5:"value";s:8:"Bicycles";}', '<p>Two bikes are ready for trips.</p>');
SET @e3 = LAST_INSERT_ID();
-- The module: as a template of a module would include them.
DELETE FROM tl_module WHERE name = 'Drei Vorteile';
SET @theme = (SELECT MIN(id) FROM tl_theme);
INSERT INTO tl_module (pid, tstamp, name, type, html) VALUES (@theme, UNIX_TIMESTAMP(), 'Drei Vorteile', 'html', CONCAT(
  '<div class="vorteile">{{iflng::de}}{{insert_content::', @d1, '}}{{insert_content::', @d2, '}}{{insert_content::', @d3, '}}{{iflng}}',
  '{{ifnlng::de}}{{insert_content::', @e1, '}}{{insert_content::', @e2, '}}{{insert_content::', @e3, '}}{{ifnlng}}</div>'));
SET @mod = LAST_INSERT_ID();
-- The module on both offer pages, after their content, linked with each other.
SET @a = (SELECT a.id FROM tl_article a JOIN tl_page p ON p.id = a.pid WHERE p.alias = 'angebot' ORDER BY a.sorting LIMIT 1);
SET @b = (SELECT a.id FROM tl_article a JOIN tl_page p ON p.id = a.pid WHERE p.alias = 'offer' ORDER BY a.sorting LIMIT 1);
DELETE FROM tl_neo_fe_link WHERE main IN (SELECT id FROM tl_content WHERE type = 'module' AND ptable = 'tl_article' AND pid IN (@a, @b) AND module NOT IN (SELECT id FROM tl_module));
DELETE FROM tl_content WHERE type = 'module' AND ptable = 'tl_article' AND pid IN (@a, @b) AND module NOT IN (SELECT id FROM tl_module);
INSERT INTO tl_content (pid, ptable, sorting, tstamp, type, module) VALUES (@a, 'tl_article', (SELECT s FROM (SELECT MAX(sorting) + 512 AS s FROM tl_content WHERE pid = @a AND ptable = 'tl_article') x), UNIX_TIMESTAMP(), 'module', @mod);
SET @m = LAST_INSERT_ID();
INSERT INTO tl_content (pid, ptable, sorting, tstamp, type, module) VALUES (@b, 'tl_article', (SELECT s FROM (SELECT MAX(sorting) + 512 AS s FROM tl_content WHERE pid = @b AND ptable = 'tl_article') x), UNIX_TIMESTAMP(), 'module', @mod);
SET @e = LAST_INSERT_ID();
INSERT INTO tl_neo_fe_link (tstamp, main, element, language, source_hash, synced_at, outdated) VALUES
  (UNIX_TIMESTAMP(), @m, @e, 'en', SHA2('{"headline":"","text":"","alt":"","caption":""}', 256), UNIX_TIMESTAMP(), '');
