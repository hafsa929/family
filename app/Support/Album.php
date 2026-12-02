<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;

class Album
{
    /** صور مخفية من العرض (مثلاً صور فيها أشخاص من خارج العائلة) */
    private const HIDDEN = ['family-01.jpg'];

    /** صور مناسبات العائلة من public/images/album (مرتبة بالاسم) */
    public static function images(): Collection
    {
        $dir = public_path('images/album');

        if (! File::isDirectory($dir)) {
            return collect();
        }

        return collect(File::files($dir))
            ->filter(fn ($f) => in_array(strtolower($f->getExtension()), ['jpg', 'jpeg', 'png', 'webp']))
            ->reject(fn ($f) => in_array($f->getFilename(), self::HIDDEN, true))
            ->sortBy(fn ($f) => $f->getFilename())
            ->map(fn ($f) => asset('images/album/'.$f->getFilename()))
            ->values();
    }
}
