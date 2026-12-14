<?php
// Copy to config.local.php on the server and fill in the values. Never commit config.local.php.
// The project root (this folder) must not be web-visible: only public/ is served.
putenv('MEDSUPPLY_ENV=school');
putenv('MEDSUPPLY_DSN=mysql:host=localhost;dbname=YOUR_DATABASE;charset=utf8mb4');
putenv('MEDSUPPLY_DB_USER=YOUR_MYSQL_USER');
putenv('MEDSUPPLY_DB_PASSWORD=YOUR_MYSQL_PASSWORD');
// 'mock' simulates payment. 'paystack-test' uses Paystack's hosted test checkout.
putenv('MEDSUPPLY_PAYMENT_MODE=mock');
putenv('MEDSUPPLY_PUBLIC_BASE_URL=http://SERVER/~USER/medsupply');
// The school server has no HTTPS. 1 allows an http:// base URL for Paystack test mode only.
putenv('MEDSUPPLY_ALLOW_HTTP=1');
putenv('PAYSTACK_SECRET_KEY=sk_test_xxxxxxxxxxxxxxxx');
