<?php
declare(strict_types=1);

namespace SuperKernel\ProcessHandler\Contract;

/**
 * Interface ProcessHandlerInterface
 *
 * Defines the contract for a one-off (disposable) process handler.
 * This interface abstracts the logic for executing tasks in separate processes
 * across different environments (e.g., CLI, PCNTL, or specialized runtimes).
 */
interface ProcessHandlerInterface
{
	/**
	 * Determine if the process handler is supported in the current environment.
	 *
	 * Typical implementations check for required extensions (like pcntl or posix)
	 * or the current PHP Server API (SAPI).
	 *
	 * @return bool True if the handler is supported, false otherwise.
	 */
	public function supports(): bool;

	/**
	 * Execute a task within a managed process.
	 *
	 * Note: While this method does not explicitly declare thrown exceptions in the DocBlock to improve developer
	 * experience (IDE noise reduction), specific implementations like Pcntl may still throw exceptions if process
	 * creation fails or if the child process encounters an error.
	 *
	 * @param callable $task The anonymous function or callback to be executed.
	 *
	 * @return void
	 */
	public function execute(callable $task): void;
}