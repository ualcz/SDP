<?php

namespace App\Charts;

use ArielMejiaDev\LarapexCharts\LarapexChart;
use App\Models\Setor;
use App\Models\Requerimento;

class StatusSetorChart
{
    public function build()
    {
        // Buscar todos os setores
        $setores = Setor::pluck('setor_sigla')->toArray();

        $emAnalise = [];
        $emAberto = [];
        $emIndeferimento = [];
        $emPendencia = [];
        $emDeferimento= [];
        $emEncaminhamento = [];

        $setoresExibidos = [];

        foreach ($setores as $sigla) {

            $query = Requerimento::whereHas('setor', function ($q) use ($sigla) {
                $q->where('setor_sigla', $sigla);
            });

            $total = (clone $query)->count();

            $naoConcluidos = (clone $query)
                ->where('status', '!=', 'Concluido')
                ->count();

            if ($total == 0 || $naoConcluidos == 0) {
                continue;
            }

            $setoresExibidos[] = $sigla;

            $analise = (clone $query)->where('status', 'em análise')->count();
            $aberto = (clone $query)->where('status', 'Aberto')->count();
            $indeferido = (clone $query)->where('status', 'Indeferido')->count();
            $pendente = (clone $query)->where('status', 'Pendente')->count();
            $deferido = (clone $query)->where('status', 'Deferido')->count();
            $encaminhado = (clone $query)->where('status', 'Encaminhado')->count();

            $emAnalise[] = $analise;
            $emAberto[] = $aberto;
            $emIndeferimento[] = $indeferido;
            $emPendencia[] = $pendente;
            $emDeferimento[] = $deferido;
            $emEncaminhamento[] = $encaminhado;
        }
        $progressBarChart = (new LarapexChart)->horizontalBarChart()
            ->setTitle('Status por Setor')
            ->addData($emAberto, 'Aberto')
            ->addData($emAnalise, 'Em Análise')
            ->addData($emPendencia, 'Pendente')
            ->addData($emEncaminhamento, 'Encaminhado')
             ->addData($emDeferimento, 'Deferido')
            ->addData($emIndeferimento, 'Indeferido')
            ->setXAxis($setoresExibidos)
            ->setHeight(220)
            ->setColors([
                '#32CC9B', 
                '#FAAD0F', 
                '#53D0CD', 
                '#007bff', 
                '#712E71', 
                '#dc3545', 
            ])
            ->setStacked()
            ->setOptions([
                'grid' => ['show' => false],
                'plotOptions' => [
                    'bar' => [
                        'horizontal' => true,
                        'barHeight' => '60%',
                        'borderRadius' => 6,
                        'borderRadiusWhenStacked' => 'last',
                    ],
                ],
                'dataLabels' => [
                    'enabled' => true,
                    'formatter' => 'function (val) { return val + "%"; }',
                    'position' => 'center',
                ],
                'xaxis' => [
                    'labels' => ['show' => false],
                    'axisBorder' => ['show' => false],
                    'axisTicks' => ['show' => false],
                ],
                'tooltip' => [
                    'enabled' => true,
                ],
                'chart' => [
                    'stacked' => true,
                    'stackType' => '100%',
                    'toolbar' => ['show' => false],
                ],
            ]);
        return $progressBarChart;
    }
}
