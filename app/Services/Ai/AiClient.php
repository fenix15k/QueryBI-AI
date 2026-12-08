<?php

namespace App\Services\Ai;

interface AiClient
{
    public function provider(): string;

    public function model(): string;

    /**
     * @param  array{temperature?:float, max_tokens?:int}  $options
     *
     * @throws AiException
     */
    public function complete(string $system, string $user, array $options = []): AiResponse;
}
