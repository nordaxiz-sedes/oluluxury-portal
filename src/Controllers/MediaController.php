<?php
declare(strict_types=1);

namespace Olh\Portal\Controllers;

use Olh\Portal\Auth;
use Olh\Portal\Csrf;
use Olh\Portal\Media;
use Olh\Portal\Repository\MediaRepo;
use Throwable;

final class MediaController
{
    public function library(): void {
        Auth::requireUser();
        $media = MediaRepo::all(500, 0);
        \render('media/library', [
            'title' => 'Media library',
            'media' => $media,
            'count' => count($media),
        ]);
    }

    public function picker(): void {
        Auth::requireUser();
        $multi = !empty($_GET['multi']);
        $field = (string)($_GET['field'] ?? '');
        $media = MediaRepo::all(500, 0);
        \render('media/picker', [
            'title' => 'Choose media',
            'media' => $media,
            'multi' => $multi,
            'field' => $field,
        ], null);
    }

    public function upload(): void {
        Auth::requireUser();
        Csrf::check();

        header('Content-Type: application/json');
        $alt = isset($_POST['alt']) ? (string)$_POST['alt'] : null;

        $results = [];
        $hasFiles = !empty($_FILES['files']);
        if (!$hasFiles) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'No files received.']);
            return;
        }

        $files = $_FILES['files'];
        // Normalise both single and multi-file form structure
        if (is_array($files['name'])) {
            $count = count($files['name']);
            for ($i = 0; $i < $count; $i++) {
                $entry = [
                    'name'     => $files['name'][$i],
                    'type'     => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error'    => $files['error'][$i],
                    'size'     => $files['size'][$i],
                ];
                $results[] = $this->ingestOne($entry, $alt);
            }
        } else {
            $results[] = $this->ingestOne($files, $alt);
        }

        echo json_encode(['ok' => true, 'results' => $results]);
    }

    private function ingestOne(array $entry, ?string $alt): array {
        try {
            $row = Media::ingest($entry, $alt);
            return [
                'ok'   => true,
                'id'   => (int)$row['id'],
                'name' => $row['original_name'],
                'thumb_url'  => \url('/media/' . $row['id'] . '?thumb=1'),
                'serve_url'  => \url('/media/' . $row['id']),
                'width'      => (int)($row['width'] ?? 0),
                'height'     => (int)($row['height'] ?? 0),
                'byte_size'  => (int)$row['byte_size'],
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'name' => $entry['name'] ?? '', 'error' => $e->getMessage()];
        }
    }

    public function serve(): void {
        Auth::requireUser();
        $id = (int)($_GET['id'] ?? 0);
        $thumb = !empty($_GET['thumb']);
        if ($id <= 0) {
            http_response_code(404);
            exit;
        }
        Media::stream($id, $thumb);
    }

    public function update(): void {
        Auth::requireUser();
        Csrf::check();
        $id = (int)($_POST['id'] ?? 0);
        $alt = (string)($_POST['alt_text'] ?? '');
        $cap = (string)($_POST['caption'] ?? '');
        if ($id <= 0) {
            \flash_set('error', 'Invalid media id.');
            \redirect('/media');
        }
        Media::updateAlt($id, $alt, $cap);
        \flash_set('success', 'Media updated.');
        \redirect('/media');
    }

    public function delete(): void {
        Auth::requireUser();
        Csrf::check();
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            \flash_set('error', 'Invalid media id.');
            \redirect('/media');
        }
        Media::delete($id);
        \flash_set('success', 'Media deleted.');
        \redirect('/media');
    }
}
