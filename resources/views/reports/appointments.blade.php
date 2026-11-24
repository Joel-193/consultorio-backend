{{-- Reporte de citas de un mes (una fila por día) o de un año (una fila por mes), por estado y por tipo de consulta, sin listar las citas. --}}
@php
    $porDia = $reporte['agrupacion'] === 'dia';
    $inicio = \Carbon\CarbonImmutable::parse($reporte['desde']);
    $fin = \Carbon\CarbonImmutable::parse($reporte['hasta']);
    $subtitulo = $porDia ? ucfirst($inicio->translatedFormat('F \d\e Y')) : 'Año '.$reporte['anio'];
    $etiqueta = fn (string $periodo) => $porDia
        ? \Carbon\CarbonImmutable::parse($periodo)->translatedFormat('D d/m')
        : ucfirst(\Carbon\CarbonImmutable::parse($periodo)->translatedFormat('F'));
    $tasa = fn ($valor) => $valor === null ? '—' : number_format($valor, 1, ',', '.').' %';
    $t = $reporte['totales'];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de citas {{ $subtitulo }}</title>
    @include('reports._styles')
</head>
<body>
    @include('reports._header', ['titulo' => 'REPORTE DE CITAS', 'subtitulo' => $subtitulo])

    <table class="seccion resumen">
        <tr>
            <td>
                <div class="etiqueta">Citas del período</div>
                <div class="valor">{{ $t['total'] }}</div>
                <div class="nota">{{ $t['canceladas'] }} canceladas</div>
            </td>
            <td>
                <div class="etiqueta">Atendidas</div>
                <div class="valor">{{ $t['atendidas'] }}</div>
                <div class="nota">{{ $t['programadas'] }} aún programadas</div>
            </td>
            <td>
                <div class="etiqueta">No asistieron</div>
                <div class="valor">{{ $t['no_asistio'] }}</div>
            </td>
            <td>
                <div class="etiqueta">Tasa de inasistencia</div>
                <div class="valor">{{ $tasa($t['tasa_inasistencia']) }}</div>
                <div class="nota">de las citas resueltas</div>
            </td>
        </tr>
    </table>

    <div class="seccion-titulo">{{ $porDia ? 'Citas por día' : 'Citas por mes' }}</div>
    <table class="detalle">
        <tr>
            <th>{{ $porDia ? 'Día' : 'Mes' }}</th>
            <th class="num">Programadas</th>
            <th class="num">Atendidas</th>
            <th class="num">No asistió</th>
            <th class="num">Canceladas</th>
            <th class="num">Total</th>
        </tr>
        @foreach ($reporte['filas'] as $fila)
            <tr class="{{ $fila['total'] === 0 ? 'cero' : '' }}">
                <td>{{ $etiqueta($fila['periodo']) }}</td>
                <td class="num">{{ $fila['programadas'] }}</td>
                <td class="num">{{ $fila['atendidas'] }}</td>
                <td class="num">{{ $fila['no_asistio'] }}</td>
                <td class="num">{{ $fila['canceladas'] }}</td>
                <td class="num">{{ $fila['total'] }}</td>
            </tr>
        @endforeach
        @if (count($reporte['filas']) === 0)
            <tr class="cero"><td colspan="6">No hubo citas en este período.</td></tr>
        @endif
        <tr class="total">
            <td>Total</td>
            <td class="num">{{ $t['programadas'] }}</td>
            <td class="num">{{ $t['atendidas'] }}</td>
            <td class="num">{{ $t['no_asistio'] }}</td>
            <td class="num">{{ $t['canceladas'] }}</td>
            <td class="num">{{ $t['total'] }}</td>
        </tr>
    </table>

    <div class="seccion-titulo">Citas por tipo de consulta</div>
    @if (count($reporte['por_tipo']) === 0)
        <div class="muted">No hay citas en este período.</div>
    @else
        <table class="detalle">
            <tr>
                <th>Tipo de consulta</th>
                <th class="num">Total</th>
                <th class="num">Atendidas</th>
                <th class="num">No asistió</th>
                <th class="num">Canceladas</th>
                <th class="num">Inasistencia</th>
            </tr>
            @foreach ($reporte['por_tipo'] as $tipo)
                <tr>
                    <td>{{ $tipo['tipo'] }}</td>
                    <td class="num">{{ $tipo['total'] }}</td>
                    <td class="num">{{ $tipo['atendidas'] }}</td>
                    <td class="num">{{ $tipo['no_asistio'] }}</td>
                    <td class="num">{{ $tipo['canceladas'] }}</td>
                    <td class="num">{{ $tasa($tipo['tasa_inasistencia']) }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    <div class="pie small muted">
        Del {{ $inicio->format('d/m/Y') }} al {{ $fin->format('d/m/Y') }}.
        La tasa de inasistencia es la parte de las citas ya resueltas (atendidas y no asistió) en que la paciente no asistió;
        las programadas y las canceladas no cuentan. El reporte no incluye datos de pacientes.
        @if ($sin_vacios) Se omiten los {{ $porDia ? 'días' : 'meses' }} sin citas. @endif
        Impreso por {{ $impreso_por->nombre }} el {{ now()->format('d/m/Y H:i') }}.
    </div>
</body>
</html>
