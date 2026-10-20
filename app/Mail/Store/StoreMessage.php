<?php

namespace App\Mail\Store;

use App\Models\Store;

/** A short message from a store: a greeting, a few lines and one button. Used for account emails. */
class StoreMessage extends StoreMailable
{
    /**
     * @param  array<int, string>  $lines  Paragraphs before the button.
     * @param  array<int, string>  $after  Paragraphs after it.
     */
    public function __construct(
        Store $store,
        public string $subjectText,
        public string $greeting,
        public array $lines,
        public ?string $actionText = null,
        public ?string $actionUrl = null,
        public array $after = [],
    ) {
        parent::__construct($store);
    }

    protected function subjectLine(): string
    {
        return $this->subjectText;
    }

    protected function template(): string
    {
        return 'mail.store.message';
    }

    protected function data(): array
    {
        return [
            'greeting' => $this->greeting,
            'lines' => $this->lines,
            'actionText' => $this->actionText,
            'actionUrl' => $this->actionUrl,
            'after' => $this->after,
        ];
    }
}
