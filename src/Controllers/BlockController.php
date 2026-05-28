<?php
declare(strict_types=1);

namespace Olh\Portal\Controllers;

use Olh\Portal\Audit;
use Olh\Portal\Auth;
use Olh\Portal\BlockRegistry;
use Olh\Portal\Csrf;
use Olh\Portal\Repository\BlockItemRepo;
use Olh\Portal\Repository\BlockRepo;
use Olh\Portal\Repository\MediaRepo;
use Olh\Portal\Repository\PageRepo;

final class BlockController
{
    public function edit(): void {
        Auth::requireUser();
        $id = (int)($_GET['id'] ?? 0);
        $block = BlockRepo::findById($id);
        if ($block === null) { http_response_code(404); echo 'Not found'; return; }
        $type = BlockRegistry::type($block['block_type']);
        if ($type === null) { http_response_code(500); echo 'Unknown block type'; return; }

        $page = PageRepo::bySlug('home');
        // Find the page actually owning this block
        $pages = PageRepo::all();
        foreach ($pages as $p) {
            if ((int)$p['id'] === (int)$block['page_id']) { $page = $p; break; }
        }

        if ($type['kind'] === 'singleton') {
            $this->renderSingleton($block, $type, $page);
            return;
        }

        $items = BlockItemRepo::byBlock((int)$block['id']);
        // Collect every media id referenced for hydration in the cards
        $mediaIds = [];
        foreach ($items as $it) {
            foreach (($type['item_fields'] ?? []) as $fn => $spec) {
                if ($spec['type'] === 'media' && !empty($it['data'][$fn])) $mediaIds[] = (int)$it['data'][$fn];
                if ($spec['type'] === 'media_collection' && !empty($it['data'][$fn])) {
                    foreach ((array)$it['data'][$fn] as $mid) $mediaIds[] = (int)$mid;
                }
            }
        }
        foreach (($type['container_fields'] ?? []) as $fn => $spec) {
            if ($spec['type'] === 'media' && !empty($block['content'][$fn])) $mediaIds[] = (int)$block['content'][$fn];
        }
        $mediaMap = $mediaIds ? MediaRepo::findMany($mediaIds) : [];

        \render('blocks/edit-collection', [
            'title'    => 'Edit ' . ($type['label'] ?? $block['block_key']),
            'block'    => $block,
            'type'     => $type,
            'items'    => $items,
            'page'     => $page,
            'mediaMap' => $mediaMap,
        ]);
    }

    private function renderSingleton(array $block, array $type, array $page): void {
        // Collect referenced media for previews
        $mediaIds = [];
        foreach (($type['fields'] ?? []) as $fn => $spec) {
            if ($spec['type'] === 'media' && !empty($block['content'][$fn])) $mediaIds[] = (int)$block['content'][$fn];
        }
        $mediaMap = $mediaIds ? MediaRepo::findMany($mediaIds) : [];

        \render('blocks/edit-singleton', [
            'title'    => 'Edit ' . ($type['label'] ?? $block['block_key']),
            'block'    => $block,
            'type'     => $type,
            'page'     => $page,
            'mediaMap' => $mediaMap,
        ]);
    }

    public function save(): void {
        Auth::requireUser();
        Csrf::check();
        $id = (int)($_POST['block_id'] ?? 0);
        $block = BlockRepo::findById($id);
        if ($block === null) { http_response_code(404); echo 'Not found'; return; }
        $type = BlockRegistry::type($block['block_type']);
        if ($type === null) { http_response_code(500); echo 'Unknown block type'; return; }

        if ($type['kind'] === 'singleton') {
            $res = BlockRegistry::validate($type['fields'] ?? [], $_POST);
            if (!empty($res['errors'])) {
                $_SESSION['_errors'] = $res['errors'];
                \old_flash($_POST);
                \flash_set('error', 'Please fix the errors below.');
                \redirect('/blocks/edit?id=' . $id);
            }
            BlockRepo::updateContent($id, $res['clean']);
            Audit::log('block.update', 'blocks', $id, ['keys' => array_keys($res['clean'])]);
            \old_clear();
            \flash_set('success', 'Saved.');
            \redirect('/blocks/edit?id=' . $id);
        }

        // Collection — container fields save
        $res = BlockRegistry::validate($type['container_fields'] ?? [], $_POST);
        if (!empty($res['errors'])) {
            $_SESSION['_errors'] = $res['errors'];
            \old_flash($_POST);
            \flash_set('error', 'Please fix the errors below.');
            \redirect('/blocks/edit?id=' . $id);
        }
        BlockRepo::updateContent($id, $res['clean']);
        Audit::log('block.update', 'blocks', $id, ['container' => true]);
        \flash_set('success', 'Saved.');
        \redirect('/blocks/edit?id=' . $id);
    }

    // ---------- items ---------------------------------------------------------

    public function itemEdit(): void {
        Auth::requireUser();
        $blockId = (int)($_GET['block'] ?? 0);
        $itemId  = (int)($_GET['id'] ?? 0);
        $block   = BlockRepo::findById($blockId);
        if ($block === null) { http_response_code(404); echo 'Not found'; return; }
        $type = BlockRegistry::type($block['block_type']);
        if ($type === null || $type['kind'] !== 'collection') { http_response_code(400); echo 'Bad block'; return; }

        $item = $itemId > 0 ? BlockItemRepo::findById($itemId) : null;
        $page = null;
        foreach (PageRepo::all() as $p) {
            if ((int)$p['id'] === (int)$block['page_id']) { $page = $p; break; }
        }

        // Hydrate media references for previews
        $mediaIds = [];
        if ($item) {
            foreach ($type['item_fields'] as $fn => $spec) {
                if ($spec['type'] === 'media' && !empty($item['data'][$fn])) $mediaIds[] = (int)$item['data'][$fn];
                if ($spec['type'] === 'media_collection' && !empty($item['data'][$fn])) {
                    foreach ((array)$item['data'][$fn] as $mid) $mediaIds[] = (int)$mid;
                }
            }
        }
        $mediaMap = $mediaIds ? MediaRepo::findMany($mediaIds) : [];

        \render('blocks/edit-item', [
            'title'    => ($item ? 'Edit ' : 'Add ') . ($type['item_label'] ?? 'item'),
            'block'    => $block,
            'type'     => $type,
            'item'     => $item,
            'page'     => $page,
            'mediaMap' => $mediaMap,
        ]);
    }

    public function itemSave(): void {
        Auth::requireUser();
        Csrf::check();
        $blockId = (int)($_POST['block_id'] ?? 0);
        $itemId  = (int)($_POST['item_id'] ?? 0);
        $block   = BlockRepo::findById($blockId);
        if ($block === null) { http_response_code(404); echo 'Not found'; return; }
        $type = BlockRegistry::type($block['block_type']);
        if ($type === null || $type['kind'] !== 'collection') { http_response_code(400); echo 'Bad block'; return; }

        $res = BlockRegistry::validate($type['item_fields'], $_POST);
        if (!empty($res['errors'])) {
            $_SESSION['_errors'] = $res['errors'];
            \old_flash($_POST);
            \flash_set('error', 'Please fix the errors below.');
            \redirect('/blocks/item/edit?block=' . $blockId . ($itemId ? '&id=' . $itemId : ''));
        }
        if ($itemId > 0) {
            BlockItemRepo::update($itemId, $res['clean']);
            Audit::log('item.update', 'block_items', $itemId);
            \flash_set('success', 'Item updated.');
        } else {
            $itemId = BlockItemRepo::create($blockId, $res['clean'], BlockItemRepo::nextSort($blockId));
            Audit::log('item.create', 'block_items', $itemId);
            \flash_set('success', 'Item added.');
        }
        \old_clear();
        \redirect('/blocks/edit?id=' . $blockId);
    }

    public function itemDelete(): void {
        Auth::requireUser();
        Csrf::check();
        $blockId = (int)($_POST['block_id'] ?? 0);
        $itemId  = (int)($_POST['item_id'] ?? 0);
        if ($itemId > 0) {
            BlockItemRepo::delete($itemId);
            Audit::log('item.delete', 'block_items', $itemId);
            \flash_set('success', 'Item deleted.');
        }
        \redirect('/blocks/edit?id=' . $blockId);
    }

    public function itemReorder(): void {
        Auth::requireUser();
        Csrf::check();
        header('Content-Type: application/json');
        $blockId = (int)($_POST['block_id'] ?? 0);
        $order   = $_POST['order'] ?? '';
        $ids = is_array($order) ? $order : array_filter(array_map('intval', explode(',', (string)$order)));
        if ($blockId <= 0 || empty($ids)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'missing block_id or order']);
            return;
        }
        BlockItemRepo::reorder($blockId, $ids);
        Audit::log('items.reorder', 'blocks', $blockId, ['order' => $ids]);
        echo json_encode(['ok' => true]);
    }
}
