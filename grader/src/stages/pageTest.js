import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { runCommand, startServer, waitForPort } from '../process.js';
import { sanitizeMessage } from '../sanitize.js';
import { buildGraderEnvContent, runBackendBuild } from './backendBuild.js';
import { resetDatabase } from './database.js';
import { prepareBackend } from './prepare.js';

const GRADER_ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..', '..');

export async function resolvePlaywrightRunner() {
  const localBin = path.join(GRADER_ROOT, 'node_modules', '.bin', 'playwright');
  const nodeModulesDir = path.join(GRADER_ROOT, 'node_modules');

  if (fs.existsSync(localBin)) {
    const check = await runCommand(localBin, ['--version'], { cwd: GRADER_ROOT, timeoutMs: 5000 });
    if (check.code === 0) {
      return {
        command: localBin,
        prefixArgs: [],
        nodeModulesDir,
      };
    }
  }

  const npxCheck = await runCommand('npx', ['--no-install', 'playwright', '--version'], { timeoutMs: 5000 });
  if (npxCheck.code === 0) {
    return {
      command: 'npx',
      prefixArgs: ['--no-install', 'playwright'],
      nodeModulesDir: fs.existsSync(nodeModulesDir) ? nodeModulesDir : null,
    };
  }

  return null;
}

/**
 * Prepare an isolated Playwright run workspace with a symlink to grader/node_modules
 * so ESM imports (`import { test, expect } from '@playwright/test'`) resolve cleanly
 * regardless of where GRADER_DATA_DIR lives, and configure `baseURL` to the built SPA.
 */
export function preparePlaywrightWorkspace({ workDir, specPath, stageTag, nodeModulesDir, frontendPort }) {
  const baseRoot = workDir || fs.mkdtempSync(path.join(os.tmpdir(), 'lks-pw-'));
  const pwDir = path.join(baseRoot, `pw-${stageTag}`);
  fs.mkdirSync(pwDir, { recursive: true });

  const targetNodeModules = path.join(pwDir, 'node_modules');
  if (nodeModulesDir && fs.existsSync(nodeModulesDir) && !fs.existsSync(targetNodeModules)) {
    fs.symlinkSync(nodeModulesDir, targetNodeModules, 'dir');
  }

  const localSpecPath = path.join(pwDir, 'module.spec.ts');
  fs.copyFileSync(specPath, localSpecPath);

  const configPath = path.join(pwDir, 'playwright.config.mjs');
  const configBody = [
    'export default {',
    "  testDir: '.',",
    "  outputDir: './test-results',",
    '  workers: 1,',
    '  timeout: 30000,',
    '  use: {',
    `    baseURL: process.env.BASE_URL || 'http://127.0.0.1:${frontendPort}',`,
    '    headless: true,',
    '  },',
    "  reporter: [['json']],",
    '};',
    '',
  ].join('\n');
  fs.writeFileSync(configPath, configBody, 'utf8');

  return {
    pwDir,
    specFile: 'module.spec.ts',
    configFile: 'playwright.config.mjs',
    cleanup: () => {
      if (!workDir) {
        try {
          fs.rmSync(baseRoot, { recursive: true, force: true });
        } catch {
          // Ignore cleanup errors
        }
      }
    },
  };
}

export function formatPlaywrightLog(items, report, rawStdout, rawStderr) {
  const lines = [];
  const passedCount = items.filter((item) => item.checks.every((c) => c.passed)).length;
  const failedItems = items.filter((item) => item.checks.some((c) => !c.passed));

  lines.push(`Summary: ${passedCount}/${items.length} Playwright tests passed, ${failedItems.length} failed`);

  for (const item of failedItems) {
    for (const check of item.checks) {
      if (!check.passed) {
        lines.push(`  FAIL [${item.code}] ${check.name}: ${check.message || 'Test failed'}`);
      }
    }
  }

  const topErrors = Array.isArray(report?.errors) ? report.errors : [];
  if (topErrors.length > 0) {
    lines.push('');
    lines.push('Playwright errors:');
    for (const err of topErrors) {
      lines.push(`  - ${err.message || JSON.stringify(err)}`);
    }
  }

  if (items.length === 0 && topErrors.length === 0) {
    const raw = [rawStdout, rawStderr].filter(Boolean).join('\n').trim();
    if (raw) {
      lines.push('');
      lines.push(raw);
    }
  } else if (rawStderr && rawStderr.trim()) {
    lines.push('');
    lines.push('stderr:');
    lines.push(rawStderr.trim());
  }

  return lines.join('\n');
}

export function parsePlaywrightJsonReport(report) {
  const items = [];

  function walkSuite(suite) {
    for (const spec of suite.specs || []) {
      const match = String(spec.title || '').match(/^\[([FC]\d+)\]/i);
      if (!match) {
        continue;
      }
      const code = match[1].toUpperCase();
      const firstTest = (spec.tests || [])[0];
      const firstResult = (firstTest?.results || [])[0];
      const passed = Boolean(spec.ok) || firstResult?.status === 'passed';
      const errorMsg = firstResult?.error?.message || firstResult?.errors?.[0]?.message || null;

      items.push({
        code,
        checks: [
          {
            name: String(spec.title).replace(/^\[[FC]\d+\]\s*/i, ''),
            passed,
            message: passed ? null : sanitizeMessage(errorMsg || 'Test failed'),
          },
        ],
      });
    }

    for (const child of suite.suites || []) {
      walkSuite(child);
    }
  }

  for (const suite of report?.suites || []) {
    walkSuite(suite);
  }

  return items;
}

export async function runPageTests({
  moduleDir,
  resultsDir,
  workDir = null,
  dbConfig,
  backendPort = 8100,
  frontendPort = 8200,
  timeoutMs = 180000,
}) {
  const startedAt = Date.now();
  const logName = 'page_test.log';
  const refBackendDirPath = path.join(moduleDir, 'private', 'reference-backend');
  const refBackendZipPath = path.join(moduleDir, 'private', 'reference-backend.zip');
  const specPath = path.join(moduleDir, 'private', 'module.spec.ts');
  const dumpPath = path.join(moduleDir, 'public', 'dump.sql');

  if (!fs.existsSync(specPath)) {
    fs.writeFileSync(path.join(resultsDir, logName), 'No Playwright spec uploaded for this module; page tests skipped.', 'utf8');
    return {
      status: 'skipped',
      durationMs: Date.now() - startedAt,
      log: logName,
      items: [],
      screenshots: [],
    };
  }

  if (!fs.existsSync(refBackendDirPath) && !fs.existsSync(refBackendZipPath)) {
    fs.writeFileSync(path.join(resultsDir, logName), 'No reference backend uploaded for this module; page tests skipped.', 'utf8');
    return {
      status: 'skipped',
      durationMs: Date.now() - startedAt,
      log: logName,
      items: [],
      screenshots: [],
    };
  }

  const pwRunner = await resolvePlaywrightRunner();
  if (!pwRunner) {
    fs.writeFileSync(
      path.join(resultsDir, logName),
      'Playwright not installed locally; page tests skipped.\nInstall once with: cd grader && npm install @playwright/test && npx playwright install chromium',
      'utf8',
    );
    return {
      status: 'skipped',
      systemError: false,
      durationMs: Date.now() - startedAt,
      log: logName,
      items: [],
      screenshots: [],
    };
  }

  let refBackendDir = refBackendDirPath;
  let extractedRefBackend = false;

  if (!fs.existsSync(refBackendDir) && fs.existsSync(refBackendZipPath)) {
    const extractRoot = workDir
      ? path.join(workDir, 'ref-backend-work')
      : path.join(resultsDir, '_ref-backend-work');
    fs.mkdirSync(extractRoot, { recursive: true });

    const prep = await prepareBackend({ zipPath: refBackendZipPath, workDir: extractRoot });
    if (!prep.ok) {
      fs.writeFileSync(path.join(resultsDir, logName), `Reference backend ZIP invalid: ${prep.reason}`, 'utf8');
      return {
        status: 'failed',
        systemError: true,
        durationMs: Date.now() - startedAt,
        log: logName,
        items: [],
        screenshots: [],
        message: `Reference backend ZIP invalid: ${prep.reason}`,
      };
    }

    const buildRes = await runBackendBuild({
      backendDir: prep.backendDir,
      resultsDir: extractRoot,
      dbConfig: { ...dbConfig, backendPort },
    });

    if (buildRes.status !== 'passed') {
      fs.writeFileSync(path.join(resultsDir, logName), 'Reference backend failed to build for page_test.', 'utf8');
      return {
        status: 'failed',
        systemError: true,
        durationMs: Date.now() - startedAt,
        log: logName,
        items: [],
        screenshots: [],
        message: 'Reference backend failed to build for page_test.',
      };
    }

    refBackendDir = prep.backendDir;
    extractedRefBackend = true;
  }

  const dbRes = await resetDatabase({ dumpPath, dbConfig, workDir });
  if (dbRes.systemError) {
    return {
      status: 'failed',
      systemError: true,
      durationMs: Date.now() - startedAt,
      log: null,
      items: [],
      screenshots: [],
      message: dbRes.message,
    };
  }

  const envBackup = path.join(refBackendDir, '.env');
  const hadEnv = fs.existsSync(envBackup);
  const originalEnv = hadEnv ? fs.readFileSync(envBackup, 'utf8') : null;
  fs.writeFileSync(envBackup, buildGraderEnvContent({ ...dbConfig, backendPort }), 'utf8');

  const refServer = startServer('php', ['-S', `127.0.0.1:${backendPort}`, '-t', 'public'], {
    cwd: refBackendDir,
  });

  const pwWorkspace = preparePlaywrightWorkspace({
    workDir,
    specPath,
    stageTag: 'page',
    nodeModulesDir: pwRunner.nodeModulesDir,
    frontendPort,
  });

  try {
    const ready = await waitForPort('127.0.0.1', backendPort, 15000);
    if (!ready) {
      return {
        status: 'failed',
        systemError: true,
        durationMs: Date.now() - startedAt,
        log: null,
        items: [],
        screenshots: [],
        message: 'Reference backend failed to start.',
      };
    }

    const pwRes = await runCommand(
      pwRunner.command,
      [
        ...pwRunner.prefixArgs,
        'test',
        pwWorkspace.specFile,
        '--config',
        pwWorkspace.configFile,
        '--workers=1',
        '--grep-invert',
        '@connection',
      ],
      {
        cwd: pwWorkspace.pwDir,
        env: {
          BASE_URL: `http://127.0.0.1:${frontendPort}`,
          PLAYWRIGHT_BASE_URL: `http://127.0.0.1:${frontendPort}`,
          ...(process.env.PLAYWRIGHT_BROWSERS_PATH ? { PLAYWRIGHT_BROWSERS_PATH: process.env.PLAYWRIGHT_BROWSERS_PATH } : {}),
        },
        timeoutMs,
      },
    );

    let parsed = null;
    let items = [];

    try {
      parsed = JSON.parse(pwRes.stdout);
      items = parsePlaywrightJsonReport(parsed);
    } catch {
      items = [];
    }

    fs.writeFileSync(
      path.join(resultsDir, logName),
      formatPlaywrightLog(items, parsed, pwRes.stdout, pwRes.stderr),
      'utf8',
    );

    const allPassed = items.length > 0 && items.every((i) => i.checks.every((c) => c.passed));

    return {
      status: items.length === 0 ? 'failed' : (allPassed ? 'passed' : 'failed'),
      systemError: false,
      durationMs: Date.now() - startedAt,
      log: logName,
      items,
      screenshots: [],
    };
  } finally {
    refServer.stop();
    pwWorkspace.cleanup();
    if (!extractedRefBackend) {
      if (hadEnv && originalEnv !== null) {
        fs.writeFileSync(envBackup, originalEnv, 'utf8');
      } else if (fs.existsSync(envBackup)) {
        fs.unlinkSync(envBackup);
      }
    }
  }
}
