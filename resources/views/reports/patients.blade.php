{{-- Reporte de pacientes de un mes (una fila por día) o de un año (una fila por mes): altas y total acumulado, sin datos personales. --}}
@php
    $porDia = $reporte['agrupacion'] === 'dia';
    $inicio = \Carbon\CarbonImmutable::parse($reporte['desde']);
    $fin = \Carbon\CarbonImmutable::parse($reporte['hasta']);
    $subtitulo = $porDia ? ucfirst($inicio->translatedFormat('F \d\e Y')) : 'Año '.$reporte['anio'];
    $etiqueta = fn (string $periodo) => $porDia
        ? \Carbon\CarbonImmutable::parse($periodo)->translatedFormat('D d/m')
        : ucfirst(\Carbon\CarbonImmutable::parse($periodo)->translatedFormat('F'));
    $civil = [
        'soltera' => 'Soltera', 'casada' => 'Casada', 'union_libre' => 'Unión libre',
        'divorciada' => 'Divorciada', 'viuda' => 'Viuda', 'sin_dato' => 'Sin dato',
    ];
    $t = $reporte['totales'];
    $totalCivil = array_sum(array_column($reporte['por_estado_civil'], 'cantidad'));
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de pacientes {{ $subtitulo }}</title>
    @include('reports._styles')
</head>
<body>
    @include('reports._header', ['titulo' => 'REPORTE DE PACIENTES', 'subtitulo' => $subtitulo])

    <table class="seccion resumen">
        <tr>
            <td>
                <div class="etiqueta">Pacientes nuevos</div>
                <div class="valor">{{ $t['nuevos'] }}</div>
                <div class="nota">registrados en el período</div>
            </td>
            <td>
                <div class="etiqueta">Pacientes activos</div>
                <div class="valor">{{ $t['total_activos'] }}</div>
                <div class="nota">al {{ $fin->format('d/m/Y') }}</div>
            </td>
        </tr>
    </table>

    <div class="seccion-titulo">{{ $porDia ? 'Altas por día' : 'Altas por mes' }}</div>
    <table class="detalle">
        <tr>
            <th>{{ $porDia ? 'Día' : 'Mes' }}</th>
            <th class="num">Nuevos</th>
            <th class="num">Total acumulado</th>
        </tr>
        @foreach ($reporte['filas'] as $fila)
            <tr class="{{ $fila['nuevos'] === 0 ? 'cero' : '' }}">
                <td>{{ $etiqueta($fila['periodo']) }}</td>
                <td class="num">{{ $fila['nuevos'] }}</td>
                <td class="num">{{ $fila['acumulados'] }}</td>
            </tr>
        @endforeach
        @if (count($reporte['filas']) === 0)
            <tr class="cero"><td colspan="3">No se registraron pacientes en este período.</td></tr>
        @endif
        <tr class="total">
            <td>Total del período</td>
            <td class="num">{{ $t['nuevos'] }}</td>
            <td class="num">{{ $t['total_activos'] }}</td>
        </tr>
    </table>

    <table class="seccion">
        <tr>
            <td style="width: 50%; padding-right: 10px;">
                <div class="seccion-titulo">Por estado civil</div>
                <table class="detalle">
                    <tr><th>Estado civil</th><th class="num">Pacientes</th><th class="num">%</th></tr>
                    @foreach ($reporte['por_estado_civil'] as $fila)
                        <tr class="{{ $fila['cantidad'] === 0 ? 'cero' : '' }}">
                            <td>{{ $civil[$fila['categoria']] ?? $fila['categoria'] }}</td>
                            <td class="num">{{ $fila['cantidad'] }}</td>
                            <td class="num">{{ $totalCivil > 0 ? number_format($fila['cantidad'] * 100 / $totalCivil, 1, ',', '.') : '0,0' }}</td>
                        </tr>
                    @endforeach
                </table>
            </td>
            <td style="width: 50%; padding-left: 10px;">
                <div class="seccion-titulo">Por rango de edad</div>
                <table class="detalle">
                    <tr><th>Edad (años)</th><th class="num">Pacientes</th><th class="num">%</th></tr>
                    @foreach ($reporte['por_edad'] as $fila)
                        <tr class="{{ $fila['cantidad'] === 0 ? 'cero' : '' }}">
                            <td>{{ $fila['categoria'] }}</td>
                            <td class="num">{{ $fila['cantidad'] }}</td>
                            <td class="num">{{ $totalCivil > 0 ? number_format($fila['cantidad'] * 100 / $totalCivil, 1, ',', '.') : '0,0' }}</td>
                        </tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>

    <div class="pie small muted">
        Del {{ $inicio->format('d/m/Y') }} al {{ $fin->format('d/m/Y') }}.
        Cuenta solo los pacientes activos; las distribuciones corresponden a los pacientes activos al final del período
        y la edad se calcula a esa fecha. El reporte no incluye datos personales ni clínicos.
        @if ($sin_vacios) Se omiten los {{ $porDia ? 'días' : 'meses' }} sin altas. @endif
        Impreso por {{ $impreso_por->nombre }} el {{ now()->format('d/m/Y H:i') }}.
    </div>
</body>
</html>
