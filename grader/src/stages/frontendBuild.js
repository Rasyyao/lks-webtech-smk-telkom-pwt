import fs from 'node:fs';
import http from 'node:http';
import path from 'node:path';
import { runCommand, waitForPort } from '../process.js';
import {
  detectWrapperPrefix,
  extractZipSafe,
  inspectZipEntries,
  isIgnoredMacMetadata,
} from './prepare.js';

function isUnsafePath(entryName) {
  const normalized = entryName.replace(/\\/g, '/');
  if (normalized.startsWith('/') || /^[A-Za-z]:/.test(normalized)) {
    return true;
  }
  return normalized.split('/').includes('..');
}

export async function prepareFrontend({ zipPath, workDir, timeoutMs = 30000 }) {
  if (!fs.existsSync(zipPath)) {
    return { ok: false, reason: 'Frontend ZIP file was not found.' };
  }

  let entries;
  try {
    entries = await inspectZipEntries(zipPath);
  } catch (err) {
    return { ok: false, reason: err.message };
  }

  if (entries.length === 0) {
    return { ok: false, reason: 'Frontend ZIP archive is empty.' };
  }

  const wrapperPrefix = detectWrapperPrefix(entries, 'package.json');

  const names = new Set();
  for (const entry of entries) {
    if (isUnsafePath(entry.name)) {
      return { ok: false, reason: `Unsafe path in frontend ZIP: ${entry.name}` };
    }
    const normalized = entry.name.replace(/\\/g, '/').replace(/^\/+|\/+$/g, '');
    if (!normalized || isIgnoredMacMetadata(normalized)) {
      continue;
    }
    if (entry.symlink) {
      return { ok: false, reason: `Frontend ZIP must not contain symlinks: ${entry.name}` };
    }
    const unwrapped = wrapperPrefix && normalized.startsWith(wrapperPrefix)
      ? normalized.slice(wrapperPrefix.length)
      : normalized;
    if (unwrapped) {
      names.add(unwrapped);
    }
  }

  for (const required of ['package.json', 'package-lock.json']) {
    if (!names.has(required)) {
      return { ok: false, reason: `Frontend ZIP must contain ${required} at the root.` };
    }
  }

  for (const name of names) {
    if (name === 'node_modules' || name.startsWith('node_modules/') || name === 'dist' || name.startsWith('dist/')) {
      return { ok: false, reason: `Frontend ZIP must not include ${name.split('/')[0]}/.` };
    }
  }

  const frontendDir = path.join(workDir, 'frontend');
  fs.mkdirSync(frontendDir, { recursive: true });

  const extractRes = await extractZipSafe({
    zipPath,
    destDir: frontendDir,
    wrapperPrefix,
    timeoutMs,
  });
  if (extractRes.code !== 0) {
    return { ok: false, reason: 'Failed to extract frontend ZIP archive.' };
  }

  const studentEnv = path.join(frontendDir, '.env');
  if (fs.existsSync(studentEnv)) {
    fs.unlinkSync(studentEnv);
  }

  return { ok: true, frontendDir };
}

export function startStaticSpaServer(distDir, port = 8200) {
  const mime = {
    '.html': 'text/html; charset=utf-8',
    '.js': 'application/javascript; charset=utf-8',
    '.css': 'text/css; charset=utf-8',
    '.json': 'application/json; charset=utf-8',
    '.png': 'image/png',
    '.svg': 'image/svg+xml',
  };

  const server = http.createServer((req, res) => {
    const reqPath = (req.url || '/').split('?')[0];
    let filePath = path.join(distDir, reqPath === '/' ? 'index.html' : reqPath);

    if (!fs.existsSync(filePath) || fs.statSync(filePath).isDirectory()) {
      filePath = path.join(distDir, 'index.html');
    }

    if (!fs.existsSync(filePath)) {
      res.writeHead(404);
      res.end('Not found');
      return;
    }

    const ext = path.extname(filePath);
    res.writeHead(200, { 'Content-Type': mime[ext] || 'application/octet-stream' });
    fs.createReadStream(filePath).pipe(res);
  });

  return new Promise((resolve, reject) => {
    server.once('error', reject);
    server.listen(port, '127.0.0.1', () => {
      resolve({
        stop: () => new Promise((done) => server.close(() => done())),
      });
    });
  });
}

export async function runFrontendBuild({ frontendDir, resultsDir, backendPort = 8100, frontendPort = 8200, timeoutMs = 300000 }) {
  const startedAt = Date.now();
  const logName = 'frontend_build.log';
  const logs = [];

  const installRes = await runCommand('npm', ['ci', '--no-audit', '--no-fund'], {
    cwd: frontendDir,
    timeoutMs,
  });
  logs.push(installRes.stdout, installRes.stderr);

  if (installRes.code !== 0 || installRes.timedOut) {
    fs.writeFileSync(path.join(resultsDir, logName), logs.filter(Boolean).join('\n'), 'utf8');
    return { status: 'failed', durationMs: Date.now() - startedAt, log: logName, server: null };
  }

  const buildRes = await runCommand('npm', ['run', 'build'], {
    cwd: frontendDir,
    env: { VITE_API_URL: `http://127.0.0.1:${backendPort}/api` },
    timeoutMs,
  });
  logs.push(buildRes.stdout, buildRes.stderr);
  fs.writeFileSync(path.join(resultsDir, logName), logs.filter(Boolean).join('\n'), 'utf8');

  const distDir = path.join(frontendDir, 'dist');
  if (buildRes.code !== 0 || buildRes.timedOut || !fs.existsSync(distDir)) {
    return { status: 'failed', durationMs: Date.now() - startedAt, log: logName, server: null };
  }

  const server = await startStaticSpaServer(distDir, frontendPort);
  const ready = await waitForPort('127.0.0.1', frontendPort, 10000);

  if (!ready) {
    await server.stop();
    return { status: 'failed', durationMs: Date.now() - startedAt, log: logName, server: null };
  }

  return {
    status: 'passed',
    durationMs: Date.now() - startedAt,
    log: logName,
    server,
  };
}
