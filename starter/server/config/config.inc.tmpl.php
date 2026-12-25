<?php

/**
 * Template for this server's private settings. The installer copies it to config/config.inc.php and fills in the
 * token and the database name. Everything else (AI connectors, profiles, prompts) is set on the dashboard.
 */
declare(strict_types=1);

return [
    // The game sends this secret with every request. At least 16 characters; never commit the real one.
    'token' => 'CHANGE_ME_TOKEN',

    'host' => '127.0.0.1',
    'port' => 5432,
    'database' => 'custom_example_mod',
    'username' => 'dwemer',
    'password' => 'dwemer',

    // Port of the doorbell process on this computer. DwemerDistro sets it itself; this is for manual installs.
    'doorbell_port' => 28299,

    // debug, info, warning or error.
    'log_level' => 'info',
];
