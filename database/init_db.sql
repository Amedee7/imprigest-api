-- ============================================================
-- ImpriGest — Initialisation PostgreSQL
-- À exécuter en tant que superuser (postgres)
-- Usage : psql -U postgres -f init_db.sql
-- ============================================================

-- Création de l'utilisateur
DO $$
BEGIN
  IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'imprigest_user') THEN
    CREATE ROLE imprigest_user WITH LOGIN PASSWORD 'imprigest_pass';
  END IF;
END
$$;

-- Création de la base de données
DO $$
BEGIN
  IF NOT EXISTS (SELECT FROM pg_database WHERE datname = 'imprigest_db') THEN
    CREATE DATABASE imprigest_db
      WITH OWNER = imprigest_user
      ENCODING = 'UTF8'
      LC_COLLATE = 'fr_FR.UTF-8'
      LC_CTYPE = 'fr_FR.UTF-8'
      TEMPLATE = template0;
  END IF;
END
$$;

-- Accorder les privilèges
GRANT ALL PRIVILEGES ON DATABASE imprigest_db TO imprigest_user;

-- Se connecter à la base et accorder les droits sur le schéma public
\c imprigest_db
GRANT ALL ON SCHEMA public TO imprigest_user;
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA public TO imprigest_user;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA public TO imprigest_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON TABLES TO imprigest_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON SEQUENCES TO imprigest_user;

\echo '✅ Base imprigest_db et utilisateur imprigest_user créés avec succès.'
