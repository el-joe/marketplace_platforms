import type { NextConfig } from "next";
import createNextIntlPlugin from "next-intl/plugin";

const nextConfig: NextConfig = {
  /* config options here */
  allowedDevOrigins: ["127.0.0.1", "localhost", "noon.codefanz.com"],
  images: {
    // Backend uploads are stored as AVIF; serve AVIF to browsers that accept it, WebP otherwise.
    formats: ["image/avif", "image/webp"],
    // Local dev only: backend media lives on a private-IP host (admin.noon.loc), which Next 16's
    // optimizer refuses by default. Production keeps the default (local IPs blocked).
    dangerouslyAllowLocalIP: process.env.NODE_ENV === "development",
    remotePatterns: [
      {
        protocol: "https",
        hostname: "f.nooncdn.com",
      },
      {
        protocol: "https",
        hostname: "a.nooncdn.com",
      },
      {
        protocol: "https",
        hostname: "opensooqui2.os-cdn.com",
      },
      {
        protocol: "https",
        hostname: "eg.opensooq.com",
      },
      {
        protocol: "https",
        hostname: "opensooq-images.os-cdn.com",
      },
      {
        protocol: "https",
        hostname: "noon.codefanz.com",
      },
      {
        protocol: "https",
        hostname: "images.unsplash.com",
      },
      { protocol: "https", hostname: "api.noon.codefanz.com" },
      { protocol: "https", hostname: "**" },
      // Backend may return http:// media URLs behind a reverse proxy; next/image throws on unlisted protocols.
      { protocol: "http", hostname: "**" },
    ],
  },
};

const withNextIntl = createNextIntlPlugin();
export default withNextIntl(nextConfig);
