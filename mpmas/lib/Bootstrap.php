<?php
declare(strict_types=1);

/**
 * Bootstrap permissivo para protótipo local em XAMPP/Ubuntu.
 * Não use esta configuração em produção.
 */
final class Bootstrap
{
    public static function init(string $baseDir): void
    {
        self::ensureDir($baseDir . '/dados');
        self::ensureDir($baseDir . '/output');
        self::ensureFile($baseDir . '/output/modelo.lp', "\\* modelo ainda não gerado *\\\n");
        self::ensureFile($baseDir . '/output/resultado.txt', "");
        self::ensureFile($baseDir . '/output/solver.log', "Nenhum solver executado ainda.\n");
        self::chmodRecursive($baseDir);
    }

    public static function ensureDir(string $dir): void
    {
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        @chmod($dir, 0777);
    }

    public static function ensureFile(string $file, string $default = ''): void
    {
        self::ensureDir(dirname($file));
        if (!file_exists($file)) {
            @file_put_contents($file, $default);
        }
        @chmod($file, 0777);
    }

    public static function writeFile(string $file, string $content): void
    {
        self::ensureDir(dirname($file));
        @file_put_contents($file, $content);
        @chmod($file, 0777);
    }

    public static function deleteFile(string $file): void
    {
        if (file_exists($file)) {
            @chmod($file, 0777);
            @unlink($file);
        }
    }

    public static function chmodRecursive(string $path): void
    {
        if (!file_exists($path)) {
            return;
        }
        @chmod($path, 0777);
        if (!is_dir($path)) {
            return;
        }
        $items = @scandir($path);
        if ($items === false) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            self::chmodRecursive($path . DIRECTORY_SEPARATOR . $item);
        }
    }

    /** @return array<string,string> */
    public static function diagnostics(string $baseDir): array
    {
        $dados = $baseDir . '/dados';
        $output = $baseDir . '/output';
        $execEnabled = function_exists('exec') && !self::functionDisabled('exec');
        return [
            'Usuário do PHP/Apache' => function_exists('get_current_user') ? get_current_user() : 'não identificado',
            'Diretório base gravável' => is_writable($baseDir) ? 'SIM' : 'NÃO',
            'dados/ existe' => is_dir($dados) ? 'SIM' : 'NÃO',
            'dados/ gravável' => is_writable($dados) ? 'SIM' : 'NÃO',
            'output/ existe' => is_dir($output) ? 'SIM' : 'NÃO',
            'output/ gravável' => is_writable($output) ? 'SIM' : 'NÃO',
            'Função exec habilitada' => $execEnabled ? 'SIM' : 'NÃO',
            'GLPK /usr/bin/glpsol' => (is_file('/usr/bin/glpsol') && is_executable('/usr/bin/glpsol')) ? 'SIM' : 'NÃO',
            'CBC /usr/bin/cbc' => (is_file('/usr/bin/cbc') && is_executable('/usr/bin/cbc')) ? 'SIM' : 'NÃO',
            'Permissão dados/' => substr(sprintf('%o', @fileperms($dados) ?: 0), -4),
            'Permissão output/' => substr(sprintf('%o', @fileperms($output) ?: 0), -4),
        ];
    }

    private static function functionDisabled(string $function): bool
    {
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        return in_array($function, $disabled, true);
    }
}
