<?php
declare(strict_types=1);

final class GlpkSolver
{
    public function __construct(private readonly string $binary = '/usr/bin/glpsol')
    {
    }

    public function isAvailable(): bool
    {
        return is_file($this->binary) && is_executable($this->binary);
    }

    public function solve(string $lpPath, string $resultPath): string
    {
        if (!$this->isAvailable()) {
            return "GLPK não encontrado em {$this->binary}.";
        }
        if (file_exists($resultPath)) {
            @chmod($resultPath, 0777);
            @unlink($resultPath);
        }
        $cmd = sprintf('%s --lp %s -o %s 2>&1', escapeshellcmd($this->binary), escapeshellarg($lpPath), escapeshellarg($resultPath));
        $output = [];
        $exitCode = 0;
        exec($cmd, $output, $exitCode);
        if (file_exists($resultPath)) { @chmod($resultPath, 0777); }
        return "Comando: {$cmd}\nCódigo: {$exitCode}\n\n" . implode("\n", $output);
    }
}
