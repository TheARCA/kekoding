<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use App\Support\PublicationCatalog;
use App\Support\PublicPagePath;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use XMLWriter;

class SitemapController
{
    private const PAGE_SIZE = 10000;

    public function __invoke(PublicationCatalog $catalog, ?string $page = null): Response
    {
        $settings = SiteSetting::current();
        $base = $settings->canonicalBase();
        $pages = $catalog->items()->where('type', 'course')->where('status', 'published')->where('parents_visible', 1)->where('seo_noindex', 0);
        $count = $settings->indexing_enabled ? $pages->count() : 0;
        $files = (int) ceil($count / self::PAGE_SIZE);
        abort_if($page !== null && ((int) $page < 1 || (int) $page > $files), 404);

        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $isIndex = $page === null && $files > 1;
        $xml->startElementNs(null, $isIndex ? 'sitemapindex' : 'urlset', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        if ($isIndex) {
            for ($file = 1; $file <= $files; $file++) {
                $this->write($xml, 'sitemap', $base.'/sitemap-'.$file.'.xml');
            }
        } elseif ($settings->indexing_enabled) {
            if ($page === null || (int) $page === 1) {
                $this->write($xml, 'url', $base.'/');
                $this->write($xml, 'url', $base.'/courses');
            }
            $entries = $pages->orderBy('type')->orderBy('id')->forPage((int) ($page ?? 1), self::PAGE_SIZE)->cursor();
            foreach ($entries as $entry) {
                $path = PublicPagePath::for($entry->type, $entry->slug, $entry->course_slug, $entry->chapter_slug);
                $this->write($xml, 'url', $base.$path, $entry->updated_at);
            }
        }
        $xml->endElement();
        $xml->endDocument();

        return response($xml->outputMemory(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function write(XMLWriter $xml, string $tag, string $url, ?string $modified = null): void
    {
        $xml->startElement($tag);
        $xml->writeElement('loc', $url);
        if ($modified !== null) {
            $xml->writeElement('lastmod', Carbon::parse($modified)->toAtomString());
        }
        $xml->endElement();
    }
}
