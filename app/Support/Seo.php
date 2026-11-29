<?php

namespace App\Support;

use App\Models\Setting;
use Closure;

/**
 * Page SEO data: title, description, canonical, robots, hreflang alternates and JSON-LD.
 */
class Seo
{
    public array $alternates = [];

    public ?array $jsonLd = null;

    public ?string $image = null;

    public function __construct(
        public string $title,
        public ?string $description = null,
        public ?string $canonical = null,
        public bool $index = true,
    ) {
        $this->canonical ??= url()->current();
    }

    public static function make(string $title, ?string $description = null, ?string $canonical = null, bool $index = true): self
    {
        return new self($title, $description, $canonical, $index);
    }

    /**
     * hreflang links for every enabled language.
     *
     * @param  Closure(string $urlPrefix, string $locale): string  $urlFor
     */
    public function alternatesFor(Closure $urlFor): self
    {
        foreach (Setting::enabledLocales() as $locale) {
            $this->alternates[config("stigmacult.locales.{$locale}.hreflang")] = $urlFor(config("stigmacult.locales.{$locale}.url"), $locale);
        }

        return $this;
    }

    public function noindex(): self
    {
        $this->index = false;

        return $this;
    }

    public function jsonLd(array $data): self
    {
        $this->jsonLd = $data;

        return $this;
    }

    public function image(?string $url): self
    {
        $this->image = $url;

        return $this;
    }

    public function fullTitle(): string
    {
        return $this->title.' · STIGMACULT';
    }
}
