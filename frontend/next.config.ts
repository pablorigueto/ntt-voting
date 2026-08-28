import type { NextConfig } from "next";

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

const nextConfig: NextConfig = {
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
  distDir: process.env.NEXT_DIST_DIR ?? ".next",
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

export default nextConfig;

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
