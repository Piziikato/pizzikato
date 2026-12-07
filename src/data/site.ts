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

// Gutschein-Formular: Versand über Web3Forms (https://web3forms.com, kostenlos).
// Den Access Key bekommt man dort durch Eingabe der Empfänger-E-Mail-Adresse.
// Er ist öffentlich (steht ohnehin im HTML) und darf daher hier stehen.
export const gutscheinForm = {
  endpoint: 'https://api.web3forms.com/submit',
  accessKey: import.meta.env.PUBLIC_WEB3FORMS_KEY ?? '',
  subject: 'Neue Gutschein-Bestellung über pizzikato.de',
};
