{{-- Disponibilidad de la agenda: horas de atención perdidas por ausencias del médico y cierres del consultorio. --}}
@php
    $horas = fn ($value) => number_format((float) $value, 1, ',', '.').' h';
    $porDia = $reporte['agrupacion'] === 'dia';
    $inicio = \Carbon\CarbonImmutable::parse($reporte['desde']);
    $subtitulo = $porDia ? ucfirst($inicio->translatedFormat('F \d\e Y')) : 'Año '.$reporte['anio'];
    $etiqueta = fn (string $periodo) => $porDia
        ? \Carbon\CarbonImmutable::parse($periodo)->translatedFormat('D d/m')
        : ucfirst(\Carbon\CarbonImmutable::parse($periodo)->translatedFormat('F'));
    $fecha = fn (string $value) => \Carbon\CarbonImmutable::parse($value)->format('d/m/Y');
    $r = $reporte['resumen'];
    $filas = $porDia
        ? array_values(array_filter($reporte['filas'], fn ($f) => $f['horas_cierre'] > 0 || $f['horas_ausencia'] > 0 || $f['citas_afectadas'] > 0))
        : $reporte['filas'];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Disponibilidad de la agenda {{ $subtitulo }}</title>
    @include('reports._styles')
</head>
<body>
    @include('reports._header', ['titulo' => 'DISPONIBILIDAD DE LA AGENDA', 'subtitulo' => $subtitulo])

    <table class="seccion resumen">
        <tr>
            <td>
                <div class="etiqueta">Disponibilidad</div>
                <div class="valor">{{ $r['porcentaje_disponible'] === null ? '—' : number_format($r['porcentaje_disponible'], 1, ',', '.').' %' }}</div>
                <div class="nota">{{ $horas($r['horas_disponibles']) }} de {{ $horas($r['horas_turno']) }} de atención</div>
            </td>
            <td>
                <div class="etiqueta">Ausencias del médico</div>
                <div class="valor">{{ $horas($r['horas_ausencia']) }}</div>
                <div class="nota">{{ $r['ausencias'] }} {{ $r['ausencias'] === 1 ? 'ausencia' : 'ausencias' }}</div>
            </td>
            <td>
                <div class="etiqueta">Cierres del consultorio</div>
                <div class="valor">{{ $horas($r['horas_cierre']) }}</div>
                <div class="nota">{{ $r['cierres'] }} {{ $r['cierres'] === 1 ? 'cierre' : 'cierres' }}</div>
            </td>
            <td>
                <div class="etiqueta">Citas afectadas</div>
                <div class="valor">{{ $r['citas_afectadas'] }}</div>
                <div class="nota">Al registrar el bloqueo</div>
            </td>
        </tr>
    </table>

    <div class="seccion-titulo">{{ $porDia ? 'Días con horas perdidas' : 'Horas perdidas por mes' }}</div>
    <table class="detalle">
        <tr>
            <th>{{ $porDia ? 'Día' : 'Mes' }}</th>
            <th class="num">Horas de atención</th>
            <th class="num">Ausencias</th>
            <th class="num">Cierres</th>
            <th class="num">Citas afectadas</th>
        </tr>
        @forelse ($filas as $fila)
            <tr class="{{ $fila['horas_cierre'] == 0 && $fila['horas_ausencia'] == 0 ? 'cero' : '' }}">
                <td>{{ $etiqueta($fila['periodo']) }}</td>
                <td class="num">{{ $horas($fila['horas_turno']) }}</td>
                <td class="num">{{ $horas($fila['horas_ausencia']) }}</td>
                <td class="num">{{ $horas($fila['horas_cierre']) }}</td>
                <td class="num">{{ $fila['citas_afectadas'] }}</td>
            </tr>
        @empty
            <tr class="cero"><td colspan="5">No hubo horas perdidas en este período.</td></tr>
        @endforelse
        <tr class="total">
            <td>Total</td>
            <td class="num">{{ $horas($r['horas_turno']) }}</td>
            <td class="num">{{ $horas($r['horas_ausencia']) }}</td>
            <td class="num">{{ $horas($r['horas_cierre']) }}</td>
            <td class="num">{{ $r['citas_afectadas'] }}</td>
        </tr>
    </table>

    <div class="seccion-titulo">Ausencias y cierres del período</div>
    @if (count($reporte['bloqueos']) === 0)
        <div class="muted">No hubo ausencias ni cierres en este período.</div>
    @else
        <table class="detalle">
            <tr><th>Tipo</th><th>Fechas</th><th>Horario</th><th>Motivo</th><th class="num">Horas</th><th class="num">Citas</th></tr>
            @foreach ($reporte['bloqueos'] as $b)
                <tr>
                    <td>{{ $b['tipo'] === \App\Enums\ScheduleBlockType::AusenciaMedico ? 'Ausencia' : 'Cierre' }}</td>
                    <td>{{ $fecha($b['fecha_inicio']) }}@if ($b['fecha_fin'] !== $b['fecha_inicio']) – {{ $fecha($b['fecha_fin']) }}@endif</td>
                    <td>{{ $b['hora_inicio'] ? $b['hora_inicio'].' – '.$b['hora_fin'] : 'Día completo' }}</td>
                    <td>{{ $b['motivo'] }}</td>
                    <td class="num">{{ $horas($b['horas_perdidas']) }}</td>
                    <td class="num">{{ $b['citas_afectadas'] }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    <div class="pie small muted">
        Del {{ $inicio->format('d/m/Y') }} al {{ $fecha($reporte['hasta']) }}. Las horas se calculan sobre el horario de atención
        actual; si un cierre y una ausencia coinciden, la hora cuenta como cierre. Las horas de cada bloqueo se limitan al período.
        Impreso por {{ $impreso_por->nombre }} el {{ now()->format('d/m/Y H:i') }}.
    </div>
</body>
</html>
