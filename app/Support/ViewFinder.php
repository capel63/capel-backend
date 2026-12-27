<?php

namespace App\Support;

use Illuminate\View\FileViewFinder;

class ViewFinder extends FileViewFinder
{
    protected function findInPaths($name, $paths)
    {
        return str_replace('/', DIRECTORY_SEPARATOR, parent::findInPaths($name, $paths));
    }
}
