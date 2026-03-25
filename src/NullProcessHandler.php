<?php
declare(strict_types=1);

namespace SuperKernel\ProcessHandler;

use Phar;
use SuperKernel\ProcessHandler\Contract\ProcessHandlerInterface;

final class NullProcessHandler implements ProcessHandlerInterface
{
	public function supports(): bool
	{
		return !empty(Phar::running(false));
	}

	public function execute(callable $task): void
	{
	}
}