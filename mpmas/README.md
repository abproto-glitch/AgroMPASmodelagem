# AgroMPMAS IoT — Reformulação corrigida (PHP/XML + GLPK/CBC)

Protótipo local em PHP puro (XAMPP/Ubuntu) que gera um modelo de **Programação Linear
Inteira Mista (MILP)** a partir de arquivos XML, exporta para o formato **CPLEX-LP** e
resolve com **GLPK** (`glpsol`) ou, alternativamente, **CBC**.

Esta versão é a **reformulação corrigida**: corrige os vínculos econômicos e
tecnológicos que, na versão original, faziam a irrigação inteligente e o IoT entrarem
apenas como custo (e portanto nunca serem adotados pelo otimizador). Veja
`docs/agrompmas_formulation.pdf` para a formulação completa (modelo original,
diagnóstico e modelo corrigido).

## O que mudou em relação ao protótipo original

Resumo dos vínculos adicionados (detalhe e equações no PDF em `docs/`):

- **Catálogo de kits com seleção de modelo** — cada modelo de kit `j` tem custo por
  unidade `custo` e cobertura `cap` (em ha por unidade). O produtor escolhe **no máximo um
  modelo** (`sum z_j <= 1`) e o número inteiro de unidades `m_j`; a área irrigada respeita
  a capacidade comprada (`sum a <= cap_j * m_j`). Modelos pequenos (250–500 m²) e por
  hectare convivem no mesmo catálogo.
- **Catálogo de sensores com seleção de modelo** — cada modelo de sensor `d` tem custo por
  unidade e cobertura `kappa` (ha por sensor). Escolhe-se **no máximo um modelo**
  (`sum y_d <= 1`) e o número inteiro de sensores `n_d`; a área monitorada respeita
  `sum g <= sum kappa_d * n_d`.
- **Custo por unidade** — o investimento incide por **unidade comprada**
  (`-sum custo_j*m_j - sum custo_d*n_d`), não mais por um binário de adoção. Assim o
  solver decide *qual* modelo e *quantas* unidades, comparando custo-benefício.
- **Eficiência hídrica `sigma`** — o gotejamento poupa água: `sum r*x - sum sigma*a <= w`.
- **Bônus de produtividade de precisão `beta`** — `Y <= ybar*x + beta*g`, onde `g` é a
  área monitorada por sensor sob gotejamento (`g <= x`, `g <= sum a`).
- **Crédito com teto e juros** (`cr <= teto`, `-rho*cr` na objetivo) e **poupança com
  retorno** (`+eta*sav`) — antes o crédito era livre e ilimitado.
- **Balanço de consumo** — `sum Y + qbuy - qsell >= C` — dá sentido à compra `qbuy`,
  que antes era uma variável solta.

Com os dados de exemplo (caso calibrado de **horticultura familiar irrigada em Goiás** ---
tomate de mesa em gotejamento, parâmetros de Embrapa/Seapa/Pronaf e da literatura), a
solução ótima passa de **R$ 106.750,00** (sem adoção) para **R$ 132.249,98** (+23,9%). O
otimizador **seleciona o kit por hectare (1 unidade, R$ 10.000)** e o **sensor de umidade
Pro (1 unidade, R$ 500)**, aplicando precisão em todo o 1 ha: o tomate sobe de **80 para
98 t/ha** e a água aplicada cai **30%** (5.000 → 3.500 m³/ha). A análise de sensibilidade
revela um **limiar de crédito**: abaixo de ~R$ 30 mil de crédito do Pronaf a família **não
consegue adotar** a precisão (o crédito mal cobre o custo de produção), expondo a barreira
de **capital** à adoção de tecnologia pelo pequeno produtor.

## Instalação rápida (XAMPP)

1. Descompacte em `/opt/lampp/htdocs/app/` (a pasta final deve ficar
   `/opt/lampp/htdocs/app/mpmas/`).
2. Opcional (protótipo local): `cd /opt/lampp/htdocs/app && sudo chmod -R 777 mpmas`
3. Acesse `http://localhost/app/mpmas/`.

Ao abrir, o sistema cria `dados/` e `output/` e os XML iniciais se não existirem.

## Solvers

Caminhos esperados: `/usr/bin/glpsol` e `/usr/bin/cbc`.

```bash
sudo apt-get update
sudo apt-get install -y glpk-utils coinor-cbc
```

A aba **Diagnóstico** mostra permissões, disponibilidade de GLPK/CBC e da função `exec`.

## Uso

- **Cadastros / Configuração**: editam os XML em `dados/` (já com os novos parâmetros).
- **Gerar modelo**: grava `output/modelo.lp`.
- **Resolver**: gera o LP e resolve (GLPK e, se ausente, CBC); resultado em
  `output/resultado.txt` e log em `output/solver.log`.
- **Linha de comando** (sem navegador): `php gerar_e_resolver.php`

### Dashboard: indicadores e plano por cultura

O painel **Indicadores da solução** mostra o **resultado econômico total da propriedade**
(função objetivo) e, abaixo, uma tabela **Plano por cultura** com área plantada, colhida,
vendida, área sob precisão e receita de cada cultura — deixando claro de qual cultura vem
o resultado (no exemplo, todo o tomate; a alface fica fora do plano por ser menos
lucrativa por hectare). Em seguida vêm os **totais da propriedade**.

> Observação técnica: o `glpsol -o` quebra nomes de variáveis com mais de 12 caracteres em
> duas linhas. O `ResultParser` trata essa quebra (e o formato do CBC); sem isso,
> variáveis de nome longo (`x_tomate_...`, `a_gotaHectare_...`, `Y_...`) apareciam como
> zero no dashboard.

## Novos parâmetros no XML (`dados/`)

`configuracao.xml` (parâmetros globais):

| atributo            | significado                                               |
|---------------------|-----------------------------------------------------------|
| `custo_agua`        | custo por m³ de água aplicada                             |
| `custo_energia`     | custo de energia por unidade de água/irrigação            |
| `teto_credito`      | limite superior do crédito `cr`                           |
| `juros_credito`     | rho: juros sobre o crédito                                |
| `retorno_poupanca`  | eta: retorno da poupança                                  |

`tecnologias.xml` (catálogo de kits de gotejamento, **um modelo por linha**):

| atributo     | significado                                               |
|--------------|-----------------------------------------------------------|
| `custo`      | custo por **unidade** do kit                              |
| `cobertura`  | `cap`: hectares cobertos por **uma unidade** do kit       |
| `eficiencia` | sigma: água poupada por ha irrigado com o kit             |

`sensores.xml` (catálogo de sensores, **um modelo por linha**):

| atributo     | significado                                               |
|--------------|-----------------------------------------------------------|
| `custo`      | custo por **unidade** do sensor                           |
| `cobertura`  | `kappa`: hectares monitorados por **um sensor**           |

`culturas.xml` (por cultura):

| atributo         | significado                                               |
|------------------|-----------------------------------------------------------|
| `bonus_precisao` | beta: produtividade extra por ha monitorado por sensor    |
| `preco_compra`   | pi: preço de compra (vazio usa o preço de venda)          |
| `consumo`        | C: consumo próprio mínimo da cultura                       |

> Pela interface, o produtor cadastra quantos modelos de kit e de sensor quiser, com seu
> **preço e cobertura**; o otimizador escolhe um modelo de cada e o número de unidades.

`produtores.xml` aceita opcionalmente `teto_credito` por produtor (senão usa o global).

## Estrutura

```
mpmas/
├── index.php                 # interface web
├── gerar_e_resolver.php      # execução por linha de comando
├── dados/                    # XML: tecnologias.xml (kits), sensores.xml, culturas.xml...
├── output/                   # modelo.lp, resultado.txt, solver.log
├── model/                    # DecisionVariable, Constraint, ObjectiveFunction
├── domain/                   # entidades (produtor, cultura, talhão, sensor, etc.)
├── service/
│   ├── SmartIrrigationMpmasModel.php  # GERADOR DO MODELO CORRIGIDO
│   ├── LpExporter.php        # exportação para formato LP
│   ├── GlpkSolver.php / CbcSolver.php
├── lib/                      # Bootstrap, DataStore (XML), ModelFactory, ResultParser
└── docs/
    ├── artigo_agrompmas_ptbr.pdf    # ARTIGO completo em PT-BR (formulação + catálogo de kits/sensores)
    └── agrompmas_formulation.pdf    # formulação em inglês (original + diagnóstico + corrigida)
```

## Observação

Os valores de sigma, beta, juros etc. são ilustrativos e defensáveis para a instância
de exemplo; calibre-os com dados reais antes de publicar conclusões empíricas. Versão
propositalmente permissiva para uso **local e acadêmico**; não use em produção.
