const dockerDev =
  process.env.NUXT_DOCKER_DEV === "1" || process.env.CHOKIDAR_USEPOLLING === "true";

/** Публичный URL фронта за reverse-proxy (TLS-терминация на Apache) */
const devOrigin = process.env.NUXT_DEV_ORIGIN || "https://localhost";
const devOriginUrl = (() => {
  try {
    return new URL(devOrigin);
  } catch {
    return new URL("https://localhost");
  }
})();

export default defineNuxtConfig({
  ssr: true,
  app: {
    head: {
      link: [
        { rel: "icon", href: "/favicon.ico", sizes: "16x16 32x32 48x48" },
        { rel: "icon", href: "/favicon.svg", type: "image/svg+xml", sizes: "any" },
        { rel: "apple-touch-icon", href: "/apple-touch-icon.png", sizes: "180x180" },
      ],
    },
  },
  // The cabinet's auth middleware reads localStorage before choosing the initial page.
  routeRules: {
    "/cabinet": { ssr: false },
    "/login": { redirect: "/?auth=login" },
    "/register": { redirect: "/?auth=register" },
  },
  typescript: {
    tsConfig: {
      compilerOptions: {
        types: ["node"],
        // Vuex 4 exposes its declarations outside the package exports map.
        paths: { vuex: ["../node_modules/vuex/types/index.d.ts"] },
      },
    },
  },
  devtools: { enabled: false },
  devServer: {
    host: "0.0.0.0",
    port: 3000,
  },
  vite: {
    server: {
      strictPort: true,
      // Абсолютные URL ассетов / HMR за прокси, иначе клиент лезет на :5173 / внутренний хост
      origin: dockerDev ? devOrigin : undefined,
      allowedHosts: dockerDev ? true : undefined,
      hmr: dockerDev
        ? {
            protocol: devOriginUrl.protocol === "https:" ? "wss" : "ws",
            host: devOriginUrl.hostname,
            clientPort:
              devOriginUrl.port !== ""
                ? Number(devOriginUrl.port)
                : devOriginUrl.protocol === "https:"
                  ? 443
                  : 80,
          }
        : undefined,
      watch: dockerDev
        ? {
            usePolling: true,
            interval: 1000,
            ignored: [
              "**/node_modules/**",
              "**/.git/**",
              "**/.nuxt/**",
              "**/.output/**",
            ],
          }
        : undefined,
    },
  },
  runtimeConfig: {
    public: {
      apiBase: process.env.NUXT_PUBLIC_API_BASE ?? "",
      siteUrl: "https://my-little-fairy.ru",
    },
  },
  nitro: {
    preset: "node-server",
  },
  compatibilityDate: "2025-04-01",
});
