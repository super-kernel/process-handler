<?php
declare(strict_types=1);

namespace SuperKernel\ProcessHandler\Provider;

use RuntimeException;
use SuperKernel\Attribute\Factory;
use SuperKernel\Attribute\Provider;
use SuperKernel\ProcessHandler\Contract\ProcessHandlerInterface;
use SuperKernel\ProcessHandler\NullProcessHandler;
use SuperKernel\ProcessHandler\PcntlProcessHandler;

#[
	Provider(ProcessHandlerInterface::class),
	Factory,
]
final class ProcessHandlerProvider
{
	public function __invoke(): ProcessHandlerInterface
	{
		foreach ($this->getProcessHandlers() as $processHandler) {
			if (!($processHandler instanceof ProcessHandlerInterface)) {
				continue;
			}

			if ($processHandler->supports()) {
				return $processHandler;
			}
		}

		throw new RuntimeException();
	}

	private function getProcessHandlers(): iterable
	{
		yield new NullProcessHandler();
		yield new PcntlProcessHandler();
	}
}