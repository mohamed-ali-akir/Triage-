<?php

namespace App\Services\Ai;

use App\Models\Ticket;
use App\Models\User;
use App\Services\Privacy\MaskedText;
use App\Services\Privacy\PiiMasker;

/**
 * Prepares the text of a ticket before it is placed in a prompt:
 * personal data is masked, and the ticket cannot escape its <ticket> block.
 */
class TicketPromptFormatter
{
    /**
     * The names of the accounts, read once for the whole life of this object (one job):
     * checking for duplicates formats the ticket and each of its candidates.
     *
     * @var list<string>|null
     */
    private ?array $knownNames = null;

    public function __construct(private readonly PiiMasker $masker) {}

    /**
     * The returned text is safe to send; the replacements stay in the application
     * and allow the real values to be restored in the answer.
     */
    public function format(Ticket $ticket): MaskedText
    {
        $content = "Titre : {$ticket->title}\n\nDescription :\n{$ticket->description}";

        $this->knownNames ??= array_values(User::query()->pluck('name')->all());

        $masked = $this->masker->mask($content, $this->knownNames);

        return new MaskedText($this->neutraliseTags($masked->text), $masked->replacements);
    }

    /**
     * A ticket must not be able to close its block, nor to forge an article or a candidate
     * block, nor to open any other tag: after this, it contains no angle bracket at all.
     * The same goes for every other text placed in a prompt (an article of the knowledge base).
     */
    public function neutraliseTags(string $text): string
    {
        // Look-alike characters first, so that "＜/ticket＞" is treated like "</ticket>".
        $text = str_replace(['＜', '﹤', '＞', '﹥'], ['<', '<', '>', '>'], $text);

        $text = (string) preg_replace('/<\s*\/?\s*(?:ticket|articles?|candidats?)\b[^>]*>/iu', '[balise retirée]', $text);

        return str_replace(['<', '>'], ['‹', '›'], $text);
    }
}
