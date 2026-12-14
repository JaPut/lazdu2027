Pastāvēt
Publiskā lapa: http://localhost/progress/tulit/
Satura pārvaldība: http://localhost/progress/tulit/admin.php

Palaišana XAMPP vidē
1. Ieslēdziet Apache un MySQL. Apache jābūt ieslēgtam mod_rewrite un projekta .htaccess atbalstam.
2. PowerShell logā atveriet projekta mapi:
   Set-Location 'C:\xampp\htdocs\progress\tulit'
3. Izveidojiet vai atjauniniet datubāzi:
   & 'C:\xampp\php\php.exe' .\database\migrate.php
   Migrācija savienojas ar vietējo MySQL. Tā izmanto XAMPP root piekļuvi vai procesa vides
   mainīgos MYSQL_ADMIN_USER un MYSQL_ADMIN_PASSWORD. Datubāze ir pastavet_tulit.
   Sākotnējie raksti, rubriku piederības, datumi un sākumlapas atlase glabājas database/seed.json.
   Migrāciju versijas reģistrē tabulā migrations. Atkārtota palaišana neatjauno dzēstus rakstus.
   Vietne izmanto atsevišķu MySQL lietotāju. Tā savienojuma parole ir app/db-password.php.
4. Iestatiet administratora paroli (šo pašu komandu var izmantot paroles maiņai):
   & .\database\set-password.ps1
5. Atveriet admin.php un pieslēdzieties ar iestatīto paroli.

Publiskās .html adreses Apache novirza uz index.php, kas lasa aktuālo saturu no MySQL.
Administratora redaktorā tekstu dala rindkopās ar tukšu rindu. Importētajiem tekstiem saglabājas
oriģinālais HTML līdz raksta satura maiņai. Virsraksta vai atlases maiņa saglabā oriģinālo formatējumu.
Pārvietojot tekstu redaktorā, jaunā rubrika aizstāj iepriekšējās piederības.
Administratora sadaļā “Sākumlapas pirmie divi teksti” izvēlas galveno tekstu un tekstu pa labi. Pārējie sākumlapai atzīmētie raksti redzami aktuālajā izlasē.
Citātu sadaļa izmanto citati.php un Pop-Art krājumu.

