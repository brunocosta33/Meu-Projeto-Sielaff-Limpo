<?php

return [

    // O que se contrata é sempre o mês. Aqui diz-se quantos meses antes e depois dele a
    // manutenção ainda conta como feita a tempo: [antes, depois]. O fim desse prazo é a
    // data limite; passada ela, a manutenção fica "Em atraso".
    //   Sonae: até ao fim do próprio mês (mais cedo também conta, ver cedo_conta_a_tempo).
    //   Lidl (e as lojas sem cliente definido): pode ser um mês antes ou um mês depois.
    'tolerancia_meses' => [
        'sonae' => [0, 0],
        'default' => [1, 1],
    ],

    // Clientes em que fazer mais cedo (antes do prazo) também conta como feita a tempo:
    // na Sonae o que não pode é passar do mês contratado.
    'cedo_conta_a_tempo' => ['sonae'],

    // Marcar como "Próxima" quando o prazo abre dentro destes dias
    'upcoming_days' => 30,

    // Clientes com regra e cor próprias. A loja entra pelo que estiver na insígnia.
    // As mesmas cores de marca que já se usam nas páginas de pedidos:
    // Lidl azul com letras amarelas, Sonae laranja.
    'clients' => [
        'sonae' => [
            'label' => 'Sonae',
            'color' => '#15803d',
            'bg' => '#e3f7ea',
            'icon' => 'fa-tag',
            'gradiente' => 'linear-gradient(135deg, #15803d 0%, #22c55e 100%)',
            'texto' => '#f0fdf4',
            'sombra' => 'rgba(34, 197, 94, .25)',
        ],
        'lidl' => [
            'label' => 'Lidl',
            'color' => '#1d4ed8',
            'bg' => '#e7efff',
            'icon' => 'fa-tag',
            'gradiente' => 'linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%)',
            'texto' => '#ffeb3b',
            'sombra' => 'rgba(37, 99, 235, .25)',
        ],
    ],

    'states' => [
        'atrasada' => ['label' => 'Em atraso', 'color' => '#c62828', 'bg' => '#fde2e1', 'icon' => 'fa-exclamation-circle'],
        'janela' => ['label' => 'Dentro do prazo', 'color' => '#b26a00', 'bg' => '#fff4cc', 'icon' => 'fa-hourglass-half'],
        'proxima' => ['label' => 'Próxima', 'color' => '#1565c0', 'bg' => '#e3f0ff', 'icon' => 'fa-calendar-alt'],
        'futura' => ['label' => 'Por fazer', 'color' => '#546e7a', 'bg' => '#eceff1', 'icon' => 'fa-clock'],
        'contrato_futuro' => ['label' => 'Começa depois', 'color' => '#6d5ba6', 'bg' => '#efecf9', 'icon' => 'fa-hourglass-start'],
        'por_definir' => ['label' => 'Por definir', 'color' => '#5b6b7c', 'bg' => '#eef2f6', 'icon' => 'fa-calendar-plus'],
        'feita' => ['label' => 'Feita', 'color' => '#2e7d32', 'bg' => '#dff0e0', 'icon' => 'fa-check-circle'],
        'feita_fora' => ['label' => 'Feita fora do prazo', 'color' => '#6d4c41', 'bg' => '#efe5df', 'icon' => 'fa-check'],
    ],
];
