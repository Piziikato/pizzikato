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

Die bisherige Seite hat das Formular per WordPress-Plugin verschickt. Für die statische Seite wird [Web3Forms](https://web3forms.com) genutzt (kostenlos, keine eigene Serverlogik):

1. Auf web3forms.com mit `info@pizzikato.de` einen Access Key erzeugen.
2. Im GitHub-Repo unter *Settings → Secrets and variables → Actions → Variables* eine Variable `PUBLIC_WEB3FORMS_KEY` mit dem Key anlegen.
3. Lokal optional eine Datei `.env` mit `PUBLIC_WEB3FORMS_KEY=…` anlegen.

Solange kein Key gesetzt ist, öffnet „Gutschein kaufen“ das E-Mail-Programm des Besuchers mit einer vorausgefüllten Bestellung an info@pizzikato.de.

## Veröffentlichung (GitHub Pages)

Repository: [Piziikato/piziikato.github.io](https://github.com/Piziikato/piziikato.github.io). Jeder Push auf `main` baut die Seite über `.github/workflows/deploy.yml` und veröffentlicht sie auf GitHub Pages – bis zur Domain-Umstellung unter https://piziikato.github.io/.

Noch einzurichten:

1. Unter *Settings → Pages → Custom domain* `pizzikato.de` eintragen (die Datei `public/CNAME` ist bereits vorhanden) und „Enforce HTTPS“ aktivieren.
2. Beim Domain-Anbieter (bisher IONOS) die DNS-Einträge umstellen:
   - `A`-Records für `pizzikato.de`: `185.199.108.153`, `185.199.109.153`, `185.199.110.153`, `185.199.111.153`
   - `CNAME` für `www`: `piziikato.github.io`

E-Mail-Einträge (MX) beim Domain-Anbieter dabei **nicht** ändern, sonst funktioniert info@pizzikato.de nicht mehr.
