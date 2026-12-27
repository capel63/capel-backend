<?php

namespace App\Livewire\Admin\Concerns;

use App\Services\Admin\Settings;
use App\Support\SafeHtml;

trait EditsPopup
{
    public string $popupTitle = '';

    public string $popupContent = '';

    public string $popupButton = '';

    public string $popupUrl = '';

    public array $popupErrors = [];

    protected function clearPopupError(string $property): void
    {
        $fields = [
            'popupTitle' => ['title' => 1],
            'popupContent' => ['content' => 1],
            'popupButton' => ['button_text' => 1, 'redirect_url' => 1],
            'popupUrl' => ['button_text' => 1, 'redirect_url' => 1],
            'popupBusinessIds' => ['business_ids' => 1],
        ][$property] ?? [];
        $this->popupErrors = array_diff_key($this->popupErrors, $fields);
    }

    protected function popupInput(): array
    {
        return ['title' => trim($this->popupTitle), 'content' => $this->popupContent, 'button_text' => trim($this->popupButton), 'redirect_url' => trim($this->popupUrl)];
    }

    protected function popupFieldErrors(): array
    {
        ['title' => $title, 'button_text' => $button, 'redirect_url' => $url] = $this->popupInput();
        $text = SafeHtml::text(SafeHtml::clean($this->popupContent));
        $errors = [];
        if ($title === '') {
            $errors['title'] = 'Title is required.';
        } elseif (mb_strlen($title) > 150) {
            $errors['title'] = 'Title cannot exceed 150 characters.';
        }
        if ($text === '') {
            $errors['content'] = 'Content is required.';
        } elseif (mb_strlen($text) > 5000) {
            $errors['content'] = 'Content cannot exceed 5000 characters.';
        }
        if ($url !== '' && $button === '') {
            $errors['button_text'] = 'Enter button text for the redirect URL.';
        }
        if (mb_strlen($button) > 80) {
            $errors['button_text'] = 'Button text cannot exceed 80 characters.';
        }
        if ($button !== '' && $url === '') {
            $errors['redirect_url'] = 'Enter a redirect URL for the button.';
        }
        if ($url !== '' && (! Settings::validUrl($url) || strlen($url) > 2048)) {
            $errors['redirect_url'] = 'Enter a valid http or https redirect URL.';
        }

        return $errors;
    }
}
