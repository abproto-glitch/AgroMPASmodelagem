<?php
declare(strict_types=1);

final class DataStore
{
    public function __construct(private readonly string $baseDir)
    {
        if (!is_dir($this->baseDir)) {
            @mkdir($this->baseDir, 0777, true);
        }
        @chmod($this->baseDir, 0777);
        $required = ['produtores.xml','culturas.xml','talhoes.xml','sensores.xml','tecnologias.xml','configuracao.xml'];
        foreach ($required as $file) {
            if (!file_exists($this->path($file))) {
                $this->resetExemplo();
                break;
            }
        }
    }

    /** @return array<int, array<string, string>> */
    public function produtores(): array { return $this->readItems('produtores.xml', 'produtores', 'produtor'); }
    /** @return array<int, array<string, string>> */
    public function culturas(): array { return $this->readItems('culturas.xml', 'culturas', 'cultura'); }
    /** @return array<int, array<string, string>> */
    public function talhoes(): array { return $this->readItems('talhoes.xml', 'talhoes', 'talhao'); }
    /** @return array<int, array<string, string>> */
    public function sensores(): array { return $this->readItems('sensores.xml', 'sensores', 'sensor'); }
    /** @return array<int, array<string, string>> */
    public function tecnologias(): array { return $this->readItems('tecnologias.xml', 'tecnologias', 'tecnologia'); }

    /** @return array<string, string> */
    public function configuracao(): array
    {
        $file = 'configuracao.xml';
        $path = $this->path($file);
        if (!file_exists($path)) {
            $this->safeWrite($path, $this->xmlHeader() . '<configuracao periodo_id="T1" periodo_nome="Safra" custo_agua="0.30" custo_energia="0.50" desconto="0.95" big_m="1000" teto_credito="60000" juros_credito="0.05" retorno_poupanca="0" />' . PHP_EOL);
        }
        $text = (string) file_get_contents($path);
        if (preg_match('/<configuracao\b([^>]*)\/?>/u', $text, $m)) {
            return $this->parseAttributes($m[1]);
        }
        return [];
    }

    /** @param array<string, string|int|float> $data */
    public function addProdutor(array $data): void
    {
        $items = $this->produtores();
        $items[] = [
            'id' => $this->normalizeId((string) $data['id']),
            'nome' => trim((string) $data['nome']),
            'capital' => $this->numberString($data['capital'] ?? 0),
            'agua' => $this->numberString($data['agua'] ?? 0),
        ];
        $this->writeItems('produtores.xml', 'produtores', 'produtor', $items);
    }

    /** @param array<string, string|int|float> $data */
    public function addCultura(array $data): void
    {
        $items = $this->culturas();
        $preco = $this->numberString($data['preco'] ?? 0);
        $items[] = [
            'id' => $this->normalizeId((string) $data['id']),
            'nome' => trim((string) $data['nome']),
            'preco' => $preco,
            'custo' => $this->numberString($data['custo'] ?? 0),
            'produtividade' => $this->numberString($data['produtividade'] ?? 0),
            'agua_req' => $this->numberString($data['agua_req'] ?? 0),
            'bonus_precisao' => $this->numberString($data['bonus_precisao'] ?? 0),
            'preco_compra' => $this->numberString(($data['preco_compra'] ?? '') !== '' ? $data['preco_compra'] : $preco),
            'consumo' => $this->numberString($data['consumo'] ?? 0),
        ];
        $this->writeItems('culturas.xml', 'culturas', 'cultura', $items);
    }

    /** @param array<string, string|int|float> $data */
    public function addTalhao(array $data): void
    {
        $items = $this->talhoes();
        $items[] = [
            'id' => $this->normalizeId((string) $data['id']),
            'nome' => trim((string) $data['nome']),
            'produtor_id' => $this->normalizeId((string) $data['produtor_id']),
            'area' => $this->numberString($data['area'] ?? 0),
        ];
        $this->writeItems('talhoes.xml', 'talhoes', 'talhao', $items);
    }

    /** @param array<string, string|int|float> $data */
    public function addSensor(array $data): void
    {
        $items = $this->sensores();
        $items[] = [
            'id' => $this->normalizeId((string) $data['id']),
            'nome' => trim((string) $data['nome']),
            'custo' => $this->numberString($data['custo'] ?? 0),
            'cobertura' => $this->numberString(($data['cobertura'] ?? '') !== '' ? $data['cobertura'] : 0),
        ];
        $this->writeItems('sensores.xml', 'sensores', 'sensor', $items);
    }

    /** @param array<string, string|int|float> $data */
    public function addTecnologia(array $data): void
    {
        $items = $this->tecnologias();
        $items[] = [
            'id' => $this->normalizeId((string) $data['id']),
            'nome' => trim((string) $data['nome']),
            'custo' => $this->numberString($data['custo'] ?? 0),
            'cobertura' => $this->numberString($data['cobertura'] ?? 0),
            'eficiencia' => $this->numberString(($data['eficiencia'] ?? '') !== '' ? $data['eficiencia'] : 1),
        ];
        $this->writeItems('tecnologias.xml', 'tecnologias', 'tecnologia', $items);
    }

    /** @param array<string, string|int|float> $data */
    public function saveConfiguracao(array $data): void
    {
        $attrs = [
            'periodo_id' => $this->normalizeId((string) ($data['periodo_id'] ?? 'T1')),
            'periodo_nome' => trim((string) ($data['periodo_nome'] ?? 'Período 1')),
            'custo_agua' => $this->numberString($data['custo_agua'] ?? 0),
            'custo_energia' => $this->numberString($data['custo_energia'] ?? 0),
            'desconto' => $this->numberString($data['desconto'] ?? 1),
            'big_m' => $this->numberString($data['big_m'] ?? 1000),
            'teto_credito' => $this->numberString($data['teto_credito'] ?? 0),
            'juros_credito' => $this->numberString($data['juros_credito'] ?? 0),
            'retorno_poupanca' => $this->numberString($data['retorno_poupanca'] ?? 0),
        ];
        $xml = $this->xmlHeader() . '<configuracao' . $this->attrsToString($attrs) . ' />' . PHP_EOL;
        $this->safeWrite($this->path('configuracao.xml'), $xml);
    }

    public function resetExemplo(): void
    {
        $this->safeWrite($this->path('produtores.xml'), $this->xmlHeader() . '<produtores>' . PHP_EOL . '  <produtor id="F1" nome="Família 1" capital="20000" agua="6000" />' . PHP_EOL . '</produtores>' . PHP_EOL);
        $this->safeWrite($this->path('culturas.xml'), $this->xmlHeader() . '<culturas>' . PHP_EOL . '  <cultura id="tomate" nome="Tomate de mesa" preco="2000" custo="50000" produtividade="80" agua_req="5000" bonus_precisao="18" preco_compra="2000" consumo="0" />' . PHP_EOL . '  <cultura id="alface" nome="Alface" preco="1200" custo="18000" produtividade="25" agua_req="2500" bonus_precisao="2.5" preco_compra="1200" consumo="0" />' . PHP_EOL . '</culturas>' . PHP_EOL);
        $this->safeWrite($this->path('talhoes.xml'), $this->xmlHeader() . '<talhoes>' . PHP_EOL . '  <talhao id="S1" nome="Horta familiar" produtor_id="F1" area="1.0" />' . PHP_EOL . '</talhoes>' . PHP_EOL);
        $this->safeWrite($this->path('sensores.xml'), $this->xmlHeader() . '<sensores>' . PHP_EOL . '  <sensor id="umidadeSolo" nome="Sensor de Umidade (baixo custo)" custo="300" cobertura="0.5" />' . PHP_EOL . '  <sensor id="umidadeSoloPro" nome="Sensor de Umidade Pro" custo="500" cobertura="1.0" />' . PHP_EOL . '</sensores>' . PHP_EOL);
        $this->safeWrite($this->path('tecnologias.xml'), $this->xmlHeader() . '<tecnologias>' . PHP_EOL . '  <tecnologia id="gota250" nome="Kit Gotejamento 250 m2" custo="350" cobertura="0.025" eficiencia="1500" />' . PHP_EOL . '  <tecnologia id="gota500" nome="Kit Gotejamento 500 m2" custo="650" cobertura="0.05" eficiencia="1500" />' . PHP_EOL . '  <tecnologia id="gotaHectare" nome="Kit Gotejamento por Hectare" custo="10000" cobertura="1.0" eficiencia="1500" />' . PHP_EOL . '</tecnologias>' . PHP_EOL);
        $this->safeWrite($this->path('configuracao.xml'), $this->xmlHeader() . '<configuracao periodo_id="T1" periodo_nome="Safra" custo_agua="0.30" custo_energia="0.50" desconto="0.95" big_m="1000" teto_credito="60000" juros_credito="0.05" retorno_poupanca="0" />' . PHP_EOL);
    }

    /** @return array<int, array<string, string>> */
    private function readItems(string $file, string $rootName, string $itemName): array
    {
        $path = $this->path($file);
        if (!file_exists($path)) {
            $this->safeWrite($path, $this->xmlHeader() . '<' . $rootName . '/>' . PHP_EOL);
        }
        $text = (string) file_get_contents($path);
        $items = [];
        if (preg_match_all('/<' . preg_quote($itemName, '/') . '\b([^>]*)\/?>/u', $text, $matches)) {
            foreach ($matches[1] as $attrText) {
                $items[] = $this->parseAttributes($attrText);
            }
        }
        return $items;
    }

    /** @param array<int, array<string, string>> $items */
    private function writeItems(string $file, string $rootName, string $itemName, array $items): void
    {
        $xml = $this->xmlHeader() . '<' . $rootName . '>' . PHP_EOL;
        foreach ($items as $item) {
            $xml .= '  <' . $itemName . $this->attrsToString($item) . ' />' . PHP_EOL;
        }
        $xml .= '</' . $rootName . '>' . PHP_EOL;
        $this->safeWrite($this->path($file), $xml);
    }

    /** @return array<string, string> */
    private function parseAttributes(string $attrText): array
    {
        $attrs = [];
        if (preg_match_all('/([A-Za-z_][A-Za-z0-9_:-]*)\s*=\s*"([^"]*)"/u', $attrText, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $attrs[$m[1]] = html_entity_decode($m[2], ENT_QUOTES | ENT_XML1, 'UTF-8');
            }
        }
        return $attrs;
    }

    /** @param array<string, string|int|float> $attrs */
    private function attrsToString(array $attrs): string
    {
        $parts = [];
        foreach ($attrs as $key => $value) {
            $parts[] = $key . '="' . htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8') . '"';
        }
        return empty($parts) ? '' : ' ' . implode(' ', $parts);
    }


    private function safeWrite(string $path, string $content): void
    {
        if (class_exists('Bootstrap')) {
            Bootstrap::writeFile($path, $content);
            return;
        }
        @file_put_contents($path, $content);
        @chmod($path, 0777);
    }

    private function path(string $file): string
    {
        return rtrim($this->baseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $file;
    }

    private function xmlHeader(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
    }

    private function normalizeId(string $value): string
    {
        $value = trim($value);
        if (function_exists('iconv')) {
            $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
        }
        $value = preg_replace('/[^A-Za-z0-9_]+/', '_', $value) ?? $value;
        $value = trim($value, '_');
        return $value !== '' ? $value : 'item_' . date('His');
    }

    private function numberString(string|int|float $value): string
    {
        $v = str_replace(',', '.', (string) $value);
        return (string) (float) $v;
    }
}
