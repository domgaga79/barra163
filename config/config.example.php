<?php
// Copie para config.php, fora da pasta pública, e preencha no cPanel.
return [
    'app_url' => 'https://barra163.bacuridigital.com',
    'timezone' => 'America/Bahia',
    'debug' => false,
    'session_minutes' => 120,
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'database' => 'bacuridi_barra163',
        'username' => 'bacuridi_barra163',
        'password' => 'PREENCHA_A_SENHA_DO_MYSQL',
    ],
    // Gere uma chave longa e exclusiva; será pedida apenas na instalação.
    // Pode gerar com: php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
    'install_key' => 'SUBSTITUA_POR_UMA_CHAVE_ALEATORIA_COM_PELO_MENOS_32_CARACTERES',
];
