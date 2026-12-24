<?php

namespace App\Models\Concerns;

/**
 * Public URL of cover_image. Admin uploads live on the public disk (/storage/...);
 * images imported from the old site keep their file name and are served from /img/post_img/.
 */
trait HasCoverImage
{
    public function coverUrl(): ?string
    {
        $path = trim((string) $this->cover_image);
        if ($path === '') {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }
        if (str_starts_with($path, 'legacy/')) {
            return '/img/post_img/'.rawurlencode(basename($path));
        }

        return '/storage/'.ltrim($path, '/');
    }
}
