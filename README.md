# immersivepoint.io

The ImmersivePoint hub: one statement page for all ventures. It's a static site with one PHP endpoint, served by Hostinger and deployed from this repo.

## Architecture

```
GitHub (website branch) ──push──▶ Hostinger Git auto-deploy ──▶ public_html  ──▶ immersivepoint.io
                                                                     ├─ /            index.html (hub)
                                                                     └─ /contact.php form → info@immersivepoint.io

Hostinger DNS (ns1/ns2.dns-parking.com)
  immersivepoint.io        A      Hostinger hosting
  www                      CNAME  Hostinger CDN (301 → apex via .htaccess)
  glowcountry              CNAME  glow-country.netlify.app   (Glow Country world)
  MX                       Hostinger Mail (info@)
```

## Files

| File | Purpose |
|---|---|
| `index.html` | The hub page: quantum-field hero, manifesto, venture index, contact form. No build step. |
| `contact.php` | Validates the form, honeypot plus per-IP rate limit, mails `info@immersivepoint.io`. Contains no secrets. |
| `.htaccess` | HTTPS plus apex redirect, security headers, caching, blocks dotfiles and docs. |
| `fonts/` | Self-hosted Fraunces and Archivo (latin subset, variable woff2). |
| `og-image.jpg`, icons, `site.webmanifest` | Social share card and app icons. |
| `404.html` | Real 404 page (noindex). |
| `favicon.svg`, `robots.txt`, `sitemap.xml` | Basics. Bump `lastmod` in the sitemap when the page changes. |

## Deploy (one-time setup in hPanel)

1. hPanel → Websites → immersivepoint.io → Advanced → **Git**.
2. Repository: `https://github.com/immersivepointcc-droid/ImmersivePoint-.git`, branch `website`, directory left empty (deploys to `public_html`).
3. Click **Create**, then **Deploy**.
4. Turn on **Auto Deployment**, copy the webhook URL, and add it in GitHub → repo Settings → Webhooks (content type `application/json`, push events).

Every push to `website` then goes live in about a minute.

## Adding a venture

Add a row to the `V` array in the `<script>` near the bottom of `index.html` (name, descriptor, link, contact topic). If it needs its own subdomain, add a CNAME in Hostinger DNS.

## Brand rules

Deep Teal `#0A3D40` / Living Gold `#D4A02A` / Warm Cream `#F7F3E8`. Fraunces (display) and Archivo (body). No em-dashes in copy.
