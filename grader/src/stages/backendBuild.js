import fs from 'node:fs';
import path from 'node:path';
import { runCommand } from '../process.js';

export function buildGraderEnvContent(dbConfig) {
  const lines = [
    'APP_ENV=production',
    'APP_DEBUG=false',
    `APP_KEY=${dbConfig.appKey || 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA='}`,
    `APP_URL=http://127.0.0.1:${dbConfig.backendPort || 8100}`,
    `DB_CONNECTION=${dbConfig.connection || 'mysql'}`,
    `DB_HOST=${dbConfig.host || '127.0.0.1'}`,
    `DB_PORT=${dbConfig.port || '3306'}`,
    `DB_DATABASE=${dbConfig.database || 'grading_db'}`,
    `DB_USERNAME=${dbConfig.username || 'grader'}`,
    `DB_PASSWORD=${dbConfig.password || ''}`,
    'SESSION_DRIVER=file',
    'CACHE_STORE=file',
    'QUEUE_CONNECTION=sync',
    'MAIL_MAILER=log',
  ];

  return `${lines.join('\n')}\n`;
}

export async function runBackendBuild({ backendDir, resultsDir, dbConfig, timeoutMs = 300000 }) {
  fs.writeFileSync(path.join(backendDir, '.env'), buildGraderEnvContent(dbConfig), 'utf8');

  const res = await runCommand(
    'composer',
    ['install', '--no-interaction', '--no-progress', '--prefer-dist'],
    {
      cwd: backendDir,
      timeoutMs,
    },
  );

  const logName = 'backend_build.log';
  const logContent = [res.stdout, res.stderr].filter(Boolean).join('\n').trim();
  fs.writeFileSync(path.join(resultsDir, logName), logContent, 'utf8');

  if (res.timedOut) {
    return {
      status: 'failed',
      durationMs: res.durationMs,
      log: logName,
      error: 'composer install timed out.',
    };
  }

  if (res.code !== 0) {
    return {
      status: 'failed',
      durationMs: res.durationMs,
      log: logName,
      error: 'composer install failed.',
    };
  }

  return {
    status: 'passed',
    durationMs: res.durationMs,
    log: logName,
  };
}
