-- Upgrade: gigs, company reviews and AI features removed to keep the platform simple.
DROP TABLE IF EXISTS gigs;
DROP TABLE IF EXISTS company_reviews;
DROP TABLE IF EXISTS ai_usage;
DELETE FROM settings WHERE name IN ('approve_gigs', 'approve_company_reviews');
