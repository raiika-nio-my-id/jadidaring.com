<?php

namespace App\Services;

use App\Models\CompanyProfile;
use Illuminate\Support\Facades\Schema;

/**
 * The public website-demo page at /showcase/ on the apex and www hosts.
 *
 * A live company profile whose subdomain is "showcase" supplies the document
 * when one exists, so demo titles edited in admin stay on the page. Otherwise
 * the copy shipped in resources/marketing/showcase.html is used. Either source
 * loses the Unique tab before it is sent, and the header uses the homepage mark.
 */
class ShowcasePage
{
    public const ROBOTS = 'noindex, follow';

    public static function html(): string
    {
        return self::tidy(JaRingMark::apply(self::withoutUniqueTab(self::source())));
    }

    /**
     * Search hygiene for the sales page (AdSense review, Dec 2026): nothing before <!DOCTYPE> (the editable
     * config block is moved to the end of <head>), robots noindex, and demo cards that link straight to the
     * live demo pages (https://jadidaring.com/demoN/) instead of demoN subdomains that only redirect there.
     */
    public static function tidy(string $html): string
    {
        $pos = stripos($html, '<!DOCTYPE');
        if ($pos !== false && $pos > 0) {
            $prefix = substr($html, 0, $pos);
            $html = substr($html, $pos);
            // Keep the config <script> blocks (DEMO_TITLES, WhatsApp number, ...); drop the HTML comments around them.
            preg_match_all('/<script\b[^>]*>.*?<\/script>/is', $prefix, $scripts);
            $moved = implode("\n", $scripts[0]);
            if ($moved !== '') {
                $html = stripos($html, '</head>') !== false
                    ? preg_replace('/<\/head>/i', $moved."\n</head>", $html, 1) ?? $html
                    : $moved.$html;
            }
        }

        $html = preg_replace('/<meta\s+name=["\']robots["\'][^>]*>\s*/i', '', $html) ?? $html;
        $html = preg_replace('/<head\b[^>]*>/i', '$0'."\n".'<meta name="robots" content="'.self::ROBOTS.'">', $html, 1) ?? $html;

        $html = preg_replace(
            '/function getDemoUrl\(number\)\s*\{.*?\n\}/s',
            "function getDemoUrl(number) {\n    return `\${PROTOCOL}://\${DOMAIN}/\${DEMO_PREFIX}\${number}/`;\n}",
            $html,
            1,
        ) ?? $html;

        return preg_replace(
            '/(const hostname\s*=\s*)`\$\{DEMO_PREFIX\}\$\{number\}\.\$\{DOMAIN\}`/',
            '$1`${DOMAIN}/${DEMO_PREFIX}${number}`',
            $html,
            1,
        ) ?? $html;
    }

    public static function withoutUniqueTab(string $html): string
    {
        $html = preg_replace(
            '/<button\b[^>]*\bdata-tab=["\']customs["\'][^>]*>.*?<\/button>/is',
            '',
            $html,
        ) ?? $html;

        $html = preg_replace(
            '/<div\b[^>]*\bclass=["\']showcase-tabs["\'][^>]*>.*?<\/div>/is',
            '',
            $html,
            1,
        ) ?? $html;

        $html = preg_replace(
            '/<div\b[^>]*\bid=["\']customsPanel["\'][^>]*>.*?<\/div>\s*<\/div>/is',
            '',
            $html,
            1,
        ) ?? $html;

        $html = preg_replace_callback(
            '/<div\b[^>]*\bid=["\']uniqueWebPanel["\'][^>]*>/is',
            static function (array $match): string {
                return preg_replace('/\s(?:role|aria-labelledby)=["\'][^"\']*["\']/', '', $match[0]) ?? $match[0];
            },
            $html,
            1,
        ) ?? $html;

        $html = preg_replace(
            '/const customGrid = document\.getElementById\("customGrid"\);\s*customs\.forEach\(\(\[url, title\]\) => \{\s*customGrid\.appendChild\(createCustomCard\(url, title\)\);\s*\}\);/s',
            '',
            $html,
            1,
        ) ?? $html;

        return preg_replace(
            '/\/\* =+\s*SHOWCASE TABS \+ ACTIVE TAB COUNTER\s*=+\s*\*\/.*?updateShowcaseCount\("unique-web"\);/s',
            'if (typeof showcaseCount !== "undefined" && typeof TOTAL_DEMOS !== "undefined") { showcaseCount.textContent = `${String(TOTAL_DEMOS).padStart(2, "0")} Websites`; }',
            $html,
            1,
        ) ?? $html;
    }

    private static function source(): string
    {
        $profile = null;

        if (Schema::hasTable('company_profiles')) {
            $profile = CompanyProfile::query()->live()->where('subdomain', 'showcase')->first();
        }

        if ($profile instanceof CompanyProfile && trim($profile->html) !== '') {
            return $profile->html;
        }

        $path = resource_path('marketing/showcase.html');
        $file = is_file($path) ? file_get_contents($path) : false;

        return is_string($file) ? $file : '';
    }
}
