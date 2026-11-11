{{-- Recibo de pago en A5 (dompdf: maquetado con tablas, fuente DejaVu Sans para las tildes). No es una factura. --}}
@php
    $money = fn ($value) => '$ '.number_format((float) $value, 2, ',', '.');
    $anulado = $payment->estado === \App\Enums\PaymentStatus::Anulado;
    $pendiente = $payment->estado === \App\Enums\PaymentStatus::Pendiente;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Recibo de pago {{ $payment->formattedReceiptNumber() }}</title>
    <style>
        @page { margin: 14mm 12mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; color: #1f2933; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; padding: 0; }
        .nombre { font-size: 13pt; font-weight: bold; }
        .muted { color: #5f6b76; }
        .small { font-size: 8pt; }
        .caja { border: 1.5px solid #1f2933; padding: 6px 8px; text-align: center; }
        .titulo { font-size: 11pt; font-weight: bold; letter-spacing: 1px; }
        .numero { font-size: 13pt; font-weight: bold; color: #b42318; }
        .seccion { margin-top: 12px; }
        .datos td { padding: 2px 0; }
        .datos td.etiqueta { width: 32%; color: #5f6b76; }
        .detalle th { background: #eef1f4; text-align: left; padding: 5px 6px; border-bottom: 1px solid #c7ced6; }
        .detalle td { padding: 6px; border-bottom: 1px solid #e3e7eb; }
        .detalle .valor { text-align: right; width: 30%; }
        .total td { font-weight: bold; font-size: 11pt; border-bottom: none; }
        .anulado { border: 2px solid #b42318; color: #b42318; padding: 6px 8px; text-align: center; }
        .anulado .marca { font-size: 16pt; font-weight: bold; letter-spacing: 4px; }
        .pendiente { border: 1px dashed #b54708; color: #b54708; padding: 5px 8px; text-align: center; }
        .firma { margin-top: 36px; }
        .firma td { width: 50%; text-align: center; }
        .linea { border-top: 1px solid #1f2933; margin: 0 18px; padding-top: 3px; }
        .leyenda { margin-top: 14px; text-align: center; font-weight: bold; border-top: 1px solid #c7ced6; padding-top: 6px; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td style="width: 62%;">
                <div class="nombre">{{ $consultorio['nombre'] }}</div>
                @if ($consultorio['ruc'])<div class="muted">RUC: {{ $consultorio['ruc'] }}</div>@endif
                @if ($consultorio['direccion'])<div class="muted">{{ $consultorio['direccion'] }}</div>@endif
                @if ($consultorio['telefono'])<div class="muted">Teléfono: {{ $consultorio['telefono'] }}</div>@endif
            </td>
            <td>
                <div class="caja">
                    <div class="titulo">RECIBO DE PAGO</div>
                    <div class="numero">N.º {{ $payment->formattedReceiptNumber() }}</div>
                    <div class="small">{{ $payment->fecha_pago->format('d/m/Y H:i') }}</div>
                </div>
            </td>
        </tr>
    </table>

    @if ($anulado)
        <div class="seccion anulado">
            <div class="marca">ANULADO</div>
            <div class="small">
                {{ $payment->anulado_en->format('d/m/Y H:i') }} por {{ $payment->anuladoPor->nombre }}.
                Motivo: {{ $payment->motivo_anulacion }}
            </div>
        </div>
    @elseif ($pendiente)
        <div class="seccion pendiente small">Transferencia pendiente de confirmación: este recibo no acredita el pago hasta que se confirme.</div>
    @endif

    <table class="seccion datos">
        <tr><td class="etiqueta">Paciente</td><td>{{ $payment->patient->apellidos }} {{ $payment->patient->nombres }}</td></tr>
        <tr><td class="etiqueta">Cédula</td><td>{{ $payment->patient->cedula ?? '—' }}</td></tr>
        <tr><td class="etiqueta">Historia clínica</td><td>{{ $payment->patient->numero_historia }}</td></tr>
    </table>

    <table class="seccion detalle">
        <tr><th>Concepto</th><th class="valor">Valor</th></tr>
        <tr><td>{{ $payment->service->nombre }}</td><td class="valor">{{ $money($payment->monto) }}</td></tr>
        <tr class="total"><td style="text-align: right;">Total (USD)</td><td class="valor">{{ $money($payment->monto) }}</td></tr>
    </table>

    <table class="seccion datos">
        <tr>
            <td class="etiqueta">Forma de pago</td>
            <td>{{ $payment->metodo_pago->label() }}</td>
        </tr>
        @if ($payment->metodo_pago === \App\Enums\PaymentMethod::Transferencia)
            @if ($payment->banco)<tr><td class="etiqueta">Banco</td><td>{{ $payment->banco }}</td></tr>@endif
            <tr><td class="etiqueta">N.º de comprobante</td><td>{{ $payment->referencia }}</td></tr>
            @if ($payment->confirmado_en)
                <tr><td class="etiqueta">Confirmada</td><td>{{ $payment->confirmado_en->format('d/m/Y H:i') }}</td></tr>
            @endif
        @endif
        @if ($payment->observaciones)
            <tr><td class="etiqueta">Observaciones</td><td>{{ $payment->observaciones }}</td></tr>
        @endif
    </table>

    <table class="firma">
        <tr>
            <td><div class="linea small">Recibí conforme<br>{{ $payment->registradoPor->nombre }}</div></td>
            <td><div class="linea small">Paciente</div></td>
        </tr>
    </table>

    <div class="leyenda">Este documento no constituye factura.</div>
</body>
</html>
