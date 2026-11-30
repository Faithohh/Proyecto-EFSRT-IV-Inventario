<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

class Reporte
{
    public static function listarInventarios($idProgramaEstudio)
    {
        return DB::table('toma_inventarios as ti')
            ->leftJoin('sala as s', 'ti.sala_id', '=', 's.idSala')
            ->leftJoin('personal as c', 'ti.coordinador_id', '=', 'c.idPersonal')
            ->leftJoin('personal as a1', 'ti.asistente1_id', '=', 'a1.idPersonal')
            ->leftJoin('personal as a2', 'ti.asistente2_id', '=', 'a2.idPersonal')
            ->select(
                'ti.id as idInventario',
                DB::raw("CONCAT(ti.anio, '-', ti.numero) as INVENTARIO"),
                DB::raw("COALESCE(s.nombre, 'SIN SALA') as SALA"),
                DB::raw("TRIM(CONCAT(
                    COALESCE(c.nombres, ''), ' ',
                    COALESCE(c.apellidos, '')
                )) as COORDINADOR"),
                DB::raw("TRIM(CONCAT(
                    COALESCE(a1.nombres, ''), ' ',
                    COALESCE(a1.apellidos, '')
                )) as ASISTENTE_T1"),
                DB::raw("CASE
                    WHEN ti.asistente2_id IS NOT NULL
                    THEN TRIM(CONCAT(
                        COALESCE(a2.nombres, ''), ' ',
                        COALESCE(a2.apellidos, '')
                    ))
                    ELSE '-'
                END as ASISTENTE_T2"),
                'ti.fecha_entrega as FECHA_ENTREGA',
                DB::raw("COALESCE(ti.observacion, '-') as OBSERVACION"),
                DB::raw("(
                    SELECT COUNT(*)
                    FROM inventario_detalle AS d
                    WHERE d.idInventario = ti.id
                    AND d.st_registro = 1
                ) as CANTIDAD_DE_BIENES"),
                'ti.estado as ESTADO'
            )
            ->where('s.idProgramaEstudio', $idProgramaEstudio)
            ->where('ti.estado', 'CERRADO')
            ->orderByDesc('ti.id')
            ->get()
            ->toArray();
    }

    public static function generarInforme($idInventario, $idProgramaEstudio)
    {
        $inventario = DB::table('toma_inventarios as ti')
            ->leftJoin('sala as s', 'ti.sala_id', '=', 's.idSala')
            ->leftJoin('personal as c', 'ti.coordinador_id', '=', 'c.idPersonal')
            ->leftJoin('personal as a1', 'ti.asistente1_id', '=', 'a1.idPersonal')
            ->leftJoin('personal as a2', 'ti.asistente2_id', '=', 'a2.idPersonal')
            ->select(
                'ti.id as idInventario',
                'ti.sala_id',
                DB::raw("CONCAT(ti.anio, '-', ti.numero) as INVENTARIO"),
                's.nombre as SALA',
                DB::raw("TRIM(CONCAT(
                    COALESCE(c.nombres, ''), ' ',
                    COALESCE(c.apellidos, '')
                )) as COORDINADOR"),
                DB::raw("TRIM(CONCAT(
                    COALESCE(a1.nombres, ''), ' ',
                    COALESCE(a1.apellidos, '')
                )) as ASISTENTE_T1"),
                DB::raw("CASE
                    WHEN ti.asistente2_id IS NOT NULL
                    THEN TRIM(CONCAT(
                        COALESCE(a2.nombres, ''), ' ',
                        COALESCE(a2.apellidos, '')
                    ))
                    ELSE '-'
                END as ASISTENTE_T2"),
                'ti.fecha_entrega as FECHA_ENTREGA',
                'ti.observacion as OBSERVACION',
                'ti.estado as ESTADO'
            )
            ->where('ti.id', $idInventario)
            ->where('s.idProgramaEstudio', $idProgramaEstudio)
            ->where('ti.estado', 'CERRADO')
            ->first();

        if (!$inventario) {
            return null;
        }

        $bienes = DB::table('inventario_detalle as d')
            ->select(
                'd.idBien',
                DB::raw("COALESCE(NULLIF(TRIM(d.nombreGrupo), ''), 'SIN GRUPO') as GRUPO"),
                DB::raw("COALESCE(NULLIF(TRIM(d.nroDRELM), ''), '-') as INV_DRELM"),
                'd.cbi as CBI',
                'd.descripcion as DESCRIPCION',
                'd.nombreMarca as MARCA',
                'd.nombreModelo as MODELO',
                'd.serieMedida as SERIE_MEDIDA',
                'd.nombreEstado as ESTADO',
                DB::raw("COALESCE(d.otrasEspecificaciones, '-') as OTRAS_ESPECIFICACIONES")
            )
            ->where('d.idInventario', $idInventario)
            ->where('d.st_registro', 1)
            ->orderBy('d.nombreGrupo')
            ->orderBy('d.descripcion')
            ->orderBy('d.cbi')
            ->get()
            ->toArray();

        return [
            'inventario' => $inventario,
            'bienes' => $bienes
        ];
    }

    public static function listarBienesDesactivados($idInventario, $idProgramaEstudio, $idSala)
    {
        return DB::table('inventario_detalle as d')
            ->join('toma_inventarios as ti', 'd.idInventario', '=', 'ti.id')
            ->join('sala as s', 'ti.sala_id', '=', 's.idSala')
            ->select(
                'd.idBien',
                DB::raw("COALESCE(NULLIF(TRIM(d.nombreGrupo), ''), 'SIN GRUPO') as GRUPO"),
                DB::raw("COALESCE(NULLIF(TRIM(d.nroDRELM), ''), '-') as INV_DRELM"),
                'd.cbi as CBI',
                'd.descripcion as DESCRIPCION',
                'd.nombreMarca as MARCA',
                'd.nombreModelo as MODELO',
                'd.serieMedida as SERIE_MEDIDA',
                DB::raw("'FUERA DE SERVICIO' as ESTADO"),
                DB::raw("COALESCE(d.otrasEspecificaciones, '-') as OTRAS_ESPECIFICACIONES"),
                'd.motivoDesactivacion as MOTIVO',
                'd.descripcionDesactivacion as DESCRIPCION_MOTIVO',
                'd.fechaDesactivacion as FECHA_DESACTIVACION'
            )
            ->where('d.idInventario', $idInventario)
            ->where('d.st_registro', 0)
            ->where('s.idProgramaEstudio', $idProgramaEstudio)
            ->where('ti.sala_id', $idSala)
            ->orderBy('d.nombreGrupo')
            ->orderBy('d.descripcion')
            ->orderBy('d.cbi')
            ->get()
            ->toArray();
    }
}
