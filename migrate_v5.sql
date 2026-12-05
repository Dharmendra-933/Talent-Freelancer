-- Upgrade: email every form submission to the admin inbox.
INSERT IGNORE INTO settings (name, value) VALUES ('admin_email_alerts', '1');
