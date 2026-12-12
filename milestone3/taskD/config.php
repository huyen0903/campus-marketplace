<?php
return ['dsn'=>getenv('CM_DSN')?:'mysql:host=localhost;dbname=campus_marketplace;charset=utf8mb4','user'=>getenv('CM_DB_USER')?:'YOUR_DATABASE_USER','password'=>getenv('CM_DB_PASSWORD')?:'YOUR_DATABASE_PASSWORD'];
