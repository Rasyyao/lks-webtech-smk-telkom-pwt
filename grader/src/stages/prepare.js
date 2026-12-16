import fs from 'node:fs';
import path from 'node:path';
import { runCommand } from '../process.js';

function isUnsafePath(entryName) {
  const normalized = entryName.replace(/\\/g, '/');
  if (normalized.startsWith('/') || /^[A-Za-z]:/.test(normalized)) {
    return true;
  }
  return normalized.split('/').includes('..');
}

export async function inspectZipEntries(zipPath) {
  // Use python3 zipfile to inspect entries including Unix symlink mode bits safely without extracting
  const script = [
    'import json, sys, zipfile',
    'with zipfile.ZipFile(sys.argv[1], "r") as zf:',
    '  out = []',
    '  for info in zf.infolist():',
    '    is_symlink = (info.create_system == 3) and (((info.external_attr >> 16) & 0o170000) == 0o120000)',
    '    out.append({"name": info.filename, "size": info.file_size, "symlink": is_symlink})',
    '  print(json.dumps(out))',
  ].join('\n');

  const res = await runCommand('python3', ['-c', script, zipPath], { timeoutMs: 15000 });
  if (res.code !== 0) {
    throw new Error('Uploaded file is not a valid ZIP archive.');
  }

  return JSON.parse(res.stdout);
}

export async function prepareBackend({ zipPath, workDir, timeoutMs = 30000 }) {
  if (!fs.existsSync(zipPath)) {
    return { ok: false, reason: 'Backend ZIP file was not found.' };
  }

  let entries;
  try {
    entries = await inspectZipEntries(zipPath);
  } catch (err) {
    return { ok: false, reason: err.message };
  }

  if (entries.length === 0) {
    return { ok: false, reason: 'Backend ZIP archive is empty.' };
  }

  let totalSize = 0;
  const names = new Set();

  for (const entry of entries) {
    if (isUnsafePath(entry.name)) {
      return { ok: false, reason: `Unsafe path in ZIP archive: ${entry.name}` };
    }
    if (entry.symlink) {
      return { ok: false, reason: `ZIP archive must not contain symlinks: ${entry.name}` };
    }
    totalSize += Number(entry.size || 0);
    if (totalSize > 200 * 1024 * 1024) {
      return { ok: false, reason: 'ZIP archive exceeds maximum uncompressed size (200 MB).' };
    }
    names.add(entry.name.replace(/\\/g, '/').replace(/^\/+|\/+$/g, ''));
  }

  for (const required of ['composer.json', 'composer.lock', 'artisan']) {
    if (!names.has(required)) {
      return { ok: false, reason: `Backend ZIP must contain ${required} at the root.` };
    }
  }

  for (const name of names) {
    if (name === 'vendor' || name.startsWith('vendor/')) {
      return { ok: false, reason: 'Backend ZIP must not include vendor/.' };
    }
  }

  const backendDir = path.join(workDir, 'backend');
  fs.mkdirSync(backendDir, { recursive: true });

  const extractScript = [
    'import sys, zipfile',
    'with zipfile.ZipFile(sys.argv[1], "r") as zf:',
    '  zf.extractall(sys.argv[2])',
  ].join('\n');

  const extractRes = await runCommand('python3', ['-c', extractScript, zipPath, backendDir], {
    timeoutMs,
  });

  if (extractRes.code !== 0) {
    return { ok: false, reason: 'Failed to extract backend ZIP archive.' };
  }

  // Always remove any student .env
  const studentEnv = path.join(backendDir, '.env');
  if (fs.existsSync(studentEnv)) {
    fs.unlinkSync(studentEnv);
  }

  return { ok: true, backendDir };
}
