/**
 * Shared helpers for /api/image-proxy.
 *
 * Large team hero PNGs (3–6MB) were timing out on Vercel because the route
 * buffered the whole upstream body inside the default ~15s function limit.
 * Streaming successful image responses + a higher maxDuration fixes that.
 */

export const IMAGE_PROXY_MAX_DURATION_SECONDS = 60;
export const UPSTREAM_TIMEOUT_MS = 20000;
export const UPSTREAM_MAX_ATTEMPTS = 2;
export const UPSTREAM_USER_AGENT = "OSE-NextJS/1.0 (+server-render)";
export const RETRYABLE_STATUS = new Set([202, 408, 425, 429, 500, 502, 503, 504, 403]);

export function isUpstreamWafBlock(status, contentType, bytes) {
  if (status === 202) return true;

  const ct = String(contentType).toLowerCase();
  if (ct.includes("text/html")) return true;
  if (ct.includes("image/") || ct.includes("svg")) return false;

  if (bytes?.byteLength >= 1) {
    const start = new TextDecoder().decode(bytes.slice(0, 256)).toLowerCase();
    if (
      start.includes("sgcaptcha") ||
      start.includes("<html") ||
      start.includes("<!doctype html")
    ) {
      return true;
    }
    // SVG/XML also start with '<' — do not treat as captcha HTML
    if (start.includes("<svg") || start.startsWith("<?xml")) return false;
  }

  return false;
}

/**
 * Stream when upstream is clearly a successful image — avoids buffering
 * multi‑MB hero PNGs in the serverless function before bytes reach the CDN.
 */
export function shouldStreamImageResponse(status, contentType) {
  // Only 200 — SiteGround serves sgcaptcha with HTTP 202, which must be buffered.
  if (status !== 200) return false;
  const ct = String(contentType || "").toLowerCase();
  if (!ct || ct.includes("text/html")) return false;
  return ct.includes("image/") || ct.includes("svg");
}

export function buildProxyResponseHeaders(contentType, contentLength) {
  const headers = {
    "Content-Type": contentType,
    // s-maxage lets the CDN/edge cache serve repeat requests without
    // invoking this function or touching the CMS again.
    "Cache-Control": "public, max-age=31536000, s-maxage=31536000, immutable",
  };
  if (contentLength) {
    headers["Content-Length"] = String(contentLength);
  }
  return headers;
}

export function resolveContentType(upstreamContentType, imageUrl) {
  if (upstreamContentType) return upstreamContentType;
  const pathname = new URL(imageUrl).pathname.toLowerCase();
  if (pathname.endsWith(".svg")) return "image/svg+xml";
  if (pathname.endsWith(".png")) return "image/png";
  if (pathname.endsWith(".webp")) return "image/webp";
  if (pathname.endsWith(".gif")) return "image/gif";
  return "image/jpeg";
}

export function getAllowedImageHosts(env = process.env) {
  return [
    "oxfordscienceenterprises-cms.com",
    "ose.clientapproval2.co.uk",
    "clientapproval2.co.uk",
    env.NEXT_PUBLIC_WORDPRESS_ENDPOINT,
    env.NEXT_PUBLIC_WORDPRESS_URL,
  ]
    .filter(Boolean)
    .map((domain) => String(domain).replace(/^https?:\/\//, "").replace(/\/.*$/, ""));
}

export function isAllowedImageHost(hostname, allowedHosts) {
  return allowedHosts.some(
    (host) => hostname === host || hostname.endsWith(`.${host}`)
  );
}
