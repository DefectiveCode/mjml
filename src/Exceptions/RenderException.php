<?php

declare(strict_types=1);

namespace DefectiveCode\MJML\Exceptions;

use Exception;

class RenderException extends Exception
{
    public function __construct(protected string $output, protected int $exitCode)
    {
        parent::__construct("MJML failed to render with exit code {$exitCode}.");
    }

    public function getExitCode(): int
    {
        return $this->exitCode;
    }

    public function getOutput(): string
    {
        return $this->output;
    }
}
