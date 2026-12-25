<?php

namespace App\Livewire\Admin;

use App\Models\ContactMessage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Capel - Contact Message')]
class ContactMessageDetail extends Component
{
    #[Locked]
    public ?int $messageId = null;

    #[Locked]
    public string $error = '';

    public function mount(string $id): void
    {
        if (! ctype_digit($id) || (int) $id < 1 || strlen($id) > 15) {
            $this->error = 'Invalid message.';

            return;
        }
        $this->messageId = (int) $id;
    }

    public function render()
    {
        $item = $this->messageId ? ContactMessage::find($this->messageId) : null;

        return view('livewire.admin.contact-message-detail', ['item' => $item, 'message' => $this->error ?: 'Message not found.']);
    }
}
