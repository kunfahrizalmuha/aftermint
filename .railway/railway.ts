// Aftermint on Railway, as infrastructure as code. This file replaces railway.json, which Railway stops reading.
//
// Preview, then apply (the CLI evaluates this file with Node and the "railway" package in .railway/package.json):
//   npm install --prefix .railway
//   RAILWAY_TOKEN=<project token> railway config plan
//   RAILWAY_TOKEN=<project token> railway config apply
//
// This file owns the service's variables. preserve() keeps the value already set on Railway, so no secret is ever
// written here. A variable added on Railway later (for example a keyed SOLANA_RPC_URL or SOLANA_RPC_FALLBACKS) must
// be added below as preserve() before the next apply, or the apply removes it. Always read the plan first.
import { defineRailway, preserve, project, service, volume } from "railway/iac";

export default defineRailway(() => {
  // The census database, cache and logs. 500 MB; the collector pauses itself at 480 MB (deploy/railway/start.sh).
  const aftermintVolume = volume("aftermint-volume", { alerts: { usage: { "100": {}, "80": {}, "95": {} } }, allowOnlineResize: true, region: "iad", sizeMB: 500 });

  // One container: Apache with the site, the Telegram bot loop and the 15-minute census collector (deploy/railway/start.sh).
  const aftermint = service("aftermint", {
    // Build from the Dockerfile at the root (php:8.3-apache), not with Railway's automatic builder.
    build: { builder: "DOCKERFILE", dockerfilePath: "Dockerfile" },
    // A deploy counts as healthy once Apache serves robots.txt; the first boot may unpack the census seed first.
    healthcheck: "/robots.txt",
    healthcheckTimeout: 300,
    // The bot and the collector run inside this container, so it is restarted whatever the reason it stopped.
    deploy: { restartPolicyType: "ALWAYS" },
    replicas: { "iad": 1 },
    volumeMounts: { "/app/data": aftermintVolume },
    env: { AGENT_DAILY_LLM_CALLS: preserve(), AGENT_MODE: preserve(), ANTHROPIC_MODEL: preserve(), APP_URL: preserve(), COINGECKO_API_KEY: preserve(), COINGECKO_PLAN: preserve(), CRON_SECRET: preserve(), PORT: preserve(), SOLANA_RPC_URL: preserve(), TELEGRAM_BOT_NAME: preserve(), TELEGRAM_BOT_TOKEN: preserve(), WEB_DAILY_CALLS: preserve() },
  });

  return project("aftermint", {
    resources: [aftermint, aftermintVolume],
  });
});
