-- Weather (Open-Meteo) — run on live DB once
INSERT INTO site_settings (setting_key, setting_value) VALUES
('weather_frontend_enabled', '1'),
('weather_auto_enabled', '1'),
('weather_sync_interval_min', '60'),
('weather_forecast_days', '7'),
('weather_default_city', 'kathmandu'),
('weather_show_hourly', '1'),
('weather_show_details', '1'),
('weather_ask_location', '1'),
('weather_enabled_cities', 'kathmandu,pokhara,biratnagar,nepalgunj,bharatpur,dhangadhi,hetauda,butwal,dharan,janakpur'),
('weather_facebook_auto', '0'),
('weather_facebook_city', 'kathmandu')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
