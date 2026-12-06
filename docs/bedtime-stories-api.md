# Bed Time Stories admin API

Used by the nightly poster bot (Dongeng Anak Kecil, 20:00 WITA) to publish one classic story per night, in English and optionally in Indonesian.

- Base URL: `https://jadidaring.com/api/admin`
- Auth header: `X-Admin-Api-Key: <ADMIN_API_SECRET>` (missing or wrong key → 401)
- Rate limit: 60 requests/min per IP, plus 20/min on `POST`

## Endpoints

| Method | Path | Purpose |
|---|---|---|
| `GET` | `/bedtime-stories?status=&q=&per_page=` | List (newest id first). `q` searches title, slug, author and `title_id`. |
| `POST` | `/bedtime-stories` | Create. **Idempotent on `slug`**: if the slug exists, returns `200` with `existing: true` and changes nothing. |
| `PATCH` | `/bedtime-stories/{id}` | Partial update; send only the fields you change. |
| `DELETE` | `/bedtime-stories/{id}` | Delete (a JSON backup is kept). |

`POST` returns `201` with `{"existing": false, "story": {...}}` for a new story.

## Public pages

| Version | URL | When it exists |
|---|---|---|
| English (primary) | `/bed-time-stories/{slug}` | Always, once published |
| Indonesian | `/id/dongeng/{slug_id}` | Only when `title_id` **and** `body_id` are set |
| Listings | `/bed-time-stories`, `/id/dongeng` | `/id/dongeng` lists translated stories only |

When both versions exist, each page shows an **EN / ID** switch and carries `hreflang` `en`, `id` and `x-default` (= English). Both URLs go in the sitemap. Without a translation there is no switch, no ID URL, and `hreflang` is `en` + `x-default` only.

## Fields

English story:

| Field | Rules |
|---|---|
| `title` | required on POST, 3–160 chars |
| `slug` | optional, `a-z0-9` words joined by `-`; generated from `title` if omitted |
| `author` | required on POST, the original author (Aesop, Hans Christian Andersen, …) |
| `author_origin` | optional, e.g. `Ancient Greece`, `Denmark, 1835` |
| `adapter` | optional, defaults to `Dongeng Anak Kecil` |
| `language` | optional, `en` |
| `summary` | optional, ≤300; derived from `body` if omitted |
| `body` | required on POST, plain text, paragraphs separated by a blank line, no HTML |
| `moral` | optional, moral text only (the page adds the "Pesan moral" heading) |
| `status` | `published` or `draft` |
| `published_at` | ISO 8601 **with offset**, e.g. `2026-12-07T20:00:00+08:00` |
| `image_url`, `image_credit`, `image_alt`, `image_license`, `image_source_url` | optional; `image_credit` is required with `image_url` |

Indonesian version (all optional):

| Field | Rules |
|---|---|
| `title_id` | 3–160 chars. Must be sent together with `body_id`. |
| `slug_id` | optional; generated from `title_id` (unique, `-2` suffix on clashes) |
| `author_origin_id` | ≤120, e.g. `Yunani kuno`, `Inggris, 1902`, `Jerman, 1812` |
| `summary_id` | ≤300; derived from `body_id` if omitted |
| `body_id` | plain text, blank-line paragraphs, no HTML. Must be sent together with `title_id`. |
| `moral_id` | moral text only, no "Pesan moral:" prefix (the page shows the heading) |

Translations must be faithful: same story, same author and tradition credit. The author (`author`) and adapter are shared by both versions.

A half translation (`title_id` without `body_id` or the reverse, also after merging with stored values on PATCH) returns **422**. HTML in `body_id` returns **422**. Setting both `title_id` and `body_id` to `null` removes the Indonesian page.

Response `story` objects include all fields above plus `id`, `url`, `has_translation` (bool) and `url_id` (path of the Indonesian page or `null`).

Changing only translation fields never re-sends a push notification (pushes fire on create, or when `status`/`published_at` changes).

## Nightly example (both languages in one POST)

```bash
curl -sS -X POST https://jadidaring.com/api/admin/bedtime-stories \
  -H "X-Admin-Api-Key: $ADMIN_API_SECRET" -H "Content-Type: application/json" \
  -d @story.json
```

```json
{
  "title": "The Fox and the Grapes",
  "slug": "the-fox-and-the-grapes",
  "author": "Aesop",
  "author_origin": "Ancient Greece",
  "adapter": "Dongeng Anak Kecil",
  "language": "en",
  "body": "One warm afternoon, a hungry fox was walking through the countryside.\n\nSoon he came to a garden wall...",
  "moral": "It is easy to pretend you do not want something just because you cannot have it.",
  "status": "published",
  "published_at": "2026-12-07T20:00:00+08:00",
  "title_id": "Rubah dan Anggur",
  "author_origin_id": "Yunani kuno",
  "body_id": "Pada suatu sore yang hangat, seekor rubah yang lapar berjalan-jalan di pedesaan.\n\nTak lama kemudian ia sampai di sebuah tembok kebun...",
  "moral_id": "Mudah sekali berpura-pura tidak menginginkan sesuatu hanya karena kita tidak bisa mendapatkannya."
}
```

## Adding a translation to an existing story

Because `POST` is idempotent on `slug`, re-posting with ID fields does **not** add them. Use `PATCH`:

```json
PATCH /api/admin/bedtime-stories/7
{ "title_id": "Rubah dan Anggur", "body_id": "…", "moral_id": "…", "author_origin_id": "Yunani kuno" }
```

## Search indexing

Stories are never affected by the thin-news rule (`NEWS_NOINDEX_MIN_WORDS`, 300 words). That rule only applies to news articles; both story versions stay indexable.
