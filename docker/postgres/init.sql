-- Base « bac à sable » pour exécuter les requêtes des étudiants (TP SQL).
-- Voir docs/06-moteur-tp-sql.md. Mot de passe de dev uniquement.
CREATE DATABASE revision_sandbox;
CREATE ROLE sandbox_reader LOGIN PASSWORD 'sandbox' NOSUPERUSER NOCREATEDB NOCREATEROLE;
\connect revision_sandbox
REVOKE ALL ON SCHEMA public FROM PUBLIC;
GRANT CONNECT ON DATABASE revision_sandbox TO sandbox_reader;
-- Pas de tables temporaires : ni pour le lecteur, ni pour les rôles des TP d’utilisateurs (SandboxTpLoader).
REVOKE TEMPORARY ON DATABASE revision_sandbox FROM PUBLIC;
ALTER ROLE sandbox_reader SET statement_timeout = '2s';
ALTER ROLE sandbox_reader SET default_transaction_read_only = on;
