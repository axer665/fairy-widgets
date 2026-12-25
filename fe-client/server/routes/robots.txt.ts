export default defineEventHandler((event) => {
  const sitemap = new URL("/sitemap.xml", useRuntimeConfig(event).public.siteUrl);
  setHeader(event, "Content-Type", "text/plain; charset=utf-8");
  return `User-agent: *
Disallow: /api/
Disallow: /moderator/
Disallow: /?token=

Sitemap: ${sitemap}
`;
});
