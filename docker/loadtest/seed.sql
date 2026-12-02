-- Seed a load-test list, N subscribers and one submitted campaign (MySQL 8).
-- Adjust the prefix, @n and the list/campaign ids before running.
SET @n := 10000;
SET SESSION cte_max_recursion_depth = 1000000;

INSERT INTO phplist_list (name, description, entered, modified, listorder, active, category)
VALUES ('loadtest', 'load test list', NOW(), NOW(), 0, 1, '');
SET @list := LAST_INSERT_ID();

INSERT INTO phplist_user_user (email, confirmed, blacklisted, bouncecount, disabled, optedin, htmlemail, entered, modified, uniqid, uuid)
WITH RECURSIVE seq (i) AS (SELECT 1 UNION ALL SELECT i + 1 FROM seq WHERE i < @n)
SELECT CONCAT('loadtest-', i, '@example.test'), 1, 0, 0, 0, 1, 1, NOW(), NOW(), MD5(CONCAT('lt', i)), UUID() FROM seq;

INSERT INTO phplist_listuser (userid, listid, entered, modified)
SELECT id, @list, NOW(), NOW() FROM phplist_user_user WHERE email LIKE 'loadtest-%@example.test';

INSERT INTO phplist_message (uuid, subject, fromfield, replyto, message, textmessage, entered, modified, embargo, status, sendformat, htmlformatted, ashtml, astext, astextandhtml, aspdf, astextandpdf, owner)
VALUES (UUID(), 'Load test campaign', 'Load Test <noreply@example.test>', '', '<p>Hello [EMAIL]</p>', 'Hello [EMAIL]', NOW(), NOW(), NOW(), 'submitted', 'HTML', 1, 1, 0, 0, 0, 0, NULL);
SET @msg := LAST_INSERT_ID();

INSERT INTO phplist_listmessage (messageid, listid, entered, modified) VALUES (@msg, @list, NOW(), NOW());
SELECT @list AS list_id, @msg AS campaign_id;
