/**
 * Generate PNG screenshots from standalone legal HTML (no site header/footer).
 * Usage: node scripts/generate-legal-images.mjs
 */

import { createRequire } from 'module';
import { readFileSync, writeFileSync } from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';

const require = createRequire(import.meta.url);
let playwright;
try {
  playwright = require('playwright');
} catch {
  playwright = require('/Users/stanislav/Documents/projects/amplipuls/node_modules/playwright');
}
const { chromium } = playwright;

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const repoRoot = path.resolve(__dirname, '..');
const htmlDir = path.join(repoRoot, 'legal-html');
const uploadDir = path.join(repoRoot, 'upload', 'legal');

const documents = JSON.parse(
  readFileSync(path.join(repoRoot, 'scripts', 'legal-assets.json'), 'utf8')
);

const browser = await chromium.launch();
const context = await browser.newContext({
  viewport: { width: 1200, height: 900 },
  deviceScaleFactor: 2,
});
const page = await context.newPage();

for (const doc of documents) {
  const htmlPath = path.join(htmlDir, doc.html);
  const pngPath = path.join(uploadDir, doc.png);
  const fileUrl = `file://${htmlPath}`;

  await page.goto(fileUrl, { waitUntil: 'networkidle' });
  await page.screenshot({
    path: pngPath,
    fullPage: true,
    type: 'png',
  });

  console.log(`PNG: ${pngPath}`);
}

await browser.close();

const links = {
  generatedAt: new Date().toISOString(),
  documents: documents.map((doc) => ({
    title: doc.title,
    url: `https://lorshop.ru${doc.url}`,
    imageUrl: `https://lorshop.ru/upload/legal/${doc.png}`,
    localImage: path.join(uploadDir, doc.png),
  })),
};

const linksPath = path.join(repoRoot, 'legal-html', 'links.json');
writeFileSync(linksPath, JSON.stringify(links, null, 2) + '\n');
console.log(`Links: ${linksPath}`);
console.log('Done.');
