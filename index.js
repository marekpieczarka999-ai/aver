
const IP_TTL = 60 * 60 * 24 * 365;

function respond(data, request) {
  return new Response(JSON.stringify(data), {
    headers: {
      "Content-Type": "application/json; charset=utf-8",
      "Cache-Control": "no-store",
      "Access-Control-Allow-Origin":
        request.headers.get("Origin") || "*",
      "Access-Control-Allow-Methods": "GET, OPTIONS",
      "Access-Control-Allow-Headers": "Content-Type",
      "Vary": "Origin"
    }
  });
}

async function hashIP(ip) {
  const data = new TextEncoder().encode(ip);
  const hash = await crypto.subtle.digest("SHA-256", data);

  return Array.from(new Uint8Array(hash))
    .map(x => x.toString(16).padStart(2, "0"))
    .join("");
}

export default {
  async fetch(request, env) {
    if (request.method === "OPTIONS") {
      return new Response(null, {
        headers: {
          "Access-Control-Allow-Origin":
            request.headers.get("Origin") || "*",
          "Access-Control-Allow-Methods": "GET, OPTIONS",
          "Access-Control-Allow-Headers": "Content-Type"
        }
      });
    }

    if (request.method !== "GET") {
      return respond({ error: "Method not allowed" }, request);
    }

    if (!env.DB) {
      return respond({ error: "Missing DB binding" }, request);
    }

    const ip = request.headers.get("CF-Connecting-IP");

    if (!ip) {
      return respond({ error: "IP unavailable" }, request);
    }

    const cf = request.cf || {};
    const country = cf.country || "XX";
    const city = cf.city || "Unknown";
    const region = cf.region || "Unknown";
    const userAgent = request.headers.get("User-Agent") || "Unknown";

    try {
      const ipHash = await hashIP(ip);
      const now = new Date();
      const date = now.toISOString();

      const expirationDate = new Date(
        now.getTime() - IP_TTL * 1000
      ).toISOString();

      const results = await env.DB.batch([
        env.DB.prepare(`
          DELETE FROM visitors WHERE date <= ?
        `).bind(expirationDate),

        env.DB.prepare(`
          INSERT INTO visitors (
            ip_hash, ip, date, country, city, region, userAgent
          )
          VALUES (?, ?, ?, ?, ?, ?, ?)
          ON CONFLICT(ip_hash) DO NOTHING
        `).bind(
          ipHash, ip, date, country, city, region, userAgent
        ),

        env.DB.prepare(`
          UPDATE counter
          SET views = views + changes()
          WHERE id = 1
        `),

        env.DB.prepare(`
          SELECT views FROM counter WHERE id = 1
        `)
      ]);

      const counted = results[1].meta.changes > 0;
      const viewsResult = results[3].results;

      if (!viewsResult || !viewsResult.length) {
        return respond({ error: "Counter not initialized" }, request);
      }

      return respond({
        views: viewsResult[0].views,
        counted
      }, request);

    } catch (error) {
      return respond({
        error: "Database error"
      }, request);
    }
  }
};
