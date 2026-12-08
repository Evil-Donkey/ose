import { NextResponse } from "next/server";
import {
  IMAGE_PROXY_MAX_DURATION_SECONDS,
  UPSTREAM_TIMEOUT_MS,
  UPSTREAM_MAX_ATTEMPTS,
  UPSTREAM_USER_AGENT,
  RETRYABLE_STATUS,
  isUpstreamWafBlock,
  shouldStreamImageResponse,
  buildProxyResponseHeaders,
  resolveContentType,
  getAllowedImageHosts,
  isAllowedImageHost,
} from "@/lib/imageProxyUpstream";

// Large CMS hero PNGs need longer than Vercel's default ~15s when the
// upstream is cold / slow. Keep this above attempts × UPSTREAM_TIMEOUT_MS.
export const maxDuration = IMAGE_PROXY_MAX_DURATION_SECONDS;

function sleep(ms) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

async function fetchWithTimeout(url, init, timeoutMs) {
  const controller = new AbortController();
  const timeoutId = setTimeout(() => controller.abort(), timeoutMs);
  try {
    return await fetch(url, { ...init, signal: controller.signal });
  } finally {
    clearTimeout(timeoutId);
  }
}

/**
 * Image Proxy API Route
 *
 * Proxies WordPress images through Next.js server to avoid CORS issues
 * when accessing from VPNs or different network environments.
 *
 * Usage: /api/image-proxy?url=https://oxfordscienceenterprises-cms.com/wp-content/...
 *
 * Successful image responses are streamed (not fully buffered) so multi‑MB
 * team heroes can finish within the function time limit and be CDN-cached.
 */
export async function GET(req) {
  const { searchParams } = req.nextUrl;
  const imageUrl = searchParams.get("url");

  if (!imageUrl) {
    return NextResponse.json(
      { error: "Missing url parameter" },
      { status: 400 }
    );
  }

  const allowedHosts = getAllowedImageHosts();

  let parsedUrl;
  try {
    parsedUrl = new URL(imageUrl);
  } catch {
    return NextResponse.json({ error: "Invalid url parameter" }, { status: 400 });
  }

  if (!isAllowedImageHost(parsedUrl.hostname, allowedHosts)) {
    return NextResponse.json(
      { error: "Invalid image URL domain" },
      { status: 403 }
    );
  }

  const init = {
    headers: {
      "User-Agent": UPSTREAM_USER_AGENT,
    },
  };

  let lastError = null;

  for (let attempt = 1; attempt <= UPSTREAM_MAX_ATTEMPTS; attempt++) {
    try {
      const response = await fetchWithTimeout(imageUrl, init, UPSTREAM_TIMEOUT_MS);
      const upstreamContentType = response.headers.get("content-type") || "";

      // Fast path: stream real images without buffering the whole body.
      if (shouldStreamImageResponse(response.status, upstreamContentType)) {
        const contentType = resolveContentType(upstreamContentType, imageUrl);
        return new NextResponse(response.body, {
          status: 200,
          headers: buildProxyResponseHeaders(
            contentType,
            response.headers.get("content-length")
          ),
        });
      }

      const imageBuffer = await response.arrayBuffer();
      const bytes = new Uint8Array(imageBuffer);

      if (
        !response.ok ||
        isUpstreamWafBlock(response.status, upstreamContentType, bytes)
      ) {
        if (RETRYABLE_STATUS.has(response.status) && attempt < UPSTREAM_MAX_ATTEMPTS) {
          await sleep(500 * attempt);
          continue;
        }
        const wafBlock = isUpstreamWafBlock(response.status, upstreamContentType, bytes);
        return NextResponse.json(
          {
            error: wafBlock
              ? "CMS WAF blocked image fetch (SiteGround captcha)"
              : `Failed to fetch image: ${response.statusText}`,
          },
          { status: wafBlock ? 502 : response.status }
        );
      }

      const contentType = resolveContentType(upstreamContentType, imageUrl);

      return new NextResponse(imageBuffer, {
        status: 200,
        headers: buildProxyResponseHeaders(
          contentType,
          imageBuffer.byteLength.toString()
        ),
      });
    } catch (error) {
      lastError = error;
      if (attempt < UPSTREAM_MAX_ATTEMPTS) {
        await sleep(300 * attempt);
        continue;
      }
    }
  }

  console.error("Image Proxy Error:", lastError);
  const isAbort = lastError?.name === "AbortError";
  return NextResponse.json(
    { error: isAbort ? "Image proxy timed out" : "Failed to proxy image" },
    { status: 502 }
  );
}
