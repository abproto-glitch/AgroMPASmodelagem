<?php
declare(strict_types=1);

require_once __DIR__ . '/../domain/FarmHousehold.php';
require_once __DIR__ . '/../domain/Crop.php';
require_once __DIR__ . '/../domain/LandSector.php';
require_once __DIR__ . '/../domain/TimePeriod.php';
require_once __DIR__ . '/../domain/IrrigationTechnology.php';
require_once __DIR__ . '/../domain/IoTDevice.php';
require_once __DIR__ . '/../service/SmartIrrigationMpmasModel.php';
require_once __DIR__ . '/DataStore.php';

final class ModelFactory
{
    public static function fromXml(DataStore $store): SmartIrrigationMpmasModel
    {
        $config = $store->configuracao();
        $periodId   = $config['periodo_id']   ?? 'T1';
        $periodName = $config['periodo_nome'] ?? 'Periodo 1';

        $model = new SmartIrrigationMpmasModel('AgroMPMAS - catalogo (kits e sensores)');
        $model->addPeriod(new TimePeriod($periodId, $periodName));

        $model->setWaterUnitCost((float) ($config['custo_agua'] ?? 0));
        $model->setEnergyUnitCost((float) ($config['custo_energia'] ?? 0));
        $model->setDiscountFactor((float) ($config['desconto'] ?? 1));
        $model->setBigM((float) ($config['big_m'] ?? 1000));
        $model->setInterestRate((float) ($config['juros_credito'] ?? 0));
        $model->setSavingsReturn((float) ($config['retorno_poupanca'] ?? 0));
        $tetoCreditoGlobal = (float) ($config['teto_credito'] ?? 0);

        // Catalogo de KITS de gotejamento (cada modelo: custo por unidade, cobertura cap_j, sigma_j)
        foreach ($store->tecnologias() as $kit) {
            $id = $kit['id'] ?? '';
            if ($id === '') { continue; }
            $model->addTechnology(new IrrigationTechnology($id, $kit['nome'] ?? $id));
            $model->setTechInvestmentCost($id, $periodId, (float) ($kit['custo'] ?? 0));      // por unidade
            $model->setKitCoverage($id, (float) ($kit['cobertura'] ?? 0));                     // cap_j (ha/kit)
            $model->setWaterSaving($id, (float) ($kit['eficiencia'] ?? 0));                    // sigma_j
        }

        foreach ($store->produtores() as $p) {
            $id = $p['id'] ?? '';
            if ($id === '') { continue; }
            $model->addHousehold(new FarmHousehold($id, $p['nome'] ?? $id));
            $model->setWaterAvailable($id, $periodId, (float) ($p['agua'] ?? 0));
            $model->setCapitalAvailable($id, $periodId, (float) ($p['capital'] ?? 0));
            $teto = isset($p['teto_credito']) && $p['teto_credito'] !== ''
                ? (float) $p['teto_credito'] : $tetoCreditoGlobal;
            $model->setCreditCeiling($id, $periodId, $teto);
        }

        foreach ($store->culturas() as $c) {
            $id = $c['id'] ?? '';
            if ($id === '') { continue; }
            $model->addCrop(new Crop($id, $c['nome'] ?? $id));
            $sell = (float) ($c['preco'] ?? 0);
            $model->setSellPrice($id, $periodId, $sell);
            $model->setPurchasePrice($id, $periodId, (float) ($c['preco_compra'] ?? $sell));
            $model->setYieldBonus($id, (float) ($c['bonus_precisao'] ?? 0));
            $model->setConsumption($id, $periodId, (float) ($c['consumo'] ?? 0));
        }

        foreach ($store->talhoes() as $s) {
            $id = $s['id'] ?? '';
            if ($id === '') { continue; }
            $model->addSector(new LandSector($id, $s['nome'] ?? $id));
        }

        // Catalogo de SENSORES (cada modelo: custo por unidade, cobertura kappa_d)
        foreach ($store->sensores() as $d) {
            $id = $d['id'] ?? '';
            if ($id === '') { continue; }
            $model->addDevice(new IoTDevice($id, $d['nome'] ?? $id));
            $model->setSensorCost($id, $periodId, (float) ($d['custo'] ?? 0));
            $model->setSensorCoverage($id, (float) ($d['cobertura'] ?? 0));
        }

        foreach ($store->produtores() as $p) {
            $produtorId = $p['id'] ?? '';
            foreach ($store->talhoes() as $s) {
                $sectorId = $s['id'] ?? '';
                $ownerId = $s['produtor_id'] ?? '';
                $area = ($ownerId === $produtorId) ? (float) ($s['area'] ?? 0) : 0.0;
                if ($produtorId !== '' && $sectorId !== '') {
                    $model->setAreaAvailable($produtorId, $periodId, $sectorId, $area);
                }
            }
        }

        foreach ($store->culturas() as $c) {
            $cropId = $c['id'] ?? '';
            foreach ($store->talhoes() as $s) {
                $sectorId = $s['id'] ?? '';
                if ($cropId !== '' && $sectorId !== '') {
                    $model->setCropCost($cropId, $periodId, $sectorId, (float) ($c['custo'] ?? 0));
                    $model->setYieldPotential($cropId, $periodId, $sectorId, (float) ($c['produtividade'] ?? 0));
                    $model->setCropWaterRequirement($cropId, $periodId, $sectorId, (float) ($c['agua_req'] ?? 0));
                }
            }
        }

        $model->build();
        return $model;
    }
}
