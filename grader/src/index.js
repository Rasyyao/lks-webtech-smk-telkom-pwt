import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { prepareBackend } from './stages/prepare.js';
import { runBackendBuild } from './stages/backendBuild.js';
import { resetDatabase } from './stages/database.js';
import { runEndpointTests } from './stages/endpointTest.js';
import { sanitizeMessage } from './sanitize.js';

function emitStage(name, status, durationMs = null) {
  const payload = { event: 'stage', name, status };
  if (durationMs !== null) {
    payload.duration_ms = durationMs;
  }
  process.stdout.write(`${JSON.stringify(payload)}\n`);
}

export async function gradeSubmission({
  submissionId = 0,
  backendZip = null,
  moduleDir,
  resultsDir,
  workDir = null,
  dbConfig = {},
  backendPort = 8100,
}) {
  const ownedWorkDir = workDir || fs.mkdtempSync(path.join(os.tmpdir(), 'lks-grade-run-'));
  fs.mkdirSync(resultsDir, { recursive: true });

  const stages = [];
  let items = [];
  let status = 'graded';
  let statusMessage = null;

  try {
    if (!backendZip) {
      stages.push({ name: 'prepare', status: 'skipped', duration_ms: 0 });
      stages.push({ name: 'backend_build', status: 'skipped', duration_ms: 0 });
      stages.push({ name: 'database', status: 'skipped', duration_ms: 0 });
      stages.push({ name: 'endpoint_test', status: 'skipped', duration_ms: 0 });
    } else {
      // Stage 1: prepare
      const t1 = Date.now();
      emitStage('prepare', 'running');
      const prep = await prepareBackend({ zipPath: backendZip, workDir: ownedWorkDir });
      const d1 = Date.now() - t1;

      if (!prep.ok) {
        emitStage('prepare', 'failed', d1);
        stages.push({ name: 'prepare', status: 'failed', duration_ms: d1 });
        status = 'rejected';
        statusMessage = sanitizeMessage(prep.reason);
      } else {
        emitStage('prepare', 'passed', d1);
        stages.push({ name: 'prepare', status: 'passed', duration_ms: d1 });

        // Stage 2: backend_build
        emitStage('backend_build', 'running');
        const buildRes = await runBackendBuild({
          backendDir: prep.backendDir,
          resultsDir,
          dbConfig: { ...dbConfig, backendPort },
        });
        emitStage('backend_build', buildRes.status, buildRes.durationMs);
        stages.push({
          name: 'backend_build',
          status: buildRes.status,
          duration_ms: buildRes.durationMs,
          log: buildRes.log,
        });

        if (buildRes.status === 'passed') {
          // Stage 3: database
          emitStage('database', 'running');
          const dumpPath = path.join(moduleDir, 'public', 'dump.sql');
          const dbRes = await resetDatabase({ dumpPath, dbConfig });
          emitStage('database', dbRes.status, dbRes.durationMs);
          stages.push({ name: 'database', status: dbRes.status, duration_ms: dbRes.durationMs });

          if (dbRes.systemError) {
            status = 'system_error';
            statusMessage = sanitizeMessage(dbRes.message);
          } else {
            // Stage 4: endpoint_test
            emitStage('endpoint_test', 'running');
            const collectionPath = path.join(moduleDir, 'private', 'collection.json');
            const epRes = await runEndpointTests({
              backendDir: prep.backendDir,
              collectionPath,
              resultsDir,
              port: backendPort,
            });
            emitStage('endpoint_test', epRes.status, epRes.durationMs);
            stages.push({
              name: 'endpoint_test',
              status: epRes.status,
              duration_ms: epRes.durationMs,
              log: epRes.log,
            });
            items = epRes.items;
          }
        } else {
          stages.push({ name: 'database', status: 'skipped', duration_ms: 0 });
          stages.push({ name: 'endpoint_test', status: 'skipped', duration_ms: 0 });
        }
      }
    }
  } catch (err) {
    status = 'system_error';
    statusMessage = sanitizeMessage(err.message);
  } finally {
    // Stage 8: finish — always clean up workDir and write result.json
    const t8 = Date.now();
    try {
      fs.rmSync(ownedWorkDir, { recursive: true, force: true });
    } catch {
      // Best-effort cleanup
    }
    const d8 = Date.now() - t8;
    emitStage('finish', 'passed', d8);
    stages.push({ name: 'finish', status: 'passed', duration_ms: d8 });

    const result = {
      submission_id: submissionId,
      status,
      status_message: statusMessage,
      stages,
      items,
      screenshots: [],
    };

    fs.writeFileSync(path.join(resultsDir, 'result.json'), JSON.stringify(result, null, 2), 'utf8');
  }

  return JSON.parse(fs.readFileSync(path.join(resultsDir, 'result.json'), 'utf8'));
}
