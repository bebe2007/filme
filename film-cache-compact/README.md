# Instalare pe găzduire

Copiază store.php și maintain.php în film-cache-compact, lângă public_html, înainte de a copia conținutul hosting în public_html. PHP necesită PDO SQLite, zlib și acces de scriere în directorul privat. Păstrează bazele existente, configurația locală și datele catalogului la actualizare. Salvează fișierele înlocuite în afara directorului public.

Verifică pagina principală și o pagină de film. Pentru întreținere folosește o singură programare zilnică la 05:35 în directorul film-cache-compact, cu comanda php maintain.php. Verifică status.json pentru rezultatul ultimei rulări. Scriptul de întreținere din repository presupune instalarea prealabilă a codului și nu rescrie aplicația.

GitHub Pages publică datele catalogului. Actualizarea codului PHP de pe găzduire se face separat. Arhivele v15 și v16 sunt versiuni istorice.
