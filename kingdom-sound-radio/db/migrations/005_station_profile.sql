-- Station identity profile (mission, objective, guiding principles, genre, leadership,
-- address, phone) shown on About, Contact and the homepage.
-- Also guarantees the single station row exists: production never runs the sample
-- seed, and settings, streams and schedules all depend on this row.

INSERT INTO stations (slug, name, tagline, timezone, default_locale)
SELECT 'kingdom-sound', 'The Kingdom Sound Radio',
       jsonb_build_object(
         'en', 'Broadcasting Faith. Connecting Communities. Transforming Lives.',
         'fr', 'Diffuser la foi. Unir les communautés. Transformer des vies.',
         'ht', 'Nou difize lafwa. Nou konekte kominote. Nou transfòme lavi.'),
       'America/New_York', 'en'
WHERE NOT EXISTS (SELECT 1 FROM stations);

ALTER TABLE stations
  ADD COLUMN IF NOT EXISTS mission            jsonb NOT NULL DEFAULT '{}',
  ADD COLUMN IF NOT EXISTS objective          jsonb NOT NULL DEFAULT '{}',
  ADD COLUMN IF NOT EXISTS guiding_principles jsonb NOT NULL DEFAULT '{}',
  ADD COLUMN IF NOT EXISTS genre              jsonb NOT NULL DEFAULT '{}',
  ADD COLUMN IF NOT EXISTS leader_name        text,
  ADD COLUMN IF NOT EXISTS leader_title       jsonb NOT NULL DEFAULT '{}',
  ADD COLUMN IF NOT EXISTS address            text,
  ADD COLUMN IF NOT EXISTS phone              text;
