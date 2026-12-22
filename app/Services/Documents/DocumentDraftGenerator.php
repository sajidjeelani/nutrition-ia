<?php
namespace App\Services\Documents;

interface DocumentDraftGenerator
{
    /** Return structured plain-text content. Transport and provider details stay in the adapter. */
    public function generate(string $instructions,array $input,array $schema):array;
}
