<?php

namespace App\Services;

use App\Models\HrAbsence;
use App\Models\HrStaff;
use App\Models\HrTimeEntry;
use App\Models\HrVacation;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

/**
 * Quem não está disponível em cada dia, para o quadro da Semana dos Técnicos:
 * férias (aprovadas e por aprovar), folgas compensatórias, faltas e feriados (nacionais e da empresa) — tudo vem do RH.
 *
 * paraUtilizadores() devolve ["user_id_AAAA-MM-DD" => [marcas]] e feriados() ["AAAA-MM-DD" => nome].
 * Cada marca: tipo (ferias, ferias_pendente, folga, falta), rotulo, detalhe, diaInteiro.
 */
class AusenciasDaSemana
{
    public const ESTILOS = [
        'ferias' => ['cor' => '#b7791f', 'fundo' => '#fff4cc', 'icone' => 'fa-umbrella-beach'],
        'ferias_pendente' => ['cor' => '#b7791f', 'fundo' => '#fffaeb', 'icone' => 'fa-umbrella-beach'],
        'folga' => ['cor' => '#6a1b9a', 'fundo' => '#f3e5f5', 'icone' => 'fa-bed'],
        'falta' => ['cor' => '#8e24aa', 'fundo' => '#f6e9f8', 'icone' => 'fa-user-clock'],
        'feriado' => ['cor' => '#c62828', 'fundo' => '#fdecec', 'icone' => 'fa-flag'],
    ];

    public static function paraUtilizadores(Collection $userIds, Carbon $de, Carbon $ate): array
    {
        $de = $de->copy()->startOfDay();
        $ate = $ate->copy()->startOfDay();
        $staff = HrStaff::whereIn('user_id', $userIds)->pluck('user_id', 'id'); // hr_staff_id => user_id
        if ($staff->isEmpty()) {
            return [];
        }

        $marcas = [];
        $marcar = function (int $staffId, Carbon $dia, array $marca) use (&$marcas, $staff, $de, $ate) {
            if ($dia->lt($de) || $dia->gt($ate) || !isset($staff[$staffId])) {
                return;
            }
            $marcas[$staff[$staffId] . '_' . $dia->toDateString()][] = $marca;
        };
        $diasEntre = fn ($inicio, $fim) => CarbonPeriod::create(Carbon::parse($inicio)->max($de), Carbon::parse($fim)->min($ate));

        foreach (HrVacation::active()->overlapping($de, $ate)->whereIn('hr_staff_id', $staff->keys())->get() as $f) {
            $aprovadas = $f->estado === 'aprovado';
            foreach ($diasEntre($f->data_inicio, $f->data_fim) as $dia) {
                $marcar($f->hr_staff_id, $dia, [
                    'tipo' => $aprovadas ? 'ferias' : 'ferias_pendente',
                    'rotulo' => $aprovadas ? __('Férias') : __('Férias por aprovar'),
                    'detalhe' => __('Férias de :de a :ate', ['de' => $f->data_inicio->format('d/m'), 'ate' => $f->data_fim->format('d/m')]),
                    'diaInteiro' => true,
                ]);
            }
        }

        $horasDia = (float) config('hr.work_day_hours', 8);
        foreach (HrTimeEntry::where('tipo', 'folga_compensatoria')->where('estado', 'aprovado')
                     ->whereIn('hr_staff_id', $staff->keys())->whereBetween('data', [$de->toDateString(), $ate->toDateString()])->get() as $t) {
            $meia = (float) $t->horas > 0 && (float) $t->horas < $horasDia;
            $marcar($t->hr_staff_id, Carbon::parse($t->data), [
                'tipo' => 'folga',
                'rotulo' => $meia ? __('Meia folga') : __('Folga'),
                'detalhe' => __('Folga compensatória') . ' (' . rtrim(rtrim(number_format((float) $t->horas, 2, ',', ''), '0'), ',') . ' h)',
                'diaInteiro' => !$meia,
            ]);
        }

        foreach (HrAbsence::overlapping($de, $ate)->whereIn('hr_staff_id', $staff->keys())->get() as $a) {
            foreach ($diasEntre($a->data_inicio, $a->data_fim) as $dia) {
                $marcar($a->hr_staff_id, $dia, [
                    'tipo' => 'falta',
                    'rotulo' => $a->motivo_label,
                    'detalhe' => $a->isPartial() ? substr($a->hora_inicio, 0, 5) . '–' . substr($a->hora_fim, 0, 5) : __('Dia inteiro'),
                    'diaInteiro' => !$a->isPartial(),
                ]);
            }
        }

        return $marcas;
    }

    /**
     * Feriados entre as duas datas, os mesmos do RH: os nacionais (calculados, com a Páscoa)
     * e os da empresa registados em Recursos Humanos → Feriados. ["AAAA-MM-DD" => nome]
     */
    public static function feriados(Carbon $de, Carbon $ate): array
    {
        $diasUteis = app(WorkingDays::class);
        $de = $de->toDateString();
        $ate = $ate->toDateString();
        $feriados = [];
        foreach (range((int) substr($de, 0, 4), (int) substr($ate, 0, 4)) as $ano) {
            foreach ($diasUteis->holidays($ano) as $data => $nome) {
                if ($data >= $de && $data <= $ate) {
                    $feriados[$data] = $nome;
                }
            }
        }

        return $feriados;
    }
}
