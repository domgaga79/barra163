<?php
declare(strict_types=1);

final class Installer
{
    public static function validateEnvironment(): void
    {
        if (PHP_VERSION_ID < 70400) {
            throw new HttpError('Use PHP 7.4 ou superior. Para produção, selecione uma versão PHP 8.x com suporte.');
        }
        foreach (['pdo_mysql', 'mbstring', 'session'] as $extension) {
            if (!extension_loaded($extension)) {
                throw new HttpError('Ative a extensão PHP ' . $extension . ' no cPanel.');
            }
        }
        $url = config()['app_url'] ?? '';
        $parts = parse_url($url);
        $local = in_array($parts['host'] ?? '', ['localhost', '127.0.0.1'], true);
        if (!$parts || empty($parts['host']) || isset($parts['query']) || isset($parts['fragment']) || isset($parts['user']) || (!in_array($parts['scheme'] ?? '', ['https', 'http'], true)) || (!$local && $parts['scheme'] !== 'https')) {
            throw new HttpError('Configure app_url com o endereço HTTPS completo, sem usuário, parâmetros ou fragmentos.');
        }
    }

    public static function installed(): bool
    {
        return Database::one("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='b163_meta'") !== null;
    }

    public static function install(string $name, string $email, string $password): array
    {
        self::validateEnvironment();
        $name = Domain::text(['name' => $name], 'name', 120, true);
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            throw new HttpError('Informe um e-mail válido para o administrador.');
        }
        if (strlen($password) < 12 || strlen($password) > 72) {
            throw new HttpError('A senha inicial deve ter entre 12 e 72 bytes.');
        }
        $lockName = 'barra163-install-' . substr(hash('sha256', config()['db']['database']), 0, 40);
        $gotLock = Database::one('SELECT GET_LOCK(?,5) AS locked', [$lockName]);
        if (!(int) $gotLock['locked']) {
            throw new HttpError('Outra instalação está em andamento. Aguarde.', 409);
        }
        try {
            $existing = Database::all('SHOW TABLES');
            foreach ($existing as $table) {
                if (strpos((string) array_values($table)[0], 'b163_') === 0) {
                    throw new HttpError('Já existem tabelas Barra 163 neste banco. A instalação não sobrescreve dados. Confira o guia de instalação.', 409);
                }
            }
            $sql = file_get_contents(BARRA_ROOT . '/database/schema.sql');
            Database::connection()->exec($sql);
            Database::execute('INSERT INTO b163_users (name,email,password_hash,role) VALUES (?,?,?,?)', [$name, $email, password_hash($password, PASSWORD_DEFAULT), 'admin']);
            $id = (int) Database::connection()->lastInsertId();
            Database::connection()->exec(file_get_contents(BARRA_ROOT . '/database/public-booking.sql'));
            Domain::audit($id, 'system.installed', 'system', 0, ['schema_version' => 1]);
            @chmod(BARRA_ROOT . '/config/config.php', 0600);
            return ['user_id' => $id, 'app_url' => app_url()];
        } finally {
            Database::one('SELECT RELEASE_LOCK(?) AS released', [$lockName]);
        }
    }
}
