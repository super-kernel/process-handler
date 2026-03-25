<?php
declare(strict_types=1);

namespace SuperKernel\ProcessHandler;

use RuntimeException;
use SuperKernel\ProcessHandler\Contract\ProcessHandlerInterface;
use Throwable;
use function extension_loaded;
use function fclose;
use function filter_var;
use function fwrite;
use function ini_get;
use function pcntl_fork;
use function pcntl_waitpid;
use function pcntl_wexitstatus;
use function stream_get_contents;
use function stream_socket_pair;
use const FILTER_VALIDATE_BOOLEAN;
use const STREAM_IPPROTO_IP;
use const STREAM_PF_UNIX;
use const STREAM_SOCK_STREAM;

final readonly class PcntlProcessHandler implements ProcessHandlerInterface
{
	public function __construct()
	{
		$this->ensurePcntlLoaded();
		$this->ensureGrpcForkSupportIfApplicable();
	}

	private function ensurePcntlLoaded(): void
	{
		if (!extension_loaded('pcntl')) {
			throw new RuntimeException('The "pcntl" extension is required for this process handler.');
		}
	}

	private function ensureGrpcForkSupportIfApplicable(): void
	{
		if (!extension_loaded('grpc')) {
			return;
		}

		$forkSupport = ini_get('grpc.enable_fork_support');

		if (!filter_var($forkSupport, FILTER_VALIDATE_BOOLEAN)) {
			throw new RuntimeException(
				'GRPC fork support must be enabled. Please set "grpc.enable_fork_support = 1" in your php.ini.',
			);
		}
	}

	public function supports(): bool
	{
		return extension_loaded('pcntl');
	}

	public function execute(callable $task): void
	{
		$sockets = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
		if (!$sockets) {
			throw new RuntimeException("Failed to create communication pipe.");
		}

		[$parentSocket, $childSocket] = $sockets;

		$pid = pcntl_fork();

		if ($pid === -1) {
			fclose($parentSocket);
			fclose($childSocket);
			throw new RuntimeException("Process fork failed.");
		}

		if ($pid > 0) {
			fclose($childSocket);

			pcntl_waitpid($pid, $status);

			$errorMessage = stream_get_contents($parentSocket);
			fclose($parentSocket);

			$exitCode = pcntl_wexitstatus($status);
			if ($exitCode !== 0) {
				$msg = $errorMessage ?: "Unknown error in child process (Exit code: $exitCode)";
				throw new RuntimeException("Child Process Error: " . $msg);
			}
		} else {
			fclose($parentSocket);

			try {
				$task();
				fclose($childSocket);
				exit(0);
			}
			catch (Throwable $throwable) {
				fwrite($childSocket, $throwable->getMessage());
				fclose($childSocket);
				exit(1);
			}
		}
	}
}