import { execFileSync, spawn } from 'node:child_process'
import { existsSync, writeFileSync } from 'node:fs'
import path from 'node:path'
import { fileURLToPath } from 'node:url'

const currentDir = path.dirname(fileURLToPath(import.meta.url))
const backendDir = path.resolve(currentDir, '../../backend')
const dbPath = path.join(backendDir, 'database', 'e2e.sqlite')

if (!existsSync(dbPath)) {
  writeFileSync(dbPath, '')
}

const env = {
  ...process.env,
  APP_ENV: 'testing',
  APP_DEBUG: 'true',
  APP_URL: 'http://127.0.0.1:8000',
  FRONTEND_URL: 'http://localhost:5173,http://127.0.0.1:5173',
  DB_CONNECTION: 'sqlite',
  DB_DATABASE: dbPath,
  CACHE_STORE: 'array',
  QUEUE_CONNECTION: 'sync',
  SESSION_DRIVER: 'array',
  FOOTBALL_DATA_MODE: 'mock',
}

execFileSync('php', ['artisan', 'migrate:fresh', '--seed', '--force'], {
  cwd: backendDir,
  env,
  stdio: 'inherit',
})

execFileSync(
  'php',
  ['artisan', 'passport:client', '--personal', '--name=E2E SPA Client', '--provider=users', '--no-interaction'],
  {
    cwd: backendDir,
    env,
    stdio: 'inherit',
  },
)

const server = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', '--port=8000'], {
  cwd: backendDir,
  env,
  stdio: 'inherit',
})

const shutdown = () => {
  server.kill('SIGTERM')
  process.exit(0)
}

process.on('SIGINT', shutdown)
process.on('SIGTERM', shutdown)
server.on('exit', (code) => process.exit(code ?? 0))
