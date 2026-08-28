import type { NextConfig } from "next";
import { PHASE_DEVELOPMENT_SERVER } from "next/constants";

const drupalPublicUrl = readDrupalPublicUrl();

const securityHeaders = [
  {
    key: "Permissions-Policy",
    value: "camera=(), geolocation=(), microphone=()",
  },
  {
    key: "Referrer-Policy",
    value: "strict-origin-when-cross-origin",
  },
  {
    key: "Strict-Transport-Security",
    value: "max-age=31536000; includeSubDomains",
  },
  {
    key: "X-Content-Type-Options",
    value: "nosniff",
  },
] as const;

export default function createNextConfig(phase: string): NextConfig {
  return {
    allowedDevOrigins: ["frontend.nttdata-voting.lndo.site"],
    images: {
      remotePatterns: [
        {
          hostname: drupalPublicUrl.hostname,
          pathname: "/sites/default/files/**",
          port: drupalPublicUrl.port,
          protocol: protocolWithoutColon(drupalPublicUrl),
        },
        {
          hostname: "127.0.0.1",
          pathname: "/media/**",
          port: "4400",
          protocol: "http",
        },
      ],
    },
    poweredByHeader: false,
    reactStrictMode: true,
    distDir: resolveDistributionDirectory(phase),
    async headers() {
      return [
        {
          headers: [...securityHeaders],
          source: "/:path*",
        },
        {
          headers: [
            {
              key: "Content-Security-Policy",
              value: "default-src 'none'; frame-ancestors 'none'",
            },
          ],
          source: "/api/:path*",
        },
      ];
    },
  };
}

function resolveDistributionDirectory(phase: string): string {
  if (process.env.NEXT_DIST_DIR) {
    return process.env.NEXT_DIST_DIR;
  }

  return phase === PHASE_DEVELOPMENT_SERVER ? ".next-dev" : ".next";
}

function readDrupalPublicUrl(): URL {
  const url = new URL(
    process.env.DRUPAL_PUBLIC_URL ?? "https://nttdata-voting.lndo.site",
  );
  if (url.protocol !== "http:" && url.protocol !== "https:") {
    throw new Error("DRUPAL_PUBLIC_URL must use HTTP or HTTPS.");
  }

  return url;
}

function protocolWithoutColon(url: URL): "http" | "https" {
  return url.protocol === "https:" ? "https" : "http";
}
