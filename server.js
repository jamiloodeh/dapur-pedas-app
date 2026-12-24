import express from 'express';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const PORT = Number(process.env.PORT) || 3000;
const HOST = '0.0.0.0';
const STATIC_DIR = path.join(__dirname, 'Prototype pemesanan menu resto via QR Code-project (3)');
const INDEX_FILE = path.join(__dirname, 'index.html');

const app = express();

app.disable('x-powered-by');

app.get('/', (_req, res) => {
  res.sendFile(INDEX_FILE);
});

app.use(express.static(STATIC_DIR, {
  index: false,
  extensions: ['html'],
  setHeaders(res, filePath) {
    if (filePath.endsWith('.dc.html')) {
      res.setHeader('Content-Type', 'text/html; charset=utf-8');
    }
  },
}));

app.use((_req, res) => {
  res.sendFile(INDEX_FILE);
});

app.listen(PORT, HOST, () => {
  console.log(`Server running at http://${HOST}:${PORT}`);
});
