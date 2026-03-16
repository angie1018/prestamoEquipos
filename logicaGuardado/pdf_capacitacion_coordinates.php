<?php

declare(strict_types=1);

return [
    'page' => 1,
    'gca' => [
        'template' => __DIR__ . '/../format/Acta de Capacitacion GCA.pdf',
        'fields' => [
            // Ajusta estos puntos a tu formato final.
            'cedula' => ['x' => 40.0, 'y' => 268.0, 'max' => 24],
            'fecha' => ['x' => 155.0, 'y' => 18.0, 'max' => 16],
        ],
        'firmas' => [
            // firma de quien recibe/asignado (firmas[firma_recibe])
            'firma_agente' => ['x' => 35.0, 'y' => 250.0, 'w' => 50.0, 'h' => 10.0],
            // firma de quien asigna (firmas[firma_entrega])
            'firma_formador' => ['x' => 115.0, 'y' => 257.0, 'w' => 50.0, 'h' => 10.0],
        ],
    ],
    'pst' => [
        'template' => __DIR__ . '/../format/Acta de Capacitacion PST.pdf',
        'fields' => [
            // Ajusta estos puntos a tu formato final.
            'cedula' => ['x' => 40.0, 'y' => 260.5, 'max' => 24],
            'fecha' => ['x' => 165.0, 'y' => 26.3, 'max' => 16],
        ],
        'firmas' => [
            // firma de quien recibe/asignado (firmas[firma_recibe])
            'firma_agente' => ['x' => 35.0, 'y' => 243.0, 'w' => 50.0, 'h' => 10.0],
            // firma de quien asigna (firmas[firma_entrega])
            'firma_formador' => ['x' => 115.0, 'y' => 246.5, 'w' => 50.0, 'h' => 10.0],
        ],
    ],
];
