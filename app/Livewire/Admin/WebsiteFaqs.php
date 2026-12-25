<?php

namespace App\Livewire\Admin;

use App\Models\WebsiteFaq;
use App\Services\Admin\AdminError;
use App\Services\Admin\WebsiteFaqs as FaqService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin')]
class WebsiteFaqs extends Component
{
    public string $search = '';

    public string $sort = 'sortOrder';

    public string $direction = 'asc';

    public int $perPage = 10;

    public int $page = 1;

    public bool $drawer = false;

    #[Locked]
    public ?int $editingId = null;

    public string $question = '';

    public string $answer = '';

    public string $questionGu = '';

    public string $answerGu = '';

    public string $questionHi = '';

    public string $answerHi = '';

    public string $sortOrder = '';

    public int $formStatus = 1;

    public array $fieldErrors = [];

    public ?string $formError = null;

    public string $language = 'en';

    #[Locked]
    public ?array $confirm = null;

    public function updated(string $property): void
    {
        $field = ['question' => 'question', 'answer' => 'answer_html', 'sortOrder' => 'sortOrder'][$property] ?? null;
        if ($field) {
            unset($this->fieldErrors[$field]);
        }
        if ($property === 'search') {
            $this->page = 1;
        }
    }

    public function sortBy(string $field): void
    {
        if (in_array($field, FaqService::SORTS, true)) {
            $this->direction = $this->sort === $field && $this->direction === 'asc' ? 'desc' : 'asc';
            $this->sort = $field;
            $this->page = 1;
        }
    }

    public function setPerPage(int $size): void
    {
        $this->perPage = in_array($size, [10, 25, 50, 100], true) ? $size : 10;
        $this->page = 1;
    }

    public function gotoPage(int $page): void
    {
        $this->page = max(1, $page);
    }

    public function create(): void
    {
        $this->fill(['editingId' => null, 'question' => '', 'answer' => '', 'questionGu' => '', 'answerGu' => '', 'questionHi' => '', 'answerHi' => '',
            'sortOrder' => (string) (WebsiteFaq::count() + 1), 'formStatus' => 1, 'fieldErrors' => [], 'formError' => null, 'language' => 'en', 'drawer' => true]);
    }

    public function edit(int $id): void
    {
        $faq = WebsiteFaq::find($id);
        if ($faq) {
            $this->fill(['editingId' => $faq->id, 'question' => $faq->question, 'answer' => $faq->answer_html, 'questionGu' => (string) $faq->question_gu, 'answerGu' => (string) $faq->answer_html_gu,
                'questionHi' => (string) $faq->question_hi, 'answerHi' => (string) $faq->answer_html_hi, 'sortOrder' => (string) $faq->sortOrder, 'formStatus' => $faq->status,
                'fieldErrors' => [], 'formError' => null, 'language' => 'en', 'drawer' => true]);
        }
    }

    public function closeForm(): void
    {
        $this->drawer = false;
    }

    public function save(): void
    {
        $count = WebsiteFaq::count();
        $max = $this->editingId ? $count : $count + 1;
        $question = trim($this->question);
        $order = trim($this->sortOrder);
        $this->formError = null;
        $this->fieldErrors = array_filter([
            'question' => $question === '' ? 'Question is required.' : (mb_strlen($question) > 500 ? 'Question cannot exceed 500 characters.' : null),
            'answer_html' => FaqService::text($this->answer) === '' ? 'Answer is required.' : null,
            'sortOrder' => $order === '' ? 'Sort Order is required.' : (! preg_match('/^\d+$/', $order) || (int) $order < 1 || (int) $order > $max ? "Enter a whole number between 1 and {$max}." : null),
        ]);
        if (isset($this->fieldErrors['question']) || isset($this->fieldErrors['answer_html'])) {
            $this->language = 'en';
        }
        if ($this->fieldErrors) {
            return;
        }
        try {
            FaqService::save(auth('admin')->user(), $this->editingId, [
                'question' => $question, 'answer_html' => $this->answer, 'question_gu' => trim($this->questionGu), 'answer_html_gu' => $this->answerGu,
                'question_hi' => trim($this->questionHi), 'answer_html_hi' => $this->answerHi, 'sortOrder' => (int) $order, 'status' => $this->formStatus,
            ]);
        } catch (AdminError $e) {
            $this->formError = $e->getMessage();

            return;
        }
        $this->toast('success', $this->editingId ? 'FAQ updated successfully.' : 'FAQ created successfully.');
        $this->drawer = false;
    }

    public function askDelete(int $id): void
    {
        $faq = WebsiteFaq::find($id);
        if ($faq) {
            $this->confirm = ['id' => $faq->id, 'name' => mb_strlen($faq->question) > 80 ? mb_substr($faq->question, 0, 80).'…' : $faq->question];
        }
    }

    public function cancelConfirm(): void
    {
        $this->confirm = null;
    }

    public function delete(): void
    {
        if (! $this->confirm) {
            return;
        }
        try {
            FaqService::delete(auth('admin')->user(), $this->confirm['id']);
            $this->toast('success', 'FAQ deleted successfully.');
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
        $this->confirm = null;
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        $result = FaqService::page(trim($this->search), $this->sort, $this->direction, $this->page, $this->perPage);
        $this->page = $result['page'];

        return view('livewire.admin.website-faqs', $result + [
            'filled' => [
                'en' => trim($this->question) !== '' && FaqService::text($this->answer) !== '',
                'gu' => trim($this->questionGu) !== '' && FaqService::text($this->answerGu) !== '',
                'hi' => trim($this->questionHi) !== '' && FaqService::text($this->answerHi) !== '',
            ],
        ])->title(__('Capel - Website FAQ'));
    }
}
