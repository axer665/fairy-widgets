export default defineEventHandler((event) => {
  const home = new URL("/", useRuntimeConfig(event).public.siteUrl);
  setHeader(event, "Content-Type", "application/xml; charset=utf-8");
  return `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url><loc>${home}</loc></url>
</urlset>`;
});
