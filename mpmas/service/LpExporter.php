<?php
declare(strict_types=1);

require_once __DIR__ . '/../model/DecisionVariable.php';
require_once __DIR__ . '/../model/Constraint.php';
require_once __DIR__ . '/../model/ObjectiveFunction.php';
require_once __DIR__ . '/SmartIrrigationMpmasModel.php';

final class LpExporter
{
    public function export(SmartIrrigationMpmasModel $model, string $filePath): void
    {
        $lines = [];

        $objective = $model->getObjective();
        $sense = strtolower($objective->sense) === 'min' ? 'Minimize' : 'Maximize';

        $lines[] = '\\ ' . $model->getName();
        $lines[] = $sense;
        $lines[] = '  ' . $objective->toLpString();
        $lines[] = 'Subject To';

        foreach ($model->getConstraints() as $constraint) {
            $lines[] = '  ' . $constraint->toLpString();
        }

        $lines[] = 'Bounds';

        $binaries = [];
        $generals = [];

        foreach ($model->getVariables() as $variable) {
            if ($variable->isBinary()) {
                $binaries[] = $variable->name;
                continue;
            }

            if ($variable->isInteger()) {
                $generals[] = $variable->name;
            }

            $lb = $this->formatNumber($variable->lowerBound);
            $ub = $variable->upperBound === null ? null : $this->formatNumber($variable->upperBound);

            if ($ub === null) {
                $lines[] = "  {$lb} <= {$variable->name}";
            } else {
                $lines[] = "  {$lb} <= {$variable->name} <= {$ub}";
            }
        }

        if (!empty($generals)) {
            $lines[] = 'General';
            foreach ($generals as $name) {
                $lines[] = '  ' . $name;
            }
        }

        if (!empty($binaries)) {
            $lines[] = 'Binary';
            foreach ($binaries as $name) {
                $lines[] = '  ' . $name;
            }
        }

        $lines[] = 'End';

        file_put_contents($filePath, implode(PHP_EOL, $lines) . PHP_EOL);
    }

    private function formatNumber(float $value): string
    {
        if ((float) (int) $value === $value) {
            return (string) (int) $value;
        }

        return rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');
    }
}
