import crypto from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { runCommand } from '../process.js';

export function generateEphemeralDbName(submissionId = 0, prefix = 'grading_run') {
  const safePrefix = String(prefix || 'grading_run')
    .toLowerCase()
    .replace(/[^a-z0-9_]/g, '_')
    .slice(0, 24);
  const rand = crypto.randomBytes(4).toString('hex');
  return `${safePrefix}_${Number(submissionId) || 0}_${rand}`;
}

function writeDbLog(resultsDir, lines) {
  if (!resultsDir) {
    return null;
  }
  const logName = 'database.log';
  fs.writeFileSync(path.join(resultsDir, logName), lines.join('\n'), 'utf8');
  return logName;
}

const PHP_CREATE_DB_SCRIPT = `
$host = $argv[1];
$port = $argv[2];
$user = $argv[3];
$db = $argv[4];
$pass = getenv('GRADER_MYSQL_PWD') ?: '';
$pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$pdo->exec("DROP DATABASE IF EXISTS \`{$db}\`");
$pdo->exec("CREATE DATABASE \`{$db}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
`;

const PHP_IMPORT_SQL_SCRIPT = `
$host = $argv[1];
$port = $argv[2];
$user = $argv[3];
$db = $argv[4];
$dumpPath = $argv[5];
$pass = getenv('GRADER_MYSQL_PWD') ?: '';

$pdo = new PDO("mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$sql = file_get_contents($dumpPath);
if ($sql === false) {
    fwrite(STDERR, "Could not read dump file\\n");
    exit(1);
}

$sql = preg_replace('/^\\xEF\\xBB\\xBF/', '', $sql);
$len = strlen($sql);
$buffer = '';
$inSingle = false;
$inDouble = false;
$inBacktick = false;
$inLineComment = false;
$inBlockComment = false;
$statements = [];

for ($i = 0; $i < $len; $i++) {
    $ch = $sql[$i];
    $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

    if ($inLineComment) {
        if ($ch === "\\n") {
            $inLineComment = false;
        }
        continue;
    }

    if ($inBlockComment) {
        if ($ch === '*' && $next === '/') {
            $inBlockComment = false;
            $i++;
        }
        continue;
    }

    if (!$inSingle && !$inDouble && !$inBacktick) {
        if ($ch === '-' && $next === '-' && ($i + 2 >= $len || ctype_space($sql[$i + 2]))) {
            $inLineComment = true;
            $i++;
            continue;
        }
        if ($ch === '#') {
            $inLineComment = true;
            continue;
        }
        if ($ch === '/' && $next === '*' && ($i + 2 >= $len || $sql[$i + 2] !== '!')) {
            $inBlockComment = true;
            $i++;
            continue;
        }
    }

    if ($ch === "'" && !$inDouble && !$inBacktick) {
        $escaped = ($i > 0 && $sql[$i - 1] === '\\\\');
        if (!$escaped) {
            $inSingle = !$inSingle;
        }
        $buffer .= $ch;
        continue;
    }

    if ($ch === '"' && !$inSingle && !$inBacktick) {
        $escaped = ($i > 0 && $sql[$i - 1] === '\\\\');
        if (!$escaped) {
            $inDouble = !$inDouble;
        }
        $buffer .= $ch;
        continue;
    }

    if ($ch === '\`' && !$inSingle && !$inDouble) {
        $inBacktick = !$inBacktick;
        $buffer .= $ch;
        continue;
    }

    if ($ch === ';' && !$inSingle && !$inDouble && !$inBacktick) {
        $trimmed = trim($buffer);
        if ($trimmed !== '') {
            $statements[] = $trimmed;
        }
        $buffer = '';
        continue;
    }

    $buffer .= $ch;
}

$tail = trim($buffer);
if ($tail !== '') {
    $statements[] = $tail;
}

foreach ($statements as $stmt) {
    if (preg_match('/^(CREATE\\s+DATABASE|DROP\\s+DATABASE|USE)\\b/i', $stmt)) {
        continue;
    }
    $pdo->exec($stmt);
}
`;

const PHP_DROP_DB_SCRIPT = `
$host = $argv[1];
$port = $argv[2];
$user = $argv[3];
$db = $argv[4];
$pass = getenv('GRADER_MYSQL_PWD') ?: '';
$pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$pdo->exec("DROP DATABASE IF EXISTS \`{$db}\`");
`;

export async function resetDatabase({ dumpPath, dbConfig, resultsDir = null, timeoutMs = 30000 }) {
  const startedAt = Date.now();
  const logLines = [];

  if (!fs.existsSync(dumpPath)) {
    const log = writeDbLog(resultsDir, ['[error] Module database dump file is missing.']);
    return {
      status: 'failed',
      systemError: true,
      durationMs: Date.now() - startedAt,
      message: 'Module database dump file is missing.',
      log,
    };
  }

  if (dbConfig.connection === 'sqlite') {
    const dbFile = dbConfig.database;
    if (fs.existsSync(dbFile)) {
      fs.unlinkSync(dbFile);
    }

    const rawSql = fs.readFileSync(dumpPath, 'utf8');
    const sqliteSql = rawSql
      .replace(/INT\s+UNSIGNED\s+AUTO_INCREMENT\s+PRIMARY\s+KEY/gi, 'INTEGER PRIMARY KEY AUTOINCREMENT')
      .replace(/INT\s+UNSIGNED/gi, 'INTEGER');

    const res = await runCommand(
      'php',
      [
        '-r',
        '$pdo = new PDO("sqlite:" . $argv[1]); $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); $pdo->exec($argv[2]);',
        dbFile,
        sqliteSql,
      ],
      { timeoutMs },
    );

    if (res.code !== 0) {
      const detail = (res.stderr || res.stdout || '').trim();
      const log = writeDbLog(resultsDir, [`[sqlite] database=${dbFile}`, detail]);
      return {
        status: 'failed',
        systemError: true,
        durationMs: Date.now() - startedAt,
        message: detail
          ? `Failed to import database dump into SQLite: ${detail}`
          : 'Failed to import database dump into SQLite test database.',
        log,
      };
    }

    const log = writeDbLog(resultsDir, [`[sqlite] Imported dump cleanly into ${dbFile}`]);
    return { status: 'passed', systemError: false, durationMs: Date.now() - startedAt, log };
  }

  // MySQL mode via PHP PDO (no mysql CLI binary required)
  const dbName = String(dbConfig.database || 'grading_db').replace(/[^a-zA-Z0-9_]/g, '');
  const host = dbConfig.host || '127.0.0.1';
  const port = String(dbConfig.port || '3306');
  const username = dbConfig.username || 'grader';
  const phpEnv = dbConfig.password ? { GRADER_MYSQL_PWD: dbConfig.password } : {};

  logLines.push(`[mysql/pdo] target=${username}@${host}:${port}/${dbName}`);

  const createRes = await runCommand(
    'php',
    ['-r', PHP_CREATE_DB_SCRIPT, host, port, username, dbName],
    { env: phpEnv, timeoutMs },
  );

  if (createRes.code !== 0) {
    const detail = (createRes.stderr || createRes.stdout || '').trim();
    logLines.push(`[error] CREATE DATABASE exited with code ${createRes.code}`);
    if (detail) logLines.push(detail);
    const log = writeDbLog(resultsDir, logLines);

    return {
      status: 'failed',
      systemError: true,
      durationMs: Date.now() - startedAt,
      message: detail
        ? `Failed to create database ${dbName} (${username}@${host}:${port}): ${detail}`
        : `Failed to create database ${dbName} (${username}@${host}:${port}).`,
      log,
    };
  }

  const importRes = await runCommand(
    'php',
    ['-r', PHP_IMPORT_SQL_SCRIPT, host, port, username, dbName, dumpPath],
    { env: phpEnv, timeoutMs },
  );

  if (importRes.code !== 0) {
    const detail = (importRes.stderr || importRes.stdout || '').trim();
    logLines.push(`[error] Import dump exited with code ${importRes.code}`);
    if (detail) logLines.push(detail);
    const log = writeDbLog(resultsDir, logLines);

    return {
      status: 'failed',
      systemError: true,
      durationMs: Date.now() - startedAt,
      message: detail
        ? `Failed to import module dump into ${dbName}: ${detail}`
        : `Failed to import module dump into ${dbName}.`,
      log,
    };
  }

  logLines.push(`[ok] Database ${dbName} created and dump imported cleanly via PDO.`);
  const log = writeDbLog(resultsDir, logLines);

  return { status: 'passed', systemError: false, durationMs: Date.now() - startedAt, log };
}

export async function dropDatabase({ dbConfig, timeoutMs = 15000 }) {
  if (!dbConfig || dbConfig.connection === 'sqlite') {
    return;
  }

  const dbName = String(dbConfig.database || '').replace(/[^a-zA-Z0-9_]/g, '');
  if (!dbName || dbName === 'lks_app' || dbName === 'mysql' || dbName === 'information_schema') {
    return;
  }

  const host = dbConfig.host || '127.0.0.1';
  const port = String(dbConfig.port || '3306');
  const username = dbConfig.username || 'grader';
  const phpEnv = dbConfig.password ? { GRADER_MYSQL_PWD: dbConfig.password } : {};

  await runCommand(
    'php',
    ['-r', PHP_DROP_DB_SCRIPT, host, port, username, dbName],
    { env: phpEnv, timeoutMs },
  );
}
