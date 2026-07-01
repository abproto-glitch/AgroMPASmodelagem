<?php
declare(strict_types=1);

require_once __DIR__ . '/../model/DecisionVariable.php';
require_once __DIR__ . '/../model/Constraint.php';
require_once __DIR__ . '/../model/ObjectiveFunction.php';
require_once __DIR__ . '/../domain/FarmHousehold.php';
require_once __DIR__ . '/../domain/Crop.php';
require_once __DIR__ . '/../domain/LandSector.php';
require_once __DIR__ . '/../domain/TimePeriod.php';
require_once __DIR__ . '/../domain/IrrigationTechnology.php';
require_once __DIR__ . '/../domain/IoTDevice.php';

/**
 * AgroMPMAS - Reformulacao corrigida com CATALOGO de kits e sensores.
 *
 * Novidades desta versao (alem das correcoes economicas/tecnologicas anteriores):
 *  - O kit de gotejamento e modelado como UNIDADE com CAPACIDADE: cada modelo j
 *    cobre cap_j hectares e custa c^kit_j por unidade; compra-se m_j unidades
 *    (inteiro). Assim o custo do kit escala por area (ou por kits pequenos de
 *    250-500 m^2, bastando ajustar cap_j).
 *  - O sensor tambem e unidade com capacidade: cada modelo d cobre kappa_d ha e
 *    custa c^sen_d por unidade; compra-se n_d unidades (inteiro).
 *  - SELECAO DE UM MODELO: o produtor escolhe no maximo um modelo de kit e um de
 *    sensor (sum_j z_j <= 1, sum_d ysen_d <= 1).
 *
 * Variaveis de selecao: z_j (kit), ysen_d (sensor). Unidades: m_j (kit), n_d
 * (sensor, nomeada iot_ no LP). O custo incide sobre as UNIDADES.
 */
final class SmartIrrigationMpmasModel
{
    private string $name;
    private float $waterUnitCost = 0.0;
    private float $energyUnitCost = 0.0;
    private float $discountFactor = 1.0;
    private float $bigM = 1000.0;
    private float $interestRate = 0.0;
    private float $savingsReturn = 0.0;
    private float $energyWaterCoef = 0.1;
    private float $energyTechCoef = 0.05;

    /** @var array<string, FarmHousehold> */ private array $households = [];
    /** @var array<string, Crop> */ private array $crops = [];
    /** @var array<string, LandSector> */ private array $sectors = [];
    /** @var array<string, TimePeriod> */ private array $periods = [];
    /** @var array<string, IrrigationTechnology> */ private array $technologies = [];
    /** @var array<string, IoTDevice> */ private array $devices = [];

    /** @var array<string, float> */ private array $areaAvailable = [];
    /** @var array<string, float> */ private array $waterAvailable = [];
    /** @var array<string, float> */ private array $capitalAvailable = [];
    /** @var array<string, float> */ private array $cropCost = [];
    /** @var array<string, float> */ private array $yieldPotential = [];
    /** @var array<string, float> */ private array $sellPrice = [];
    /** @var array<string, float> */ private array $cropWaterRequirement = [];
    /** @var array<string, float> */ private array $techInvestmentCost = []; // c^kit_j por unidade  (chave techId|periodId)
    /** @var array<string, float> */ private array $kitCoverage = [];        // cap_j (ha por kit)   (chave techId)
    /** @var array<string, float> */ private array $sensorCost = [];         // c^sen_d por unidade  (chave devId|periodId)
    /** @var array<string, float> */ private array $sensorCoverage = [];     // kappa_d (ha/sensor)  (chave devId)
    /** @var array<string, float> */ private array $waterSaving = [];        // sigma_j              (chave techId)
    /** @var array<string, float> */ private array $yieldBonus = [];         // beta_i               (chave cropId)
    /** @var array<string, float> */ private array $purchasePrice = [];      // pi_{i,t}
    /** @var array<string, float> */ private array $consumption = [];        // C_{i,t}
    /** @var array<string, float> */ private array $creditCeiling = [];      // CR_{k,t}

    /** @var array<string, DecisionVariable> */ private array $variables = [];
    /** @var Constraint[] */ private array $constraints = [];
    private ?ObjectiveFunction $objective = null;

    public function __construct(string $name = 'AgroMPMAS - catalogo (kits e sensores)')
    {
        $this->name = $name;
    }

    public function getName(): string { return $this->name; }

    public function setWaterUnitCost(float $v): void { $this->waterUnitCost = $v; }
    public function setEnergyUnitCost(float $v): void { $this->energyUnitCost = $v; }
    public function setDiscountFactor(float $v): void { $this->discountFactor = $v; }
    public function setBigM(float $v): void { $this->bigM = $v; }
    public function setInterestRate(float $v): void { $this->interestRate = $v; }
    public function setSavingsReturn(float $v): void { $this->savingsReturn = $v; }

    public function addHousehold(FarmHousehold $h): void { $this->households[$h->id] = $h; }
    public function addCrop(Crop $c): void { $this->crops[$c->id] = $c; }
    public function addSector(LandSector $s): void { $this->sectors[$s->id] = $s; }
    public function addPeriod(TimePeriod $p): void { $this->periods[$p->id] = $p; }
    public function addTechnology(IrrigationTechnology $t): void { $this->technologies[$t->id] = $t; }
    public function addDevice(IoTDevice $d): void { $this->devices[$d->id] = $d; }

    public function setAreaAvailable(string $k, string $t, string $s, float $v): void { $this->areaAvailable["{$k}|{$t}|{$s}"] = $v; }
    public function setWaterAvailable(string $k, string $t, float $v): void { $this->waterAvailable["{$k}|{$t}"] = $v; }
    public function setCapitalAvailable(string $k, string $t, float $v): void { $this->capitalAvailable["{$k}|{$t}"] = $v; }
    public function setCropCost(string $i, string $t, string $s, float $v): void { $this->cropCost["{$i}|{$t}|{$s}"] = $v; }
    public function setYieldPotential(string $i, string $t, string $s, float $v): void { $this->yieldPotential["{$i}|{$t}|{$s}"] = $v; }
    public function setSellPrice(string $i, string $t, float $v): void { $this->sellPrice["{$i}|{$t}"] = $v; }
    public function setCropWaterRequirement(string $i, string $t, string $s, float $v): void { $this->cropWaterRequirement["{$i}|{$t}|{$s}"] = $v; }
    public function setTechInvestmentCost(string $j, string $t, float $v): void { $this->techInvestmentCost["{$j}|{$t}"] = $v; }
    public function setKitCoverage(string $j, float $v): void { $this->kitCoverage[$j] = $v; }
    public function setSensorCost(string $d, string $t, float $v): void { $this->sensorCost["{$d}|{$t}"] = $v; }
    public function setSensorCoverage(string $d, float $v): void { $this->sensorCoverage[$d] = $v; }
    public function setWaterSaving(string $j, float $v): void { $this->waterSaving[$j] = $v; }
    public function setYieldBonus(string $i, float $v): void { $this->yieldBonus[$i] = $v; }
    public function setPurchasePrice(string $i, string $t, float $v): void { $this->purchasePrice["{$i}|{$t}"] = $v; }
    public function setConsumption(string $i, string $t, float $v): void { $this->consumption["{$i}|{$t}"] = $v; }
    public function setCreditCeiling(string $k, string $t, float $v): void { $this->creditCeiling["{$k}|{$t}"] = $v; }

    public function build(): void
    {
        $this->variables = [];
        $this->constraints = [];
        $this->objective = null;

        $this->declareVariables();
        $this->buildObjective();
        $this->buildLandConstraints();
        $this->buildWaterConstraints();
        $this->buildWaterDemandConstraints();
        $this->buildKitSelection();      // sum_j z_j <= 1
        $this->buildKitUnits();          // m_j <= UB_j z_j
        $this->buildKitCapacity();       // sum_s a_{j,s} <= cap_j m_j
        $this->buildDripCoverage();      // sum_j a <= sum_i x
        $this->buildSensorSelection();   // sum_d ysen_d <= 1
        $this->buildSensorUnits();       // n_d <= UB_d ysen_d
        $this->buildSensorCoverage();    // sum g <= sum_d kappa_d n_d
        $this->buildYieldConstraints();  // Y <= ybar x + beta g
        $this->buildPrecisionAreaConstraints(); // g <= x ; g <= sum_j a
        $this->buildSalesConstraints();
        $this->buildMaterialBalance();
        $this->buildCapitalConstraints();
        $this->buildEnergyDefinition();
    }

    public function getObjective(): ObjectiveFunction
    {
        if ($this->objective === null) {
            throw new RuntimeException('A funcao objetivo ainda nao foi construida.');
        }
        return $this->objective;
    }

    /** @return Constraint[] */
    public function getConstraints(): array { return $this->constraints; }
    /** @return array<string, DecisionVariable> */
    public function getVariables(): array { return $this->variables; }

    private function totalArea(string $k, string $t): float
    {
        $sum = 0.0;
        foreach ($this->sectors as $s) {
            $sum += $this->areaAvailable["{$k}|{$t}|{$s->id}"] ?? 0.0;
        }
        return $sum;
    }

    private function declareVariables(): void
    {
        foreach ($this->households as $k) {
            foreach ($this->periods as $t) {
                $ceiling = $this->creditCeiling["{$k->id}|{$t->id}"] ?? null;
                $this->addVariable(new DecisionVariable("cr_{$k->id}_{$t->id}", 'continuous', 0.0, $ceiling));
                $this->addVariable(new DecisionVariable("sav_{$k->id}_{$t->id}"));
                $this->addVariable(new DecisionVariable("e_{$k->id}_{$t->id}"));

                $area = $this->totalArea($k->id, $t->id);

                foreach ($this->technologies as $j) {
                    $cap = $this->kitCoverage[$j->id] ?? 0.0;
                    $ub = ($cap > 0.0) ? (float) ceil($area / $cap) : 0.0;
                    $this->addVariable(new DecisionVariable("z_{$j->id}_{$k->id}_{$t->id}", 'binary', 0.0, 1.0));
                    $this->addVariable(new DecisionVariable("mkit_{$j->id}_{$k->id}_{$t->id}", 'integer', 0.0, $ub));
                    foreach ($this->sectors as $s) {
                        $this->addVariable(new DecisionVariable("a_{$j->id}_{$k->id}_{$t->id}_{$s->id}"));
                    }
                }

                foreach ($this->devices as $d) {
                    $kappa = $this->sensorCoverage[$d->id] ?? 0.0;
                    $ub = ($kappa > 0.0) ? (float) ceil($area / $kappa) : 0.0;
                    $this->addVariable(new DecisionVariable("ysen_{$d->id}_{$k->id}_{$t->id}", 'binary', 0.0, 1.0));
                    $this->addVariable(new DecisionVariable("iot_{$d->id}_{$k->id}_{$t->id}", 'integer', 0.0, $ub));
                }

                foreach ($this->sectors as $s) {
                    $this->addVariable(new DecisionVariable("w_{$k->id}_{$t->id}_{$s->id}"));
                }

                foreach ($this->crops as $i) {
                    $this->addVariable(new DecisionVariable("qsell_{$i->id}_{$k->id}_{$t->id}"));
                    $this->addVariable(new DecisionVariable("qbuy_{$i->id}_{$k->id}_{$t->id}"));
                    foreach ($this->sectors as $s) {
                        $this->addVariable(new DecisionVariable("x_{$i->id}_{$k->id}_{$t->id}_{$s->id}"));
                        $this->addVariable(new DecisionVariable("Y_{$i->id}_{$k->id}_{$t->id}_{$s->id}"));
                        $this->addVariable(new DecisionVariable("g_{$i->id}_{$k->id}_{$t->id}_{$s->id}"));
                    }
                }
            }
        }
    }

    private function buildObjective(): void
    {
        $coeffs = [];
        foreach ($this->households as $k) {
            $timeIndex = 0;
            foreach ($this->periods as $t) {
                $discount = pow($this->discountFactor, $timeIndex);

                foreach ($this->crops as $i) {
                    $sell = $this->sellPrice["{$i->id}|{$t->id}"] ?? 0.0;
                    $buy = $this->purchasePrice["{$i->id}|{$t->id}"] ?? $sell;
                    $this->add($coeffs, "qsell_{$i->id}_{$k->id}_{$t->id}", $discount * $sell);
                    $this->add($coeffs, "qbuy_{$i->id}_{$k->id}_{$t->id}", -$discount * $buy);
                    foreach ($this->sectors as $s) {
                        $cost = $this->cropCost["{$i->id}|{$t->id}|{$s->id}"] ?? 0.0;
                        $this->add($coeffs, "x_{$i->id}_{$k->id}_{$t->id}_{$s->id}", -$discount * $cost);
                    }
                }
                foreach ($this->sectors as $s) {
                    $this->add($coeffs, "w_{$k->id}_{$t->id}_{$s->id}", -$discount * $this->waterUnitCost);
                }
                $this->add($coeffs, "e_{$k->id}_{$t->id}", -$discount * $this->energyUnitCost);

                // custo por UNIDADE de kit e por UNIDADE de sensor
                foreach ($this->technologies as $j) {
                    $cost = $this->techInvestmentCost["{$j->id}|{$t->id}"] ?? 0.0;
                    $this->add($coeffs, "mkit_{$j->id}_{$k->id}_{$t->id}", -$discount * $cost);
                }
                foreach ($this->devices as $d) {
                    $cost = $this->sensorCost["{$d->id}|{$t->id}"] ?? 0.0;
                    $this->add($coeffs, "iot_{$d->id}_{$k->id}_{$t->id}", -$discount * $cost);
                }

                $this->add($coeffs, "cr_{$k->id}_{$t->id}", -$discount * $this->interestRate);
                $this->add($coeffs, "sav_{$k->id}_{$t->id}", $discount * $this->savingsReturn);

                $timeIndex++;
            }
        }
        $this->objective = new ObjectiveFunction('max', $coeffs);
    }

    private function buildLandConstraints(): void
    {
        foreach ($this->households as $k) {
            foreach ($this->periods as $t) {
                foreach ($this->sectors as $s) {
                    $coeffs = [];
                    foreach ($this->crops as $i) {
                        $coeffs["x_{$i->id}_{$k->id}_{$t->id}_{$s->id}"] = 1.0;
                    }
                    $rhs = $this->areaAvailable["{$k->id}|{$t->id}|{$s->id}"] ?? 0.0;
                    $this->constraints[] = new Constraint("land_{$k->id}_{$t->id}_{$s->id}", $coeffs, '<=', $rhs);
                }
            }
        }
    }

    private function buildWaterConstraints(): void
    {
        foreach ($this->households as $k) {
            foreach ($this->periods as $t) {
                $coeffs = [];
                foreach ($this->sectors as $s) {
                    $coeffs["w_{$k->id}_{$t->id}_{$s->id}"] = 1.0;
                }
                $rhs = $this->waterAvailable["{$k->id}|{$t->id}"] ?? 0.0;
                $this->constraints[] = new Constraint("water_{$k->id}_{$t->id}", $coeffs, '<=', $rhs);
            }
        }
    }

    private function buildWaterDemandConstraints(): void
    {
        foreach ($this->households as $k) {
            foreach ($this->periods as $t) {
                foreach ($this->sectors as $s) {
                    $coeffs = ["w_{$k->id}_{$t->id}_{$s->id}" => -1.0];
                    foreach ($this->crops as $i) {
                        $req = $this->cropWaterRequirement["{$i->id}|{$t->id}|{$s->id}"] ?? 0.0;
                        $this->add($coeffs, "x_{$i->id}_{$k->id}_{$t->id}_{$s->id}", $req);
                    }
                    foreach ($this->technologies as $j) {
                        $sigma = $this->waterSaving[$j->id] ?? 0.0;
                        $this->add($coeffs, "a_{$j->id}_{$k->id}_{$t->id}_{$s->id}", -$sigma);
                    }
                    $this->constraints[] = new Constraint("water_demand_{$k->id}_{$t->id}_{$s->id}", $coeffs, '<=', 0.0);
                }
            }
        }
    }

    /** sum_j z_j <= 1 : escolhe no maximo um modelo de kit */
    private function buildKitSelection(): void
    {
        foreach ($this->households as $k) {
            foreach ($this->periods as $t) {
                $coeffs = [];
                foreach ($this->technologies as $j) {
                    $coeffs["z_{$j->id}_{$k->id}_{$t->id}"] = 1.0;
                }
                if (!empty($coeffs)) {
                    $this->constraints[] = new Constraint("kit_sel_{$k->id}_{$t->id}", $coeffs, '<=', 1.0);
                }
            }
        }
    }

    /** m_j <= UB_j z_j : so compra unidades do modelo escolhido */
    private function buildKitUnits(): void
    {
        foreach ($this->households as $k) {
            foreach ($this->periods as $t) {
                $area = $this->totalArea($k->id, $t->id);
                foreach ($this->technologies as $j) {
                    $cap = $this->kitCoverage[$j->id] ?? 0.0;
                    $ub = ($cap > 0.0) ? (float) ceil($area / $cap) : 0.0;
                    $coeffs = [
                        "mkit_{$j->id}_{$k->id}_{$t->id}" => 1.0,
                        "z_{$j->id}_{$k->id}_{$t->id}" => -$ub,
                    ];
                    $this->constraints[] = new Constraint("kit_units_{$j->id}_{$k->id}_{$t->id}", $coeffs, '<=', 0.0);
                }
            }
        }
    }

    /** sum_s a_{j,s} <= cap_j m_j : area irrigada limitada pela capacidade dos kits */
    private function buildKitCapacity(): void
    {
        foreach ($this->households as $k) {
            foreach ($this->periods as $t) {
                foreach ($this->technologies as $j) {
                    $cap = $this->kitCoverage[$j->id] ?? 0.0;
                    $coeffs = ["mkit_{$j->id}_{$k->id}_{$t->id}" => -$cap];
                    foreach ($this->sectors as $s) {
                        $this->add($coeffs, "a_{$j->id}_{$k->id}_{$t->id}_{$s->id}", 1.0);
                    }
                    $this->constraints[] = new Constraint("kit_cap_{$j->id}_{$k->id}_{$t->id}", $coeffs, '<=', 0.0);
                }
            }
        }
    }

    /** sum_j a_{j,s} <= sum_i x_{i,s} : irriga apenas area plantada */
    private function buildDripCoverage(): void
    {
        foreach ($this->households as $k) {
            foreach ($this->periods as $t) {
                foreach ($this->sectors as $s) {
                    $coeffs = [];
                    foreach ($this->technologies as $j) {
                        $this->add($coeffs, "a_{$j->id}_{$k->id}_{$t->id}_{$s->id}", 1.0);
                    }
                    foreach ($this->crops as $i) {
                        $this->add($coeffs, "x_{$i->id}_{$k->id}_{$t->id}_{$s->id}", -1.0);
                    }
                    $this->constraints[] = new Constraint("drip_cov_{$k->id}_{$t->id}_{$s->id}", $coeffs, '<=', 0.0);
                }
            }
        }
    }

    /** sum_d ysen_d <= 1 : escolhe no maximo um modelo de sensor */
    private function buildSensorSelection(): void
    {
        foreach ($this->households as $k) {
            foreach ($this->periods as $t) {
                $coeffs = [];
                foreach ($this->devices as $d) {
                    $coeffs["ysen_{$d->id}_{$k->id}_{$t->id}"] = 1.0;
                }
                if (!empty($coeffs)) {
                    $this->constraints[] = new Constraint("sen_sel_{$k->id}_{$t->id}", $coeffs, '<=', 1.0);
                }
            }
        }
    }

    /** n_d <= UB_d ysen_d : so compra unidades do sensor escolhido */
    private function buildSensorUnits(): void
    {
        foreach ($this->households as $k) {
            foreach ($this->periods as $t) {
                $area = $this->totalArea($k->id, $t->id);
                foreach ($this->devices as $d) {
                    $kappa = $this->sensorCoverage[$d->id] ?? 0.0;
                    $ub = ($kappa > 0.0) ? (float) ceil($area / $kappa) : 0.0;
                    $coeffs = [
                        "iot_{$d->id}_{$k->id}_{$t->id}" => 1.0,
                        "ysen_{$d->id}_{$k->id}_{$t->id}" => -$ub,
                    ];
                    $this->constraints[] = new Constraint("sen_units_{$d->id}_{$k->id}_{$t->id}", $coeffs, '<=', 0.0);
                }
            }
        }
    }

    /** sum_{i,s} g <= sum_d kappa_d n_d : cobertura dos sensores */
    private function buildSensorCoverage(): void
    {
        foreach ($this->households as $k) {
            foreach ($this->periods as $t) {
                $coeffs = [];
                foreach ($this->crops as $i) {
                    foreach ($this->sectors as $s) {
                        $this->add($coeffs, "g_{$i->id}_{$k->id}_{$t->id}_{$s->id}", 1.0);
                    }
                }
                foreach ($this->devices as $d) {
                    $kappa = $this->sensorCoverage[$d->id] ?? 0.0;
                    $this->add($coeffs, "iot_{$d->id}_{$k->id}_{$t->id}", -$kappa);
                }
                $this->constraints[] = new Constraint("sensor_cov_{$k->id}_{$t->id}", $coeffs, '<=', 0.0);
            }
        }
    }

    /** Y_i <= ybar_i x_i + beta_i g_i */
    private function buildYieldConstraints(): void
    {
        foreach ($this->households as $k) {
            foreach ($this->periods as $t) {
                foreach ($this->crops as $i) {
                    foreach ($this->sectors as $s) {
                        $yPot = $this->yieldPotential["{$i->id}|{$t->id}|{$s->id}"] ?? 0.0;
                        $beta = $this->yieldBonus[$i->id] ?? 0.0;
                        $coeffs = [
                            "Y_{$i->id}_{$k->id}_{$t->id}_{$s->id}" => 1.0,
                            "x_{$i->id}_{$k->id}_{$t->id}_{$s->id}" => -$yPot,
                            "g_{$i->id}_{$k->id}_{$t->id}_{$s->id}" => -$beta,
                        ];
                        $this->constraints[] = new Constraint("yield_cap_{$i->id}_{$k->id}_{$t->id}_{$s->id}", $coeffs, '<=', 0.0);
                    }
                }
            }
        }
    }

    /** g_i <= x_i ; g_i <= sum_j a_j */
    private function buildPrecisionAreaConstraints(): void
    {
        foreach ($this->households as $k) {
            foreach ($this->periods as $t) {
                foreach ($this->sectors as $s) {
                    foreach ($this->crops as $i) {
                        $this->constraints[] = new Constraint(
                            "prec_x_{$i->id}_{$k->id}_{$t->id}_{$s->id}",
                            ["g_{$i->id}_{$k->id}_{$t->id}_{$s->id}" => 1.0, "x_{$i->id}_{$k->id}_{$t->id}_{$s->id}" => -1.0],
                            '<=', 0.0
                        );
                        $coeffsA = ["g_{$i->id}_{$k->id}_{$t->id}_{$s->id}" => 1.0];
                        foreach ($this->technologies as $j) {
                            $this->add($coeffsA, "a_{$j->id}_{$k->id}_{$t->id}_{$s->id}", -1.0);
                        }
                        $this->constraints[] = new Constraint("prec_a_{$i->id}_{$k->id}_{$t->id}_{$s->id}", $coeffsA, '<=', 0.0);
                    }
                }
            }
        }
    }

    private function buildSalesConstraints(): void
    {
        foreach ($this->households as $k) {
            foreach ($this->periods as $t) {
                foreach ($this->crops as $i) {
                    $coeffs = ["qsell_{$i->id}_{$k->id}_{$t->id}" => 1.0];
                    foreach ($this->sectors as $s) {
                        $this->add($coeffs, "Y_{$i->id}_{$k->id}_{$t->id}_{$s->id}", -1.0);
                    }
                    $this->constraints[] = new Constraint("sales_{$i->id}_{$k->id}_{$t->id}", $coeffs, '<=', 0.0);
                }
            }
        }
    }

    private function buildMaterialBalance(): void
    {
        foreach ($this->households as $k) {
            foreach ($this->periods as $t) {
                foreach ($this->crops as $i) {
                    $coeffs = [
                        "qbuy_{$i->id}_{$k->id}_{$t->id}" => 1.0,
                        "qsell_{$i->id}_{$k->id}_{$t->id}" => -1.0,
                    ];
                    foreach ($this->sectors as $s) {
                        $this->add($coeffs, "Y_{$i->id}_{$k->id}_{$t->id}_{$s->id}", 1.0);
                    }
                    $rhs = $this->consumption["{$i->id}|{$t->id}"] ?? 0.0;
                    $this->constraints[] = new Constraint("balance_{$i->id}_{$k->id}_{$t->id}", $coeffs, '>=', $rhs);
                }
            }
        }
    }

    /** sum c x + sum c^kit m_j + sum c^sen n_d + sav - cr <= K */
    private function buildCapitalConstraints(): void
    {
        foreach ($this->households as $k) {
            foreach ($this->periods as $t) {
                $coeffs = [];
                foreach ($this->crops as $i) {
                    foreach ($this->sectors as $s) {
                        $cost = $this->cropCost["{$i->id}|{$t->id}|{$s->id}"] ?? 0.0;
                        $this->add($coeffs, "x_{$i->id}_{$k->id}_{$t->id}_{$s->id}", $cost);
                    }
                }
                foreach ($this->technologies as $j) {
                    $cost = $this->techInvestmentCost["{$j->id}|{$t->id}"] ?? 0.0;
                    $this->add($coeffs, "mkit_{$j->id}_{$k->id}_{$t->id}", $cost);
                }
                foreach ($this->devices as $d) {
                    $cost = $this->sensorCost["{$d->id}|{$t->id}"] ?? 0.0;
                    $this->add($coeffs, "iot_{$d->id}_{$k->id}_{$t->id}", $cost);
                }
                $coeffs["sav_{$k->id}_{$t->id}"] = 1.0;
                $coeffs["cr_{$k->id}_{$t->id}"] = -1.0;
                $rhs = $this->capitalAvailable["{$k->id}|{$t->id}"] ?? 0.0;
                $this->constraints[] = new Constraint("capital_{$k->id}_{$t->id}", $coeffs, '<=', $rhs);
            }
        }
    }

    /** e - kappa^w sum_s w - kappa^u sum_j sum_s a = 0 */
    private function buildEnergyDefinition(): void
    {
        foreach ($this->households as $k) {
            foreach ($this->periods as $t) {
                $coeffs = ["e_{$k->id}_{$t->id}" => 1.0];
                foreach ($this->sectors as $s) {
                    $this->add($coeffs, "w_{$k->id}_{$t->id}_{$s->id}", -$this->energyWaterCoef);
                    foreach ($this->technologies as $j) {
                        $this->add($coeffs, "a_{$j->id}_{$k->id}_{$t->id}_{$s->id}", -$this->energyTechCoef);
                    }
                }
                $this->constraints[] = new Constraint("energy_{$k->id}_{$t->id}", $coeffs, '=', 0.0);
            }
        }
    }

    /** @param array<string,float> $coeffs */
    private function add(array &$coeffs, string $var, float $value): void
    {
        $coeffs[$var] = ($coeffs[$var] ?? 0.0) + $value;
    }

    private function addVariable(DecisionVariable $variable): void
    {
        $this->variables[$variable->name] = $variable;
    }
}
