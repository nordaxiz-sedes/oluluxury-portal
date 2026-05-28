<?php
declare(strict_types=1);

namespace Olh\Portal\Controllers;

use Olh\Portal\Auth;
use Olh\Portal\BlockRegistry;
use Olh\Portal\Repository\BlockItemRepo;
use Olh\Portal\Repository\BlockRepo;
use Olh\Portal\Repository\MediaRepo;
use Olh\Portal\Repository\PageRepo;

final class PageController
{
    public function index(): void {
        Auth::requireUser();
        $pages = PageRepo::all();
        \render('pages/index', ['title' => 'Pages', 'pages' => $pages]);
    }

    public function edit(): void {
        Auth::requireUser();
        $slug = (string)($_GET['slug'] ?? '');
        $page = PageRepo::bySlug($slug);
        if ($page === null) {
            http_response_code(404);
            echo '<h1>404 — page not found</h1>';
            return;
        }
        $layout = BlockRegistry::pageLayout()[$slug] ?? [];

        // Ensure every layout block exists; create empty if missing.
        foreach ($layout as $i => $entry) {
            $existing = BlockRepo::byPageAndKey((int)$page['id'], $entry['key']);
            $typeDef  = BlockRegistry::type($entry['type']);
            if ($existing === null && $typeDef !== null) {
                BlockRepo::upsert(
                    (int)$page['id'],
                    $entry['key'],
                    $entry['type'],
                    $typeDef['kind'],
                    $i,
                    $typeDef['kind'] === 'singleton' ? [] : ($typeDef['container_fields'] ?? [] ? [] : null)
                );
            }
        }

        $blocks = BlockRepo::byPage((int)$page['id']);

        // Pull thumbnails for any media referenced in singleton content (for the preview chip)
        $mediaIds = [];
        foreach ($blocks as $b) {
            $type = BlockRegistry::type($b['block_type']);
            if (!$type) continue;
            if ($type['kind'] === 'singleton' && is_array($b['content'])) {
                foreach (($type['fields'] ?? []) as $fn => $spec) {
                    if ($spec['type'] === 'media' && !empty($b['content'][$fn])) {
                        $mediaIds[] = (int)$b['content'][$fn];
                    }
                }
            }
        }
        $mediaMap = $mediaIds ? MediaRepo::findMany($mediaIds) : [];

        \render('pages/edit', [
            'title'    => 'Edit ' . $page['title'],
            'page'     => $page,
            'blocks'   => $blocks,
            'layout'   => $layout,
            'mediaMap' => $mediaMap,
            'types'    => BlockRegistry::types(),
        ]);
    }
}
