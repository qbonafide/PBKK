// Menyalin library frontend dari node_modules ke public/assets/vendor
// supaya bisa dipakai di view CodeIgniter tanpa CDN.
const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..');
const out = path.join(root, 'public/assets/vendor');
fs.mkdirSync(out, { recursive: true });

const files = {
  'alpinejs/dist/cdn.min.js': 'alpine.min.js',
  'lucide/dist/umd/lucide.min.js': 'lucide.min.js',
  'chart.js/dist/chart.umd.min.js': 'chart.umd.min.js',
  'qrcode-generator/qrcode.js': 'qrcode.js',
  'jsqr/dist/jsQR.js': 'jsQR.js',
};

for (const [src, dest] of Object.entries(files)) {
  fs.copyFileSync(path.join(root, 'node_modules', src), path.join(out, dest));
  console.log('copied', dest);
}
