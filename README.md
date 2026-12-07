# pizzikato.de

Neubau der Website [pizzikato.de](https://pizzikato.de) (Gitarrenunterricht Erik Neumann, Taunusstein) mit [Astro](https://astro.build) – optisch und inhaltlich 1:1 wie die bisherige WordPress-Seite.

## Lokal starten

Benötigt Node.js 24 (siehe `.nvmrc`).

```bash
npm install
npm run dev       # Entwicklungsserver auf http://localhost:4321
npm run build     # fertige Seite nach dist/
npm run preview   # gebaute Seite ansehen
```

## Aufbau

| Pfad | Inhalt |
| --- | --- |
| `src/pages/` | Die fünf Seiten – Dateiname = URL (`erik-neumann.astro` → `/erik-neumann/`) |
| `src/layouts/Layout.astro` | Grundgerüst: `<head>`, SEO-Metadaten, Header, Footer |
| `src/components/` | Header, Footer, Gutschein-Formular |
| `src/data/site.ts` | Kontaktdaten, Navigation, Footer-Links, PDF-Pfad, Formular-Einstellungen |
| `src/assets/` | Logos und Fotos (werden beim Build automatisch verkleinert und als WebP ausgeliefert) |
| `src/styles/theme.css` | Stylesheet der bisherigen Seite (UIkit 3.25 + Farben/Schriften) |
| `src/styles/custom.css` | Eigene Ergänzungen |
| `public/js/` | UIkit 3.25.31 (MIT), Icon-Set und Header-Skript der bisherigen Seite |
| `public/wp-content/uploads/…` | Anmeldung & Schulordnung (PDF) – Pfad wie bisher, damit alte Links funktionieren |

### Typische Änderungen

- **Texte:** direkt in der jeweiligen Datei unter `src/pages/` ändern. Auf der Startseite stehen Leistungen und Instrumente als Listen oben in `index.astro`.
- **Kontaktdaten / Menü:** `src/data/site.ts`.
- **Neue Schulordnung:** PDF nach `public/wp-content/uploads/…` legen und `anmeldungPdf` in `src/data/site.ts` anpassen.
- **Bild tauschen:** neue Datei nach `src/assets/images/` legen und den Import in der Seite anpassen.

## Gutschein-Formular

Das Formular schickt die Bestellung an `public/api/gutschein.php`. Das kleine PHP-Skript läuft auf dem IONOS-Webspace und verschickt über das Postfach **noreply@pizzikato.de** (SMTP `smtp.ionos.de`, Port 587):

1. die Bestellung an **info@pizzikato.de** – „Antworten“ geht direkt an den Besteller,
2. eine Eingangsbestätigung an den Besteller.

Spam-Schutz: unsichtbares Honeypot-Feld und Annahme nur von `https://pizzikato.de` bzw. Subdomains. Für den Mailversand wird [PHPMailer](https://github.com/PHPMailer/PHPMailer) genutzt (`server/composer.json`); die Abhängigkeiten und die Zugangsdaten (`api/config.php`, Vorlage: `server/config.example.php`) erzeugt das Deployment – sie liegen nicht im Repository.

Voraussetzung bei IONOS: PHP 8.1 oder neuer für den Webspace (*Hosting → PHP-Version*).

## Veröffentlichung (IONOS)

Repository: [Piziikato/pizzikato](https://github.com/Piziikato/pizzikato). Jeder Push auf `main` baut die Seite über `.github/workflows/deploy.yml` und lädt **nur das Ergebnis** (`dist/`: HTML, CSS, Bilder, PDF, PHP-Skript) per SFTP in einen eigenen Ordner auf dem IONOS-Webspace. Der Ordner wird dabei gespiegelt, d. h. Dateien, die es im Build nicht mehr gibt, werden dort gelöscht.

### Einmalig einrichten

1. **SFTP-Zugang** bei IONOS nachschauen: *Hosting → SFTP & SSH* (Server, Benutzername, Passwort).
2. Im GitHub-Repo unter *Settings → Secrets and variables → Actions* anlegen:

   | Art | Name | Wert |
   | --- | --- | --- |
   | Secret | `IONOS_SFTP_HOST` | SFTP-Server, z. B. `access-123456789.webspace-host.com` |
   | Secret | `IONOS_SFTP_USER` | SFTP-Benutzername |
   | Variable | `IONOS_SFTP_PATH` | Zielordner, z. B. `/pizzikato-astro` – **nie** `/` |
   | Secret | `IONOS_SFTP_PASSWORD` | SFTP-Passwort |
   | Secret | `SMTP_PASSWORD` | Passwort des Postfachs noreply@pizzikato.de |

   Das Deployment läuft bei jedem Push auf `main` (oder manuell unter *Actions → Deploy zu IONOS → Run workflow*). Fehlt ein Zugang, bricht es mit einer Meldung ab.
3. **Testen:** Bei IONOS eine Subdomain (z. B. `neu.pizzikato.de`) anlegen und auf den Zielordner zeigen lassen. Dort lässt sich alles inkl. Formular prüfen, während die alte Seite noch läuft.
4. **Umschalten:** Unter *Domains & SSL → pizzikato.de → Ziel* den Webspace-Ordner auf den Zielordner (`/pizzikato-astro`) ändern. Dasselbe für `www.pizzikato.de`. Die alte WordPress-Installation bleibt im alten Ordner liegen und kann nach erfolgreicher Umstellung gelöscht werden (vorher Backup).

E-Mail-Postfächer und MX-Einträge sind davon nicht betroffen.

### Apache-Konfiguration

`public/.htaccess` leitet auf `https://pizzikato.de` (ohne www) um, liefert `404.html` für unbekannte Seiten, setzt Cache- und Sicherheits-Header und leitet alte WordPress-Adressen weiter.
