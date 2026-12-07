// @ts-check
import { defineConfig } from 'astro/config';
import sitemap from '@astrojs/sitemap';

// https://astro.build/config
export default defineConfig({
  site: 'https://pizzikato.de',
  // URLs bleiben wie auf der bisherigen WordPress-Seite: /erik-neumann/ usw.
  trailingSlash: 'always',
  build: {
    format: 'directory',
  },
  integrations: [sitemap({ filter: (page) => !page.endsWith('/404/') })],
});
