import type { NextConfig } from "next";
import { PHASE_DEVELOPMENT_SERVER } from "next/constants";
const config = (phase: string): NextConfig => ({
  ...(phase === PHASE_DEVELOPMENT_SERVER ? {
    async rewrites() {
      return { beforeFiles: [{ source: "/api/contact.php", destination: "http://127.0.0.1:3001/api/contact.php" }] };
    },
  } : { output: "export" as const }),
  images: { unoptimized: true },
  devIndicators: false,
  poweredByHeader: false,
  turbopack: { root: process.cwd() },
});
export default config;
