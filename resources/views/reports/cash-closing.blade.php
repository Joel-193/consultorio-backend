{{-- Cierre de caja del día en A4: totales, pagos del día (los anulados con su motivo) y firmas de entrega. --}}
@php
    $money = fn ($value) => '$ '.number_format((float) $value, 2, ',', '.');
    $fecha = \Carbon\CarbonImmutable::parse($fecha);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cierre de caja {{ $fecha->format('d/m/Y') }}</title>
    @include('reports._styles')
</head>
<body>
    @include('reports._header', ['titulo' => 'CIERRE DE CAJA', 'subtitulo' => $fecha->translatedFormat('l j \d\e F \d\e Y')])

    <table class="seccion resumen">
        <tr>
            <td>
                <div class="etiqueta">Efectivo (en caja)</div>
                <div class="valor">{{ $money($efectivo['total']) }}</div>
                <div class="nota">{{ $efectivo['cantidad'] }} {{ $efectivo['cantidad'] === 1 ? 'pago' : 'pagos' }}</div>
            </td>
            <td>
                <div class="etiqueta">Transferencias confirmadas</div>
                <div class="valor">{{ $money($transferencias_confirmadas['total']) }}</div>
                <div class="nota">{{ $transferencias_confirmadas['cantidad'] }} {{ $transferencias_confirmadas['cantidad'] === 1 ? 'pago' : 'pagos' }}</div>
            </td>
            <td>
                <div class="etiqueta">Total cobrado</div>
                <div class="valor">{{ $money($total_cobrado) }}</div>
                <div class="nota">Efectivo + transferencias</div>
            </td>
            <td>
                <div class="etiqueta">Pendientes / anulados</div>
                <div class="valor">{{ $money($transferencias_pendientes['total']) }}</div>
                <div class="nota">{{ $transferencias_pendientes['cantidad'] }} por confirmar · {{ $anulados['cantidad'] }} {{ $anulados['cantidad'] === 1 ? 'anulado' : 'anulados' }}</div>
            </td>
        </tr>
    </table>

    @if ($transferencias_pendientes['cantidad'] > 0)
        <div class="seccion aviso small">Las transferencias pendientes no suman al total cobrado hasta que se confirme que el dinero llegó.</div>
    @endif

    <div class="seccion-titulo">Pagos del día</div>
    @if ($pagos === null)
        <div class="muted">El detalle de los pagos lo ve la secretaría.</div>
    @elseif ($pagos->isEmpty())
        <div class="muted">No se registraron pagos este día.</div>
    @else
        <table class="detalle">
            <tr>
                <th>Recibo</th><th>Hora</th><th>Paciente</th><th>Servicio</th><th>Forma de pago</th><th>Estado</th><th class="num">Monto</th>
            </tr>
            @foreach ($pagos as $pago)
                @php $anulado = $pago->estado === \App\Enums\PaymentStatus::Anulado; @endphp
                <tr class="{{ $anulado ? 'anulado' : '' }}">
                    <td>{{ $pago->formattedReceiptNumber() }}</td>
                    <td>{{ $pago->fecha_pago->format('H:i') }}</td>
                    <td>{{ $pago->patient->apellidos }} {{ $pago->patient->nombres }}</td>
                    <td>{{ $pago->service->nombre }}</td>
                    <td>
                        {{ $pago->metodo_pago->label() }}
                        @if ($pago->referencia)<div class="small muted">Comp. {{ $pago->referencia }}</div>@endif
                    </td>
                    <td>
                        {{ $pago->estado->label() }}
                        @if ($anulado)<div class="small">{{ $pago->motivo_anulacion }}</div>@endif
                    </td>
                    <td class="num {{ $anulado ? 'tachado' : '' }}">{{ $money($pago->monto) }}</td>
                </tr>
            @endforeach
            <tr class="total"><td colspan="6" style="text-align: right;">Total cobrado</td><td class="num">{{ $money($total_cobrado) }}</td></tr>
        </table>
    @endif

    <div class="seccion small muted">
        @if ($cierre)
            Caja cerrada por {{ $cierre->cerradoPor->nombre }} el {{ $cierre->cerrado_en->format('d/m/Y \a \l\a\s H:i') }}
            (total al cierre: {{ $money($cierre->total_cobrado) }}).
        @else
            La caja de este día aún no se ha cerrado en el sistema.
        @endif
    </div>

    <table class="firma">
        <tr>
            <td><div class="linea small">Entrega<br>{{ $cierre?->cerradoPor->nombre ?? $impreso_por->nombre }}</div></td>
            <td><div class="linea small">Recibe</div></td>
        </tr>
    </table>

    <div class="pie small muted">Impreso por {{ $impreso_por->nombre }} el {{ now()->format('d/m/Y H:i') }}. Este documento no constituye factura.</div>
</body>
</html>
