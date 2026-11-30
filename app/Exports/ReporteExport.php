<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

class ReporteExport implements FromArray, WithEvents, WithColumnWidths, WithTitle
{
    protected $informe;
    protected $filasGrupo = [];
    protected $filasBienesDesactivados = [];
    protected $filasMotivo = [];
    protected $filaSeccionDesactivados = 0;
    protected $filaEncabezadoDesactivados = 0;
    protected $filaEncabezado = 10;
    protected $filaPie = 0;

    public function __construct($informe)
    {
        $this->informe = $informe;
    }

    public function array(): array
    {
        $inventario = $this->informe['inventario'];
        $bienes = $this->informe['bienes'];
        $bienesDesactivados = $this->informe['bienesDesactivados'] ?? [];

        $filas = [
            ['INSTITUTO DE EDUCACIÓN SUPERIOR TECNOLÓGICO PÚBLICO', '', '', '', '', '', '', '', '', ''],
            ['JULIO CÉSAR TELLO', '', '', '', '', '', '', '', '', ''],
            ['CARGO DE ASIGNACIÓN DE BIENES EN USO', '', '', '', '', '', '', '', '', ''],
            ['', '', '', '', '', '', '', '', '', ''],
            ['INVENTARIO', $inventario->INVENTARIO ?? '-', '', '', 'SALA', $inventario->SALA ?? '-', '', '', '', ''],
            ['COORDINADOR', $inventario->COORDINADOR ?? '-', '', '', 'ASISTENTE T1', $inventario->ASISTENTE_T1 ?? '-', '', '', '', ''],
            ['ASISTENTE T2', $inventario->ASISTENTE_T2 ?? '-', '', '', 'FECHA ENTREGA', $inventario->FECHA_ENTREGA ?? '-', '', '', '', ''],
            ['ESTADO', $inventario->ESTADO ?? '-', '', '', 'OBSERVACIÓN', $inventario->OBSERVACION ?? '-', '', '', '', ''],
            ['', '', '', '', '', '', '', '', '', ''],
            [
                'N°',
                'GRUPO',
                'INV. DRELM',
                'CBI',
                'DESCRIPCIÓN DEL BIEN',
                'MARCA',
                'MODELO',
                'SERIE / MEDIDA',
                'ESTADO',
                'OTRAS ESPECIFICACIONES'
            ]
        ];

        $numero = 0;
        $grupoActual = null;

        foreach ($bienes as $bien) {
            $grupo = trim((string) ($bien->GRUPO ?? ''));

            if ($grupo !== '' && strtoupper($grupo) !== 'SIN GRUPO') {
                if ($grupo !== $grupoActual) {
                    $filaGrupo = array_fill(0, 10, '');
                    $filaGrupo[1] = 'GRUPO: ' . $grupo;

                    $filas[] = $filaGrupo;
                    $this->filasGrupo[] = count($filas);

                    $grupoActual = $grupo;
                }
            } else {
                $grupoActual = null;
            }

            $numero++;

            $filas[] = [
                $numero,
                $bien->GRUPO ?? '-',
                $bien->INV_DRELM ?? '-',
                $bien->CBI ?? '-',
                $bien->DESCRIPCION ?? '-',
                $bien->MARCA ?? '-',
                $bien->MODELO ?? '-',
                $bien->SERIE_MEDIDA ?? '-',
                $bien->ESTADO ?? '-',
                $bien->OTRAS_ESPECIFICACIONES ?? '-'
            ];
        }

        if (count($bienesDesactivados) > 0) {
            $filas[] = ['', '', '', '', '', '', '', '', '', ''];
            $filas[] = ['BIENES FUERA DE SERVICIO', '', '', '', '', '', '', '', '', ''];
            $this->filaSeccionDesactivados = count($filas);

            $filas[] = [
                'N°',
                'GRUPO',
                'INV. DRELM',
                'CBI',
                'DESCRIPCIÓN DEL BIEN',
                'MARCA',
                'MODELO',
                'SERIE / MEDIDA',
                'ESTADO',
                'OTRAS ESPECIFICACIONES'
            ];

            $this->filaEncabezadoDesactivados = count($filas);

            $numeroDesactivado = 0;

            foreach ($bienesDesactivados as $bien) {
                $numeroDesactivado++;

                $grupoDesactivado = trim((string) ($bien->GRUPO ?? ''));

                if ($grupoDesactivado === '') {
                    $grupoDesactivado = 'SIN GRUPO';
                }

                $filas[] = [
                    $numeroDesactivado,
                    $grupoDesactivado,
                    $bien->INV_DRELM ?? '-',
                    $bien->CBI ?? '-',
                    $bien->DESCRIPCION ?? '-',
                    $bien->MARCA ?? '-',
                    $bien->MODELO ?? '-',
                    $bien->SERIE_MEDIDA ?? '-',
                    'DESACTIVADO',
                    $bien->OTRAS_ESPECIFICACIONES ?? '-'
                ];

                $this->filasBienesDesactivados[] = count($filas);

                $motivo = ($bien->MOTIVO ?? '') === 'FUERA_SERVICIO'
                    ? 'FUERA DE SERVICIO'
                    : 'OTRO MOTIVO';

                $descripcion = $bien->DESCRIPCION_MOTIVO ?? '-';
                $fecha = $bien->FECHA_DESACTIVACION ?? '-';

                if ($fecha !== '-') {
                    $fechaConvertida = strtotime($fecha);

                    if ($fechaConvertida !== false) {
                        $fecha = date('d/m/Y H:i', $fechaConvertida);
                    }
                }

                $filas[] = [
                    'DETALLE DE DESACTIVACIÓN',
                    'MOTIVO: ' . $motivo,
                    '',
                    '',
                    'DESCRIPCIÓN: ' . $descripcion,
                    '',
                    '',
                    '',
                    'FECHA: ' . $fecha,
                    ''
                ];

                $this->filasMotivo[] = count($filas);
            }
        }

        $filas[] = ['ESTADOS: 1 = NUEVO | 2 = BUENO | 3 = REGULAR | 4 = MALO', '', '', '', '', '', '', '', '', ''];

        $this->filaPie = count($filas);

        return $filas;
    }

    public function title(): string
    {
        return 'Informe de Inventario';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 7,
            'B' => 18,
            'C' => 15,
            'D' => 14,
            'E' => 30,
            'F' => 16,
            'G' => 18,
            'H' => 20,
            'I' => 13,
            'J' => 35
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $hoja = $event->sheet->getDelegate();
                $ultimaFila = $this->filaPie;

                $hoja->mergeCells('A1:J1');
                $hoja->mergeCells('A2:J2');
                $hoja->mergeCells('A3:J3');

                for ($fila = 5; $fila <= 8; $fila++) {
                    $hoja->mergeCells("B{$fila}:D{$fila}");
                    $hoja->mergeCells("F{$fila}:J{$fila}");
                }

                $hoja->mergeCells("A{$ultimaFila}:J{$ultimaFila}");

                $hoja->getStyle("A1:J{$ultimaFila}")->getFont()->setName('Arial');
                $hoja->getStyle("A1:J{$ultimaFila}")->getAlignment()
                    ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

                $hoja->getStyle('A1:J1')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 10
                    ],
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
                    ]
                ]);

                $hoja->getStyle('A2:J2')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 14
                    ],
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
                    ]
                ]);

                $hoja->getStyle('A3:J3')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 13,
                        'color' => ['rgb' => 'FFFFFF']
                    ],
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '1F3B64']
                    ],
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
                    ]
                ]);

                $hoja->getStyle('A5:J8')->applyFromArray([
                    'font' => [
                        'size' => 10
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                            'color' => ['rgb' => 'B7C9D6']
                        ]
                    ]
                ]);

                $hoja->getStyle('A5:A8')->getFont()->setBold(true);
                $hoja->getStyle('E5:E8')->getFont()->setBold(true);

                $hoja->getStyle('A' . $this->filaEncabezado . ':J' . $this->filaEncabezado)->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => 'FFFFFF'],
                        'size' => 10
                    ],
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '1F5FA8']
                    ],
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                        'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                        'wrapText' => true
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                            'color' => ['rgb' => 'FFFFFF']
                        ]
                    ]
                ]);

                $hoja->getRowDimension($this->filaEncabezado)->setRowHeight(35);

                if ($ultimaFila > $this->filaEncabezado + 1) {
                    $hoja->getStyle('A' . ($this->filaEncabezado + 1) . ':J' . ($ultimaFila - 1))->applyFromArray([
                        'font' => [
                            'size' => 9
                        ],
                        'alignment' => [
                            'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                            'wrapText' => true
                        ],
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                                'color' => ['rgb' => 'B7C9D6']
                            ]
                        ]
                    ]);
                }

                foreach ($this->filasGrupo as $fila) {
                    $hoja->mergeCells("B{$fila}:J{$fila}");

                    $hoja->getStyle("A{$fila}:J{$fila}")->applyFromArray([
                        'font' => [
                            'bold' => true,
                            'color' => ['rgb' => '1F3B64'],
                            'size' => 10
                        ],
                        'fill' => [
                            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'DCE6F1']
                        ],
                        'alignment' => [
                            'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
                        ]
                    ]);

                    $hoja->getRowDimension($fila)->setRowHeight(22);
                }

                if ($this->filaSeccionDesactivados > 0) {
                    $hoja->mergeCells(
                        "A{$this->filaSeccionDesactivados}:J{$this->filaSeccionDesactivados}"
                    );

                    $hoja->getStyle(
                        "A{$this->filaSeccionDesactivados}:J{$this->filaSeccionDesactivados}"
                    )->applyFromArray([
                        'font' => [
                            'bold' => true,
                            'size' => 11,
                            'color' => ['rgb' => '1F3B64']
                        ],
                        'fill' => [
                            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'DCE6F1']
                        ],
                        'alignment' => [
                            'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                            'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
                        ]
                    ]);

                    $hoja->getRowDimension($this->filaSeccionDesactivados)->setRowHeight(25);

                    $hoja->getStyle(
                        "A{$this->filaEncabezadoDesactivados}:J{$this->filaEncabezadoDesactivados}"
                    )->applyFromArray([
                        'font' => [
                            'bold' => true,
                            'color' => ['rgb' => 'FFFFFF'],
                            'size' => 10
                        ],
                        'fill' => [
                            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                            'startColor' => ['rgb' => '1F5FA8']
                        ],
                        'alignment' => [
                            'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                            'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                            'wrapText' => true
                        ],
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                                'color' => ['rgb' => 'FFFFFF']
                            ]
                        ]
                    ]);

                    $hoja->getRowDimension($this->filaEncabezadoDesactivados)->setRowHeight(35);
                }

                foreach ($this->filasBienesDesactivados as $fila) {
                    $hoja->getStyle("A{$fila}:J{$fila}")->applyFromArray([
                        'fill' => [
                            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'F2F2F2']
                        ],
                        'font' => [
                            'color' => ['rgb' => '555555']
                        ]
                    ]);
                }

                foreach ($this->filasMotivo as $fila) {
                    $hoja->mergeCells("B{$fila}:D{$fila}");
                    $hoja->mergeCells("E{$fila}:H{$fila}");
                    $hoja->mergeCells("I{$fila}:J{$fila}");

                    $hoja->getStyle("A{$fila}:J{$fila}")->applyFromArray([
                        'font' => [
                            'italic' => true,
                            'size' => 9,
                            'color' => ['rgb' => '666666']
                        ],
                        'fill' => [
                            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'F8F8F8']
                        ],
                        'alignment' => [
                            'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                            'wrapText' => true
                        ]
                    ]);

                    $hoja->getStyle("A{$fila}")->getFont()->setBold(true);
                    $hoja->getRowDimension($fila)->setRowHeight(30);
                }

                $hoja->getStyle("A{$ultimaFila}:J{$ultimaFila}")->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 10,
                        'color' => ['rgb' => 'FFFFFF']
                    ],
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '1F3B64']
                    ],
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT
                    ]
                ]);

                $hoja->freezePane('A11');

                $hoja->getPageSetup()
                    ->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);

                $hoja->getPageSetup()->setFitToWidth(1);
                $hoja->getPageSetup()->setFitToHeight(0);
                $hoja->getPageSetup()->setPaperSize(
                    \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4
                );

                $hoja->getPageMargins()->setTop(0.4);
                $hoja->getPageMargins()->setBottom(0.4);
                $hoja->getPageMargins()->setLeft(0.3);
                $hoja->getPageMargins()->setRight(0.3);

                $hoja->getPageSetup()->setPrintArea("A1:J{$ultimaFila}");
            }
        ];
    }
}
