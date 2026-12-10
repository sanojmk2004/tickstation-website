<?php
// Copy to config.php and fill in. config.php is never served (see .htaccess) and is not in git.
return [
    // Google Cloud Console → APIs & Services → Credentials → OAuth client ID (Web application).
    // Authorised JavaScript origins: https://YOUR-TICKSTATION-DOMAIN
    'google_client_id' => 'xxxxxxxx.apps.googleusercontent.com',

    // XRover CRM: the same shared secret as CRM → TickStation (the one TickStation's chart app uses)
    'crm_webhook' => 'https://crm.xrover5.com/webhook/tickstation.php',
    'crm_secret'  => 'PASTE_FROM_CRM_TICKSTATION_PAGE',
];
