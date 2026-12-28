# College Canteen Pre-Order System

Students place food orders and get a token. Canteen staff see every student order and deliver it.

The app lives in `canteen/`. Full setup steps are in [canteen/README.md](canteen/README.md).

## Run with Docker

```bash
docker compose up -d
```

- App: http://localhost:8080/login.php
- phpMyAdmin: http://localhost:8081 (user `root`, blank password)
- Open http://localhost:8080/setup.php once to create the staff account

Staff login: name `Canteen Staff`, staff ID `STAFF01`.

## Run with XAMPP

1. Copy `canteen/` into `htdocs`.
2. Import `canteen/database.sql` in phpMyAdmin.
3. Open `http://localhost/canteen/setup.php` once.
4. Open `http://localhost/canteen/login.php`.
