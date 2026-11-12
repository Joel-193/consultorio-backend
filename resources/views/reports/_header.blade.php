{{-- Encabezado de los reportes: datos del consultorio a la izquierda, título a la derecha. --}}
<table>
    <tr>
        <td style="width: 55%;">
            <div class="nombre">{{ $consultorio['nombre'] }}</div>
            @if ($consultorio['ruc'])<div class="muted">RUC: {{ $consultorio['ruc'] }}</div>@endif
            @if ($consultorio['direccion'])<div class="muted">{{ $consultorio['direccion'] }}</div>@endif
            @if ($consultorio['telefono'])<div class="muted">Teléfono: {{ $consultorio['telefono'] }}</div>@endif
        </td>
        <td>
            <div class="titulo">{{ $titulo }}</div>
            <div class="subtitulo">{{ $subtitulo }}</div>
        </td>
    </tr>
</table>
