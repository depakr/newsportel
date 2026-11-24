-- FOREX (NRB) auto-sync — run on live DB once
INSERT INTO site_settings (setting_key, setting_value) VALUES
('forex_frontend_enabled', '1'),
('forex_auto_enabled', '1'),
('forex_facebook_auto', '0')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
