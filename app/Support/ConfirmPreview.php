<?php

namespace App\Support;

class ConfirmPreview
{
    public static function with(array|bool|null $confirm, array $previews): iterable
    {
        foreach ($previews as $key => $sample) {
            yield $key => is_array($sample) ? $sample + ['id' => 0, 'name' => ':name', 'error' => null] : $sample;
        }
        if ($confirm) {
            yield '' => $confirm;
        }
    }
}
