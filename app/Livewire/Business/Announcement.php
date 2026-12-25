<?php

namespace App\Livewire\Business;

use App\Models\Setting;
use Livewire\Component;

class Announcement extends Component
{
    public function render()
    {
        $html = Setting::valueOf('announcement_status') !== '0' ? (string) Setting::valueOf('announcement') : '';
        $line = preg_replace('#</(?:p|div|li|h[1-6]|tr|td)>|<br\s*/?\s*>#i', ' ', $html);
        $message = strip_tags($line, '<strong><b><em><i><u><s>');
        $message = preg_replace('#<(strong|b|em|i|u|s)\b[^>]*>#i', '<$1>', $message);

        return view('livewire.business.announcement', [
            'message' => trim(str_replace('&nbsp;', ' ', strip_tags($message))) !== '' ? $message : '',
        ]);
    }
}
