import fs from 'node:fs';
import { runCommand } from '../process.js';

export async function resetDatabase({ dumpPath, dbConfig, timeoutMs = 30000 }) {
  const startedAt = Date.now();

  if (!fs.existsSync(dumpPath)) {
    return {
      status: 'failed',
      systemError: true,
      durationMs: Date.now() - startedAt,
      message: 'Module database dump file is missing.',
    };
  }

  if (dbConfig.connection === 'sqlite') {
    const dbFile = dbConfig.database;
    if (fs.existsSync(dbFile)) {
      fs.unlinkSync(dbFile);
    }

    // Translate MySQL AUTO_INCREMENT / UNSIGNED syntax for local SQLite test runs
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
      return {
        status: 'failed',
        systemError: true,
        durationMs: Date.now() - startedAt,
        message: 'Failed to import database dump into SQLite test database.',
      };
    }

    return { status: 'passed', systemError: false, durationMs: Date.now() - startedAt };
  }

  // MySQL mode (production)
  const dbName = dbConfig.database || 'grading_db';
  const mysqlArgs = [
    '-h',
    dbConfig.host || '127.0.0.1',
    '-P',
    String(dbConfig.port || '3306'),
    '-u',
    dbConfig.username || 'grader',
  ];
  const mysqlEnv = dbConfig.password ? { MYSQL_PWD: dbConfig.password } : {};

  const resetRes = await runCommand(
    'mysql',
    [...mysqlArgs, '-e', `DROP DATABASE IF EXISTS \`${dbName}\`; CREATE DATABASE \`${dbName}\`;`],
    { env: mysqlEnv, timeoutMs },
  );

  if (resetRes.code !== 0) {
    return {
      status: 'failed',
      systemError: true,
      durationMs: Date.now() - startedAt,
      message: 'Failed to recreate grading_db.',
    };
  }

  const importRes = await runCommand(
    'mysql',
    [...mysqlArgs, dbName, '-e', `SOURCE ${dumpPath}`],
    { env: mysqlEnv, timeoutMs },
  );

  if (importRes.code !== 0) {
    return {
      status: 'failed',
      systemError: true,
      durationMs: Date.now() - startedAt,
      message: 'Failed to import module dump into grading_db.',
    };
  }

  return { status: 'passed', systemError: false, durationMs: Date.now() - startedAt };
}
