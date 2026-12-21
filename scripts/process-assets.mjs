import sharp from 'sharp';
import { mkdir } from 'node:fs/promises';
import path from 'node:path';

const root = process.cwd();
const source = (name) => path.join(root, 'doc_kakakberadik', name);
const output = path.join(root, 'public', 'images');
await mkdir(output, { recursive: true });

for (const name of ['logo_kakakberadik.png', 'pinkblue.png', 'blackwhite.png']) {
    const base = name.replace('.png', '');
    for (const width of [480, 960, 1600]) {
        await sharp(source(name)).resize({ width, withoutEnlargement: true }).webp({ quality: 84 }).toFile(path.join(output, `${base}-${width}.webp`));
    }
}
await sharp(source('logo_kakakberadik.png')).resize(180, 180, { fit: 'contain', background: '#f5eee4' }).png().toFile(path.join(output, 'apple-touch-icon.png'));
await sharp(source('logo_kakakberadik.png')).resize(32, 32, { fit: 'contain', background: { r: 0, g: 0, b: 0, alpha: 0 } }).png().toFile(path.join(output, 'favicon-32.png'));
await sharp(source('logo_kakakberadik.png')).resize(192, 192, { fit: 'contain', background: { r: 0, g: 0, b: 0, alpha: 0 } }).png().toFile(path.join(output, 'icon-192.png'));
await sharp(source('logo_kakakberadik.png')).resize(512, 512, { fit: 'contain', background: { r: 0, g: 0, b: 0, alpha: 0 } }).png().toFile(path.join(output, 'icon-512.png'));
await sharp(source('logo_kakakberadik.png')).resize({ width: 1200, height: 630, fit: 'contain', background: '#f5eee4' }).png().toFile(path.join(output, 'og-image.png'));
console.log('Optimized image assets generated.');
