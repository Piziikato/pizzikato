// Zentrale Inhalte, die auf mehreren Seiten vorkommen.

export const site = {
  name: 'pizzikato',
  url: 'https://pizzikato.de',
  ogImage: '/apple-touch-icon.png',
};

export const contact = {
  name: 'Erik Neumann',
  phone: '+49163 1588892',
  phoneHref: 'tel:+491631588892',
  email: 'info@pizzikato.de',
  street: 'Albert Schweitzer Straße 10',
  city: '65232 Taunusstein',
};

// Aktuelle Anmeldung & Schulordnung (liegt unter public/wp-content/uploads/…,
// damit alte Links auf die Datei weiterhin funktionieren).
export const anmeldungPdf = '/wp-content/uploads/2026/01/Anmeldung-Schulordnung-PIZZIKATO_01_26.pdf';

export const navigation = [
  { label: 'Startseite', href: '/' },
  { label: 'Erik Neumann', href: '/erik-neumann/' },
  { label: 'Kontakt & Gutschein', href: '/gitarre-lernen-taunusstein/' },
  { label: 'Anmeldung und Schulordnung', href: anmeldungPdf, external: true },
];

export const footerLinks = [
  { label: 'Anmeldung und Schulordnung', href: anmeldungPdf, external: true },
  { label: 'Impressum', href: '/impressum/' },
  { label: 'Datenschutz', href: '/datenschutzerklaerung/' },
];

// Gutschein-Formular: wird von public/api/gutschein.php auf dem IONOS-Webspace
// verarbeitet und über noreply@pizzikato.de verschickt (siehe README).
export const gutscheinForm = {
  endpoint: '/api/gutschein.php',
};
