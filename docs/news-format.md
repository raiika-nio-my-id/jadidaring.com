# News article body format

Bodies are plain text blocks separated by blank lines (HTML is always escaped):

- `Poin penting` + `- ` bullet lines (3-4 facts taken from the article) renders the key-points box. Put it first.
- `## Heading` / `### Subheading` as their own block; use one `##` roughly every 2-3 paragraphs.
- `**bold**` inline, sparingly (1-3 per section) on numbers, names, dates.
- A block made only of `- ` lines renders a bullet list.

`POST /api/admin/news/articles` returns a `warnings` array when the body lacks a `##` heading or the key-points box.

## Admin article list

`GET /api/admin/news/articles` lists articles newest first (`published_at` descending, then `id` descending). The default page size is **500** (the previous hard cap), so callers that do not paginate still get a large first page — now the latest 500, not the oldest. The `articles` array keeps the same fields (`id`, `topic`, `slug`, `title`, `status`, `is_must_know`, `published_at`, `created_at`, `has_photo`) and adds `has_meter`. `?full=1` still includes `body` and `summary`.

Query parameters:

| Param | Notes |
|---|---|
| `page` | 1-based page, default 1 |
| `per_page` | 1–500, default 500 |
| `status` | `draft`, `published`, or `hidden` |
| `after_id` | Cursor: only rows with `id` greater than this value |
| `missing_meter` | `1` to list articles that have no meter |
| `since` | ISO 8601 date or datetime; `published_at >= since` |
| `full` | `1` to include `body` and `summary` |

The response also has `meta`: `{total, page, per_page, last_page, next_page}`. `next_page` is `null` on the last page. Existing callers can keep reading `articles` and ignore `meta`.

## Article images

Every article has an image. Without a photo, the site serves a branded title card that it draws itself
(no AI image model). A free-licensed photo can replace it at any time, for existing and new articles.

Rules: only free-licensed photos (Unsplash, Pexels, Wikimedia Commons / Creative Commons). Never copyrighted
news photos. The server downloads and self-hosts the photo (never hotlinked), crops it to 1200x630 and stores
webp copies at 480/800/1200px. The source file must be at least **1200x630 px**, JPEG/PNG/WebP/GIF, up to 12 MB.
The credit line is shown under the image on the article page.

Attach a photo to an existing article (header `X-Admin-Api-Key`, host `jadidaring.com`):

```
POST /api/admin/news/articles/{id}/image
  # either a file upload (multipart/form-data) ...
  image=@photo.jpg
  # ... or a URL the server downloads (https only, public hosts only)
  image_url=https://images.unsplash.com/photo-....jpg
  # required for both:
  alt=Deskripsi singkat isi foto (5-200 karakter)
  credit=Nama fotografer / Unsplash
  source_url=https://unsplash.com/photos/....        (page where the photo and its license live)
  license=Unsplash License                           (e.g. CC BY-SA 4.0, CC0, Pexels License)
```

Returns `{"article": {..., "image": {"photo": true, "alt", "credit", "source_url", "license", "url"}}}`.
`422` with a clear message if the image is too small, not an image, or the URL is not a public https image.
`DELETE /api/admin/news/articles/{id}/image` goes back to the title card.

When creating an article you can include the photo in the same call:
`"image": {"url": "https://...", "alt": "...", "credit": "...", "source_url": "https://...", "license": "..."}`.
If the download fails the article is still created and the response has `image_error`.
`GET /api/admin/news/articles` shows `has_photo` per article.

## Feeds and SEO

`/berita/rss.xml` (RSS), `/news-sitemap.xml` (articles from the last 2 days) and `/sitemap.xml` (real `lastmod`
per page) update by themselves. `/berita?q=` searches titles and summaries.

## AI impact meter

Each article can store one optional "meteran" chosen for that story (what is measured, the 0–100 value, and the scale labels). It is written at publish/edit time and rendered from stored fields — never computed by an LLM when a reader opens the page. Hidden when unset.

`POST` and `PATCH /api/admin/news/articles` (and `PATCH /api/admin/news/articles/{id}`) accept:

| Field | Type | Notes |
|---|---|---|
| `meter_label` | string, 4–80 | Question or name, e.g. "Seberapa parah musibahnya?" |
| `meter_value` | integer 0–100 | Position on the scale |
| `meter_min_label` | string, 1–24 | Left end, e.g. "Ringan" |
| `meter_max_label` | string, 1–24 | Right end, e.g. "Sangat parah" |
| `meter_reason` | string, 10–240 | One or two sentences, based only on the article and its sources. No invented statistics. |
| `meter_tone` | `good_high` \| `bad_high` \| `neutral` | Optional. Color direction: high = green, high = red, or a neutral purple. Default `neutral` when omitted on a complete set. |

Send all five required fields together to set or replace the meter. Send all of them as `null` (tone may also be null/omitted) to clear it. A partial set returns **422**. The article payload includes `meter` (`null` or `{label, value, min, max, reason, tone, band}`).

## Topics

`topic` on `POST /api/admin/news/articles` must be one of: `politik`, `gaming`, `saham`, `ekonomi`, `indonesia`, `musibah`, `teknologi`, `olahraga`, `sosmed`, `kriminal` (`GET /api/admin/news/topics` lists them). `olahraga` (added 7 Dec 2026) is for new sports articles only; older sports stories keep their topic and URL. A topic page with no articles yet is `noindex, follow` and left out of `sitemap.xml` until its first article.

## <title> and meta description

`Seo::title()`: "Headline — Jadidaring" is kept when it fits 60 characters; otherwise the suffix is dropped, and a headline over 66 characters is cut at the last clause break (", ", ": ", " — ") when that keeps at least ~55% of the room, else at a word; never "…" or a dangling connective. `og:title` keeps the full headline with the suffix. `Seo::description()` ends at the last full sentence within 155 characters when that keeps at least half, else at a whole word plus "…".
