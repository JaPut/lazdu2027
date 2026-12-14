Pasaku māja — mini PHP projekts (PDO)

Struktūra:
- index.php                (4 kategorijas + 5 random piezīmju lauki)
- category.php?cat=...      (virsraksti + anotācijas līdz 3 teikumiem)
- story.php?id=...          (pilna pasaka)
- config/database.php       (PDO pieslēgums)
- includes/helpers.php      (teksta droša izvade + anotācijas)
- assets/style.css
- assets/app.js

DB:
- Importē pasakas.sql savā MySQL (piem., phpMyAdmin).
- DB nosaukums: u157595267_pasakas
- Tabula: table1

Svarīgi:
- config/database.php nomaini $user/$pass ja vajag (XAMPP parasti root / tukša parole).
- Ja DB nosaukums lokāli atšķiras, nomaini Database::$db.

Palaide:
- Ieliec mapē zem XAMPP htdocs, piemēram:
  C:\xampp\htdocs\pasakas\
- Atver: http://localhost/pasakas/index.php
