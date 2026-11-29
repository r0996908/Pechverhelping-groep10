# Pechverhelping-groep10

## Installatie

1. Installeer Composer en voer `composer install` uit in de projectroot.
2. Kopieer `.env.example` naar `.env` in de projectroot en vul je lokale database-instellingen in. `.env` wordt niet naar GitHub gepusht; `.env.example` blijft de veilige template.
3. Zorg dat de tabel `users` beschikbaar is met `id`, `role`, `email`, `password_hash`, `is_active`, `first_name` en `last_name`.
4. Open `public/login.php` via de lokale webserver.
