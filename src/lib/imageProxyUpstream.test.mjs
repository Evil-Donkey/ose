import assert from "node:assert/strict";
import { describe, it } from "node:test";
import {
  IMAGE_PROXY_MAX_DURATION_SECONDS,
  UPSTREAM_TIMEOUT_MS,
  UPSTREAM_MAX_ATTEMPTS,
  shouldStreamImageResponse,
  buildProxyResponseHeaders,
  isUpstreamWafBlock,
} from "./imageProxyUpstream.js";

describe("imageProxyUpstream config", () => {
  it("keeps upstream work under the Vercel maxDuration budget", () => {
    assert.ok(IMAGE_PROXY_MAX_DURATION_SECONDS >= 60);
    // Worst case: attempts * timeout must fit inside maxDuration with headroom.
    const worstCaseMs = UPSTREAM_MAX_ATTEMPTS * UPSTREAM_TIMEOUT_MS;
    assert.ok(
      worstCaseMs < IMAGE_PROXY_MAX_DURATION_SECONDS * 1000,
      `expected ${worstCaseMs}ms < ${IMAGE_PROXY_MAX_DURATION_SECONDS}s`
    );
  });
});

describe("shouldStreamImageResponse", () => {
  it("streams successful image responses so large heroes are not fully buffered", () => {
    assert.equal(shouldStreamImageResponse(200, "image/png"), true);
    assert.equal(shouldStreamImageResponse(200, "image/jpeg"), true);
    assert.equal(shouldStreamImageResponse(200, "image/svg+xml"), true);
  });

  it("does not stream HTML or failed responses (need WAF / error inspection)", () => {
    assert.equal(shouldStreamImageResponse(200, "text/html"), false);
    assert.equal(shouldStreamImageResponse(202, "image/png"), false);
    assert.equal(shouldStreamImageResponse(403, "image/png"), false);
    assert.equal(shouldStreamImageResponse(200, ""), false);
  });
});

describe("buildProxyResponseHeaders", () => {
  it("sets long-lived CDN cache headers and forwards content-length when present", () => {
    const headers = buildProxyResponseHeaders("image/png", "3202172");
    assert.equal(headers["Content-Type"], "image/png");
    assert.match(headers["Cache-Control"], /s-maxage=31536000/);
    assert.equal(headers["Content-Length"], "3202172");
  });

  it("omits content-length when upstream did not send one", () => {
    const headers = buildProxyResponseHeaders("image/jpeg", null);
    assert.equal(headers["Content-Type"], "image/jpeg");
    assert.equal(headers["Content-Length"], undefined);
  });
});

describe("isUpstreamWafBlock", () => {
  it("detects SiteGround captcha HTML", () => {
    const bytes = new TextEncoder().encode("<html>sgcaptcha challenge</html>");
    assert.equal(isUpstreamWafBlock(200, "text/html", bytes), true);
  });

  it("does not treat real images as WAF blocks", () => {
    const bytes = new Uint8Array([0x89, 0x50, 0x4e, 0x47]);
    assert.equal(isUpstreamWafBlock(200, "image/png", bytes), false);
  });
});
