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

export function isIgnoredMacMetadata(normalizedName) {
  const segments = normalizedName.split('/');
  return segments.includes('__MACOSX') || path.posix.basename(normalizedName) === '.DS_Store';
}

export function detectWrapperPrefix(entries, anchorFile) {
  const cleanFiles = [];
  for (const entry of entries) {
    const raw = entry.name.replace(/\\/g, '/');
    if (raw.endsWith('/')) {
      continue;
    }
    const normalized = raw.replace(/^\/+|\/+$/g, '');
    if (!normalized || isIgnoredMacMetadata(normalized)) {
      continue;
    }
    cleanFiles.push(normalized);
  }

  // Already at ZIP root
  if (cleanFiles.includes(anchorFile)) {
    return '';
  }

  // Check if every non-ignored file lives under a single top-level wrapper folder
  const topFolders = new Set();
  for (const name of cleanFiles) {
    const slashIdx = name.indexOf('/');
    if (slashIdx === -1) {
      return '';
    }
    topFolders.add(name.slice(0, slashIdx));
    if (topFolders.size > 1) {
      return '';
    }
  }

  if (topFolders.size === 1) {
    const prefix = `${[...topFolders][0]}/`;
    if (cleanFiles.includes(`${prefix}${anchorFile}`)) {
      return prefix;
    }
  }

  return '';
}

export async function extractZipSafe({ zipPath, destDir, wrapperPrefix = '', timeoutMs = 30000 }) {
  const extractScript = [
    'import os, shutil, sys, zipfile',
    'zip_path, dest_dir, prefix = sys.argv[1], sys.argv[2], sys.argv[3]',
    'with zipfile.ZipFile(zip_path, "r") as zf:',
    '  for info in zf.infolist():',
    '    raw = info.filename.replace("\\\\", "/")',
    '    parts = [p for p in raw.strip("/").split("/") if p]',
    '    if not parts or "__MACOSX" in parts or parts[-1] == ".DS_Store":',
    '      continue',
    '    rel = raw.lstrip("/")',
    '    if prefix:',
    '      if not rel.startswith(prefix):',
    '        continue',
    '      rel = rel[len(prefix):]',
    '    rel = rel.lstrip("/")',
    '    if not rel:',
    '      continue',
    '    target = os.path.normpath(os.path.join(dest_dir, rel))',
    '    if not target.startswith(os.path.abspath(dest_dir) + os.sep) and target != os.path.abspath(dest_dir):',
    '      raise RuntimeError("Unsafe extraction path")',
    '    if raw.endswith("/"):',
    '      os.makedirs(target, exist_ok=True)',
    '    else:',
    '      os.makedirs(os.path.dirname(target), exist_ok=True)',
    '      with zf.open(info, "r") as src, open(target, "wb") as dst:',
    '        shutil.copyfileobj(src, dst)',
  ].join('\n');

  return runCommand('python3', ['-c', extractScript, zipPath, destDir, wrapperPrefix], {
    timeoutMs,
  });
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

  const wrapperPrefix = detectWrapperPrefix(entries, 'composer.json');

  let totalSize = 0;
  const names = new Set();

  for (const entry of entries) {
    if (isUnsafePath(entry.name)) {
      return { ok: false, reason: `Unsafe path in ZIP archive: ${entry.name}` };
    }
    const normalized = entry.name.replace(/\\/g, '/').replace(/^\/+|\/+$/g, '');
    if (!normalized || isIgnoredMacMetadata(normalized)) {
      continue;
    }
    if (entry.symlink) {
      return { ok: false, reason: `ZIP archive must not contain symlinks: ${entry.name}` };
    }
    totalSize += Number(entry.size || 0);
    if (totalSize > 200 * 1024 * 1024) {
      return { ok: false, reason: 'ZIP archive exceeds maximum uncompressed size (200 MB).' };
    }

    const unwrapped = wrapperPrefix && normalized.startsWith(wrapperPrefix)
      ? normalized.slice(wrapperPrefix.length)
      : normalized;

    if (unwrapped) {
      names.add(unwrapped);
    }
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

  const extractRes = await extractZipSafe({
    zipPath,
    destDir: backendDir,
    wrapperPrefix,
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
