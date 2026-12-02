# MECAXE INTERNATIONAL website

- `index.html` – the website
- `data/products/` – products, one file per main category (edit them in Pages CMS)
- `data/news.json` – news articles
- `data/site.json` – contact details, social links, home page banners, pictures and videos
- `assets/` – logos, pictures and videos. New uploads go to `assets/uploads/`.

## Setup (one time)
1. Upload every file of this folder to a new GitHub repository (keep `.pages.yml` and `.nojekyll`; if they are missing,
   create `.pages.yml` with "Add file > Create new file" and paste the text of `pages-cms-config.txt`).
2. Settings > Pages > Deploy from a branch > `main` / root. The site goes live at https://<user>.github.io/<repo>/
3. Open https://app.pagescms.org, sign in with GitHub, install the Pages CMS GitHub App on this repository, open it.

## Editing
Every save in Pages CMS updates the repository; GitHub Pages republishes the site in 1–2 minutes.
Videos: MP4 only, 5–20 seconds, ideally under 10 MB. Each picture slot on the home page has an optional video field;
"Dark layer on videos" (0–80) at the bottom of Website settings sets how much the videos are dimmed.

What you can change in Pages CMS:
- Website settings: contact details, social links, home banner slides, pictures and videos, featured products order.
- Product categories: names of the three ranges, main categories, sub-categories, their order, tile picture / video, hide a category.
  A NEW category: add it under Product categories, choose a free "Extra list", then add its products under "Products: Extra lists".
- Page texts: headings and texts of the home page sections and the About Us page.
- News articles, and every product (photos, colours, sizes, specifications, 360° video, featured switch).

360° videos: MP4 of the product turning one full circle on a plain white, light grey or green background,
camera still, 5–10 seconds. The website removes the plain background by itself.
