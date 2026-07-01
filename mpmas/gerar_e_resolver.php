<?php
declare(strict_types=1);
/**
 * Execucao por linha de comando (sem navegador):
 *   php gerar_e_resolver.php
 * Gera output/modelo.lp a partir dos XML em dados/ e tenta resolver com GLPK e depois CBC.
 */
require_once __DIR__ . '/model/DecisionVariable.php';
require_once __DIR__ . '/model/Constraint.php';
require_once __DIR__ . '/model/ObjectiveFunction.php';
require_once __DIR__ . '/domain/FarmHousehold.php';
require_once __DIR__ . '/domain/Crop.php';
require_once __DIR__ . '/domain/LandSector.php';
require_once __DIR__ . '/domain/TimePeriod.php';
require_once __DIR__ . '/domain/IrrigationTechnology.php';
require_once __DIR__ . '/domain/IoTDevice.php';
require_once __DIR__ . '/service/SmartIrrigationMpmasModel.php';
require_once __DIR__ . '/service/LpExporter.php';
require_once __DIR__ . '/service/GlpkSolver.php';
require_once __DIR__ . '/service/CbcSolver.php';
require_once __DIR__ . '/lib/Bootstrap.php';
require_once __DIR__ . '/lib/DataStore.php';
require_once __DIR__ . '/lib/ModelFactory.php';
require_once __DIR__ . '/lib/ResultParser.php';

$base = __DIR__;
Bootstrap::init($base);
$store = new DataStore($base . '/dados');
$lp = $base . '/output/modelo.lp';
$res = $base . '/output/resultado.txt';
$log = $base . '/output/solver.log';

$model = ModelFactory::fromXml($store);
(new LpExporter())->export($model, $lp);
echo "Modelo LP gerado: {$lp}\n";
echo "Variaveis: " . count($model->getVariables()) . " | Restricoes: " . count($model->getConstraints()) . "\n";

$glpk = new GlpkSolver('/usr/bin/glpsol');
$cbc  = new CbcSolver('/usr/bin/cbc');
if ($glpk->isAvailable()) {
    echo "Solver: GLPK\n" . $glpk->solve($lp, $res) . "\n";
} elseif ($cbc->isAvailable()) {
    echo "Solver: CBC\n" . $cbc->solve($lp, $res) . "\n";
} else {
    echo "Nenhum solver encontrado em /usr/bin/glpsol ou /usr/bin/cbc.\n";
}
$resultText = file_exists($res) ? (string) file_get_contents($res) : '';
$obj = ResultParser::objective($resultText);
echo "Funcao objetivo: " . ($obj === null ? 'nao identificada' : number_format($obj, 2, ',', '.')) . "\n";
Bootstrap::writeFile($log, "Execucao CLI em " . date('d/m/Y H:i:s') . PHP_EOL);
