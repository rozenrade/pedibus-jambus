<?php

namespace App\Service;

use App\Repository\PageContentRepository;

class PageContentProvider
{
    private ?array $cache = null;

    public function __construct(private PageContentRepository $repository)
    {
    }

    public function get(string $key, string $default = ''): string
    {
        $this->cache ??= $this->load();

        return $this->cache[$key] ?? $default;
    }

    private function load(): array
    {
        $map = [];
        foreach ($this->repository->findAll() as $content) {
            $map[$content->getContentKey()] = $content->getValue();
        }

        return $map;
    }
}