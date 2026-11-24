-- ============================================================
-- FIFA World Cup 2026 — Live server DB update (udaypost.com)
-- Run once in phpMyAdmin on database: udaypost_coreNewsDP
-- No new tables required — uses existing site_settings
-- ============================================================

-- Enable World Cup + default options
INSERT INTO site_settings (option_key, option_value) VALUES
('world_cup_show', '1'),
('world_cup_auto_refresh', '60'),
('world_cup_cache_ttl', '60'),
('world_cup_pin_match_id', '')
ON DUPLICATE KEY UPDATE option_value = VALUES(option_value);

-- Optional: remove old menu flag if you ran an earlier version
DELETE FROM site_settings WHERE option_key = 'world_cup_menu_show';

-- NOTE: homepage_layout is auto-updated by PHP when you upload new function.php
-- (world_cup section is merged after live_score). You can also enable it in:
-- Admin → Homepage layout → "World Cup 2026 (football)"
