<?php

namespace App\Services\Sandbox;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PDOException;
use Throwable;

/**
 * Charge le schéma et les données d'un TP créé par un UTILISATEUR dans la base bac à sable.
 *
 * Le SQL de l'auteur ne s'exécute jamais avec la connexion « sandbox_admin » (propriétaire,
 * souvent superutilisateur) : chaque TP a son propre rôle PostgreSQL de connexion, sans
 * privilège (NOSUPERUSER, NOCREATEROLE, NOINHERIT), propriétaire de son seul schéma, sans accès
 * aux autres schémas ni aux tables temporaires. Le script tourne dans une transaction avec un
 * délai maximal ; ensuite le rôle perd le droit de se connecter et le lecteur des TP
 * (sandbox_reader) reçoit SELECT. Voir docs/06-moteur-tp-sql.md §6.
 */
class SandboxTpLoader
{
    private const AUTHOR_CONNECTION = 'sandbox_author';

    /** Délai maximal de chaque partie du script (schéma, données). */
    private const TIMEOUT_MS = 5000;

    /**
     * @throws SandboxLoadException le script de l'auteur échoue (message PostgreSQL et ligne)
     * @throws SandboxUnavailableException le bac à sable n'est pas joignable
     */
    public function load(string $schema, string $schemaSql, string $seedSql): void
    {
        $role = self::roleFor($schema);
        $q = fn (string $id) => '"'.str_replace('"', '""', $id).'"';

        $admin = DB::connection('sandbox_admin');
        $password = Str::random(40);

        try {
            $database = $admin->getDatabaseName();
            $this->drop($schema);
            $admin->unprepared("CREATE ROLE {$q($role)} LOGIN PASSWORD '{$password}' NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT NOREPLICATION NOBYPASSRLS CONNECTION LIMIT 2");
            $admin->unprepared("REVOKE TEMPORARY ON DATABASE {$q($database)} FROM PUBLIC");
            $admin->unprepared('REVOKE ALL ON SCHEMA public FROM PUBLIC');
            $admin->unprepared("GRANT CONNECT ON DATABASE {$q($database)} TO {$q($role)}");
            $admin->unprepared("CREATE SCHEMA {$q($schema)} AUTHORIZATION {$q($role)}");
        } catch (Throwable $e) {
            throw new SandboxUnavailableException($e->getMessage(), previous: $e);
        }

        try {
            config(['database.connections.'.self::AUTHOR_CONNECTION => array_merge(
                (array) config('database.connections.sandbox_admin'),
                ['username' => $role, 'password' => $password, 'search_path' => $schema],
            )]);
            DB::purge(self::AUTHOR_CONNECTION);
            $pdo = DB::connection(self::AUTHOR_CONNECTION)->getPdo();
            $pdo->exec('BEGIN');
            $pdo->exec("SET LOCAL statement_timeout = '".self::TIMEOUT_MS."ms'");
            $pdo->exec('SET LOCAL search_path = '.$q($schema));
            foreach (['schema' => $schemaSql, 'seed' => $seedSql] as $part => $sql) {
                if (trim($sql) === '') {
                    continue;
                }
                try {
                    $pdo->exec($sql);
                } catch (PDOException $e) {
                    throw SandboxLoadException::fromPdo($part, $e);
                }
            }
            $pdo->exec('COMMIT');
        } catch (Throwable $e) {
            DB::purge(self::AUTHOR_CONNECTION);
            $this->drop($schema);

            throw $e instanceof SandboxLoadException ? $e : new SandboxUnavailableException($e->getMessage(), previous: $e);
        }
        DB::purge(self::AUTHOR_CONNECTION);

        $reader = (string) config('sandbox.reader_role');
        $admin->unprepared("ALTER ROLE {$q($role)} NOLOGIN");
        $admin->unprepared("GRANT USAGE ON SCHEMA {$q($schema)} TO {$q($reader)}");
        $admin->unprepared("GRANT SELECT ON ALL TABLES IN SCHEMA {$q($schema)} TO {$q($reader)}");
    }

    /** Supprime le schéma et le rôle d'un TP d'utilisateur (sans erreur s'ils n'existent pas). */
    public function drop(string $schema): void
    {
        $role = self::roleFor($schema);
        $q = fn (string $id) => '"'.str_replace('"', '""', $id).'"';
        $admin = DB::connection('sandbox_admin');

        if ($admin->selectOne('SELECT 1 AS ok FROM pg_roles WHERE rolname = ?', [$role]) !== null) {
            // Ferme une éventuelle session restée ouverte avant de supprimer le rôle.
            $admin->select('SELECT pg_terminate_backend(pid) FROM pg_stat_activity WHERE usename = ?', [$role]);
            $admin->unprepared("DROP OWNED BY {$q($role)} CASCADE");
            $admin->unprepared("DROP ROLE {$q($role)}");
        }
        $admin->unprepared("DROP SCHEMA IF EXISTS {$q($schema)} CASCADE");
    }

    /** Seuls les schémas des TP d'utilisateurs (tp_u<id>) et de vérification (tp_check_…) passent ici. */
    public static function roleFor(string $schema): string
    {
        if (! preg_match('/^tp_(u\d+|check_[a-z0-9]{8,20})$/', $schema)) {
            throw new InvalidArgumentException('Schéma de TP d’utilisateur invalide.');
        }

        return 'rc_'.$schema;
    }
}
