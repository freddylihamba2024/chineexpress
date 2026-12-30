<?php

namespace App\Libraries\Messaging;

/** E-mail mis en forme, avec sa version texte pour les messageries qui n'affichent pas le HTML. */
final class EmailMessage
{
    /**
     * @param array<string, string> $images Nom du fichier => contenu ; le HTML les affiche avec src="cid:nom"
     * @param array<string, string> $pdfs   Nom du fichier => contenu, en pièces jointes
     */
    public function __construct(
        public readonly string $subject,
        public readonly string $html,
        public readonly string $text,
        public readonly array $images = [],
        public readonly array $pdfs = [],
    ) {
    }
}
