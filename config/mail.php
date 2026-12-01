<?php

return [
    'smtp_username' => getenv('SMTP_USERNAME') ?: '',
    'smtp_password' => getenv('SMTP_PASSWORD') ?: '',
    'admin_email' => getenv('ADMIN_EMAIL') ?: ''
];
