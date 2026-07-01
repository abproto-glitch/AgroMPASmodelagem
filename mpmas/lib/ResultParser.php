<?php
declare(strict_types=1);

final class ResultParser
{
    /**
     * Lê os valores das variáveis a partir da saída do solver.
     *
     * Trata três formatos:
     *  - GLPK (`glpsol -o`) com nome curto (<=12 car.) em uma única linha;
     *  - GLPK com nome LONGO (>12 car.), que o glpsol QUEBRA em duas linhas
     *    (o nome sozinho numa linha e a atividade na linha seguinte);
     *  - CBC (`cbc ... solve solu arq`), "índice nome valor custo".
     *
     * O tratamento da quebra do GLPK é essencial: sem ele, variáveis de nome
     * longo (x_tomate_F1_T1_S1, a_gotaHectare_F1_T1_S1, Y_..., qsell_..., etc.)
     * eram lidas como zero, enquanto só as de nome curto (w_, e_) apareciam.
     *
     * @return array<string, float>
     */
    public static function variables(string $text): array
    {
        $vars = [];
        $lines = preg_split('/\R/', $text) ?: [];
        $pending = null; // nome longo aguardando a linha de atividade

        foreach ($lines as $line) {
            if (trim($line) === '') { continue; }

            // (1) Linha só com "  N nome_longo" (GLPK quebrou o nome) -> guarda o nome.
            if (preg_match('/^\s*\d+\s+([A-Za-z_][A-Za-z0-9_]*)\s*$/', $line, $m)) {
                $pending = $m[1];
                continue;
            }

            // (2) Linha de continuação do nome longo: (status opcional) + atividade.
            if ($pending !== null
                && preg_match('/^\s*\*?\s*(?:B|NL|NU|NF|NS)?\s+(-?\d+(?:\.\d+)?(?:[Ee][+-]?\d+)?)/', $line, $m)) {
                $vars[$pending] = (float) $m[1];
                $pending = null;
                continue;
            }
            $pending = null;

            // (3) GLPK em uma linha: "  N nome [status] atividade".
            if (preg_match('/^\s*\d+\s+([A-Za-z_][A-Za-z0-9_]*)\s+\*?\s*(?:B|NL|NU|NF|NS)?\s+(-?\d+(?:\.\d+)?(?:[Ee][+-]?\d+)?)/', $line, $m)) {
                $vars[$m[1]] = (float) $m[2];
                continue;
            }

            // (4) CBC: "  N nome valor [custo]".
            if (preg_match('/^\s*\d+\s+([A-Za-z_][A-Za-z0-9_]*)\s+(-?\d+(?:\.\d+)?(?:[Ee][+-]?\d+)?)/', $line, $m)) {
                $vars[$m[1]] = (float) $m[2];
                continue;
            }
        }
        return $vars;
    }

    public static function objective(string $text): ?float
    {
        if (preg_match('/Objective:\s+[^=]*=\s*(-?\d+(?:\.\d+)?(?:[Ee][+-]?\d+)?)/i', $text, $m)) {
            return (float) $m[1];
        }
        if (preg_match('/Objective value:\s*(-?\d+(?:\.\d+)?(?:[Ee][+-]?\d+)?)/i', $text, $m)) {
            return (float) $m[1];
        }
        // CBC escreve "... - objective value 36015.895" (sem dois-pontos)
        if (preg_match('/objective value\s+(-?\d+(?:\.\d+)?(?:[Ee][+-]?\d+)?)/i', $text, $m)) {
            return (float) $m[1];
        }
        return null;
    }

    /**
     * @param array<string, float> $vars
     * @return array<string, float>
     */
    public static function metrics(array $vars, array $culturas): array
    {
        $area = 0.0; $agua = 0.0; $energia = 0.0; $adocao = 0.0; $prod = 0.0; $vendas = 0.0; $irrigada = 0.0; $precisao = 0.0; $sensores = 0.0;
        foreach ($vars as $name => $value) {
            if (str_starts_with($name, 'x_')) { $area += $value; }
            if (str_starts_with($name, 'w_')) { $agua += $value; }
            if (str_starts_with($name, 'e_')) { $energia += $value; }
            if (str_starts_with($name, 'z_') || str_starts_with($name, 'iot_')) { $adocao += $value; }
            if (str_starts_with($name, 'Y_')) { $prod += $value; }
            if (str_starts_with($name, 'qsell_')) { $vendas += $value; }
            if (str_starts_with($name, 'a_')) { $irrigada += $value; }
            if (str_starts_with($name, 'g_')) { $precisao += $value; }
            if (str_starts_with($name, 'iot_')) { $sensores += $value; }
        }
        return ['area' => $area, 'agua' => $agua, 'energia' => $energia, 'adocao' => $adocao, 'produtividade' => $prod, 'vendas' => $vendas, 'irrigada' => $irrigada, 'precisao' => $precisao, 'sensores' => $sensores];
    }

    /**
     * Quebra do plano ótimo POR CULTURA: área plantada, colhida, vendida,
     * área sob precisão e receita estimada de cada cultura.
     *
     * @param array<string, float> $vars
     * @param array<int, array<string, string>> $culturas
     * @return array<int, array<string, mixed>>
     */
    public static function perCrop(array $vars, array $culturas): array
    {
        $out = [];
        foreach ($culturas as $c) {
            $id = $c['id'] ?? '';
            if ($id === '') { continue; }
            $preco = (float) ($c['preco'] ?? 0);
            $plant = 0.0; $colh = 0.0; $vend = 0.0; $prec = 0.0;
            foreach ($vars as $name => $value) {
                if (str_starts_with($name, "x_{$id}_"))     { $plant += $value; }
                if (str_starts_with($name, "Y_{$id}_"))     { $colh  += $value; }
                if (str_starts_with($name, "qsell_{$id}_")) { $vend  += $value; }
                if (str_starts_with($name, "g_{$id}_"))     { $prec  += $value; }
            }
            $out[] = [
                'id' => $id,
                'nome' => $c['nome'] ?? $id,
                'plantada' => $plant,
                'colhida' => $colh,
                'vendida' => $vend,
                'precisao' => $prec,
                'receita' => $vend * $preco,
            ];
        }
        return $out;
    }
}
