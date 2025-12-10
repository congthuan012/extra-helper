<?php

namespace Thuan\ExtraHelper\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

class MakeRepositoresCommand extends Command
{
    /**
     * Name of command.
     *
     * Keep the old naming convention to avoid breaking changes for users.
     */
    protected $signature = 'make:repositories 
        {name : Name of repository (Ex: User or UserRepository)} 
        {--invoke : only create repository, not create interface}';

    /**
     * Description of command.
     *
     * @var string
     */
    protected $description = 'Create repository according to the pattern of ExtraHelper';

    /**
     * Execute command.
     */
    public function handle(Filesystem $files): int
    {
        $rawName = trim((string) $this->argument('name'));
        if ($rawName === '') {
            $this->error('Name of repository cannot be empty.');
            return Command::FAILURE;
        }

        $invokeOnly = (bool) $this->option('invoke');

        // Normalize class name
        $className = Str::studly($rawName);
        if (! Str::endsWith($className, 'Repository')) {
            $className .= 'Repository';
        }
        $interfaceName = $className . 'Interface';

        // Infer model name from repository name
        $modelName = Str::replaceLast('Repository', '', $className);
        $modelNamespace = 'App\\Models\\' . $modelName;

        // Destination namespace and path
        $repositoryNamespace = 'App\\Repositories';
        $interfaceNamespace = 'App\\Contracts\\Repositories';

        $repositoryPath = app_path('Repositories/' . $className . '.php');
        $interfacePath = app_path('Contracts/Repositories/' . $interfaceName . '.php');

        // Prepare directory
        $files->ensureDirectoryExists(dirname($repositoryPath));
        if (! $invokeOnly) {
            $files->ensureDirectoryExists(dirname($interfacePath));
        }

        // Do not overwrite existing file
        if ($files->exists($repositoryPath)) {
            $this->error('Repository already exists: ' . $repositoryPath);
            return Command::FAILURE;
        }
        if (! $invokeOnly && $files->exists($interfacePath)) {
            $this->error('Interface already exists: ' . $interfacePath);
            return Command::FAILURE;
        }

        // Create interface (if needed)
        if (! $invokeOnly) {
            $interfaceStub = $this->getInterfaceStub($files);
            $interfaceContents = str_replace(
                ['{{ namespace }}', '{{ interface }}'],
                [$interfaceNamespace, $interfaceName],
                $interfaceStub
            );

            $files->put($interfacePath, $interfaceContents);
            $this->info('Created interface: ' . $interfacePath);
        }

        // Create repository
        $repositoryStub = $this->getRepositoryStub($files);
        $repositoryContents = str_replace(
            [
                '{{ namespace }}',
                '{{ interfaceUse }}',
                '{{ interfaceImplement }}',
                '{{ class }}',
                '{{ modelNamespace }}',
                '{{ model }}',
            ],
            [
                $repositoryNamespace,
                $invokeOnly ? '' : 'use ' . $interfaceNamespace . '\\' . $interfaceName . ';',
                $invokeOnly ? '' : ' implements ' . $interfaceName,
                $className,
                $modelNamespace,
                $modelName,
            ],
            $repositoryStub
        );

        $files->put($repositoryPath, $repositoryContents);
        $this->info('Created repository: ' . $repositoryPath);

        return Command::SUCCESS;
    }

    protected function getRepositoryStub(Filesystem $files): string
    {
        $path = __DIR__ . '/../stubs/repository.stub';
        return $files->get($path);
    }

    protected function getInterfaceStub(Filesystem $files): string
    {
        $path = __DIR__ . '/../stubs/repository-interface.stub';
        return $files->get($path);
    }
}
