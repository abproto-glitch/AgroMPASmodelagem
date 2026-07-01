<?php
declare(strict_types=1);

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

function h(string|int|float|null $value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function n(float|int|string|null $value): string { return number_format((float) $value, 2, ',', '.'); }
function active(string $name, string $tab): string { return $name === $tab ? 'class="active"' : ''; }
function redirectTo(string $tab, string $msg = ''): never {
    $url = '?tab=' . rawurlencode($tab);
    if ($msg !== '') { $url .= '&msg=' . rawurlencode($msg); }
    header('Location: ' . $url);
    exit;
}

$baseDir = __DIR__;
Bootstrap::init($baseDir);
$dadosDir = $baseDir . '/dados';
$outputDir = $baseDir . '/output';

$store = new DataStore($dadosDir);
$tab = $_GET['tab'] ?? 'dashboard';
$message = $_GET['msg'] ?? '';
$error = '';
$lpPath = $outputDir . '/modelo.lp';
$resultPath = $outputDir . '/resultado.txt';
$logPath = $outputDir . '/solver.log';

try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $action = $_POST['action'] ?? '';
        if ($action === 'add_produtor') { $store->addProdutor($_POST); redirectTo('cadastros', 'Produtor cadastrado.'); }
        if ($action === 'add_cultura') { $store->addCultura($_POST); redirectTo('cadastros', 'Cultura cadastrada.'); }
        if ($action === 'add_talhao') { $store->addTalhao($_POST); redirectTo('cadastros', 'Talhão cadastrado.'); }
        if ($action === 'add_sensor') { $store->addSensor($_POST); redirectTo('cadastros', 'Sensor cadastrado.'); }
        if ($action === 'add_tecnologia') { $store->addTecnologia($_POST); redirectTo('cadastros', 'Kit de gotejamento cadastrado.'); }
        if ($action === 'save_config') { $store->saveConfiguracao($_POST); redirectTo('configuracao', 'Configuração salva.'); }
        if ($action === 'reset') { $store->resetExemplo(); redirectTo('cadastros', 'Dados de exemplo restaurados.'); }
        if ($action === 'generate_model') {
            $model = ModelFactory::fromXml($store);
            (new LpExporter())->export($model, $lpPath);
            Bootstrap::deleteFile($resultPath);
            Bootstrap::writeFile($resultPath, '');
            Bootstrap::writeFile($logPath, 'Modelo LP gerado em ' . date('d/m/Y H:i:s') . PHP_EOL);
            Bootstrap::chmodRecursive($baseDir);
            redirectTo('modelo', 'Modelo LP gerado com sucesso.');
        }
        if ($action === 'solve_model') {
            $model = ModelFactory::fromXml($store);
            (new LpExporter())->export($model, $lpPath);
            Bootstrap::deleteFile($resultPath);
            Bootstrap::writeFile($resultPath, '');
            $glpk = new GlpkSolver('/usr/bin/glpsol');
            $cbc = new CbcSolver('/usr/bin/cbc');
            if ($glpk->isAvailable()) {
                $solverLog = "Solver usado: GLPK\n" . $glpk->solve($lpPath, $resultPath);
            } elseif ($cbc->isAvailable()) {
                $solverLog = "Solver usado: CBC\n" . $cbc->solve($lpPath, $resultPath);
            } else {
                $solverLog = "Nenhum solver encontrado. Caminhos esperados: /usr/bin/glpsol e /usr/bin/cbc.";
            }
            if (!file_exists($resultPath) || trim((string) @file_get_contents($resultPath)) === '') {
                Bootstrap::writeFile($resultPath, "O solver foi executado, mas não gerou arquivo de resultado. Verifique o log acima.\n");
            }
            Bootstrap::writeFile($logPath, $solverLog);
            Bootstrap::chmodRecursive($baseDir);
            redirectTo('resolver', 'Execução concluída. Confira o resultado.');
        }
    }
} catch (Throwable $e) {
    $error = $e->getMessage();
}

$produtores = $store->produtores();
$culturas = $store->culturas();
$talhoes = $store->talhoes();
$sensores = $store->sensores();
$tecnologias = $store->tecnologias();
$config = $store->configuracao();
$model = ModelFactory::fromXml($store);
$lpText = file_exists($lpPath) ? (string) file_get_contents($lpPath) : '';
$resultText = file_exists($resultPath) ? (string) file_get_contents($resultPath) : '';
$solverLog = file_exists($logPath) ? (string) file_get_contents($logPath) : '';
$vars = $resultText !== '' ? ResultParser::variables($resultText) : [];
$objective = $resultText !== '' ? ResultParser::objective($resultText) : null;
$metrics = ResultParser::metrics($vars, $culturas);
$perCrop = ResultParser::perCrop($vars, $culturas);
$variableCount = count($model->getVariables());
$constraintCount = count($model->getConstraints());
$glpkAvailable = (new GlpkSolver('/usr/bin/glpsol'))->isAvailable();
$cbcAvailable = (new CbcSolver('/usr/bin/cbc'))->isAvailable();
$diagnostics = Bootstrap::diagnostics($baseDir);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MPMAS IoT - Sistema Web XML</title>
<style>
:root{--bg:#f3f6f4;--card:#fff;--primary:#1f6f43;--dark:#153f2a;--muted:#66746b;--line:#dbe5df;--soft:#eaf5ef;--warn:#fff6df;--danger:#ffe8e8;}
*{box-sizing:border-box} body{margin:0;font-family:Arial,Helvetica,sans-serif;background:var(--bg);color:#18231d;line-height:1.45} header{background:linear-gradient(135deg,var(--primary),var(--dark));color:#fff;padding:26px 24px} header h1{margin:0 0 6px;font-size:28px} header p{margin:0;opacity:.95} main{max-width:1260px;margin:0 auto;padding:20px} nav{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 18px} nav a{background:#fff;border:1px solid var(--line);border-radius:999px;padding:9px 13px;text-decoration:none;color:var(--dark);font-weight:bold} nav a.active{background:var(--primary);color:white;border-color:var(--primary)} .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px}.grid2{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:14px}.card{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:16px;margin-bottom:14px;box-shadow:0 2px 10px rgba(0,0,0,.035)} h2,h3{margin-top:0;color:var(--dark)} .metric strong{display:block;font-size:27px;color:var(--primary)} .metric span,.muted{color:var(--muted)} label{display:block;font-weight:bold;margin:10px 0 4px} input,select{width:100%;padding:10px;border:1px solid var(--line);border-radius:8px;background:#fff} button{border:0;border-radius:8px;background:var(--primary);color:#fff;padding:10px 14px;font-weight:bold;cursor:pointer;margin-top:12px} button.secondary{background:#6c757d} button.danger{background:#a13a3a} table{width:100%;border-collapse:collapse;font-size:14px} th,td{border-bottom:1px solid var(--line);padding:8px;text-align:left} th{background:#f7faf8} pre{white-space:pre;overflow:auto;max-height:520px;background:#f7faf8;border:1px solid var(--line);border-radius:8px;padding:12px}.msg{background:var(--soft);border:1px solid #b8dbc7;color:var(--dark);padding:10px;border-radius:8px;margin-bottom:12px}.err{background:var(--danger);border:1px solid #e0aaa7;color:#7a2020;padding:10px;border-radius:8px;margin-bottom:12px}.badge{display:inline-block;padding:4px 9px;border-radius:999px;background:var(--soft);color:var(--dark);font-weight:bold}.bar{height:22px;background:#edf2ef;border-radius:999px;overflow:hidden;border:1px solid var(--line)}.bar span{display:block;height:100%;background:var(--primary);min-width:3px}.actions{display:flex;gap:10px;flex-wrap:wrap}.small{font-size:13px}.hint{display:block;font-size:12px;color:var(--muted);font-weight:normal;margin:3px 0 2px}.codepath{font-family:monospace;background:#f7faf8;border:1px solid var(--line);padding:2px 5px;border-radius:5px}</style>
</head>
<body>
<header>
  <h1>AgroMPMAS IoT - Reformulação corrigida</h1>
  <p>Formulação MILP com vínculos econômicos e tecnológicos corrigidos: irrigação inteligente e IoT com papel produtivo. Geração LP, resolução GLPK/CBC e dashboard.</p>
</header>
<main>
<nav>
  <a <?= active('dashboard',$tab) ?> href="?tab=dashboard">Dashboard</a>
  <a <?= active('cadastros',$tab) ?> href="?tab=cadastros">Cadastros</a>
  <a <?= active('configuracao',$tab) ?> href="?tab=configuracao">Configuração</a>
  <a <?= active('modelo',$tab) ?> href="?tab=modelo">Gerar modelo</a>
  <a <?= active('resolver',$tab) ?> href="?tab=resolver">Resolver</a>
  <a <?= active('xml',$tab) ?> href="?tab=xml">XML</a>
  <a <?= active('diagnostico',$tab) ?> href="?tab=diagnostico">Diagnóstico</a>
</nav>
<?php if ($message !== ''): ?><div class="msg"><?= h($message) ?></div><?php endif; ?>
<?php if ($error !== ''): ?><div class="err"><?= h($error) ?></div><?php endif; ?>

<?php if ($tab === 'dashboard'): ?>
<div class="grid">
  <div class="card metric"><strong><?= h(count($produtores)) ?></strong><span>produtores</span></div>
  <div class="card metric"><strong><?= h(count($culturas)) ?></strong><span>culturas</span></div>
  <div class="card metric"><strong><?= h(count($talhoes)) ?></strong><span>talhões</span></div>
  <div class="card metric"><strong><?= h(count($sensores)) ?></strong><span>sensores</span></div>
  <div class="card metric"><strong><?= h($variableCount) ?></strong><span>variáveis</span></div>
  <div class="card metric"><strong><?= h($constraintCount) ?></strong><span>restrições</span></div>
</div>
<div class="card"><h2>Estado do sistema</h2><p><span class="badge">GLPK: <?= $glpkAvailable ? 'disponível' : 'não encontrado' ?></span> <span class="badge">CBC: <?= $cbcAvailable ? 'disponível' : 'não encontrado' ?></span> <span class="badge">dados/: <?= is_writable($dadosDir) ? 'gravável' : 'sem escrita' ?></span> <span class="badge">output/: <?= is_writable($outputDir) ? 'gravável' : 'sem escrita' ?></span></p><p class="muted">Protótipo local com bootstrap permissivo: ao abrir, o sistema tenta criar pastas/arquivos e aplicar <span class="codepath">chmod 777</span>.</p></div>
<div class="grid2">
  <div class="card"><h2>Indicadores da solução</h2><?php if ($resultText === ''): ?><p class="muted">Nenhuma solução encontrada ainda. Use a aba <strong>Resolver</strong>.</p><?php else: ?><p><strong>Lucro / função objetivo:</strong> <?= $objective === null ? 'não identificado' : n($objective) ?></p><p class="small muted">Este é o <strong>resultado econômico total da propriedade</strong> (receita de todas as culturas menos custos de produção, água, energia, kits, sensores e juros) — não o lucro de uma única cultura. Veja abaixo de onde ele vem.</p><?php $cultivadas = array_filter($perCrop, fn($c) => $c['plantada'] > 0.0001); if (!empty($cultivadas)): ?><h3 style="margin:.6rem 0 .2rem">Plano por cultura</h3><table class="small"><thead><tr><th>Cultura</th><th>Plantada (ha)</th><th>Colhida (un)</th><th>Vendida (un)</th><th>Precisão (ha)</th><th>Receita (R$)</th></tr></thead><tbody><?php foreach ($cultivadas as $c): ?><tr><td><strong><?= h($c['nome']) ?></strong></td><td><?= n($c['plantada']) ?></td><td><?= n($c['colhida']) ?></td><td><?= n($c['vendida']) ?></td><td><?= n($c['precisao']) ?></td><td><?= n($c['receita']) ?></td></tr><?php endforeach; ?></tbody></table><p class="small muted">Culturas não listadas não entraram no plano ótimo (área = 0).</p><?php endif; ?><h3 style="margin:.8rem 0 .2rem">Totais da propriedade</h3><?php foreach(['area'=>'Área cultivada','irrigada'=>'Área irrigada (gotejamento)','precisao'=>'Área de precisão (sensor)','sensores'=>'Sensores adotados (un)','agua'=>'Consumo de água','energia'=>'Consumo de energia','adocao'=>'Adoção tecnológica/IoT','produtividade'=>'Produção/Produtividade','vendas'=>'Quantidade vendida'] as $k=>$label): $val=$metrics[$k]??0; $pct=min(100,max(2,$val*5)); ?><p class="small"><strong><?= h($label) ?>:</strong> <?= n($val) ?></p><div class="bar"><span style="width:<?= h($pct) ?>%"></span></div><?php endforeach; ?><?php endif; ?></div>
  <div class="card"><h2>Resumo operacional</h2><p>O sistema agora usa os arquivos XML em <span class="codepath">dados/</span> para montar o modelo matemático. O arquivo LP é salvo em <span class="codepath">output/modelo.lp</span> e o resultado do solver em <span class="codepath">output/resultado.txt</span>.</p><div class="actions"><form method="post"><input type="hidden" name="action" value="generate_model"><button>Gerar modelo</button></form><form method="post"><input type="hidden" name="action" value="solve_model"><button>Resolver</button></form></div></div>
</div>
<?php endif; ?>

<?php if ($tab === 'cadastros'): ?>
<div class="grid2">
  <div class="card"><h2>Produtores</h2><form method="post"><input type="hidden" name="action" value="add_produtor"><label>ID</label><input name="id" placeholder="F2" required><small class="hint">Identificador curto, sem espaços nem acentos (ex.: F1, tomate, S1).</small><label>Nome</label><input name="nome" required><label>Capital disponível</label><input name="capital" type="number" step="0.01" required><small class="hint">Capital de giro, em R$. Com o crédito, limita os gastos do plano.</small><label>Água disponível</label><input name="agua" type="number" step="0.01" required><small class="hint">Volume de água do período, em m³.</small><button>Cadastrar produtor</button></form></div>
  <div class="card"><h2>Culturas</h2><form method="post"><input type="hidden" name="action" value="add_cultura"><label>ID</label><input name="id" placeholder="milho" required><small class="hint">Identificador curto, sem espaços nem acentos (ex.: F1, tomate, S1).</small><label>Nome</label><input name="nome" required><label>Preço de venda</label><input name="preco" type="number" step="0.01" required><small class="hint">Preço por unidade colhida, em R$/un.</small><label>Custo de cultivo</label><input name="custo" type="number" step="0.01" required><small class="hint">Custo por hectare plantado, em R$/ha.</small><label>Produtividade potencial</label><input name="produtividade" type="number" step="0.01" required><small class="hint">Produção esperada por hectare sem precisão, em un/ha.</small><label>Necessidade hídrica por área</label><input name="agua_req" type="number" step="0.01" required><small class="hint">Água exigida por hectare plantado, em m³/ha.</small><label>Bônus de precisão (β, produtividade extra por ha monitorado)</label><input name="bonus_precisao" type="number" step="0.01" value="0"><small class="hint">Produção extra por hectare com sensor + gotejamento, em un/ha (valor absoluto, não %). 0 = sem ganho.</small><label>Preço de compra (vazio = preço de venda)</label><input name="preco_compra" type="number" step="0.01"><small class="hint">Preço de compra no mercado, em R$/un. Vazio = usa o preço de venda.</small><label>Consumo próprio (C)</label><input name="consumo" type="number" step="0.01" value="0"><small class="hint">Quantidade fixa reservada à família, em unidades (não é %).</small><button>Cadastrar cultura</button></form></div>
  <div class="card"><h2>Talhões</h2><form method="post"><input type="hidden" name="action" value="add_talhao"><label>ID</label><input name="id" placeholder="S2" required><small class="hint">Identificador curto, sem espaços nem acentos (ex.: F1, tomate, S1).</small><label>Nome</label><input name="nome" required><label>Produtor responsável</label><select name="produtor_id"><?php foreach($produtores as $p): ?><option value="<?= h($p['id'] ?? '') ?>"><?= h(($p['id'] ?? '') . ' - ' . ($p['nome'] ?? '')) ?></option><?php endforeach; ?></select><small class="hint">Produtor dono deste talhão.</small><label>Área disponível</label><input name="area" type="number" step="0.01" required><small class="hint">Tamanho do talhão, em hectares.</small><button>Cadastrar talhão</button></form></div>
  <div class="card"><h2>Sensores</h2><form method="post"><input type="hidden" name="action" value="add_sensor"><label>ID</label><input name="id" placeholder="temperatura" required><small class="hint">Identificador curto, sem espaços nem acentos (ex.: F1, tomate, S1).</small><label>Nome</label><input name="nome" required><label>Custo do sensor</label><input name="custo" type="number" step="0.01" required><small class="hint">Preço de UMA unidade do sensor, em R$.</small><label>Cobertura (κ, hectares por sensor)</label><input name="cobertura" type="number" step="0.01" value="4"><small class="hint">Hectares que UMA unidade cobre (ha/sensor); o solver decide a quantidade.</small><button>Cadastrar sensor</button></form></div><div class="card"><h2>Kits de gotejamento</h2><p class="small muted">Cada modelo cobre uma área (em ha) e tem um custo por unidade. Ex.: 250 m²→0,025 ha; 500 m²→0,05 ha; por hectare→1 ha.</p><form method="post"><input type="hidden" name="action" value="add_tecnologia"><label>ID</label><input name="id" placeholder="gotaHectare" required><small class="hint">Identificador curto, sem espaços nem acentos (ex.: F1, tomate, S1).</small><label>Nome</label><input name="nome" required><label>Custo por unidade (R$)</label><input name="custo" type="number" step="0.01" required><small class="hint">Preço de UMA unidade do kit, em R$.</small><label>Cobertura por unidade (ha)</label><input name="cobertura" type="number" step="0.001" required><small class="hint">Hectares por unidade. Ex.: 250 m²=0,025; 500 m²=0,05; hectare=1.</small><label>Eficiência hídrica σ (água poupada por ha)</label><input name="eficiencia" type="number" step="0.01" value="1.0"><small class="hint">Água poupada por hectare irrigado com este kit, em m³/ha.</small><button>Cadastrar kit</button></form></div>
</div>
<div class="card"><h2>Registros atuais</h2><div class="grid2"><div><h3>Produtores</h3><?= tableHtml($produtores) ?></div><div><h3>Culturas</h3><?= tableHtml($culturas) ?></div><div><h3>Talhões</h3><?= tableHtml($talhoes) ?></div><div><h3>Sensores</h3><?= tableHtml($sensores) ?></div><div><h3>Kits de gotejamento</h3><?= tableHtml($tecnologias) ?></div></div><form method="post" onsubmit="return confirm('Restaurar dados de exemplo?');"><input type="hidden" name="action" value="reset"><button class="danger">Restaurar exemplo inicial</button></form></div>
<?php endif; ?>

<?php if ($tab === 'configuracao'): ?>
<div class="card"><h2>Configuração do modelo</h2><p class="small muted">Os kits de gotejamento e os sensores agora são cadastrados como catálogo (abas Cadastros). Aqui ficam apenas os parâmetros econômicos globais.</p><form method="post"><input type="hidden" name="action" value="save_config"><div class="grid"><div><label>ID do período</label><input name="periodo_id" value="<?= h($config['periodo_id'] ?? 'T1') ?>"></div><div><label>Nome do período</label><input name="periodo_nome" value="<?= h($config['periodo_nome'] ?? 'Período 1') ?>"></div><div><label>Custo unitário da água</label><input name="custo_agua" type="number" step="0.01" value="<?= h($config['custo_agua'] ?? 0) ?>"><small class="hint">Custo por m³ de água aplicada, em R$/m³.</small></div><div><label>Custo unitário da energia</label><input name="custo_energia" type="number" step="0.01" value="<?= h($config['custo_energia'] ?? 0) ?>"><small class="hint">Custo por unidade de energia da irrigação, em R$.</small></div><div><label>Fator de desconto</label><input name="desconto" type="number" step="0.01" value="<?= h($config['desconto'] ?? 1) ?>"><small class="hint">Desconto de valor futuro (0 a 1). Use 1 para período único.</small></div><div><label>Big M</label><input name="big_m" type="number" step="0.01" value="<?= h($config['big_m'] ?? 1000) ?>"><small class="hint">Constante auxiliar das restrições. Padrão 1000.</small></div><div><label>Teto de crédito</label><input name="teto_credito" type="number" step="0.01" value="<?= h($config['teto_credito'] ?? 0) ?>"><small class="hint">Crédito máximo que o produtor pode tomar, em R$.</small></div><div><label>Juros do crédito (ρ)</label><input name="juros_credito" type="number" step="0.01" value="<?= h($config['juros_credito'] ?? 0) ?>"><small class="hint">Juros sobre o crédito (ex.: 0,08 = 8%).</small></div><div><label>Retorno da poupança (η)</label><input name="retorno_poupanca" type="number" step="0.01" value="<?= h($config['retorno_poupanca'] ?? 0) ?>"><small class="hint">Rendimento da poupança (ex.: 0,05 = 5%). 0 desativa.</small></div></div><button>Salvar configuração</button></form></div>
<?php endif; ?>

<?php if ($tab === 'modelo'): ?>
<div class="card"><h2>Gerar modelo LP</h2><p>Este botão lê os XMLs da pasta <span class="codepath">dados/</span>, monta o modelo em memória e grava o arquivo <span class="codepath">output/modelo.lp</span>.</p><form method="post"><input type="hidden" name="action" value="generate_model"><button>GERAR MODELO</button></form></div>
<div class="card"><h2>Arquivo LP gerado</h2><p class="muted"><?= h($lpPath) ?></p><pre><?= h($lpText !== '' ? $lpText : 'Ainda não há modelo.lp gerado.') ?></pre></div>
<?php endif; ?>

<?php if ($tab === 'resolver'): ?>
<div class="card"><h2>Resolver modelo</h2><p>O sistema gera o LP novamente e tenta resolver primeiro com GLPK. Se o GLPK não estiver disponível, tenta CBC.</p><form method="post"><input type="hidden" name="action" value="solve_model"><button>RESOLVER</button></form></div>
<div class="grid2"><div class="card"><h2>Log do solver</h2><pre><?= h($solverLog !== '' ? $solverLog : 'Nenhum solver executado ainda.') ?></pre></div><div class="card"><h2>Resultado</h2><pre><?= h($resultText !== '' ? $resultText : 'Nenhum resultado gerado ainda.') ?></pre></div></div>
<?php endif; ?>

<?php if ($tab === 'xml'): ?>
<div class="grid2">
<?php foreach(['produtores.xml','culturas.xml','talhoes.xml','sensores.xml','tecnologias.xml','configuracao.xml'] as $file): ?>
  <div class="card"><h2><?= h($file) ?></h2><pre><?= h((string) file_get_contents($dadosDir . '/' . $file)) ?></pre></div>
<?php endforeach; ?>
</div>
<?php endif; ?>


<?php if ($tab === 'diagnostico'): ?>
<div class="card"><h2>Diagnóstico local do protótipo</h2><p>Esta tela mostra se o PHP/Apache consegue escrever nas pastas e executar os solvers.</p><table><thead><tr><th>Item</th><th>Status</th></tr></thead><tbody><?php foreach($diagnostics as $k => $v): ?><tr><td><?= h($k) ?></td><td><strong><?= h($v) ?></strong></td></tr><?php endforeach; ?></tbody></table><form method="post" style="margin-top:14px"><input type="hidden" name="action" value="solve_model"><button>Testar geração e resolução agora</button></form></div>
<div class="grid2"><div class="card"><h2>solver.log</h2><pre><?= h($solverLog !== '' ? $solverLog : 'Nenhum log.') ?></pre></div><div class="card"><h2>resultado.txt</h2><pre><?= h($resultText !== '' ? $resultText : 'Nenhum resultado.') ?></pre></div></div>
<?php endif; ?>

</main>
</body>
</html>
<?php
/** @param array<int, array<string, string>> $rows */
function tableHtml(array $rows): string
{
    if (empty($rows)) { return '<p class="muted">Nenhum registro.</p>'; }
    $keys = array_keys($rows[0]);
    $html = '<table><thead><tr>';
    foreach ($keys as $key) { $html .= '<th>' . h($key) . '</th>'; }
    $html .= '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $html .= '<tr>';
        foreach ($keys as $key) { $html .= '<td>' . h($row[$key] ?? '') . '</td>'; }
        $html .= '</tr>';
    }
    return $html . '</tbody></table>';
}
