-- Rashifal auto-sync (Hamro Patro) — run on live DB once
INSERT INTO site_settings (setting_key, setting_value) VALUES
('rashifal_frontend_enabled', '1'),
('rashifal_auto_enabled', '1'),
('rashifal_preview_chars_daily', '220'),
('rashifal_preview_chars_weekly', '280'),
('rashifal_preview_chars_monthly', '300'),
('rashifal_preview_chars_yearly', '320'),
('rashifal_facebook_auto', '0'),
('rashifal_facebook_period', 'daily')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
