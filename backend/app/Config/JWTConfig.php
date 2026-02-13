<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class JWTConfig extends BaseConfig
{
    /**
     * JWT Secret Key
     * Gunakan key yang kuat dan random untuk production
     */
    public string $key = 'your-super-secret-key-change-this-in-production-2024';

    /**
     * JWT Algorithm
     */
    public string $algorithm = 'HS256';

    /**
     * Token Expiration Time (dalam detik)
     * Default: 8 jam (28800 detik)
     */
    public int $expiration = 28800;

    /**
     * Refresh Token Expiration Time (dalam detik)
     * Default: 30 hari (2592000 detik)
     */
    public int $refreshExpiration = 2592000;

    /**
     * JWT Issuer
     */
    public string $issuer = 'casandrahrms';

    /**
     * JWT Audience
     */
    public string $audience = 'casandrahrms-users';
}
