{{-- Reporte de ingresos de un mes (una fila por día) o de un año (una fila por mes), sin listar los pagos. --}}
@php
    $money = fn ($value) => '$ '.number_format((float) $value, 2, ',', '.');
    $porDia = $reporte['agrupacion'] === 'dia';
    $inicio = \Carbon\CarbonImmutable::parse($reporte['desde']);
    $subtitulo = $porDia ? ucfirst($inicio->translatedFormat('F \d\e Y')) : 'Año '.$reporte['anio'];
    $etiqueta = fn (string $periodo) => $porDia
        ? \Carbon\CarbonImmutable::parse($periodo)->translatedFormat('D d/m')
        : ucfirst(\Carbon\CarbonImmutable::parse($periodo)->translatedFormat('F'));
    $t = $reporte['totales'];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de ingresos {{ $subtitulo }}</title>
    @include('reports._styles')
</head>
<body>
    @include('reports._header', ['titulo' => 'REPORTE DE INGRESOS', 'subtitulo' => $subtitulo])

    <table class="seccion resumen">
        <tr>
            <td>
                <div class="etiqueta">Total cobrado</div>
                <div class="valor">{{ $money($t['total_cobrado']) }}</div>
                <div class="nota">{{ $t['efectivo_cantidad'] + $t['transferencias_cantidad'] }} pagos</div>
            </td>
            <td>
                <div class="etiqueta">Efectivo</div>
                <div class="valor">{{ $money($t['efectivo_total']) }}</div>
                <div class="nota">{{ $t['efectivo_cantidad'] }} pagos</div>
            </td>
            <td>
                <div class="etiqueta">Transferencias</div>
                <div class="valor">{{ $money($t['transferencias_total']) }}</div>
                <div class="nota">{{ $t['transferencias_cantidad'] }} pagos</div>
            </td>
            <td>
                <div class="etiqueta">Por confirmar / anulados</div>
                <div class="valor">{{ $money($t['pendientes_total']) }}</div>
                <div class="nota">{{ $t['pendientes_cantidad'] }} pendientes · {{ $t['anulados_cantidad'] }} anulados</div>
            </td>
        </tr>
    </table>

    <div class="seccion-titulo">{{ $porDia ? 'Ingresos por día' : 'Ingresos por mes' }}</div>
    <table class="detalle">
        <tr>
            <th>{{ $porDia ? 'Día' : 'Mes' }}</th>
            <th class="num">Efectivo</th>
            <th class="num">Transferencias</th>
            <th class="num">Por confirmar</th>
            <th class="num">Anulados</th>
            <th class="num">Total cobrado</th>
        </tr>
        @foreach ($reporte['filas'] as $fila)
            <tr class="{{ $fila['total_cobrado'] == 0 && $fila['pendientes_total'] == 0 ? 'cero' : '' }}">
                <td>{{ $etiqueta($fila['periodo']) }}</td>
                <td class="num">{{ $money($fila['efectivo_total']) }}</td>
                <td class="num">{{ $money($fila['transferencias_total']) }}</td>
                <td class="num">{{ $money($fila['pendientes_total']) }}</td>
                <td class="num">{{ $fila['anulados_cantidad'] }}</td>
                <td class="num">{{ $money($fila['total_cobrado']) }}</td>
            </tr>
        @endforeach
        @if (count($reporte['filas']) === 0)
            <tr class="cero"><td colspan="6">No hubo movimientos en este período.</td></tr>
        @endif
        <tr class="total">
            <td>Total</td>
            <td class="num">{{ $money($t['efectivo_total']) }}</td>
            <td class="num">{{ $money($t['transferencias_total']) }}</td>
            <td class="num">{{ $money($t['pendientes_total']) }}</td>
            <td class="num">{{ $t['anulados_cantidad'] }}</td>
            <td class="num">{{ $money($t['total_cobrado']) }}</td>
        </tr>
    </table>

    <div class="seccion-titulo">Ingresos por servicio</div>
    @if ($reporte['por_servicio']->isEmpty())
        <div class="muted">No hay pagos cobrados en este período.</div>
    @else
        <table class="detalle">
            <tr><th>Servicio</th><th class="num">Pagos</th><th class="num">Total</th></tr>
            @foreach ($reporte['por_servicio'] as $servicio)
                <tr>
                    <td>{{ $servicio['servicio'] }}</td>
                    <td class="num">{{ $servicio['cantidad'] }}</td>
                    <td class="num">{{ $money($servicio['total']) }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    <div class="pie small muted">
        Del {{ $inicio->format('d/m/Y') }} al {{ \Carbon\CarbonImmutable::parse($reporte['hasta'])->format('d/m/Y') }}.
        Solo suman los pagos cobrados; las transferencias por confirmar y los anulados se muestran aparte.
        @if ($sin_vacios) Se omiten los {{ $porDia ? 'días' : 'meses' }} sin movimientos. @endif
        Impreso por {{ $impreso_por->nombre }} el {{ now()->format('d/m/Y H:i') }}.
    </div>
</body>
</html>
